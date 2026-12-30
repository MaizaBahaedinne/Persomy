<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\HostedSite;
use App\Models\Product;
use App\Models\RecurringInvoice;
use Illuminate\Support\Collection;
use RuntimeException;

/**
 * Hébergement : lit la liste des sites exportée chaque nuit par root (« cyberpanel listWebsitesJson », sans les
 * e-mails), met à jour les sites connus, puis vérifie les certificats SSL en se connectant à chaque site.
 * Le CRM ne détient aucun accès à CyberPanel : il ne peut rien modifier sur le serveur.
 */
class HostingSync
{
    /** @return array{added:int,updated:int,missing:int} */
    public function import(?string $file = null): array
    {
        $file ??= (string) config('app.hosting_file');
        if ($file === '' || !is_file($file) || !is_readable($file)) {
            throw new RuntimeException('Fichier des sites introuvable ou illisible : ' . $file);
        }
        $rows = json_decode((string) file_get_contents($file), true);
        if (!is_array($rows)) {
            throw new RuntimeException('Fichier des sites illisible (JSON attendu).');
        }
        $counts = ['added' => 0, 'updated' => 0, 'missing' => 0];
        $seen = [];
        $valid = fn (string $d) => (bool) preg_match('/^(?=.{3,190}$)([a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?\.)+[a-z]{2,63}$/', $d);
        $rows = array_values(array_filter($rows, 'is_array'));
        $byDomain = [];
        foreach ($rows as $r) {
            $byDomain[strtolower(trim((string) ($r['domain'] ?? '')))] = $r;
        }
        foreach ($rows as $r) {
            $domain = strtolower(trim((string) ($r['domain'] ?? '')));
            if (!$valid($domain)) {
                continue;
            }
            $seen[] = $domain;
            // Sous-domaine (« Child Domain ») : compte et forfait sont ceux du site principal.
            $parent = strtolower(trim((string) ($r['parent'] ?? '')));
            $parent = $parent !== $domain && $valid($parent) ? $parent : null;
            $from = $parent !== null && isset($byDomain[$parent]) ? $byDomain[$parent] + $r : $r;
            $data = [
                'parent_domain' => $parent,
                'panel_user' => mb_substr((string) ($r['admin'] ?? $from['admin'] ?? ''), 0, 60) ?: null,
                'package' => mb_substr((string) ($r['package'] ?? $from['package'] ?? ''), 0, 60) ?: null,
                'state' => mb_substr((string) ($r['state'] ?? $from['state'] ?? ''), 0, 20) ?: null,
                'seen_at' => now(), 'missing_since' => null,
            ];
            $site = HostedSite::query()->where('domain', $domain)->first();
            if ($site === null) {
                HostedSite::query()->create(['domain' => $domain] + $data);
                $counts['added']++;
            } else {
                $site->update($data);
                $counts['updated']++;
            }
        }
        if ($seen !== []) {
            $counts['missing'] = HostedSite::query()->whereNotIn('domain', $seen)->whereNull('missing_since')->update(['missing_since' => now()]);
        }
        if ($counts['added'] + $counts['missing'] > 0) {
            AuditLog::record('hosting.synced', null, [], $counts);
        }
        return $counts;
    }

    /** Vérifie le certificat de chaque site présent. @return int sites vérifiés */
    public function checkCertificates(?callable $fetch = null): int
    {
        $fetch ??= fn (string $domain) => $this->certificate($domain);
        $n = 0;
        foreach (HostedSite::query()->whereNull('missing_since')->get() as $site) {
            $result = $fetch($site->domain);
            $site->update([
                'ssl_expires_at' => $result['expires_at'] ?? null,
                'ssl_issuer' => isset($result['issuer']) ? mb_substr($result['issuer'], 0, 120) : null,
                'ssl_error' => isset($result['error']) ? mb_substr($result['error'], 0, 190) : null,
                'ssl_checked_at' => now(),
            ]);
            $n++;
        }
        return $n;
    }

    /** @return array{expires_at?:\DateTimeInterface,issuer?:string,error?:'connect'|'unreadable'|'name_mismatch'} */
    public function certificate(string $domain): array
    {
        // Lecture seule du certificat présenté (même expiré ou invalide : on veut sa date).
        $context = stream_context_create(['ssl' => [
            'capture_peer_cert' => true, 'verify_peer' => false, 'verify_peer_name' => false, 'SNI_enabled' => true, 'peer_name' => $domain,
        ]]);
        $socket = @stream_socket_client('ssl://' . $domain . ':443', $errno, $errstr, 8, STREAM_CLIENT_CONNECT, $context);
        if ($socket === false) {
            return ['error' => 'connect'];
        }
        $cert = stream_context_get_params($socket)['options']['ssl']['peer_certificate'] ?? null;
        fclose($socket);
        $info = $cert ? openssl_x509_parse($cert) : false;
        if (!$info || empty($info['validTo_time_t'])) {
            return ['error' => 'unreadable'];
        }
        $names = [$info['subject']['CN'] ?? ''];
        foreach (explode(',', (string) ($info['extensions']['subjectAltName'] ?? '')) as $entry) {
            if (str_starts_with($entry = trim($entry), 'DNS:')) {
                $names[] = strtolower(trim(substr($entry, 4)));
            }
        }
        $matches = collect($names)->contains(fn ($n) => $n === $domain || (str_starts_with($n, '*.') && str_ends_with($domain, substr($n, 1))));
        return ['expires_at' => \Illuminate\Support\Carbon::createFromTimestamp((int) $info['validTo_time_t']), 'issuer' => (string) ($info['issuer']['O'] ?? $info['issuer']['CN'] ?? '')]
            + ($matches ? [] : ['error' => 'name_mismatch']);
    }

    /** Factures périodiques actives contenant un article d'hébergement, non rattachées à un site. @return Collection<int,RecurringInvoice> */
    public function orphanHostingSubscriptions(): Collection
    {
        $skus = array_filter(array_map('trim', explode(',', (string) config('app.hosting_skus'))));
        $ids = Product::query()->whereIn('sku', $skus)->pluck('id')->map(fn ($id) => (int) $id)->all();
        if ($ids === []) {
            return collect();
        }
        $linked = HostedSite::query()->whereNotNull('recurring_invoice_id')->pluck('recurring_invoice_id')->all();
        return RecurringInvoice::query()->with('company:id,name')->where('is_active', true)->whereNotIn('id', $linked)->get()
            ->filter(fn ($r) => collect($r->lines)->contains(fn ($l) => in_array((int) ($l['product_id'] ?? 0), $ids, true)))->values();
    }
}
