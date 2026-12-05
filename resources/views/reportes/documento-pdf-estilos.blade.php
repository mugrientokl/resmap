<style>
    @page { margin: 26px 28px 28px; }
    * { box-sizing: border-box; }
    body { color: #332b29; font-family: DejaVu Sans, sans-serif; font-size: 10px; line-height: 1.35; }
    table { border-collapse: collapse; width: 100%; }
    td { vertical-align: top; }
    .issuer-layout, .information-layout, .information-table, .items, .summary-layout, .bottom-layout { table-layout: fixed; }
    .issuer-layout > tbody > tr > td { padding: 0; }
    .issuer-identity { padding-right: 20px !important; }
    .issuer-brand { margin-bottom: 8px; }
    .issuer-brand .logo-cell { width: 120px; padding-right: 10px; }
    .issuer-logo { display: block; width: 110px; height: auto; }
    .issuer-name { color: #721d18; font-size: 16px; font-weight: bold; line-height: 1.1; text-transform: uppercase; }
    .issuer-tagline { color: #8f5a55; font-size: 8px; text-transform: uppercase; }
    .issuer-data { color: #493733; font-size: 9px; }
    .issuer-data td { padding: 1px 3px 1px 0; }
    .issuer-data .issuer-label { color: #721d18; font-weight: bold; width: 78px; }
    .document-box { border: 3px solid #b52f25; color: #9f2f25; padding: 12px 8px 8px; text-align: center; }
    .document-rut { font-size: 10px; font-weight: bold; }
    .document-type { font-size: 14px; font-weight: bold; line-height: 1.2; margin: 8px 0 4px; text-transform: uppercase; }
    .document-number { font-size: 15px; font-weight: bold; margin-bottom: 7px; }
    .document-office { border-top: 1px solid #e4b8b2; padding-top: 5px; font-size: 8px; font-weight: bold; }
    .document-title { background: #f8e3e0; border: 1px solid #e1b7b1; margin-top: 14px; padding: 10px 8px; text-align: center; }
    .document-title strong { color: #721d18; display: block; font-size: 21px; line-height: 1.1; text-transform: uppercase; }
    .document-title span { color: #493733; display: block; font-size: 9px; font-weight: bold; margin-top: 3px; }
    .information-layout { margin-top: 14px; }
    .information-layout > tbody > tr > td { width: 50%; padding: 0; }
    .information-layout > tbody > tr > td:first-child { padding-right: 8px; }
    .information-layout > tbody > tr > td:last-child { padding-left: 8px; }
    .information-panel { border: 1px solid #e1b7b1; min-height: 118px; padding: 0 9px 8px; }
    .panel-heading { background: #f8e3e0; color: #721d18; font-size: 9px; font-weight: bold; margin: 0 -9px 7px; padding: 5px 9px; text-transform: uppercase; }
    .information-table { font-size: 9px; }
    .information-table td { overflow-wrap: break-word; padding: 2px 3px 2px 0; }
    .information-table td:first-child { color: #493733; font-weight: bold; width: 96px; }
    .items-title { color: #721d18; font-size: 10px; font-weight: bold; margin: 16px 0 6px; text-transform: uppercase; }
    .items th { background: #8f241d; color: #fff; font-size: 9px; padding: 7px 6px; text-align: left; }
    .items td { border: 1px solid #ead8d5; padding: 7px 6px; }
    .items .number { width: 6%; text-align: center; }
    .items .description { width: 48%; }
    .items .quantity { width: 10%; text-align: center; }
    .items .unit-price, .items .subtotal { width: 18%; text-align: right; }
    .item-name { color: #241817; font-weight: bold; }
    .item-meta { color: #78716c; font-size: 8px; margin-top: 2px; }
    .summary-layout { margin-top: 11px; }
    .summary-layout > tbody > tr > td, .bottom-layout > tbody > tr > td { width: 50%; }
    .summary-layout > tbody > tr > td:first-child, .bottom-layout > tbody > tr > td:first-child { padding-right: 8px; }
    .summary-layout > tbody > tr > td:last-child, .bottom-layout > tbody > tr > td:last-child { padding-left: 8px; }
    .observations { border: 1px solid #e1b7b1; min-height: 92px; padding: 8px 9px; }
    .box-heading { color: #721d18; font-size: 9px; font-weight: bold; margin-bottom: 7px; text-transform: uppercase; }
    .observation-text { white-space: pre-line; }
    .totals { border: 1px solid #e1b7b1; }
    .totals td { border-bottom: 1px solid #ead8d5; padding: 6px 8px; }
    .totals td:first-child { font-weight: bold; width: 55%; }
    .totals td:last-child { text-align: right; }
    .totals .grand-total td { background: #8f241d; border-color: #8f241d; color: #fff; font-size: 14px; font-weight: bold; }
    .totals-note { color: #78716c; font-size: 7px; margin-top: 3px; text-align: right; }
    .bottom-layout { margin-top: 16px; }
    .timbre-space { height: 106px; }
    .additional-information { border: 1px solid #e1b7b1; min-height: 106px; padding: 8px 9px; }
    .additional-information p { margin: 0 0 5px; }
    .footer-note { border-top: 2px solid #b52f25; color: #78716c; font-size: 8px; margin-top: 8px; padding-top: 6px; text-align: center; text-transform: uppercase; }
    .action-print { margin-bottom: 12px; }
    @if($imprimir ?? false)
    @media print { .action-print { display: none; } }
    @endif
</style>
