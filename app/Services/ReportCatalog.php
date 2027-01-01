<?php

namespace App\Services;

use App\Exports\ArrayExport;
use App\Models\Employee;
use App\Models\EmployeeCertification;
use App\Models\HR\AttendanceRecord;
use App\Models\HR\LeaveRequest;
use Maatwebsite\Excel\Facades\Excel;

/** Katalog laporan yang bisa dijadwalkan. Tiap laporan: [judul kolom, baris]. */
class ReportCatalog
{
    public static function options(): array
    {
        return [
            'employees' => __('Daftar karyawan aktif'),
            'contracts' => __('Kontrak & probation berakhir ≤ 60 hari'),
            'leave'     => __('Cuti disetujui bulan berjalan'),
            'attendance' => __('Rekap absensi bulan lalu'),
            'certs'     => __('Sertifikasi kedaluwarsa / ≤ 60 hari'),
            'quality'   => __('Temuan kualitas data karyawan'),
        ];
    }

    /** @return array{0:array,1:array} */
    public function build(string $key, ?int $companyId = null): array
    {
        $emps = fn () => Employee::query()->with(['company:id,name', 'position:id,name', 'department:id,name'])->where('is_active', true)->when($companyId, fn ($q, $c) => $q->where('company_id', $c));

        return match ($key) {
            'employees' => [['NIP', 'Nama', 'PT', 'Jabatan', 'Departemen', 'Status', 'Mulai kerja', 'Kontrak berakhir'],
                $emps()->orderBy('name')->get()->map(fn ($e) => [$e->nip, $e->name, $e->company?->name, $e->position?->name, $e->department?->name, $e->employment_status, $e->start_date?->format('d/m/Y'), $e->contract_end_date?->format('d/m/Y')])->all()],
            'contracts' => [['Nama', 'PT', 'Jabatan', 'Status', 'Berakhir', 'Sisa hari'],
                $emps()->whereNotNull('contract_end_date')->whereDate('contract_end_date', '<=', today()->addDays(60))->whereIn('employment_status', ['probation', 'contract'])->orderBy('contract_end_date')->get()
                    ->map(fn ($e) => [$e->name, $e->company?->name, $e->position?->name, $e->employment_status, $e->contract_end_date->format('d/m/Y'), (int) today()->diffInDays($e->contract_end_date, false)])->all()],
            'leave' => [['Nama', 'PT', 'Jenis cuti', 'Mulai', 'Selesai', 'Hari'],
                LeaveRequest::with(['employee.company:id,name', 'leaveType:id,name'])->whereIn('status', ['approved', 'approved_hr'])
                    ->whereDate('start_date', '<=', today()->endOfMonth())->whereDate('end_date', '>=', today()->startOfMonth())
                    ->when($companyId, fn ($q, $c) => $q->whereHas('employee', fn ($e) => $e->where('company_id', $c)))->get()
                    ->map(fn ($l) => [$l->employee?->name, $l->employee?->company?->name, $l->leaveType?->name, $l->start_date->format('d/m/Y'), $l->end_date->format('d/m/Y'), $l->total_days ?? ''])->all()],
            'attendance' => $this->attendance($emps(), now()->subMonthNoOverflow()),
            'certs' => [['Nama', 'Sertifikasi', 'Kategori', 'Berlaku s/d', 'Sisa hari'],
                EmployeeCertification::with('employee:id,name,company_id')->attention()->whereHas('employee', fn ($e) => $e->where('is_active', true)->when($companyId, fn ($q, $c) => $q->where('company_id', $c)))->orderBy('expires_at')->get()
                    ->map(fn ($c) => [$c->employee?->name, $c->name, $c->categoryLabel(), $c->expires_at->format('d/m/Y'), $c->daysLeft()])->all()],
            'quality' => $this->quality($companyId),
            default => [['Info'], [['Laporan tidak dikenal']]],
        };
    }

    private function attendance($emps, $month): array
    {
        $people = $emps->orderBy('name')->get();
        $rec = AttendanceRecord::whereIn('employee_id', $people->pluck('id'))->whereYear('date', $month->year)->whereMonth('date', $month->month)
            ->selectRaw('employee_id, status, count(*) c')->groupBy('employee_id', 'status')->get()->groupBy('employee_id');
        $rows = $people->map(function ($e) use ($rec) {
            $g = ($rec[$e->id] ?? collect())->pluck('c', 'status');

            return [$e->name, $e->company?->name, (int) ($g['hadir'] ?? 0), (int) ($g['telat'] ?? 0), (int) ($g['alpha'] ?? 0), (int) ($g['izin'] ?? 0), (int) ($g['sakit'] ?? 0), (int) ($g['cuti'] ?? 0)];
        })->all();

        return [['Nama', 'PT', 'Hadir', 'Telat', 'Alpha', 'Izin', 'Sakit', 'Cuti'], $rows];
    }

    private function quality(?int $companyId): array
    {
        $res = (new DataQuality())->run($companyId);
        $rows = [];
        foreach ($res['checks'] as $c) {
            if ($c['count'] === 0) {
                continue;
            }
            foreach (Employee::with('company:id,name')->whereIn('id', $c['ids'])->orderBy('name')->get() as $e) {
                $rows[] = [$c['label'], $c['severity'], $e->name, $e->nip, $e->company?->name];
            }
        }

        return [['Temuan', 'Tingkat', 'Nama', 'NIP', 'PT'], $rows];
    }

    /** Isi file .xlsx sebagai string biner. */
    public function xlsx(string $key, ?int $companyId = null): string
    {
        [$h, $rows] = $this->build($key, $companyId);

        return Excel::raw(new ArrayExport($h, $rows), \Maatwebsite\Excel\Excel::XLSX);
    }
}
