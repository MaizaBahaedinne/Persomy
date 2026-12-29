<htmlpagefooter name="footer">
    <div class="small muted" style="text-align:center; border-top: 0.4pt solid #cfd6e4; padding-top: 4pt;">
        {{ collect([$company['name'], $company['legal_form'], $company['tax_id'] ? __('documents.tax_id') . ' ' . $company['tax_id'] : null, $company['trade_register'] ? __('documents.trade_register') . ' ' . $company['trade_register'] : null])->filter()->join(' · ') }}
        @if ($company['footer'])<br>{{ $company['footer'] }}@endif
        <br>{PAGENO} / {nbpg}
    </div>
</htmlpagefooter>
<sethtmlpagefooter name="footer" value="on" />
