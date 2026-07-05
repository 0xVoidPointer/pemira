<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Rekapitulasi — {{ $period->name }}</title>
    <style>
        body { font-family: 'DejaVu Sans', sans-serif; font-size: 11px; color: #1f2937; }
        .header { text-align: center; margin-bottom: 20px; padding-bottom: 12px; border-bottom: 3px double #374151; }
        .header h1 { font-size: 18px; font-weight: bold; margin: 0; text-transform: uppercase; }
        .header p { font-size: 11px; color: #6b7280; margin: 4px 0 0 0; }
        .info { margin-bottom: 16px; font-size: 11px; }
        .info table { width: 100%; }
        .info td { padding: 2px 6px; }
        .info .label { font-weight: bold; width: 120px; }
        table.data { width: 100%; border-collapse: collapse; margin-bottom: 20px; }
        table.data th { background: #4f46e5; color: white; padding: 6px 8px; text-align: left; font-size: 10px; text-transform: uppercase; }
        table.data td { padding: 5px 8px; border-bottom: 1px solid #e5e7eb; }
        table.data tr:nth-child(even) td { background: #f9fafb; }
        .cat-title { font-size: 13px; font-weight: bold; margin: 16px 0 4px 0; padding-bottom: 4px; border-bottom: 2px solid #4f46e5; }
        .cat-sub { font-size: 10px; color: #6b7280; margin-bottom: 8px; }
        .text-right { text-align: right; }
        .text-center { text-align: center; }
        .winner { font-weight: bold; }
        .winner td { background: #ecfdf5 !important; }
        .footer { text-align: center; font-size: 9px; color: #9ca3af; margin-top: 30px; border-top: 1px solid #d1d5db; padding-top: 8px; }
        .page-break { page-break-before: always; }
    </style>
</head>
<body>
    <div class="header">
        <h1>Rekapitulasi Hasil Pemilihan</h1>
        <p>{{ $period->name }}</p>
    </div>

    <div class="info">
        <table>
            <tr><td class="label">Periode</td><td>: {{ $period->name }}</td></tr>
            <tr><td class="label">Tahun</td><td>: {{ $period->year }}</td></tr>
            <tr><td class="label">Fakultas</td><td>: {{ $faculties->isNotEmpty() ? $faculties->implode(', ') : '-' }}</td></tr>
        </table>
    </div>

    @foreach($categories as $cat)
        <div class="cat-title">{{ $cat['type_label'] }}: {{ $cat['title'] }}</div>
        @if($cat['faculty'])
            <div class="cat-sub">Fakultas: {{ $cat['faculty'] }}</div>
        @endif

        <table class="data">
            <thead>
                <tr>
                    <th style="width:40px;">No.</th>
                    <th>Nama Paslon</th>
                    <th style="width:80px;" class="text-right">Suara</th>
                    <th style="width:80px;" class="text-right">Persentase</th>
                </tr>
            </thead>
            <tbody>
                @php $maxVotes = collect($cat['candidates'])->max('votes'); @endphp
                @foreach($cat['candidates'] as $c)
                    <tr @class(['winner' => $c['votes'] > 0 && $c['votes'] === $maxVotes])>
                        <td class="text-center">{{ $c['number'] }}</td>
                        <td>{{ $c['label'] }}</td>
                        <td class="text-right">{{ number_format($c['votes'], 0, ',', '.') }}</td>
                        <td class="text-right">{{ number_format($c['percent'], 2) }}%</td>
                    </tr>
                @endforeach
                <tr style="font-weight:bold; border-top:2px solid #4f46e5;">
                    <td colspan="2">Total Suara</td>
                    <td class="text-right">{{ number_format($cat['total_votes'], 0, ',', '.') }}</td>
                    <td></td>
                </tr>
            </tbody>
        </table>
    @endforeach

    <div class="footer">
        Diprint oleh Panitia Pemilihan Umum Raya UDINUS — Data realtime pada {{ Carbon\Carbon::now()->translatedFormat('d F Y H:i') }} WIB
    </div>
</body>
</html>
