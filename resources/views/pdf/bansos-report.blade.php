<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Laporan Kelayakan Bansos — {{ $programName }}</title>
    <style>
        @page {
            size: A4 landscape;
            margin: 1.5cm 1.6cm;
        }

        body {
            font-family: 'DejaVu Sans', sans-serif;
            font-size: 9pt;
            line-height: 1.4;
            color: #0f172a;
            margin: 0;
            padding: 0;
        }

        .letterhead {
            text-align: center;
            border-bottom: 2px solid #0f172a;
            padding-bottom: 8px;
            margin-bottom: 14px;
        }

        .letterhead .org-top {
            font-size: 9.5pt;
            font-weight: bold;
            text-transform: uppercase;
            margin: 0;
        }

        .letterhead .org-main {
            font-size: 11.5pt;
            font-weight: bold;
            text-transform: uppercase;
            margin: 2px 0;
        }

        .letterhead .org-address {
            font-size: 8.5pt;
            margin: 2px 0 0;
            color: #475569;
        }

        .report-title {
            text-align: center;
            margin-bottom: 12px;
        }

        .report-title h1 {
            font-size: 11pt;
            font-weight: bold;
            text-transform: uppercase;
            margin: 0 0 4px;
        }

        .meta-bar {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 10px;
            font-size: 8.5pt;
        }

        .meta-bar td {
            padding: 3px 6px;
            vertical-align: top;
        }

        .summary-line {
            margin: 0 0 10px;
            padding: 6px 8px;
            background-color: #f1f5f9;
            border: 1px solid #cbd5e1;
            font-size: 8.5pt;
        }

        table.data-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 8.5pt;
        }

        table.data-table th,
        table.data-table td {
            border: 1px solid #cbd5e1;
            padding: 5px 6px;
            vertical-align: top;
            text-align: left;
        }

        table.data-table th {
            background-color: #e2e8f0;
            font-weight: bold;
        }

        .muted {
            color: #475569;
            font-size: 8pt;
        }

        .empty-row {
            text-align: center;
            color: #64748b;
            padding: 14px;
        }

        .footer-note {
            margin-top: 12px;
            font-size: 8pt;
            color: #475569;
        }
    </style>
</head>
<body>
    <div class="letterhead">
        <p class="org-top">
            {{ $letterhead['kabupaten_name'] }} &middot; {{ $letterhead['kecamatan_name'] }}
        </p>
        <p class="org-main">
            {{ $letterhead['rt_name'] }} / {{ $letterhead['rw_name'] }} {{ $letterhead['kelurahan_name'] }}
        </p>
        <p class="org-address">{{ $letterhead['letterhead_address'] }}</p>
    </div>

    <div class="report-title">
        <h1>Laporan Kelayakan Bantuan Sosial (Bansos)</h1>
    </div>

    <table class="meta-bar">
        <tr>
            <td><strong>Program:</strong> {{ $programName }}</td>
            <td><strong>Filter Status:</strong> {{ $statusLabel }}</td>
            <td><strong>Dicetak:</strong> {{ $generatedAt }} oleh {{ $generatedBy }}</td>
        </tr>
    </table>

    <div class="summary-line">
        <strong>Ringkasan:</strong>
        Total {{ $summaryCounts['total'] }} KK &middot;
        Diusulkan: {{ $summaryCounts['diusulkan'] }} &middot;
        Layak: {{ $summaryCounts['layak'] }} &middot;
        Tidak Layak: {{ $summaryCounts['tidak_layak'] }} &middot;
        Penerima: {{ $summaryCounts['penerima'] }}
    </div>

    <table class="data-table">
        <thead>
            <tr>
                <th style="width: 30px;">No</th>
                @if ($showProgramColumn)
                    <th>Program</th>
                @endif
                <th>Kepala Keluarga &amp; No. KK</th>
                <th>Alamat</th>
                <th style="width: 85px;">Status</th>
                <th>Kriteria Terpenuhi</th>
                <th>Catatan</th>
                <th style="width: 110px;">Dicatat Oleh</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($rows as $index => $row)
                <tr>
                    <td>{{ $index + 1 }}</td>
                    @if ($showProgramColumn)
                        <td>{{ $row['program_name'] }}</td>
                    @endif
                    <td>
                        <strong>{{ $row['head_name'] }}</strong><br>
                        <span class="muted">{{ $row['kk_masked'] }}</span>
                    </td>
                    <td>{{ $row['address'] }}</td>
                    <td><strong>{{ $row['status_label'] }}</strong></td>
                    <td>
                        {{ $row['criteria_summary'] }}
                        @if (count($row['met_labels']) > 0)
                            <div class="muted">{{ implode('; ', $row['met_labels']) }}</div>
                        @endif
                    </td>
                    <td>{{ $row['note'] ?? '-' }}</td>
                    <td>
                        {{ $row['decider_name'] }}<br>
                        <span class="muted">{{ $row['decided_at'] }}</span>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="{{ $showProgramColumn ? 8 : 7 }}" class="empty-row">
                        Belum ada data kelayakan bansos untuk filter yang dipilih.
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <p class="footer-note">
        Dokumen internal pengurus RT (Sekretaris &amp; Ketua). Status kelayakan ditetapkan manual oleh pengurus tanpa perhitungan skor otomatis.
    </p>
</body>
</html>
