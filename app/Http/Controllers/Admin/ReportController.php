<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ReportRequest;
use App\Models\Division;
use App\Services\MonthlyRecap;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

class ReportController extends Controller
{
    private const HEADINGS = [
        'No', 'Nama', 'NIK', 'Jabatan', 'Bidang', 'Hari Kerja Efektif', 'Hadir', 'Terlambat (kali)',
        'Terlambat (menit)', 'Dinas Luar', 'Izin', 'Sakit', 'Cuti', 'Alpha', 'Kehadiran (%)',
    ];

    public function index(ReportRequest $request, MonthlyRecap $recap): View
    {
        return view('admin.reports.index', $this->data($request, $recap) + [
            'divisions' => Division::query()->orderBy('name')->get(),
        ]);
    }

    public function print(ReportRequest $request, MonthlyRecap $recap): View
    {
        return view('admin.reports.print', $this->data($request, $recap));
    }

    public function export(ReportRequest $request, MonthlyRecap $recap): Response
    {
        $data = $this->data($request, $recap);
        $filename = 'rekap-presensi-'.$data['month']->format('Y-m');

        if ($request->validated('format') === 'xls') {
            return response()->view('admin.reports.excel', $data + ['headings' => self::HEADINGS, 'lines' => $this->lines($data['rows'])], 200, [
                'Content-Type' => 'application/vnd.ms-excel; charset=UTF-8',
                'Content-Disposition' => "attachment; filename=\"{$filename}.xls\"",
            ]);
        }

        return response()->streamDownload(function () use ($data): void {
            $handle = fopen('php://output', 'w');
            fwrite($handle, "\xEF\xBB\xBF");
            fputcsv($handle, self::HEADINGS, escape: '');

            foreach ($this->lines($data['rows']) as $line) {
                // Stop spreadsheet apps from running text cells as formulas.
                fputcsv($handle, array_map(
                    fn (mixed $cell) => is_string($cell) && preg_match('/^[=+\-@\t\r]/', $cell) ? "'".$cell : $cell,
                    $line,
                ), escape: '');
            }

            fclose($handle);
        }, "{$filename}.csv", ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /**
     * @return array{month: Carbon, division: Division|null, rows: Collection<int, array<string, mixed>>}
     */
    private function data(ReportRequest $request, MonthlyRecap $recap): array
    {
        return [
            'month' => $request->month(),
            'division' => $request->divisionId() ? Division::query()->find($request->divisionId()) : null,
            'rows' => $recap->build($request->month(), $request->divisionId()),
        ];
    }

    /**
     * @param  Collection<int, array<string, mixed>>  $rows
     * @return list<list<string|int|float>>
     */
    private function lines(Collection $rows): array
    {
        return $rows->values()->map(fn (array $row, int $index) => [
            $index + 1,
            $row['employee']->name,
            $row['employee']->nik,
            $row['employee']->position,
            $row['employee']->division?->name ?? '-',
            $row['effective_days'],
            $row['hadir'],
            $row['terlambat'],
            $row['late_minutes'],
            $row['dinas_luar'],
            $row['izin'],
            $row['sakit'],
            $row['cuti'],
            $row['alpha'],
            $row['percentage'] ?? '-',
        ])->all();
    }
}
