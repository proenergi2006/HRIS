@extends('layouts.grain')
@section('title', __('Masukan Pengguna'))

@section('content')
@include('components.notification')
<div class="mb-3 d-flex justify-content-between align-items-center flex-wrap" style="gap:.5rem">
  <div class="h3 mb-0">{{ __('Masukan Pengguna') }}</div>
  <form method="GET"><select name="status" class="form-control form-control-sm" onchange="this.form.submit()">
    <option value="">{{ __('Semua status') }}</option>
    @foreach(\App\Models\Feedback::$statuses as $k => $l)<option value="{{ $k }}" @selected($status === $k)>{{ __($l) }}</option>@endforeach
  </select></form>
</div>
<div class="card"><div class="card-body p-0">
  <table class="table table-sm mb-0" data-pp-nocols>
    <thead class="thead-light"><tr><th>{{ __('Waktu') }}</th><th>{{ __('Pengirim') }}</th><th>{{ __('Jenis') }}</th><th>{{ __('Pesan') }}</th><th>{{ __('Halaman') }}</th><th>{{ __('Status') }}</th></tr></thead>
    <tbody>
    @forelse($items as $f)
      <tr>
        <td class="text-nowrap small">{{ $f->created_at->format('d/m/Y H:i') }}</td>
        <td class="small">{{ $f->user?->name }}</td>
        <td><span class="badge badge-{{ $f->type === 'bug' ? 'danger' : 'info' }}">{{ __(\App\Models\Feedback::$types[$f->type] ?? $f->type) }}</span></td>
        <td style="white-space:pre-wrap;max-width:380px">{{ $f->message }}</td>
        <td class="small">@if($f->url)<a href="{{ $f->url }}" target="_blank" rel="noopener">{{ \Illuminate\Support\Str::limit(parse_url($f->url, PHP_URL_PATH) ?: $f->url, 40) }}</a>@endif</td>
        <td><form method="POST" action="{{ route('feedback.status', $f) }}">@csrf
          <select name="status" class="form-control form-control-sm" onchange="this.form.submit()">@foreach(\App\Models\Feedback::$statuses as $k => $l)<option value="{{ $k }}" @selected($f->status === $k)>{{ __($l) }}</option>@endforeach</select></form></td>
      </tr>
    @empty
      <tr><td colspan="6" class="text-muted small p-3">{{ __('Belum ada masukan.') }}</td></tr>
    @endforelse
    </tbody>
  </table>
</div>@if($items->hasPages())<div class="card-footer">{{ $items->links() }}</div>@endif</div>
@endsection
