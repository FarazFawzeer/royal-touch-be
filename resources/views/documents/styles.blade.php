{{-- Shared A4 document look (wholesale invoice PDF, packing slip). Table-based so it works in dompdf too. --}}
<style>
    @page { margin: 36px 40px 48px; }
    * { box-sizing: border-box; }
    body { font-family: Helvetica, Arial, sans-serif; font-size: 11px; color: #2b2f2e; line-height: 1.45; margin: 0; }
    table { width: 100%; border-collapse: collapse; }
    td, th { vertical-align: top; }
    .r { text-align: right; } .c { text-align: center; }
    .muted { color: #6f7774; }
    .b { font-weight: bold; color: #1b1f1e; }

    /* Header */
    .doc-logo { height: 74px; }
    .doc-title { font-size: 28px; font-weight: normal; color: #1b1f1e; letter-spacing: .3px; line-height: 1; }
    .doc-no { font-size: 11.5px; font-weight: bold; color: #1b1f1e; margin-top: 6px; }
    .doc-due-label { font-size: 9.5px; color: #6f7774; margin-top: 12px; }
    .doc-due { font-size: 15px; font-weight: bold; color: #1b1f1e; margin-top: 1px; }
    .doc-stamp { display: inline-block; margin-top: 6px; padding: 2px 9px; border: 1.5px solid; border-radius: 3px; font-size: 9px; font-weight: bold; letter-spacing: .8px; text-transform: uppercase; }

    .biz-name { font-size: 12.5px; font-weight: bold; color: #1b1f1e; margin-bottom: 2px; }
    .meta td { padding: 2px 0; font-size: 11px; }
    .meta .k { color: #6f7774; text-align: right; padding-right: 14px; }
    .meta .v { text-align: right; color: #1b1f1e; width: 110px; }

    .billto-label { color: #6f7774; font-size: 10.5px; margin-bottom: 2px; }
    .billto-name { font-size: 12.5px; font-weight: bold; color: #1b1f1e; }

    /* Line items */
    .items { margin-top: 18px; }
    .items thead th { border: 0; background: #123f38; color: #ffffff; font-weight: normal; font-size: 10.5px; padding: 9px 10px; text-align: left; }
    .items thead th.r { text-align: right; }
    .items tbody td { padding: 10px; border-bottom: 1px solid #e4e7e5; }
    .items .item-name { font-weight: bold; color: #1b1f1e; font-size: 11.5px; }
    .items .item-sub { font-size: 9.5px; color: #6f7774; margin-top: 2px; }
    .items .item-sub b { color: #3a403e; }
    .items tr { page-break-inside: avoid; }
    .num { text-align: right; white-space: nowrap; }
    .dash { color: #c3c9c6; }

    /* Secondary table (payments, notes) */
    .section-title { font-size: 11.5px; font-weight: bold; color: #1b1f1e; margin: 18px 0 6px; }
    .sub thead th { background: #eef1ef; color: #1b1f1e; font-size: 10px; font-weight: bold; padding: 8px 10px; text-align: left; }
    .sub thead th.r { text-align: right; }
    .sub tbody td { padding: 8px 10px; border-bottom: 1px solid #e4e7e5; }

    /* Totals */
    .totals { width: 46%; margin-left: 54%; margin-top: 6px; }
    .totals td { padding: 7px 10px; font-size: 11.5px; }
    .totals .k { color: #4d5452; }
    .totals .strong td { font-weight: bold; color: #1b1f1e; }
    .totals .minus { color: #b4433f; }
    .totals .due td { background: #f2f5f3; font-weight: bold; color: #1b1f1e; font-size: 12.5px; padding: 10px; }

    /* Terms + signatures */
    .terms { margin-top: 22px; page-break-inside: avoid; }
    .terms ol { margin: 4px 0 0 16px; padding: 0; color: #4d5452; font-size: 10px; }
    .terms li { margin-bottom: 3px; }
    .signs { margin-top: 56px; page-break-inside: avoid; }
    .signs td { width: 50%; }
    .sign-line { border-top: 1px solid #9aa3a0; width: 190px; padding-top: 6px; }
    .signs .r .sign-line { margin-left: auto; }
    .thanks { margin-top: 26px; text-align: center; color: #8a928f; font-size: 9.5px; }
</style>
