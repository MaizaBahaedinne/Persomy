<htmlpagefooter name="footer">
    <div class="footer-line"></div>
    <div class="footer">
        <strong>{{ $company['name'] ?? '' }}</strong>{{ collect(['', $company['legal_form'], $company['tax_id'] ? __('documents.tax_id') . ' ' . $company['tax_id'] : null, $company['trade_register'] ? __('documents.trade_register') . ' ' . $company['trade_register'] : null, $company['website'] ? preg_replace('#^https?://#', '', $company['website']) : null])->filter()->map(fn ($v) => ' · ' . $v)->join('') }}
        @if ($company['footer'])<br>{{ $company['footer'] }}@endif
        <br>{PAGENO} / {nbpg}
    </div>
</htmlpagefooter>
<sethtmlpagefooter name="footer" value="on" />
