<?php

namespace App\Services;

use App\Models\Announcement;
use App\Models\AnnouncementRead;
use App\Models\HR\LeaveRequest;
use App\Models\HR\PayrollSlip;
use App\Models\User;
use Illuminate\Support\Collection;

/**
 * Kabar pribadi untuk lonceng header (semua peran): hasil pengajuan cuti, slip gaji terbit,
 * kontrak sendiri yang hampir habis, pengumuman belum dibaca. Tidak menyimpan apa pun —
 * dihitung ulang tiap tampil dan dibatasi 14 hari agar tidak menumpuk.
 */
class PersonalNotifications
{
    public function for(User $user): Collection
    {
        $employee = $user->employee;
        $items = collect();

        try {
            if ($employee) {
                $items = $items->merge($this->leaveDecisions($employee->id))
                    ->merge($this->newPayslip($employee->id))
                    ->merge($this->ownContract($employee));
            }
            $items = $items->merge($this->unreadAnnouncements($user));
        } catch (\Throwable $e) {
            report($e);
        }

        return $items->sortByDesc('at')->values()->map(function ($i) {
            unset($i['at']);

            return $i;
        });
    }

    private function leaveDecisions(int $employeeId): Collection
    {
        return LeaveRequest::with('leaveType')->where('employee_id', $employeeId)
            ->whereIn('status', ['approved', 'approved_hr', 'rejected'])
            ->where('updated_at', '>=', now()->subDays(14))
            ->latest('updated_at')->limit(3)->get()
            ->map(function ($l) {
                $ok = $l->isApproved();
                $range = $l->start_date->format('d M') . ($l->end_date && ! $l->end_date->isSameDay($l->start_date) ? ' – ' . $l->end_date->format('d M') : '');

                return [
                    'icon'  => $ok ? 'gd-check' : 'gd-close',
                    'color' => $ok ? 'text-success' : 'text-danger',
                    'title' => $ok ? __('Pengajuan cuti disetujui') : __('Pengajuan cuti ditolak'),
                    'body'  => trim(($l->leaveType?->name ?? __('Cuti')) . ' · ' . $range),
                    'url'   => route('leave.mine.show', $l),
                    'time'  => $l->updated_at->diffForHumans(),
                    'at'    => $l->updated_at->timestamp,
                ];
            });
    }

    private function newPayslip(int $employeeId): Collection
    {
        $slip = PayrollSlip::with('period')->where('employee_id', $employeeId)
            ->whereHas('period', fn ($q) => $q->where('status', 'closed')->where('closed_at', '>=', now()->subDays(30)))
            ->latest('id')->first();
        if (! $slip || ! $slip->period) {
            return collect();
        }

        return collect([[
            'icon'  => 'gd-money',
            'color' => 'text-primary',
            'title' => __('Slip gaji sudah terbit'),
            'body'  => $slip->period->period_label,
            'url'   => route('payroll.my.index'),
            'time'  => optional($slip->period->closed_at)->diffForHumans() ?? '',
            'at'    => optional($slip->period->closed_at)->timestamp ?? 0,
        ]]);
    }

    private function ownContract($employee): Collection
    {
        if ($employee->employment_status !== 'contract' || ! $employee->contract_end_date) {
            return collect();
        }
        $days = (int) now()->startOfDay()->diffInDays($employee->contract_end_date, false);
        if ($days < 0 || $days > 30) {
            return collect();
        }

        return collect([[
            'icon'  => 'gd-alert',
            'color' => 'text-warning',
            'title' => __('Kontrak Anda segera berakhir'),
            'body'  => __('Berakhir :d (:n hari lagi)', ['d' => $employee->contract_end_date->format('d M Y'), 'n' => $days]),
            'url'   => route('dashboard'),
            'time'  => '',
            'at'    => now()->timestamp,
        ]]);
    }

    private function unreadAnnouncements(User $user): Collection
    {
        $read = AnnouncementRead::where('user_id', $user->id)->pluck('announcement_id');

        return Announcement::published()->visibleTo($user)
            ->whereNotIn('id', $read)
            ->where(fn ($q) => $q->where('published_at', '>=', now()->subDays(14))->orWhere(fn ($qq) => $qq->whereNull('published_at')->where('created_at', '>=', now()->subDays(14))))
            ->latest('id')->limit(3)->get()
            ->map(fn ($a) => [
                'icon'  => 'gd-bell',
                'color' => $a->category === 'darurat' ? 'text-danger' : 'text-info',
                'title' => __('Pengumuman baru'),
                'body'  => $a->title,
                'url'   => route('announcements.show', $a),
                'time'  => optional($a->published_at ?? $a->created_at)->diffForHumans() ?? '',
                'at'    => optional($a->published_at ?? $a->created_at)->timestamp ?? 0,
            ]);
    }
}
