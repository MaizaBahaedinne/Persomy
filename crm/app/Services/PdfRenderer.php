<?php

namespace App\Services;

use App\Models\Quote;
use App\Models\Setting;
use Illuminate\Support\Facades\Storage;
use Mpdf\Mpdf;

/**
 * PDF des documents commerciaux avec mPDF : polices et mise en page de droite à gauche pour l'arabe.
 * Le gabarit est une vue Blade dans la langue du document (resources/views/pdf).
 */
class PdfRenderer
{
    public function quote(Quote $quote): string
    {
        $quote->loadMissing(['lines.product', 'company', 'contact']);
        return $this->render('pdf.quote', ['quote' => $quote], $quote->locale, $quote->reference());
    }

    /** Facture, acompte ou avoir. Un brouillon porte un filigrane ; une pièce émise est servie depuis son archive. */
    public function invoice(\App\Models\Invoice $invoice): string
    {
        $invoice->loadMissing(['lines', 'company', 'contact', 'quote', 'original']);
        $watermark = $invoice->isDraft() ? trans('documents.draft', [], $invoice->locale) : null;
        return $this->render('pdf.invoice', ['invoice' => $invoice], $invoice->locale, $invoice->reference(), $watermark);
    }

    /** @param array<string,mixed> $data */
    public function render(string $view, array $data, string $locale, string $title, ?string $watermark = null): string
    {
        $previous = app()->getLocale();
        app()->setLocale($locale);
        try {
            $html = view($view, $data + ['company' => $this->companyBlock(), 'rtl' => $locale === 'ar', 'locale' => $locale])->render();
        } finally {
            app()->setLocale($previous);
        }
        $tmp = storage_path('framework/mpdf');
        if (!is_dir($tmp)) {
            mkdir($tmp, 0775, true);
        }
        $mpdf = new Mpdf([
            'mode' => 'utf-8', 'format' => 'A4', 'tempDir' => $tmp,
            'margin_left' => 15, 'margin_right' => 15, 'margin_top' => 15, 'margin_bottom' => 22,
            'default_font' => 'dejavusans', 'autoScriptToLang' => true, 'autoLangToFont' => true,
        ]);
        $mpdf->SetTitle($title);
        $mpdf->SetAuthor((string) Setting::get('company.name', 'Persomy'));
        if ($locale === 'ar') {
            $mpdf->SetDirectionality('rtl');
        }
        if ($watermark !== null) {
            $mpdf->SetWatermarkText($watermark, 0.08);
            $mpdf->showWatermarkText = true;
        }
        $mpdf->WriteHTML($html);
        return $mpdf->Output('', 'S');
    }

    /** Identité de la société émettrice (paramètres du CRM et coordonnées du site). @return array<string,?string> */
    private function companyBlock(): array
    {
        $logo = Setting::get('company.logo');
        $logoPath = $logo && Storage::disk('local')->exists($logo) ? Storage::disk('local')->path($logo) : null;
        return [
            'name' => Setting::get('company.name'),
            'legal_form' => Setting::get('company.legal_form'),
            'tax_id' => Setting::get('company.tax_id'),
            'trade_register' => Setting::get('company.trade_register'),
            'address' => Setting::get('company.address'),
            'city' => trim(Setting::get('company.postal_code', '') . ' ' . Setting::get('company.city', '')),
            'phone' => Setting::get('company.phone'),
            'email' => Setting::get('company.email'),
            'website' => Setting::get('company.website'),
            'bank' => Setting::get('bank.name'),
            'rib' => Setting::get('bank.rib'),
            'iban' => Setting::get('bank.iban'),
            'bic' => Setting::get('bank.bic'),
            'logo' => $logoPath,
            'footer' => Setting::get('documents.footer_' . app()->getLocale()),
        ];
    }
}
