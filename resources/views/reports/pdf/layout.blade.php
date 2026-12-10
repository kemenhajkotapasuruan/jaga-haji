<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>{{ $title ?? 'Laporan JAGA HAJI' }}</title>
    <style>
        @page { margin: 14mm 12mm; }
        body { font-family: DejaVu Sans, sans-serif; font-size: 9px; color: #1a1410; margin: 0; }
        .header { border-bottom: 2px solid #b8941e; padding-bottom: 8px; margin-bottom: 12px; }
        .header-instansi { font-size: 11px; font-weight: bold; color: #9e7c16; text-transform: uppercase; }
        .header-title { font-size: 14px; font-weight: bold; color: #1a1410; margin-top: 3px; }
        .header-meta { font-size: 8.5px; color: #57534e; margin-top: 4px; }
        table { width: 100%; border-collapse: collapse; margin-top: 8px; }
        th, td { border: 1px solid #d6ccb8; padding: 4px 5px; vertical-align: top; }
        th { background-color: #b8925a; color: #ffffff; font-weight: bold; text-align: center; font-size: 8.5px; }
        th.danger { background-color: #be123c; }
        tr:nth-child(even) td { background-color: #faf7ee; }
        tr.total-row td { background-color: #fff8e7 !important; font-weight: bold; border-top: 2px solid #b8941e; }
        .text-center { text-align: center; }
        .text-right { text-align: right; }
        .badge { display: inline-block; padding: 1px 5px; border-radius: 3px; font-size: 7.5px; font-weight: bold; }
        .badge-critical { background: #ffe4e6; color: #be123c; }
        .badge-high { background: #ffedd5; color: #c2410c; }
        .badge-medium { background: #fef9c3; color: #a16207; }
        .badge-success { background: #dcfce7; color: #15803d; }
        .footer { margin-top: 16px; font-size: 8.5px; color: #4b5563; }
        .signature { float: right; width: 220px; text-align: center; margin-top: 10px; }
    </style>
</head>
<body>
    <div class="header">
        <div class="header-instansi">Kantor Kementerian Haji dan Umrah Kota Pasuruan — JAGA HAJI</div>
        <div class="header-title">{{ $title }}</div>
        <div class="header-meta">
            Musim Haji: <strong>{{ $season?->name ?? 'Semua Musim' }}</strong> |
            Dicetak oleh: <strong>{{ $printedBy }}</strong> |
            Waktu Cetak: <strong>{{ $printedAt }}</strong>
        </div>
    </div>

    @yield('content')

    <div class="footer">
        <div class="signature">
            Pasuruan, {{ now()->translatedFormat('d F Y') }}<br>
            Petugas / Operator JAGA HAJI<br><br><br><br>
            <strong>{{ $printedBy }}</strong>
        </div>
        <div style="clear: both;"></div>
    </div>
</body>
</html>
