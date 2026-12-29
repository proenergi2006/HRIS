@extends('layouts.grain')
@section('title', __('Kelola Survey'))

@section('content')
@include('components.notification')

<div class="mb-3 d-flex justify-content-between align-items-center flex-wrap" style="gap:.5rem">
  <div class="h3 mb-0">{{ __('Kelola Survey') }}</div>
  <div style="gap:.5rem" class="d-flex">
    <a href="{{ route('surveys.manage.enps-trend') }}" class="btn btn-outline-primary btn-sm"><i class="gd-bar-chart mr-1"></i> {{ __('Tren eNPS') }}</a>
    <a href="{{ route('surveys.manage.create') }}" class="btn btn-primary btn-sm"><i class="gd-plus mr-1"></i> {{ __('Survey Baru') }}</a>
  </div>
</div>

<div class="card">
  <div class="card-body p-0">
    <div class="table-responsive">
      <table class="table table-sm mb-0">
        <thead class="thead-light"><tr><th>{{ __('Judul') }}</th><th>{{ __('Tipe') }}</th><th>{{ __('Perusahaan') }}</th><th class="text-center">{{ __('Anonim') }}</th><th class="text-center">{{ __('Responden') }}</th><th>{{ __('Status') }}</th><th></th></tr></thead>
        <tbody>
        @forelse($surveys as $s)
          <tr>
            <td>{{ $s->title }}</td>
            <td class="small"><span class="badge badge-{{ $s->type === 'enps' ? 'info' : ($s->type === 'pulse' ? 'primary' : 'light') }}">{{ \App\Models\Survey\Survey::$typeLabels[$s->type] ?? $s->type }}</span></td>
            <td class="small">{{ $s->company?->short_name ?? 'Semua PT' }}</td>
            <td class="text-center">{{ $s->is_anonymous ? 'Ya' : 'Tidak' }}</td>
            <td class="text-center">{{ $s->responses_count }}</td>
            <td>
              <span class="badge badge-{{ $s->status === 'open' ? 'success' : ($s->status === 'closed' ? 'secondary' : 'warning') }}">
                {{ ucfirst($s->status) }}
              </span>
            </td>
            <td class="text-nowrap">
              <a href="{{ route('surveys.manage.results', $s) }}" class="btn btn-xs btn-outline-info">{{ __('Hasil') }}</a>
              <a href="{{ route('surveys.manage.edit', $s) }}" class="btn btn-xs btn-outline-warning"><i class="gd-pencil"></i></a>
              @if($s->status === 'draft')
                <form method="POST" action="{{ route('surveys.manage.open', $s) }}" class="d-inline" onsubmit="return confirm('{{ __('Buka survey ini untuk diisi karyawan?') }}')">
                  @csrf
                  <button class="btn btn-xs btn-outline-success">{{ __('Buka') }}</button>
                </form>
              @elseif($s->status === 'open')
                <form method="POST" action="{{ route('surveys.manage.close', $s) }}" class="d-inline" onsubmit="return confirm('{{ __('Tutup survey ini?') }}')">
                  @csrf
                  <button class="btn btn-xs btn-outline-secondary">{{ __('Tutup') }}</button>
                </form>
              @endif
              @if(in_array($s->type, ['pulse', 'enps']))
                <form method="POST" action="{{ route('surveys.manage.duplicate', $s) }}" class="d-inline" onsubmit="return confirm('{{ __('Duplikat survey ini sebagai draft baru (putaran berikutnya)?') }}')">
                  @csrf
                  <button class="btn btn-xs btn-outline-primary" title="{{ __('Duplikat untuk putaran berikutnya') }}"><i class="gd-loop"></i></button>
                </form>
              @endif
              <form method="POST" action="{{ route('surveys.manage.destroy', $s) }}" class="d-inline" onsubmit="return confirm('{{ __('Hapus survey :title?', ['title' => $s->title]) }}')">
                @csrf @method('DELETE')
                <button class="btn btn-xs btn-outline-danger"><i class="gd-trash"></i></button>
              </form>
            </td>
          </tr>
        @empty
          <tr><td colspan="7" class="text-center text-muted py-3">{{ __('Belum ada survey.') }}</td></tr>
        @endforelse
        </tbody>
      </table>
    </div>
  </div>
</div>
@endsection
