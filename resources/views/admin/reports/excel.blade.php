<html>
<head><meta charset="utf-8"></head>
<body>
<table border="1">
    <tr><th colspan="{{ count($headings) }}">{{ $instansi['government_name'] }} — {{ $instansi['agency_name'] }}</th></tr>
    <tr><th colspan="{{ count($headings) }}">Rekapitulasi Presensi {{ $month->translatedFormat('F Y') }}@if ($division) — {{ $division->name }}@endif</th></tr>
    <tr>
        @foreach ($headings as $heading)
            <th>{{ $heading }}</th>
        @endforeach
    </tr>
    @foreach ($lines as $line)
        <tr>
            @foreach ($line as $cell)
                {{-- Text format keeps the 16-digit NIK intact and prevents formulas. --}}
                <td @if (is_string($cell)) style="mso-number-format:'\@'" @endif>{{ $cell }}</td>
            @endforeach
        </tr>
    @endforeach
</table>
</body>
</html>
