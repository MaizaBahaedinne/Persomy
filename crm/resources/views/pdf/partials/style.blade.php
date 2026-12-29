<style>
    body { font-family: dejavusans; font-size: 9.5pt; color: #0f172a; }
    .muted { color: #5b6477; }
    h1 { font-size: 20pt; margin: 0; color: #1d4ed8; }
    table { width: 100%; border-collapse: collapse; }
    .head td { vertical-align: top; }
    .box { border: 0.6pt solid #cfd6e4; padding: 8pt; }
    .lines th { background: #eef2f8; font-size: 8.5pt; padding: 5pt; text-align: {{ $rtl ? 'right' : 'left' }}; border-bottom: 0.6pt solid #cfd6e4; }
    .lines td { padding: 5pt; border-bottom: 0.4pt solid #e3e8f0; vertical-align: top; }
    .lines .num { text-align: {{ $rtl ? 'left' : 'right' }}; white-space: nowrap; }
    .lines .section td { background: #f6f8fc; font-weight: bold; }
    .totals td { padding: 3pt 5pt; }
    .totals .num { text-align: {{ $rtl ? 'left' : 'right' }}; }
    .grand td { font-weight: bold; font-size: 11pt; border-top: 0.8pt solid #0f172a; }
    .small { font-size: 8pt; }
</style>
