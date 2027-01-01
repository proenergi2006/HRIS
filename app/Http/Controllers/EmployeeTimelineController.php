<?php

namespace App\Http\Controllers;

use App\Models\Employee;
use App\Models\EmployeeCertification;
use App\Models\EmployeeContract;
use App\Models\EmployeeDocument;
use App\Models\EmployeeHistory;
use App\Models\EmployeeLetter;
use App\Models\HR\Kudos;
use App\Models\HR\LeaveBalance;
use App\Models\HR\LeaveRequest;
use App\Models\HR\ProbationReview;
use App\Models\HrTicket;
use App\Models\PunishmentRequest;
use App\Models\RewardRequest;
use App\Models\TrainingParticipant;
use Carbon\Carbon;
use Illuminate\Http\Request;

/** Linimasa 360 per karyawan + ringkasan cepat (intip) untuk tim HR. */
class EmployeeTimelineController extends Controller
{
    public const TYPES = [
        'career' => ['Karier', '🧭'], 'contract' => ['Kontrak', '📄'], 'leave' => ['Cuti', '🌴'], 'letter' => ['Surat', '✉️'],
        'cert' => ['Sertifikasi', '🏅'], 'ticket' => ['Tiket HR', '💬'], 'kudos' => ['Apresiasi', '🌟'], 'reward' => ['Penghargaan', '🏆'],
        'sanction' => ['Sanksi', '⚠️'], 'training' => ['Pelatihan', '🎓'], 'document' => ['Dokumen', '📎'], 'probation' => ['Probation', '🧪'],
    ];

    public function timeline(Request $request, Employee $employee)
    {
        $ev = [];
        $add = function ($date, string $type, string $title, string $detail = '', ?string $url = null) use (&$ev) {
            if ($date) {
                $ev[] = ['date' => Carbon::parse($date), 'type' => $type, 'title' => $title, 'detail' => $detail, 'url' => $url];
            }
        };

        if ($employee->start_date) {
            $add($employee->start_date, 'career', __('Bergabung'), ($employee->position?->name ?? '') . ($employee->company ? ' · ' . $employee->company->name : ''));
        }
        foreach (EmployeeHistory::where('employee_id', $employee->id)->get() as $h) {
            $add($h->effective_date, 'career', $h->category_label, trim(($h->old_value ?: '—') . ' → ' . ($h->new_value ?: '—') . ($h->note ? ' · ' . $h->note : '')));
        }
        foreach (EmployeeContract::where('employee_id', $employee->id)->get() as $c) {
            $add($c->start_date, 'contract', __('Kontrak dimulai') . ': ' . ($c->type_label ?? $c->contract_type), ($c->number ? $c->number . ' · ' : '') . __('s/d') . ' ' . ($c->end_date?->format('d/m/Y') ?? '—'));
        }
        foreach (LeaveRequest::with('leaveType:id,name')->where('employee_id', $employee->id)->whereIn('status', ['approved', 'approved_hr'])->get() as $l) {
            $add($l->start_date, 'leave', ($l->leaveType?->name ?? __('Cuti')), $l->start_date->format('d/m/Y') . ' – ' . $l->end_date->format('d/m/Y'));
        }
        foreach (EmployeeLetter::where('employee_id', $employee->id)->get() as $l) {
            $add($l->issued_date, 'letter', $l->title, $l->letter_number);
        }
        foreach (EmployeeCertification::where('employee_id', $employee->id)->get() as $c) {
            $add($c->issued_at ?? $c->created_at, 'cert', $c->name, $c->expires_at ? __('berlaku s/d') . ' ' . $c->expires_at->format('d/m/Y') : '');
        }
        foreach (HrTicket::where('employee_id', $employee->id)->get() as $t) {
            $add($t->created_at, 'ticket', $t->subject, $t->statusLabel(), route('tickets.show', $t));
        }
        foreach (Kudos::with('fromEmployee:id,name')->where('to_employee_id', $employee->id)->get() as $k) {
            $add($k->created_at, 'kudos', __('Apresiasi dari :n', ['n' => $k->fromEmployee?->name ?? '—']), \Illuminate\Support\Str::limit((string) $k->message, 90));
        }
        foreach (RewardRequest::where('employee_id', $employee->id)->where('status', 'approved')->get() as $r) {
            $add($r->effective_date ?? $r->created_at, 'reward', $r->reward_type ?? __('Penghargaan'), \Illuminate\Support\Str::limit((string) $r->description, 90));
        }
        foreach (PunishmentRequest::where('employee_id', $employee->id)->where('status', 'approved')->get() as $p) {
            $add($p->effective_date ?? $p->created_at, 'sanction', ($p->sanction_level ?? __('Sanksi')) . ' — ' . ($p->violation_type ?? ''), \Illuminate\Support\Str::limit((string) $p->description, 90));
        }
        foreach (TrainingParticipant::with('program:id,title')->where('employee_id', $employee->id)->get() as $t) {
            $add($t->start_date ?? $t->created_at, 'training', $t->program?->title ?? __('Pelatihan'), $t->status ?? '');
        }
        foreach (EmployeeDocument::where('employee_id', $employee->id)->get() as $d) {
            $add($d->created_at, 'document', $d->title ?? __('Dokumen'), '');
        }
        foreach (ProbationReview::where('employee_id', $employee->id)->get() as $p) {
            $add($p->review_date, 'probation', __('Evaluasi probation'), (string) $p->decision);
        }

        usort($ev, fn ($a, $b) => $b['date'] <=> $a['date']);

        return view('hr-workspace.timeline', ['employee' => $employee->load(['position:id,name', 'department:id,name', 'company:id,name']), 'events' => $ev, 'types' => self::TYPES]);
    }

    /** JSON ringkas untuk panel intip. */
    public function peek(Employee $employee)
    {
        $employee->load(['position:id,name', 'department:id,name', 'company:id,name', 'manager:id,name']);
        $annual = LeaveBalance::with('leaveType')->where('employee_id', $employee->id)->where('year', today()->year)->get()
            ->filter(fn ($b) => $b->leaveType && $b->leaveType->is_active)
            ->sortByDesc(fn ($b) => preg_match('/tahunan|annual/i', $b->leaveType->name) ? 1 : 0)->first();
        $certAttn = EmployeeCertification::where('employee_id', $employee->id)->attention()->count();
        $tickets = HrTicket::where('employee_id', $employee->id)->whereIn('status', ['open', 'in_progress'])->count();
        $tenure = $employee->start_date ? $employee->start_date->diff(today()) : null;

        return response()->json([
            'name' => $employee->name,
            'avatar' => method_exists($employee, 'avatarUrl') ? $employee->avatarUrl() : null,
            'rows' => array_values(array_filter([
                [__('Jabatan'), $employee->position?->name],
                [__('Departemen'), $employee->department?->name],
                [__('Perusahaan'), $employee->company?->name],
                [__('Atasan'), $employee->manager?->name],
                [__('Status'), $employee->employment_status === 'probation' ? __('Probation') : ($employee->employment_status === 'permanent' ? __('Karyawan tetap') : ($employee->employment_status ?: null))],
                [__('Masa kerja'), $tenure ? __(':y th :m bln', ['y' => $tenure->y, 'm' => $tenure->m]) : null],
                [__('Kontrak berakhir'), $employee->contract_end_date?->format('d/m/Y')],
                [__('Sisa cuti'), $annual ? rtrim(rtrim(number_format($annual->getRemaining(), 1, '.', ''), '0'), '.') . ' ' . __('hari') : null],
                [__('Telepon'), $employee->phone],
                [__('Email'), $employee->email],
                [__('Sertifikasi perlu perhatian'), $certAttn ?: null],
                [__('Tiket HR aktif'), $tickets ?: null],
            ], fn ($r) => $r[1] !== null && $r[1] !== '')),
            'links' => [
                ['label' => __('Profil lengkap'), 'url' => route('appraisal.employees.show', $employee)],
                ['label' => __('Linimasa 360'), 'url' => route('hr.timeline', $employee)],
            ],
        ]);
    }
}
