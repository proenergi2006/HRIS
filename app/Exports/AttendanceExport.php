<?php

namespace App\Exports;

use App\Models\HR\AttendanceRecord;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class AttendanceExport implements FromCollection, WithHeadings, WithMapping, WithStyles, ShouldAutoSize
{
    private int $i = 0;

    public function __construct(private Collection $records) {}

    public function collection(): Collection { return $this->records; }

    public function headings(): array
    {
        return [
            '#', 'Tanggal', 'NIP', 'Finger ID', 'Nama', 'Cabang', 'Departemen', 'Shift',
            'Jam Masuk', 'Mesin Masuk', 'Jam Pulang', 'Mesin Pulang', 'Status',
            'Terlambat (mnt)', 'Pulang Cepat (mnt)', 'Lembur (mnt)', 'Sumber', 'Keterangan',
        ];
    }

    public function map($r): array
    {
        /** @var AttendanceRecord $r */
        $note = $r->incompleteLabel();
        return [
            ++$this->i,
            $r->date->format('d/m/Y'),
            $r->employee?->nip,
            $r->employee?->finger_id,
            $r->employee?->name,
            $r->employee?->branchLocation?->name,
            $r->employee?->department?->name,
            $r->shift?->name,
            $r->check_in ? substr($r->check_in, 0, 5) : '',
            $r->checkInDevice?->name,
            $r->check_out ? substr($r->check_out, 0, 5) : '',
            $r->checkOutDevice?->name,
            AttendanceRecord::$statusLabels[$r->status] ?? $r->status,
            (int) $r->late_minutes,
            (int) $r->early_leave_minutes,
            (int) $r->overtime_minutes,
            $r->source,
            trim(($note ? $note . '. ' : '') . ($r->notes ?? '')),
        ];
    }

    public function styles(Worksheet $sheet): array
    {
        return [1 => [
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => 'solid', 'startColor' => ['rgb' => '0F2A4A']],
        ]];
    }
}
