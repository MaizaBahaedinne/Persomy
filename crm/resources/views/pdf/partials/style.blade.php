@php($s = $rtl ? 'right' : 'left')
@php($e = $rtl ? 'left' : 'right')
<style>
    /* Charte Persomy : violet #402371, accent #5A2FD0, dégradé #7B45FF → #2FC9F0, texte #2A2140, fonds #F6F4FB. */
    body { font-family: dejavusans; font-size: 9pt; color: #2a2140; line-height: 1.4; }
    table { width: 100%; border-collapse: collapse; }
    td, th { vertical-align: top; }
    .muted { color: #6b6182; }
    .small { font-size: 7.6pt; }
    .label { font-size: 6.8pt; color: #7a6a96; text-transform: uppercase; letter-spacing: 0.6pt; }

    .band { background-color: #402371; border-radius: 10pt; padding: 14pt 16pt; }
    .band td { color: #ffffff; vertical-align: middle; }
    .band .doc-title { font-size: 21pt; font-weight: bold; color: #ffffff; text-align: {{ $e }}; text-transform: uppercase; letter-spacing: 1pt; }
    .band .doc-ref { font-size: 10.5pt; color: #c9bbf5; text-align: {{ $e }}; font-weight: bold; }
    .logo-pill { background-color: #ffffff; border-radius: 6pt; padding: 5pt 8pt; }
    .gradient { height: 3pt; margin: 5pt 10pt 0 10pt; border-radius: 2pt; background: linear-gradient(to right, #7b45ff, #2fc9f0); }

    .meta { margin-top: 12pt; }
    .meta td { padding: 7pt 9pt; background-color: #f6f4fb; border-{{ $s }}: 2.4pt solid #ffffff; }
    .meta .value { font-size: 9.6pt; font-weight: bold; color: #0d0a18; }

    .parties { margin-top: 12pt; }
    .party { padding: 10pt 12pt; border: 0.7pt solid #e6e1ef; border-radius: 8pt; }
    .party-client { background-color: #f6f4fb; border-color: #d5cbe7; }
    .party .name { font-size: 11pt; font-weight: bold; color: #402371; }

    .subject { margin-top: 12pt; font-size: 10pt; color: #0d0a18; }
    .subject .label { margin-{{ $e }}: 4pt; }

    .lines { margin-top: 10pt; }
    .lines th { background-color: #402371; color: #ffffff; font-size: 7.2pt; font-weight: bold; text-transform: uppercase; letter-spacing: 0.4pt; padding: 7pt 6pt; text-align: {{ $s }}; }
    .lines td { padding: 7pt 6pt; border-bottom: 0.5pt solid #e6e1ef; }
    .lines tr.alt td { background-color: #faf8fd; }
    .lines .num { text-align: {{ $e }}; white-space: nowrap; }
    .lines tr.section td { background-color: #ece5fd; color: #402371; font-weight: bold; font-size: 8.6pt; padding: 6pt; border-bottom: 0; }

    .totals { border: 0.7pt solid #e6e1ef; border-radius: 8pt; }
    .totals td { padding: 4.5pt 10pt; }
    .totals .num { text-align: {{ $e }}; white-space: nowrap; }
    .totals tr.strong td { font-weight: bold; color: #0d0a18; border-top: 0.5pt solid #e6e1ef; }
    .grand { margin-top: 6pt; background-color: #402371; border-radius: 8pt; }
    .grand td { padding: 9pt 10pt; color: #ffffff; font-size: 12pt; font-weight: bold; vertical-align: middle; }
    .grand .num { text-align: {{ $e }}; }
    .grand .sub { font-size: 7pt; color: #c9bbf5; font-weight: normal; text-transform: uppercase; letter-spacing: 0.6pt; }

    .card { padding: 9pt 11pt; border-radius: 8pt; background-color: #f6f4fb; margin-top: 8pt; }
    .card-title { font-size: 7pt; color: #5a2fd0; text-transform: uppercase; letter-spacing: 0.6pt; font-weight: bold; margin-bottom: 3pt; }
    .notes { margin-top: 12pt; padding: 9pt 11pt; border-{{ $s }}: 2.4pt solid #5a2fd0; background-color: #faf8fd; }
    .sign { margin-top: 14pt; padding: 10pt 12pt; border: 0.9pt dashed #9d6bff; border-radius: 8pt; height: 62pt; }
    .stamp-ok { color: #0a6b3d; font-weight: bold; }
    .footer-line { height: 1.6pt; background: linear-gradient(to right, #7b45ff, #2fc9f0); margin-bottom: 5pt; }
    .footer { font-size: 7pt; color: #6b6182; text-align: center; }
    .footer strong { color: #402371; }
</style>
