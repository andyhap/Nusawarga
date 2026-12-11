<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>{{ $documentName }} — {{ $letterNumber }}</title>
    <style>
        @page {
            size: A4 portrait;
            margin: 2cm 2.2cm;
        }

        body {
            font-family: 'DejaVu Sans', sans-serif;
            font-size: 11pt;
            line-height: 1.5;
            color: #111827;
            margin: 0;
            padding: 0;
        }

        .watermark {
            position: fixed;
            top: 42%;
            left: 5%;
            width: 90%;
            text-align: center;
            font-size: 38pt;
            font-weight: bold;
            color: rgba(220, 38, 38, 0.16);
            transform: rotate(-35deg);
            z-index: -1;
            letter-spacing: 2px;
        }

        .letterhead {
            text-align: center;
            border-bottom: 3px double #111827;
            padding-bottom: 10px;
            margin-bottom: 18px;
        }

        .letterhead .org-top {
            font-size: 11pt;
            font-weight: bold;
            text-transform: uppercase;
            margin: 0;
        }

        .letterhead .org-main {
            font-size: 13pt;
            font-weight: bold;
            text-transform: uppercase;
            margin: 2px 0;
        }

        .letterhead .org-address {
            font-size: 9.5pt;
            margin: 2px 0 0;
        }

        .title-block {
            text-align: center;
            margin-bottom: 18px;
        }

        .title-block .doc-title {
            font-size: 12pt;
            font-weight: bold;
            text-transform: uppercase;
            text-decoration: underline;
            margin: 0;
        }

        .title-block .doc-number {
            font-size: 10.5pt;
            margin: 4px 0 0;
        }

        .title-block .copy-badge {
            display: inline-block;
            margin-top: 4px;
            font-size: 9pt;
            font-weight: bold;
            letter-spacing: 1px;
            text-transform: uppercase;
        }

        .letter-body {
            text-align: justify;
        }

        .letter-body p {
            margin: 0 0 10px;
        }

        .letter-body table {
            width: 100%;
            border-collapse: collapse;
            margin: 8px 0 12px;
        }

        .letter-body td,
        .letter-body th {
            padding: 3px 6px;
            vertical-align: top;
        }

        .signature-block {
            margin-top: 36px;
            width: 45%;
            margin-left: 55%;
            text-align: center;
        }

        .signature-space {
            height: 70px;
        }

        .signature-name {
            font-weight: bold;
            text-decoration: underline;
        }

        .preview-footer {
            margin-top: 36px;
            padding: 10px 14px;
            border: 1px dashed #b91c1c;
            text-align: center;
            font-size: 10pt;
            font-weight: bold;
            color: #991b1b;
        }
    </style>
</head>
<body>
    @if ($isPreview)
        <div class="watermark">BUKAN DOKUMEN RESMI</div>
    @endif

    <div class="letterhead">
        <p class="org-top">
            {{ $letterhead['kabupaten_name'] }} &middot; {{ $letterhead['kecamatan_name'] }}
        </p>
        <p class="org-main">
            {{ $letterhead['rt_name'] }} / {{ $letterhead['rw_name'] }} {{ $letterhead['kelurahan_name'] }}
        </p>
        <p class="org-address">{{ $letterhead['letterhead_address'] }}</p>
    </div>

    <div class="title-block">
        <p class="doc-title">{{ $documentName }}</p>
        <p class="doc-number">Nomor: {{ $letterNumber }}</p>
        @if ($isSalinan)
            <div class="copy-badge">SALINAN</div>
        @endif
    </div>

    <div class="letter-body">
        {!! $renderedBodyHtml !!}
    </div>

    @if ($isPreview)
        <div class="preview-footer">
            Pratinjau &mdash; bukan dokumen resmi
        </div>
    @else
        <div class="signature-block">
            <div>{{ $letterhead['kelurahan_name'] }}, {{ $tanggalSurat }}</div>
            <div>Ketua {{ $letterhead['rt_name'] }}</div>
            <div class="signature-space"></div>
            <div class="signature-name">{{ $namaKetua }}</div>
        </div>
    @endif
</body>
</html>
