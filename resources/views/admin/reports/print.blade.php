<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Rekapitulasi Presensi {{ $month->translatedFormat('F Y') }}</title>
    @if ($instansi['agency_logo'])
        <link rel="icon" href="{{ asset('storage/'.$instansi['agency_logo']) }}">
    @endif
    <style>
        @page { size: A4 landscape; margin: 12mm; }
        * { box-sizing: border-box; }
        body { font-family: 'Times New Roman', Times, serif; font-size: 11pt; color: #000; margin: 0 auto; max-width: 273mm; padding: 8px; }
        .kop { display: flex; align-items: center; gap: 16px; border-bottom: 4px double #000; padding-bottom: 8px; }
        .kop img, .kop .spacer { width: 22mm; }
        .kop div.text { flex: 1; text-align: center; text-transform: uppercase; }
        .kop h1, .kop h2, .kop p { margin: 0; }
        .kop h1 { font-size: 16pt; }
        .kop h2 { font-size: 13pt; font-weight: normal; }
        .kop p { font-size: 10pt; text-transform: none; }
        .title { text-align: center; margin: 14px 0 10px; }
        .title h3 { margin: 0; font-size: 12pt; text-decoration: underline; }
        table.data { width: 100%; border-collapse: collapse; font-size: 9.5pt; }
        table.data th, table.data td { border: 1px solid #000; padding: 3px 4px; text-align: center; }
        table.data td.left { text-align: left; }
        table.data thead { display: table-header-group; }
        table.data tr { break-inside: avoid; }
        .signatures { display: flex; justify-content: space-between; margin-top: 24px; break-inside: avoid; text-align: center; }
        .signatures div { width: 40%; }
        .signatures .name { margin-top: 70px; font-weight: bold; text-decoration: underline; }
        .no-print { margin-bottom: 10px; }
        @media print { .no-print { display: none; } body { padding: 0; } }
    </style>
</head>
<body>
    <button class="no-print" onclick="window.print()">Cetak / Simpan PDF</button>

    <header class="kop">
        @if ($instansi['agency_logo'])
            <img src="{{ asset('storage/'.$instansi['agency_logo']) }}" alt="Logo">
        @else
            <span class="spacer"></span>
        @endif
        <div class="text">
            <h2>{{ $instansi['government_name'] }}</h2>
            <h1>{{ $instansi['agency_name'] }}</h1>
            <p>{{ $instansi['agency_address'] }}</p>
        </div>
        <span class="spacer"></span>
    </header>

    <div class="title">
        <h3>REKAPITULASI PRESENSI TENAGA HONORER / NON-ASN</h3>
        <div>Periode: {{ $month->translatedFormat('F Y') }}@if ($division) — {{ $division->name }}@endif</div>
    </div>

    <table class="data">
        <thead>
            <tr>
                <th rowspan="2">No</th><th rowspan="2">Nama / NIK</th><th rowspan="2">Jabatan</th><th rowspan="2">Hari Kerja</th>
                <th rowspan="2">Hadir</th><th colspan="2">Terlambat</th><th rowspan="2">Dinas Luar</th><th rowspan="2">Izin</th>
                <th rowspan="2">Sakit</th><th rowspan="2">Cuti</th><th rowspan="2">Alpha</th><th rowspan="2">%</th>
            </tr>
            <tr><th>Kali</th><th>Menit</th></tr>
        </thead>
        <tbody>
        @forelse ($rows as $row)
            <tr>
                <td>{{ $loop->iteration }}</td>
                <td class="left">{{ $row['employee']->name }}<br><small>{{ $row['employee']->nik }}</small></td>
                <td class="left">{{ $row['employee']->position }}</td>
                @foreach (['effective_days', 'hadir', 'terlambat', 'late_minutes', 'dinas_luar', 'izin', 'sakit', 'cuti', 'alpha'] as $column)
                    <td>{{ $row[$column] }}</td>
                @endforeach
                <td>{{ $row['percentage'] ?? '-' }}</td>
            </tr>
        @empty
            <tr><td colspan="13">Tidak ada data.</td></tr>
        @endforelse
        </tbody>
    </table>

    <div class="signatures">
        <div>
            <br>Mengetahui,<br>Kepala Dinas
            <div class="name">{{ $instansi['head_of_agency_name'] }}</div>
            NIP. {{ $instansi['head_of_agency_nip'] }}
        </div>
        <div>
            {{ now()->translatedFormat('j F Y') }}<br><br>Kasubbag Umum &amp; Kepegawaian
            <div class="name">{{ $instansi['hr_officer_name'] }}</div>
            NIP. {{ $instansi['hr_officer_nip'] }}
        </div>
    </div>
</body>
</html>
