@extends('layouts.grain')
@section('title', __('Kelola Dokumen & Kebijakan'))

@section('content')
@include('components.notification')
<div class="mb-3 d-flex justify-content-between align-items-center">
  <div class="h3 mb-0">{{ __('Kelola Dokumen & Kebijakan') }}</div>
  <a href="{{ route('policies.index') }}" class="btn btn-sm btn-outline-secondary">&larr; {{ __('Kembali') }}</a>
</div>

@if($errors->any())<div class="alert alert-danger small">@foreach($errors->all() as $e)<div>{{ $e }}</div>@endforeach</div>@endif

<div class="card mb-3">
  <div class="card-header font-weight-bold">{{ __('Tambah dokumen') }}</div>
  <div class="card-body">
    <form method="POST" action="{{ route('policies.store') }}" enctype="multipart/form-data">@csrf
      <div class="form-row">
        <div class="form-group col-md-5"><label class="small">{{ __('Judul') }}</label><input name="title" class="form-control form-control-sm" required maxlength="200" value="{{ old('title') }}"></div>
        <div class="form-group col-md-3"><label class="small">{{ __('Kategori') }}</label><select name="category" class="form-control form-control-sm">@foreach(\App\Models\PolicyDocument::$categories as $k => $l)<option value="{{ $k }}">{{ __($l) }}</option>@endforeach</select></div>
        <div class="form-group col-md-4"><label class="small">{{ __('Berlaku untuk') }}</label><select name="company_id" class="form-control form-control-sm"><option value="">{{ __('Semua perusahaan') }}</option>@foreach($companies as $c)<option value="{{ $c->id }}">{{ $c->name }}</option>@endforeach</select></div>
      </div>
      <div class="form-group"><label class="small">{{ __('Deskripsi singkat') }}</label><input name="description" class="form-control form-control-sm" maxlength="1000" value="{{ old('description') }}"></div>
      <div class="form-group"><label class="small">{{ __('File (PDF/Office/gambar, maks 10 MB)') }}</label><input type="file" name="file" required data-max-mb="10"></div>
      <button class="btn btn-sm btn-primary">{{ __('Simpan') }}</button>
    </form>
  </div>
</div>

<div class="card">
  <div class="card-body p-0">
    <table class="table table-sm mb-0" data-pp-nocols>
      <thead class="thead-light"><tr><th>{{ __('Judul') }}</th><th>{{ __('Kategori') }}</th><th>{{ __('Versi') }}</th><th>{{ __('Sudah baca') }}</th><th></th></tr></thead>
      <tbody>
      @forelse($docs as $d)
        @php $st = $stats[$d->id]; @endphp
        <tr class="{{ $d->is_active ? '' : 'text-muted' }}">
          <td>{{ $d->title }} @unless($d->is_active)<span class="badge badge-secondary">{{ __('Nonaktif') }}</span>@endunless<div class="small text-muted">{{ $d->company?->name ?? __('Semua perusahaan') }}</div></td>
          <td>{{ __(\App\Models\PolicyDocument::$categories[$d->category] ?? $d->category) }}</td>
          <td>v{{ $d->version }}</td>
          <td>
            <div class="pp-bar" style="width:110px"><span style="width:{{ $st['total'] ? round($st['done'] / $st['total'] * 100) : 0 }}%"></span></div>
            <small>{{ $st['done'] }}/{{ $st['total'] }}</small>
            @if($st['missing']->count())<details class="small"><summary>{{ __('Belum membaca') }} ({{ $st['missing']->count() }})</summary>{{ $st['missing']->implode(', ') }}</details>@endif
          </td>
          <td class="text-nowrap">
            <details class="d-inline-block"><summary class="btn btn-xs btn-outline-secondary">{{ __('Ubah / versi baru') }}</summary>
              <form method="POST" action="{{ route('policies.update', $d) }}" enctype="multipart/form-data" class="p-2 border rounded bg-white" style="min-width:260px">@csrf @method('PUT')
                <input name="title" class="form-control form-control-sm mb-1" value="{{ $d->title }}" required>
                <input name="description" class="form-control form-control-sm mb-1" value="{{ $d->description }}" placeholder="{{ __('Deskripsi') }}">
                <input type="file" name="file" class="mb-1" data-pp-nodrop><div class="small text-muted mb-1">{{ __('Unggah file baru = versi naik, karyawan diminta konfirmasi baca ulang.') }}</div>
                <select name="is_active" class="form-control form-control-sm mb-1"><option value="1" @selected($d->is_active)>{{ __('Aktif') }}</option><option value="0" @selected(!$d->is_active)>{{ __('Nonaktif') }}</option></select>
                <button class="btn btn-sm btn-primary">{{ __('Simpan') }}</button>
              </form>
            </details>
            <form method="POST" action="{{ route('policies.destroy', $d) }}" class="d-inline" data-pp-undo="{{ __('Dokumen dihapus') }}" data-pp-undo-row="tr">@csrf @method('DELETE')<button class="btn btn-xs btn-outline-danger">{{ __('Hapus') }}</button></form>
          </td>
        </tr>
      @empty
        <tr><td colspan="5" class="text-muted small p-3">{{ __('Belum ada dokumen') }}</td></tr>
      @endforelse
      </tbody>
    </table>
  </div>
</div>
@endsection
