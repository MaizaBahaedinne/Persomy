<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Site hébergé sur le serveur : client, mode de facturation, certificat SSL. */
class HostedSite extends Model
{
    public const BILLING = ['unknown', 'billed', 'internal', 'free'];

    /** Alerte SSL à partir de ce nombre de jours avant l'expiration. */
    public const SSL_WARN_DAYS = 21;

    protected $fillable = [
        'domain', 'parent_domain', 'panel_user', 'package', 'state', 'company_id', 'billing', 'recurring_invoice_id', 'notes',
        'ssl_expires_at', 'ssl_issuer', 'ssl_error', 'ssl_checked_at', 'seen_at', 'missing_since',
    ];

    protected function casts(): array
    {
        return ['ssl_expires_at' => 'datetime', 'ssl_checked_at' => 'datetime', 'seen_at' => 'datetime', 'missing_since' => 'datetime'];
    }

    /**
     * Regroupe chaque sous-domaine sous son site principal : celui que CyberPanel indique (« Child Domain »),
     * sinon le domaine le plus court de la liste qui le contient (www.client.tn sous client.tn). Ordre reçu conservé.
     *
     * @return list<array{site:self,children:list<self>}>
     */
    public static function tree(Collection $sites): array
    {
        $domains = $sites->pluck('domain')->flip();
        $groups = [];
        $children = [];
        foreach ($sites as $site) {
            $labels = explode('.', $site->domain);
            $root = $site->parent_domain !== null && $site->parent_domain !== $site->domain && isset($domains[$site->parent_domain])
                ? $site->parent_domain : null;
            for ($i = count($labels) - 2; $root === null && $i >= 1; $i--) {
                $candidate = implode('.', array_slice($labels, $i));
                if (isset($domains[$candidate])) {
                    $root = $candidate;
                    break;
                }
            }
            if ($root === null) {
                $groups[$site->domain] = ['site' => $site, 'children' => []];
            } else {
                $children[$root][] = $site;
            }
        }
        foreach ($children as $root => $list) {
            $groups[$root]['children'] = $list;
        }

        return array_values($groups);
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function recurringInvoice(): BelongsTo
    {
        return $this->belongsTo(RecurringInvoice::class);
    }

    /** ok | warn | expired | unknown */
    public function sslState(): string
    {
        if ($this->ssl_expires_at === null) {
            return 'unknown';
        }
        if ($this->ssl_expires_at->isPast()) {
            return 'expired';
        }
        return $this->ssl_expires_at->lte(now()->addDays(self::SSL_WARN_DAYS)) ? 'warn' : 'ok';
    }

    /** Problème de facturation : à classer, ou « facturé » sans facture périodique active. */
    public function billingIssue(): ?string
    {
        if ($this->missing_since !== null) {
            return null;
        }
        if ($this->billing === 'unknown') {
            return 'unclassified';
        }
        if ($this->billing === 'billed' && !($this->recurringInvoice?->is_active)) {
            return 'not_billed';
        }
        return null;
    }
}
