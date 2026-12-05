<!DOCTYPE html>
<html lang="en"><head><meta charset="utf-8"><title>{{ $report['title'] }} - {{ setting('business_name', config('app.name')) }}</title>
<style>
    @page { margin: 26px 30px; }
    body { font-family: DejaVu Sans, sans-serif; font-size: 10px; color: #222; }
    h1 { font-size: 17px; margin: 0; color: #13735f; }
    .muted { color: #777; }
    table { width: 100%; border-collapse: collapse; margin-top: 10px; }
    th { background: #eef3f1; text-align: left; padding: 6px; font-size: 9px; text-transform: uppercase; }
    td { padding: 5px 6px; border-bottom: 1px solid #eee; }
    .r { text-align: right; }
    .total td { font-weight: bold; background: #fafafa; }
    .summary td { border: none; padding: 2px 6px; }
</style></head>
<body>
    <table style="margin-top:0"><tr>
        <td style="border:none; padding:0"><h1>{{ $report['title'] }}</h1>
            <div class="muted">{{ setting('business_name') }} · {{ empty($report['no_dates']) ? $from->format('d M Y').' – '.$to->format('d M Y') : 'As of '.now()->format('d M Y H:i') }}</div></td>
        <td class="r muted" style="border:none; padding:0">Printed {{ now()->format('d M Y H:i') }}</td>
    </tr></table>

    <table class="summary" style="width:auto">
        @foreach ($report['summary'] as $label => $value)<tr><td>{{ $label }}</td><td class="r"><b>{{ $value }}</b></td></tr>@endforeach
    </table>

    <table>
        <thead><tr>@foreach ($report['headings'] as $i => $h)<th class="{{ in_array($i, $report['money']) ? 'r' : '' }}">{{ $h }}</th>@endforeach</tr></thead>
        <tbody>
            @foreach ($report['rows'] as $row)
                <tr class="{{ in_array($row[0], ['TOTAL', 'NET PROFIT', 'Gross profit'], true) ? 'total' : '' }}">
                    @foreach ($row as $i => $cell)
                        <td class="{{ in_array($i, $report['money']) || is_int($cell) ? 'r' : '' }}">{{ in_array($i, $report['money']) && $cell !== '' ? number_format((float) $cell, 2) : $cell }}</td>
                    @endforeach
                </tr>
            @endforeach
        </tbody>
    </table>
</body></html>
