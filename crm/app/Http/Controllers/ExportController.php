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
    public const JOURNALS = ['sales', 'payments'];

    public function index(Request $request): View
    {
        return view('exports.index', [
            'from' => $request->query('from', today()->subMonthNoOverflow()->startOfMonth()->toDateString()),
            'to' => $request->query('to', today()->subMonthNoOverflow()->endOfMonth()->toDateString()),
        ]);
    }

    public function download(Request $request, string $journal): StreamedResponse
    {
        abort_unless(in_array($journal, self::JOURNALS, true), 404);
        $data = $request->validate(['from' => ['required', 'date'], 'to' => ['required', 'date', 'after_or_equal:from']]);
        $from = Carbon::parse($data['from'])->startOfDay();
        $to = Carbon::parse($data['to'])->endOfDay();
        [$head, $rows] = $journal === 'sales' ? $this->sales($from, $to) : $this->payments($from, $to);
        AuditLog::record('exports.' . $journal, null, [], ['from' => $from->toDateString(), 'to' => $to->toDateString(), 'rows' => count($rows)]);

        $name = sprintf('%s-%s-%s.csv', $journal === 'sales' ? 'journal-ventes' : 'journal-encaissements', $from->format('Ymd'), $to->format('Ymd'));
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

    /** Nombre au format attendu par Excel en français : virgule décimale, pas de séparateur de milliers. */
    private static function num(string|float|int|null $v, int $decimals = 3, bool $trim = false): string
    {
        $s = number_format((float) $v, $decimals, ',', '');
        return $trim ? rtrim(rtrim($s, '0'), ',') : $s;
    }
}
