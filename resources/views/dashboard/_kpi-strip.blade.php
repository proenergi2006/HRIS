@php $k = app(\App\Services\ExecutiveKpi::class)->build($companyId, auth()->user()); @endphp
<div class="pp-kpis mb-3 mb-md-4">
    <div class="pp-kpi">
        <span class="pp-kpi-l">{{ __('Karyawan aktif') }}</span>
        <span class="pp-kpi-v"><span data-countup="{{ $k['headcount']['value'] }}">{{ $k['headcount']['value'] }}</span></span>
        <span class="pp-kpi-d">
            <span class="pp-up">&#9650; {{ $k['headcount']['joined'] }} {{ __('masuk') }}</span>
            <span class="pp-down">&#9660; {{ $k['headcount']['left'] }} {{ __('keluar') }}</span>
            <em>{{ __('bulan ini') }}</em>
        </span>
    </div>
    <div class="pp-kpi">
        <span class="pp-kpi-l">{{ __('Turnover tahun berjalan') }}</span>
        <span class="pp-kpi-v">{{ $k['turnover']['value'] !== null ? number_format($k['turnover']['value'], 1, ',', '.') . '%' : '—' }}</span>
        <span class="pp-kpi-d"><em>{{ __(':n karyawan keluar', ['n' => $k['turnover']['separations']]) }}</em></span>
    </div>
    <div class="pp-kpi">
        <span class="pp-kpi-l">{{ __('Alpha bulan ini') }}</span>
        <span class="pp-kpi-v">{{ $k['alpha']['value'] !== null ? number_format($k['alpha']['value'], 1, ',', '.') . '%' : '—' }}</span>
        <span class="pp-kpi-d">
            @if($k['alpha']['delta'] !== null && $k['alpha']['delta'] != 0)
                <span class="{{ $k['alpha']['delta'] < 0 ? 'pp-up' : 'pp-down' }}">{{ $k['alpha']['delta'] < 0 ? '▼' : '▲' }} {{ number_format(abs($k['alpha']['delta']), 1, ',', '.') }} {{ __('poin') }}</span>
                <em>{{ __('vs bulan lalu') }}</em>
            @else<em>{{ __('belum ada pembanding') }}</em>@endif
        </span>
    </div>
    <a class="pp-kpi" href="{{ route('appraisal.employees.index', ['employment_status' => 'contract']) }}">
        <span class="pp-kpi-l">{{ __('Kontrak berakhir ≤ 30 hari') }}</span>
        <span class="pp-kpi-v"><span data-countup="{{ $k['contracts']['soon'] }}">{{ $k['contracts']['soon'] }}</span></span>
        <span class="pp-kpi-d">@if($k['contracts']['overdue'] > 0)<span class="pp-down">{{ __(':n sudah lewat', ['n' => $k['contracts']['overdue']]) }}</span>@else<em>{{ __('tidak ada yang lewat') }}</em>@endif</span>
    </a>
    <a class="pp-kpi" href="{{ route('approval.inbox.index') }}">
        <span class="pp-kpi-l">{{ __('Persetujuan menunggu Anda') }}</span>
        <span class="pp-kpi-v"><span data-countup="{{ $k['approvals']['value'] }}">{{ $k['approvals']['value'] }}</span></span>
        <span class="pp-kpi-d"><em>{{ $k['approvals']['value'] > 0 ? __('butuh keputusan') : __('semua beres') }}</em></span>
    </a>
</div>
