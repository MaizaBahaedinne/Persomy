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

    /** Bon de commande fournisseur ; un brouillon ou une commande non validée porte un filigrane. */
    public function purchaseOrder(\App\Models\PurchaseOrder $order): string
    {
        $order->loadMissing(['lines', 'supplier', 'project']);
        $watermark = in_array($order->status, ['draft', 'pending'], true) ? trans('documents.draft', [], $order->locale) : null;
        return $this->render('pdf.purchase-order', ['order' => $order], $order->locale, $order->reference(), $watermark);
    }

    /** Facture, acompte ou avoir. Un brouillon porte un filigrane ; une pièce émise est servie depuis son archive. */
    public function invoice(\App\Models\Invoice $invoice): string
    {
        $invoice->loadMissing(['lines', 'company', 'contact', 'quote', 'original']);
        $watermark = $invoice->isDraft() ? trans('documents.draft', [], $invoice->locale) : null;
        return $this->render('pdf.invoice', ['invoice' => $invoice], $invoice->locale, $invoice->reference(), $watermark);
    }

    /** Lettre de relance d'une facture en retard, dans la langue de la facture. */
    public function reminder(\App\Models\Reminder $reminder): string
    {
        $invoice = $reminder->invoice->loadMissing(['company', 'contact']);
        return $this->render('pdf.reminder', ['reminder' => $reminder, 'invoice' => $invoice], $invoice->locale, (string) $invoice->number);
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
            'margin_left' => 14, 'margin_right' => 14, 'margin_top' => 12, 'margin_bottom' => 24, 'margin_footer' => 8,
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
        // Logo déposé dans les paramètres du CRM, sinon logo du site vitrine.
        $logoPath = $logo && Storage::disk('local')->exists($logo) ? Storage::disk('local')->path($logo) : $this->sitePng('logo.webp');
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
            // Logo blanc du site pour le bandeau violet ; un logo déposé dans les paramètres est posé sur une pastille claire.
            'logo_light' => $logo && Storage::disk('local')->exists($logo) ? null : $this->sitePng('logo-light.webp'),
        ];
    }

    /** Image du site en PNG (mPDF rend la transparence WebP en noir), mise en cache tant que le fichier du site ne change pas. */
    private function sitePng(string $file): ?string
    {
        $src = \App\Http\Controllers\BrandAssetController::path($file);
        if ($src === null || !function_exists('imagecreatefromwebp')) {
            return null;
        }
        $png = storage_path('framework/mpdf/site-' . pathinfo($file, PATHINFO_FILENAME) . '.png');
        if (!is_file($png) || filemtime($png) < filemtime($src)) {
            if (!is_dir(dirname($png))) {
                mkdir(dirname($png), 0775, true);
            }
            $img = @imagecreatefromwebp($src);
            if ($img === false) {
                return null;
            }
            imagealphablending($img, false);
            imagesavealpha($img, true);
            imagepng($img, $png);
            imagedestroy($img);
        }
        return $png;
    }
}
