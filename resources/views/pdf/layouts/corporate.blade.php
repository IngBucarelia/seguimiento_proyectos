@php
    $corporatePdf = config('corporate_pdf', []);
    $margins = $corporatePdf['margins'] ?? [];
    $marginTop = $margins['top'] ?? 4.7;
    $marginRight = $margins['right'] ?? 1.8;
    $marginBottom = $margins['bottom'] ?? 4.8;
    $marginLeft = $margins['left'] ?? 1.8;
    $pageSize = $corporatePdf['page_size'] ?? 'letter';
    $orientation = $corporatePdf['orientation'] ?? 'portrait';
    $pdfTitle = trim($__env->yieldContent('pdfTitle', 'Documento corporativo'));
@endphp
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $pdfTitle !== '' ? $pdfTitle : 'Documento corporativo' }}</title>
    <style>
        @page {
            size: {{ $pageSize }} {{ $orientation }};
            margin: {{ $marginTop }}cm {{ $marginRight }}cm {{ $marginBottom }}cm {{ $marginLeft }}cm;
        }

        * {
            box-sizing: border-box;
        }

        /* No aplicar margin/padding a html: DomPDF usa el frame raíz para los márgenes de @page. */
        html {
            background: transparent;
        }

        body {
            margin: 0;
            padding: 0;
            background: transparent;
            font-family: "DejaVu Sans", Helvetica, Arial, sans-serif;
            font-size: 9.5pt;
            line-height: 1.5;
            color: #1f2937;
        }

        /* Recuadro centrado de título, estilo ficha corporativa */
        .doc-title-box {
            border: 1px solid #4f6f2d;
            background-color: #eef5e5;
            padding: 9pt 14pt 10pt;
            margin: 0 0 10pt;
            text-align: center;
            page-break-inside: avoid;
        }

        .doc-kicker {
            font-size: 7pt;
            font-weight: bold;
            line-height: 1.3;
            letter-spacing: 1.1pt;
            text-transform: uppercase;
            color: #3f6212;
            margin: 0 0 2pt;
            text-align: center;
        }

        h1 {
            font-size: 13pt;
            font-weight: bold;
            color: #365314;
            line-height: 1.2;
            margin: 0 0 3pt;
            text-align: center;
        }

        .doc-subtitle {
            font-size: 9pt;
            font-weight: bold;
            line-height: 1.3;
            color: #1f2937;
            margin: 0;
            text-align: center;
        }

        .doc-note {
            font-size: 7.8pt;
            font-style: italic;
            line-height: 1.3;
            color: #4b5563;
            margin: 2pt 0 0;
            text-align: center;
        }

        h2 {
            font-size: 11.5pt;
            font-weight: bold;
            color: #3f6212;
            border-bottom: 1.2pt solid #6b8e3a;
            padding-bottom: 3pt;
            margin: 15pt 0 7pt;
            page-break-after: avoid;
        }

        h3 {
            font-size: 9.8pt;
            font-weight: bold;
            color: #4d6b2f;
            margin: 9pt 0 4pt;
            page-break-after: avoid;
        }

        p {
            margin: 0 0 7pt;
            color: #1f2937;
            text-align: justify;
        }

        ul,
        ol {
            margin: 0 0 7pt;
            padding-left: 16pt;
            color: #1f2937;
        }

        li {
            margin-bottom: 2.5pt;
            text-align: justify;
        }

        .section {
            margin-top: 8pt;
        }

        .page-break {
            page-break-before: always;
        }

        /* Tablas compatibles con DomPDF */
        table {
            width: 100%;
            border-collapse: collapse;
            margin: 0 0 10pt;
        }

        thead {
            display: table-header-group;
        }

        tfoot {
            display: table-footer-group;
        }

        tr {
            page-break-inside: avoid;
        }

        th,
        td {
            border: 1px solid #c3d4a8;
            padding: 4.5pt 6pt;
            vertical-align: top;
            text-align: left;
            font-size: 8.5pt;
            line-height: 1.4;
        }

        th {
            background-color: #eef5e4;
            color: #1f2937;
            font-weight: bold;
        }

        td {
            color: #1f2937;
        }

        /* Encabezado verde de tablas de datos */
        .data-table thead th {
            background-color: #5c7d31;
            color: #ffffff;
            border-color: #5c7d31;
            font-size: 8pt;
            letter-spacing: 0.25pt;
            text-transform: uppercase;
        }

        .data-table tbody tr:nth-child(even) td {
            background-color: #f6faf0;
        }

        .data-table tfoot td {
            background-color: #eef5e4;
            border-color: #c3d4a8;
            font-weight: bold;
        }

        /* Tabla de metadatos tipo ficha */
        .meta-table {
            page-break-inside: avoid;
        }

        .meta-table th,
        .meta-table td {
            padding: 3.5pt 5.5pt;
            font-size: 8.1pt;
            line-height: 1.32;
        }

        .meta-table thead th {
            background-color: #5c7d31;
            color: #ffffff;
            border-color: #5c7d31;
            font-size: 8pt;
            letter-spacing: 0.25pt;
            text-transform: uppercase;
        }

        .meta-table thead th:first-child {
            width: 30%;
        }

        .meta-table tbody th {
            width: 30%;
            background-color: #eef5e4;
            color: #1f2937;
            font-weight: bold;
        }

        .meta-table tbody tr:nth-child(odd) td {
            background-color: #f7faf2;
        }

        .mono {
            font-family: "DejaVu Sans Mono", "Courier New", monospace;
            font-size: 8pt;
        }

        .muted {
            color: #64748b;
            font-size: 8.5pt;
        }

        .text-right {
            text-align: right;
        }

        .text-center {
            text-align: center;
        }

        .nowrap {
            white-space: nowrap;
        }

        .empty {
            color: #64748b;
            font-style: italic;
            border: 1px dashed #c3d4a8;
            padding: 6pt 8pt;
            background-color: #f8fafc;
            margin: 0 0 8pt;
        }

        .text-box {
            border: 1px solid #c3d4a8;
            background-color: #f7faf2;
            padding: 6pt 8pt;
            margin: 0 0 8pt;
            font-size: 9pt;
            line-height: 1.5;
            text-align: justify;
        }

        .text-box.muted {
            color: #64748b;
            font-style: italic;
        }

        /* Badges */
        .badge {
            display: inline-block;
            padding: 1pt 6pt;
            border-radius: 8pt;
            font-size: 7.5pt;
            font-weight: bold;
            border: 1px solid #c3d4a8;
            background-color: #f8fafc;
            color: #334155;
        }

        .badge-high,
        .badge-danger {
            background-color: #fee2e2;
            color: #b91c1c;
            border-color: #fecaca;
        }

        .badge-medium,
        .badge-warning {
            background-color: #fef3c7;
            color: #b45309;
            border-color: #fde68a;
        }

        .badge-low,
        .badge-neutral {
            background-color: #f1f5f9;
            color: #475569;
            border-color: #cbd5e1;
        }

        .badge-success {
            background-color: #d1fae5;
            color: #065f46;
            border-color: #a7f3d0;
        }

        .badge-primary {
            background-color: #dbeafe;
            color: #1d4ed8;
            border-color: #bfdbfe;
        }

        /* Bloques de firmas */
        .signature-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 28pt;
            page-break-inside: avoid;
        }

        .signature-table td {
            border: 0;
            padding: 0 14pt 0 0;
            vertical-align: top;
            width: 50%;
        }

        .signature-table td.signature-cell-right {
            padding-right: 0;
            padding-left: 14pt;
        }

        .signature-line {
            border-top: 1px solid #64748b;
            margin-top: 36pt;
            padding-top: 3pt;
        }

        .signature-role {
            font-size: 7.5pt;
            font-weight: bold;
            color: #64748b;
            text-transform: uppercase;
            letter-spacing: 0.5pt;
        }

        .signature-name {
            font-size: 9pt;
            font-weight: bold;
            color: #0f172a;
            margin-top: 1pt;
        }

        .signature-meta {
            font-size: 8pt;
            color: #64748b;
            margin-top: 1pt;
        }

        .signature-table.signature-table-single {
            width: 320pt;
            margin: 24pt auto 0;
        }

        .signature-table.signature-table-single td {
            width: 100%;
            padding: 0;
            text-align: center;
        }

        .signature-table-single .signature-image {
            display: block;
            max-width: 210pt;
            max-height: 56pt;
            margin: 0 auto 2pt;
        }

        .signature-table-single .signature-line {
            margin-top: 0;
        }

        .signature-table-single .signature-line-without-image {
            margin-top: 52pt;
        }
    </style>
</head>
<body>
    @yield('content')
</body>
</html>
