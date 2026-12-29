<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Invoice;
use App\Models\Payment;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Export comptable CSV (séparateur « ; », décimales à la virgule, UTF-8 avec BOM : s'ouvre directement dans Excel) :
 * journal des ventes (une ligne par pièce émise et par taux de TVA, avoirs en négatif) et journal des encaissements.
 */
class ExportController extends Controller
{
    /** Journal => permission supplémentaire requise (en plus de invoices.view). */
    public const JOURNALS = ['sales' => null, 'payments' => null, 'purchases' => 'supplier-invoices.edit', 'disbursements' => 'supplier-invoices.edit'];
    private const FILE_NAMES = ['sales' => 'journal-ventes', 'payments' => 'journal-encaissements', 'purchases' => 'journal-achats', 'disbursements' => 'journal-decaissements'];

    /** @return list<string> */
    public static function available(\App\Models\User $user): array
    {
        return array_keys(array_filter(self::JOURNALS, fn ($perm) => $perm === null || $user->can($perm)));
    }

    public function index(Request $request): View
    {
        return view('exports.index', [
            'from' => $request->query('from', today()->subMonthNoOverflow()->startOfMonth()->toDateString()),
            'to' => $request->query('to', today()->subMonthNoOverflow()->endOfMonth()->toDateString()),
        ]);
    }

    public function download(Request $request, string $journal): StreamedResponse
    {
        abort_unless(array_key_exists($journal, self::JOURNALS), 404);
        abort_unless(in_array($journal, self::available($request->user()), true), 403);
        $data = $request->validate(['from' => ['required', 'date'], 'to' => ['required', 'date', 'after_or_equal:from']]);
        $from = Carbon::parse($data['from'])->startOfDay();
        $to = Carbon::parse($data['to'])->endOfDay();
        [$head, $rows] = $this->{$journal}($from, $to);
        AuditLog::record('exports.' . $journal, null, [], ['from' => $from->toDateString(), 'to' => $to->toDateString(), 'rows' => count($rows)]);

        $name = sprintf('%s-%s-%s.csv', self::FILE_NAMES[$journal], $from->format('Ymd'), $to->format('Ymd'));
        return response()->streamDownload(function () use ($head, $rows): void {
            $out = fopen('php://output', 'w');
            fwrite($out, "\u{FEFF}");
            fputcsv($out, $head, ';', '"', '');
            foreach ($rows as $row) {
                fputcsv($out, $row, ';', '"', '');
            }
            fclose($out);
        }, $name, ['Content-Type' => 'text/csv; charset=UTF-8', 'Cache-Control' => 'private, no-store']);
    }

    /** @return array{0:list<string>,1:list<list<string>>} */
    private function sales(Carbon $from, Carbon $to): array
    {
        $head = array_map(fn ($k) => __('crm.exports.columns.' . $k), ['date', 'number', 'type', 'client', 'client_tax_id', 'currency', 'vat_rate', 'base', 'vat', 'stamp', 'total', 'origin']);
        $rows = [];
        $invoices = Invoice::query()->whereNotNull('number')->whereBetween('issue_date', [$from->toDateString(), $to->toDateString()])
            ->with(['company', 'original'])->orderBy('issue_date')->orderBy('number')->get();
        foreach ($invoices as $inv) {
            $sign = $inv->isCreditNote() ? -1 : 1;
            $breakdown = $inv->tax_breakdown ?: [['rate' => 0, 'base' => $inv->net_total, 'tax' => 0]];
            foreach (array_values($breakdown) as $i => $row) {
                $rows[] = [
                    $inv->issue_date->format('d/m/Y'), $inv->number, __('crm.invoices.types.' . $inv->type), $inv->company?->name ?? '', $inv->company?->tax_id ?? '',
                    $inv->currency, self::num($row['rate'], 3, true), self::num($sign * (float) $row['base']), self::num($sign * (float) $row['tax']),
                    $i === 0 ? self::num($sign * (float) $inv->stamp_amount) : '', $i === 0 ? self::num($sign * (float) $inv->grand_total) : '',
                    $inv->original?->number ?? '',
                ];
            }
        }
        return [$head, $rows];
    }

    /** @return array{0:list<string>,1:list<list<string>>} */
    private function payments(Carbon $from, Carbon $to): array
    {
        $head = array_map(fn ($k) => __('crm.exports.columns.' . $k), ['date', 'number', 'client', 'currency', 'method', 'amount', 'withholding', 'certificate', 'reference']);
        $rows = Payment::query()->whereBetween('paid_on', [$from->toDateString(), $to->toDateString()])->with('invoice.company')
            ->orderBy('paid_on')->orderBy('id')->get()
            ->map(fn (Payment $p) => [
                $p->paid_on->format('d/m/Y'), $p->invoice?->number ?? '', $p->invoice?->company?->name ?? '', $p->invoice?->currency ?? '',
                __('crm.invoices.methods.' . $p->method), self::num($p->amount), self::num($p->withholding_amount), $p->withholding_ref ?? '', $p->reference ?? '',
            ])->all();
        return [$head, $rows];
    }

    /** Journal des achats : factures fournisseurs (hors « à vérifier »), une ligne par taux de TVA. @return array{0:list<string>,1:list<list<string>>} */
    private function purchases(Carbon $from, Carbon $to): array
    {
        $head = array_map(fn ($k) => __('crm.exports.columns.' . $k), ['date', 'supplier_ref', 'supplier', 'supplier_tax_id', 'category', 'currency', 'vat_rate', 'base', 'vat', 'stamp', 'total', 'project', 'order']);
        $rows = [];
        $invoices = \App\Models\SupplierInvoice::query()->where('status', '!=', 'draft')
            ->whereDate('issue_date', '>=', $from->toDateString())->whereDate('issue_date', '<=', $to->toDateString())
            ->with(['supplier', 'project:id,code', 'order:id,number'])->orderBy('issue_date')->orderBy('id')->get();
        foreach ($invoices as $inv) {
            $breakdown = $inv->tax_breakdown ?: [['rate' => 0, 'base' => $inv->net_total, 'tax' => 0]];
            foreach (array_values($breakdown) as $i => $row) {
                $rows[] = [
                    $inv->issue_date->format('d/m/Y'), $inv->reference ?? '', $inv->supplier?->name ?? '', $inv->supplier?->tax_id ?? '',
                    $inv->category ? __('crm.suppliers.categories.' . $inv->category) : '', $inv->currency, self::num($row['rate'], 3, true),
                    self::num($row['base']), self::num($row['tax']), $i === 0 ? self::num($inv->stamp_amount) : '', $i === 0 ? self::num($inv->total) : '',
                    $inv->project?->code ?? '', $inv->order?->number ?? '',
                ];
            }
        }
        return [$head, $rows];
    }

    /** Journal des décaissements : règlements fournisseurs, avec retenue à la source et n° de certificat. @return array{0:list<string>,1:list<list<string>>} */
    private function disbursements(Carbon $from, Carbon $to): array
    {
        $head = array_map(fn ($k) => __('crm.exports.columns.' . $k), ['date', 'supplier_ref', 'supplier', 'currency', 'method', 'paid_out', 'withholding', 'certificate', 'reference']);
        $rows = \App\Models\SupplierPayment::query()->whereDate('paid_on', '>=', $from->toDateString())->whereDate('paid_on', '<=', $to->toDateString())
            ->with('invoice.supplier')->orderBy('paid_on')->orderBy('id')->get()
            ->map(fn (\App\Models\SupplierPayment $p) => [
                $p->paid_on->format('d/m/Y'), $p->invoice?->reference ?? '', $p->invoice?->supplier?->name ?? '', $p->invoice?->currency ?? '',
                __('crm.invoices.methods.' . $p->method), self::num($p->amount), self::num($p->withholding_amount), $p->withholding_ref ?? '', $p->reference ?? '',
            ])->all();
        return [$head, $rows];
    }

    /** Nombre au format attendu par Excel en français : virgule décimale, pas de séparateur de milliers. */
    private static function num(string|float|int|null $v, int $decimals = 3, bool $trim = false): string
    {
        $s = number_format((float) $v, $decimals, ',', '');
        return $trim ? rtrim(rtrim($s, '0'), ',') : $s;
    }
}
