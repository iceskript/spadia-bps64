<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>{{ $title }}</title>
    <style>
        @page { margin: 18mm 12mm; }
        body { color: #222; font-family: DejaVu Sans, sans-serif; font-size: 8px; }
        header { border-bottom: 2px solid #333; margin-bottom: 12px; padding-bottom: 8px; text-align: center; }
        header h1 { font-size: 16px; margin: 0 0 5px; }
        header h2 { font-size: 13px; margin: 0; }
        .filters { margin: 8px 0 12px; }
        .filters dt, .filters dd { display: inline; margin: 0; }
        .filters dt { font-weight: bold; }
        .filters dd { margin-right: 12px; }
        table { border-collapse: collapse; width: 100%; }
        thead { display: table-header-group; }
        th, td { border: 1px solid #555; padding: 4px; text-align: left; vertical-align: top; }
        th { background: #eee; }
        tr { page-break-inside: avoid; }
        tfoot { display: table-row-group; font-weight: bold; }
        tfoot td { background: #eee; }
        footer { border-top: 1px solid #777; margin-top: 12px; padding-top: 6px; text-align: right; }
    </style>
</head>
<body>
    <header>
        <h1>{{ $institutionName }}</h1>
        <h2>{{ $title }}</h2>
        <p>Realisasi terverifikasi: disetujui</p>
    </header>
    <dl class="filters">
        <dt>Filter aktif:</dt>
        @forelse ($activeFilters as $label => $value)
            <dd>{{ $label }}: {{ $value }}</dd>
        @empty
            <dd>Tidak ada</dd>
        @endforelse
    </dl>
    <table>
        <caption>{{ $title }}</caption>
        <thead>
            <tr>
                @foreach ($columns as $label)
                    <th>{{ $label }}</th>
                @endforeach
            </tr>
        </thead>
        <tbody>
            @forelse ($data as $row)
                <tr>
                    @foreach ($columns as $key => $label)
                        @php($value = data_get($row, $key))
                        <td>
                            @if (in_array($key, ['dari_tanggal', 'sampai_tanggal'], true) && $value)
                                {{ \Illuminate\Support\Carbon::parse($value)->format('d-m-Y') }}
                            @else
                                {{ $value ?? '—' }}
                            @endif
                        </td>
                    @endforeach
                </tr>
            @empty
                <tr><td colspan="{{ count($columns) }}">Tidak ada data.</td></tr>
            @endforelse
        </tbody>
        <tfoot>
            <tr>
            <td colspan="{{ count($columns) - 4 }}">Total</td>
            <td>{{ $totals['jml_spt'] }}</td>
            <td>{{ $totals['total_acuan'] }}</td>
            <td>{{ $totals['total_realisasi'] }}</td>
            <td>{{ $totals['selisih'] }}</td>
            </tr>
        </tfoot>
    </table>
    <footer>
        Dicetak pada {{ $printedAt->format('d-m-Y H:i') }}
    </footer>
</body>
</html>
