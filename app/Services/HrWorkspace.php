<?php

namespace App\Services;

use App\Models\Employee;
use App\Models\EmployeeCertification;
use App\Models\HR\PayrollPeriod;
use App\Models\HrTicket;
use App\Models\LetterRequest;
use App\Models\User;
use Illuminate\Support\Facades\Schema;

/** Ringkasan pekerjaan yang menunggu tim HR — dipakai Pusat Kerja, ringkasan harian, dan dashboard. */
class HrWorkspace
{
    /** @return array<int,array{key:string,label:string,count:int,tone:string,url:string,icon:string,hint:string}> semua kartu (termasuk yang nol). */
    public function items(User $user): array
    {
        $items = [];
        $add = function (string $key, string $label, int $count, string $tone, string $url, string $icon, string $hint = '') use (&$items) {
            $items[] = compact('key', 'label', 'count', 'tone', 'url', 'icon', 'hint');
        };

        $engine = app(ApprovalEngine::class);
        $pending = $engine->pendingStepsFor($user)->with('request')->limit(200)->get()->filter(fn ($s) => $engine->canActOn($s, $user))->count();
        $add('approvals', __('Persetujuan menunggu Anda'), $pending, 'warn', route('approval.inbox.index'), 'gd-check-box');

        $tk = HrTicket::whereIn('status', ['open', 'in_progress']);
        $overdue = (clone $tk)->where('due_at', '<', now())->count();
        $add('tickets', __('Tiket HR aktif'), (clone $tk)->count(), $overdue ? 'danger' : 'warn', route('tickets.manage'), 'gd-comment', $overdue ? __(':n lewat batas jawab', ['n' => $overdue]) : '');

        $add('letters', __('Permintaan surat menunggu'), LetterRequest::where('status', 'pending')->count(), 'warn', route('appraisal.letter-requests.index'), 'gd-receipt');

        $overdueContracts = Employee::where('is_active', true)->whereNotNull('contract_end_date')->whereDate('contract_end_date', '<', today())->whereIn('employment_status', ['probation', 'contract'])->count();
        $add('contract_overdue', __('Kontrak/probation sudah lewat tanggal'), $overdueContracts, 'danger', route('hr.workspace') . '#kontrak', 'gd-calendar', __('Putuskan perpanjang, angkat tetap, atau akhiri.'));

        $ending = Employee::where('is_active', true)->whereNotNull('contract_end_date')->whereDate('contract_end_date', '>=', today())->whereDate('contract_end_date', '<=', today()->addDays(30))->count();
        $add('contract_ending', __('Kontrak/probation berakhir ≤ 30 hari'), $ending, 'warn', route('hr.workspace') . '#kontrak', 'gd-calendar');

        if (Schema::hasTable('employee_certifications')) {
            $add('certs', __('Sertifikasi kedaluwarsa / ≤ 30 hari'), EmployeeCertification::whereHas('employee', fn ($e) => $e->where('is_active', true))->whereNotNull('expires_at')->whereDate('expires_at', '<=', today()->addDays(30))->count(), 'warn', route('certifications.overview'), 'gd-medall');
        }

        $add('onboarding', __('Onboarding belum selesai'), Employee::where('is_active', true)->whereHas('onboardingTasks', fn ($q) => $q->where('is_done', false))->count(), 'info', route('recruitment.onboarding.index'), 'gd-book');
        $add('offboarding', __('Clearance resign berjalan'), Employee::whereHas('offboardingTasks', fn ($q) => $q->where('is_done', false))->count(), 'info', route('hr.offboarding.index'), 'gd-check-box');
        $add('payroll', __('Periode payroll belum ditutup'), PayrollPeriod::where('status', '!=', 'closed')->count(), 'info', route('hr.payroll.index'), 'gd-wallet');
        $add('quality', __('Temuan kualitas data'), DataQuality::issueCount(), 'info', route('hr.data-quality'), 'gd-clipboard', __('Klik untuk melihat dan memperbaiki.'));

        return $items;
    }

    /** Hanya yang perlu tindakan (count > 0). */
    public function actionable(User $user): array
    {
        return array_values(array_filter($this->items($user), fn ($i) => $i['count'] > 0));
    }

    /** Jumlah pekerjaan mendesak untuk badge menu (tanpa kualitas data/onboarding/payroll yang bersifat informasi). */
    public function urgentCount(User $user): int
    {
        return (int) collect($this->items($user))->whereIn('key', ['approvals', 'tickets', 'letters', 'contract_overdue', 'contract_ending', 'certs'])->sum('count');
    }

    /** Daftar rinci untuk halaman Pusat Kerja. */
    public function details(): array
    {
        $contracts = Employee::with(['position:id,name', 'company:id,name'])->where('is_active', true)->whereNotNull('contract_end_date')
            ->whereDate('contract_end_date', '<=', today()->addDays(30))->whereIn('employment_status', ['probation', 'contract'])
            ->orderBy('contract_end_date')->limit(15)->get();
        $tickets = HrTicket::with('employee:id,name')->whereIn('status', ['open', 'in_progress'])->orderBy('due_at')->limit(6)->get();
        $letters = LetterRequest::with(['employee:id,name', 'template:id,title'])->where('status', 'pending')->latest()->limit(6)->get();
        $certs = Schema::hasTable('employee_certifications')
            ? EmployeeCertification::with('employee:id,name')->whereHas('employee', fn ($e) => $e->where('is_active', true))->whereNotNull('expires_at')->whereDate('expires_at', '<=', today()->addDays(30))->orderBy('expires_at')->limit(6)->get()
            : collect();

        return compact('contracts', 'tickets', 'letters', 'certs');
    }
}
