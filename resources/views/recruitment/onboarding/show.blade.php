@extends('layouts.grain')
@section('title', 'Onboarding — ' . $employee->name)

@section('content')
@include('components.notification')

<div class="mb-3"><a href="{{ route('recruitment.onboarding.index') }}" class="text-muted small"><i class="gd-angle-left"></i> {{ __('Kembali') }}</a></div>

<div class="h3 mb-1">{{ __('Checklist Onboarding — :name', ['name' => $employee->name]) }}</div>
@php $done = $tasks->where('is_done', true)->count(); $tot = $tasks->count(); @endphp
<p class="text-muted">{{ __(':done/:tot selesai. Item', ['done' => $done, 'tot' => $tot]) }} <span class="badge badge-info">{{ __('Induction') }}</span> {{ __('dikonfirmasi sendiri oleh karyawan lewat menu') }} <em>{{ __('Onboarding Saya') }}</em>.</p>

{{-- Form lanjutan: link ber-token untuk karyawan melengkapi data & upload dokumen --}}
@php
  $fu = $employee->followupForm;
  $waNum = preg_replace('/\D/', '', (string) $employee->phone);
  if ($waNum !== '' && str_starts_with($waNum, '0')) { $waNum = '62' . substr($waNum, 1); }
@endphp
<div class="card mb-3 border-left-0" style="border-left:4px solid #f2a900 !important">
  <div class="card-body">
    <div class="d-flex justify-content-between align-items-start flex-wrap" style="gap:.5rem">
      <div>
        <div class="font-weight-bold">{{ __('Form Lanjutan Karyawan') }}</div>
        <div class="small text-muted">{{ __('Kirim link ini ke karyawan untuk melengkapi data (KTP, rekening, BPJS, alamat) dan upload dokumen pendukung.') }}</div>
      </div>
      <form method="POST" action="{{ route('recruitment.onboarding.followup', $employee) }}">
        @csrf
        <button class="btn btn-sm btn-outline-secondary" onclick="return confirm('{{ $fu ? 'Buat link baru? Link lama tidak akan berlaku lagi.' : 'Buat link form lanjutan?' }}')">
          <i class="gd-reload mr-1"></i>{{ $fu ? 'Buat Ulang Link' : 'Buat Link' }}
        </button>
      </form>
    </div>

    @if($fu)
      <div class="mt-3">
        @if($fu->isSubmitted())
          <span class="badge badge-success">{{ __('Sudah diisi karyawan') }}</span>
          <span class="small text-muted ml-1">{{ $fu->submitted_at->format('d/m/Y H:i') }} —
            <a href="{{ route('appraisal.employees.documents.index', $employee) }}">{{ __('lihat dokumen') }}</a> ·
            <a href="{{ route('appraisal.employees.edit', $employee) }}">{{ __('lihat data karyawan') }}</a></span>
        @elseif($fu->isExpired())
          <span class="badge badge-danger">{{ __('Kedaluwarsa') }}</span>
          <span class="small text-muted ml-1">sejak {{ $fu->expires_at->format('d/m/Y') }} — buat ulang link.</span>
        @else
          <span class="badge badge-warning">{{ __('Menunggu diisi') }}</span>
          <span class="small text-muted ml-1">berlaku sampai {{ $fu->expires_at->format('d/m/Y') }}</span>
          <div class="input-group input-group-sm mt-2">
            <input type="text" id="fuUrl" class="form-control" readonly value="{{ $fu->url() }}">
            <div class="input-group-append">
              <button type="button" class="btn btn-outline-primary" onclick="var i=document.getElementById('fuUrl');i.select();navigator.clipboard ? navigator.clipboard.writeText(i.value) : document.execCommand('copy');this.textContent='Tersalin ✓'">{{ __('Salin') }}</button>
              @if($waNum)
                <a class="btn btn-success" target="_blank" rel="noopener"
                   href="https://wa.me/{{ $waNum }}?text={{ rawurlencode('Halo ' . $employee->name . ', selamat bergabung di ProEnergi! Mohon lengkapi data dan upload dokumen Anda melalui link berikut (berlaku sampai ' . $fu->expires_at->format('d/m/Y') . '): ' . $fu->url()) }}">
                  <i class="gd-share mr-1"></i>{{ __('Kirim via WhatsApp') }}
                </a>
              @endif
            </div>
          </div>
        @endif
      </div>
    @else
      <div class="mt-3 small text-muted">{{ __('Belum ada link. Klik') }} <strong>{{ __('Buat Link') }}</strong>.</div>
    @endif
  </div>
</div>

@foreach(\App\Models\OnboardingChecklistItem::$categoryLabels as $catKey => $catLabel)
  @php $catTasks = $tasks->filter(fn($t) => $t->item->category === $catKey); @endphp
  @continue($catTasks->isEmpty())
  <div class="card mb-3">
    <div class="card-header font-weight-bold">{{ $catLabel }}</div>
    <div class="card-body">
      @foreach($catTasks as $task)
        @php $ack = $task->item->requires_acknowledgement; @endphp
        <div class="d-flex justify-content-between align-items-center border-bottom py-2">
          <div>
            <span class="{{ $task->is_done ? 'text-muted' : '' }}" style="{{ $task->is_done ? 'text-decoration:line-through' : '' }}">
              {{ $task->item->label }}
            </span>
            @if($task->item->is_required)<span class="badge badge-light border ml-1" style="font-size:.65rem">wajib</span>@endif
            @if($ack)<span class="badge badge-info ml-1" style="font-size:.65rem">{{ __('konfirmasi karyawan') }}</span>@endif
            @if($task->item->hasMaterial())
              <a href="{{ $task->item->material_url ?: route('onboarding.material', $task->item) }}" target="_blank" rel="noopener" class="small ml-1"><i class="gd-file"></i> materi</a>
            @endif
            @if($task->is_done)
              <div class="small text-muted">
                {{ $ack ? 'Dikonfirmasi' : 'Selesai' }} {{ ($task->acknowledged_at ?? $task->done_at)?->format('d/m/Y H:i') }} · {{ $task->doneBy?->name }}
                @if($task->acknowledgement_note) — "{{ $task->acknowledgement_note }}"@endif
              </div>
            @endif
          </div>
          @if($ack)
            <span class="badge badge-{{ $task->is_done ? 'success' : 'secondary' }}">{{ $task->is_done ? 'Sudah dikonfirmasi' : 'Menunggu karyawan' }}</span>
          @else
            <form method="POST" action="{{ route('recruitment.onboarding.tasks.toggle', [$employee, $task]) }}">
              @csrf
              <button type="submit" class="btn btn-sm {{ $task->is_done ? 'btn-outline-secondary' : 'btn-success' }}">
                {{ $task->is_done ? 'Batalkan' : 'Tandai Selesai' }}
              </button>
            </form>
          @endif
        </div>
      @endforeach
    </div>
  </div>
@endforeach
@endsection
