<?php

namespace App\Http\Controllers;

use App\Models\BulkNudge;
use App\Models\Employee;
use App\Models\EmployeeCertification;
use App\Models\PolicyAck;
use App\Models\PolicyDocument;
use App\Notifications\GenericNotification;
use App\Services\ProfileCompleteness;
use Illuminate\Http\Request;

/** Pengingat massal: pilih kelompok yang belum melakukan sesuatu, lalu kirim notifikasi sekali klik. */
class BulkNudgeController extends Controller
{
    private function audiences(): array
    {
        return [
            'policy'     => __('Belum membaca dokumen tertentu'),
            'profile'    => __('Profil belum lengkap'),
            'onboarding' => __('Onboarding belum selesai'),
            'certs'      => __('Sertifikasi kedaluwarsa / ≤ 60 hari'),
        ];
    }

    public function index(Request $request)
    {
        $audience = $request->query('a');
        $param = $request->query('p');
        $list = collect();
        $default = ['title' => '', 'message' => '', 'url' => ''];

        if ($audience && array_key_exists($audience, $this->audiences())) {
            [$list, $default] = $this->resolve($audience, $param);
        }

        return view('hr-workspace.nudges', [
            'audiences' => $this->audiences(), 'audience' => $audience, 'param' => $param, 'list' => $list, 'default' => $default,
            'docs' => PolicyDocument::where('is_active', true)->orderBy('title')->get(['id', 'title', 'version']),
            'history' => BulkNudge::with('sender:id,name')->latest()->limit(10)->get(),
        ]);
    }

    public function send(Request $request)
    {
        $data = $request->validate([
            'audience' => 'required|in:' . implode(',', array_keys($this->audiences())),
            'title' => 'required|string|max:160', 'message' => 'required|string|max:1000',
            'url' => 'nullable|string|max:255', 'employee_ids' => 'required|array|min:1', 'employee_ids.*' => 'integer',
        ]);

        $emps = Employee::with('user')->whereIn('id', $data['employee_ids'])->where('is_active', true)->get()->filter(fn ($e) => $e->user);
        abort_if($emps->isEmpty(), 422, __('Tidak ada penerima yang punya akun.'));

        $url = $data['url'] && str_starts_with($data['url'], '/') ? url($data['url']) : ($data['url'] ?: null);
        foreach ($emps as $e) {
            $e->user->notify(new GenericNotification($data['title'], $data['message'], $url, 'gd-bell'));
        }
        BulkNudge::create([
            'sender_user_id' => $request->user()->id, 'audience' => $data['audience'], 'title' => $data['title'],
            'message' => $data['message'], 'recipient_count' => $emps->count(), 'recipient_names' => $emps->pluck('name')->values()->all(),
        ]);

        return redirect()->route('hr.nudges.index')->with('status', __('Pengingat terkirim ke :n orang.', ['n' => $emps->count()]));
    }

    /** @return array{0:\Illuminate\Support\Collection,1:array} */
    private function resolve(string $audience, ?string $param): array
    {
        $base = Employee::with('user', 'position:id,name')->where('is_active', true)->whereNotNull('user_id');

        switch ($audience) {
            case 'policy':
                $doc = PolicyDocument::find((int) $param);
                if (! $doc) {
                    return [collect(), ['title' => '', 'message' => '', 'url' => '']];
                }
                $acked = PolicyAck::where('policy_document_id', $doc->id)->where('version', $doc->version)->pluck('user_id');
                $list = $base->whereNotIn('user_id', $acked)->orderBy('name')->get();

                return [$list, ['title' => __('Mohon baca dokumen'), 'message' => __('Mohon baca dan konfirmasi dokumen ":t" di menu Dokumen & Kebijakan.', ['t' => $doc->title]), 'url' => route('policies.index', [], false)]];
            case 'profile':
                $svc = new ProfileCompleteness();
                $thr = 80;
                $list = $base->orderBy('name')->get()->filter(fn ($e) => $svc->for($e)['pct'] < $thr)->values();

                return [$list, ['title' => __('Lengkapi profil Anda'), 'message' => __('Data profil Anda belum lengkap. Mohon lengkapi di menu Profil Saya.'), 'url' => route('profile.edit', [], false)]];
            case 'onboarding':
                $list = $base->whereHas('onboardingTasks', fn ($q) => $q->where('is_done', false))->orderBy('name')->get();

                return [$list, ['title' => __('Selesaikan onboarding'), 'message' => __('Masih ada langkah onboarding yang belum selesai. Mohon diselesaikan.'), 'url' => route('onboarding.mine', [], false)]];
            default: // certs
                $ids = EmployeeCertification::attention()->pluck('employee_id')->unique();
                $list = $base->whereIn('id', $ids)->orderBy('name')->get();

                return [$list, ['title' => __('Perbarui sertifikasi'), 'message' => __('Ada sertifikasi Anda yang sudah atau segera kedaluwarsa. Mohon diperbarui.'), 'url' => route('certifications.mine', [], false)]];
        }
    }
}
