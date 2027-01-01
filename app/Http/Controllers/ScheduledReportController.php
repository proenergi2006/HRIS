<?php

namespace App\Http\Controllers;

use App\Console\Commands\SendScheduledReports;
use App\Models\Company;
use App\Models\ScheduledReport;
use App\Services\ReportCatalog;
use Illuminate\Http\Request;

/** Laporan terjadwal lewat email: HR memilih laporan, jadwal, dan penerima. */
class ScheduledReportController extends Controller
{
    public function index()
    {
        return view('hr-workspace.reports', [
            'reports' => ScheduledReport::with('company:id,name')->latest()->get(),
            'options' => ReportCatalog::options(), 'days' => ScheduledReport::$days,
            'companies' => Company::where('is_active', true)->orderBy('name')->get(),
            'mailDriver' => config('mail.default'),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:120',
            'report_key' => 'required|in:' . implode(',', array_keys(ReportCatalog::options())),
            'frequency' => 'required|in:weekly,monthly',
            'day' => 'required|integer|min:1|max:28',
            'recipients' => 'required|string|max:1000',
            'company_id' => 'nullable|exists:companies,id',
        ]);
        if ($data['frequency'] === 'weekly' && $data['day'] > 7) {
            return back()->withInput()->withErrors(['day' => __('Hari mingguan harus 1–7.')]);
        }
        $probe = new ScheduledReport(['recipients' => $data['recipients']]);
        if (! $probe->recipientList()) {
            return back()->withInput()->withErrors(['recipients' => __('Isi minimal satu email yang valid.')]);
        }
        ScheduledReport::create($data + ['created_by_user_id' => $request->user()->id, 'is_active' => true]);

        return back()->with('status', __('Laporan terjadwal dibuat.'));
    }

    public function toggle(ScheduledReport $report)
    {
        $report->update(['is_active' => ! $report->is_active]);

        return back()->with('status', $report->is_active ? __('Laporan diaktifkan.') : __('Laporan dijeda.'));
    }

    public function destroy(ScheduledReport $report)
    {
        $report->delete();

        return back()->with('status', __('Laporan terjadwal dihapus.'));
    }

    /** Kirim sekarang (uji) ke penerima. */
    public function run(ScheduledReport $report, ReportCatalog $catalog)
    {
        $ok = SendScheduledReports::dispatchOne($report, $catalog);
        $report->refresh();

        return back()->with($ok ? 'status' : 'warning', $report->last_status);
    }

    /** Unduh langsung sebagai Excel tanpa email. */
    public function download(ScheduledReport $report, ReportCatalog $catalog)
    {
        $bin = $catalog->xlsx($report->report_key, $report->company_id);

        return response($bin, 200, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => 'attachment; filename="' . \Illuminate\Support\Str::slug($report->name) . '-' . now()->format('Ymd') . '.xlsx"',
        ]);
    }
}
