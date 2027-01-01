@extends('layouts.grain')
@section('title', $e->name)

@section('content')
@include('components.notification')
<a href="{{ route('directory.index') }}" class="small">&larr; {{ __('Direktori Karyawan') }}</a>

<div class="card pp-idc mt-2">
  <div class="pp-idc-top">
    <span class="pp-idc-av">@include('components.avatar', ['name' => $e->name, 'url' => $e->avatarUrl(), 'tone' => 'pp-av-navy'])</span>
    <div class="pp-idc-id">
      <div class="pp-idc-name">{{ $e->name }}</div>
      <div class="pp-idc-pos">{{ $e->position?->name ?? '—' }}</div>
      <div class="pp-idc-org">{{ collect([$e->department?->name, $e->company?->name])->filter()->implode(' · ') }}</div>
    </div>
    <div class="pp-idc-actions">
      <a class="btn btn-sm btn-outline-primary" href="{{ route('directory.vcard', $e) }}">{{ __('Simpan kontak (.vcf)') }}</a>
      <button type="button" class="btn btn-sm btn-outline-secondary" data-pp-qr="{{ route('directory.qr', $e) }}">{{ __('Kode QR') }}</button>
      <button type="button" class="btn btn-sm btn-outline-secondary" id="ppCopyLink" data-url="{{ route('directory.show', $e) }}">{{ __('Salin tautan') }}</button>
      @if(auth()->user()->employee && auth()->user()->employee->id !== $e->id)
        <a class="btn btn-sm btn-outline-secondary" href="{{ route('kudos.index') }}">{{ __('Beri apresiasi') }}</a>
      @endif
    </div>
  </div>

  <div class="pp-idc-grid">
    <div><span>{{ __('Masa kerja') }}</span><strong>{{ $tenure ?? '—' }}</strong>@if($e->start_date)<small>{{ __('sejak') }} {{ $e->start_date->locale(app()->getLocale() === 'en' ? 'en' : 'id')->translatedFormat('j F Y') }}</small>@endif</div>
    <div><span>{{ __('Atasan langsung') }}</span>
      @if($e->manager)<strong><a href="{{ route('directory.show', $e->manager) }}">{{ $e->manager->name }}</a></strong><small>{{ $e->manager->position?->name }}</small>@else<strong>—</strong>@endif</div>
    <div><span>{{ __('Bawahan langsung') }}</span><strong>{{ $reports->count() }}</strong></div>
    @if($showContacts)
      <div><span>{{ __('Email') }}</span><strong>{{ $e->email ?: '—' }}</strong></div>
      <div><span>{{ __('Telepon') }}</span><strong>{{ $e->phone ?: ($e->office_phone ?: '—') }}</strong></div>
    @endif
  </div>

  @php $dirBadges = app(\App\Services\Badges::class)->for($e); @endphp
  @if(count($dirBadges))
  <div class="pp-idc-sec"><div class="pp-idc-h">{{ __('Lencana') }}</div><div>@foreach($dirBadges as $b)<span class="pp-badge-chip" title="{{ __($b['desc']) }}"><i>{{ $b['icon'] }}</i>{{ __($b['label']) }}</span>@endforeach</div></div>
  @endif
  @php $dirSkills = $e->skills()->orderBy('name')->get(); @endphp
  @if($dirSkills->isNotEmpty())
  <div class="pp-idc-sec"><div class="pp-idc-h">{{ __('Tanya saya tentang') }}</div>
    <div>@foreach($dirSkills as $sk)<a href="{{ route('directory.index', ['q' => $sk->name]) }}" class="pp-miss">{{ $sk->name }}</a>@endforeach</div></div>
  @endif
  @if($reports->isNotEmpty())
  <div class="pp-idc-sec"><div class="pp-idc-h">{{ __('Bawahan langsung') }}</div>
    <div class="pp-idc-people">@foreach($reports as $p)<a href="{{ route('directory.show', $p) }}" class="pp-idc-p">@include('components.avatar', ['name' => $p->name, 'url' => $p->avatarUrl(), 'tone' => ''])<span>{{ $p->name }}</span></a>@endforeach</div></div>
  @endif
  @if($peers->isNotEmpty())
  <div class="pp-idc-sec"><div class="pp-idc-h">{{ __('Rekan satu departemen') }}</div>
    <div class="pp-idc-people">@foreach($peers as $p)<a href="{{ route('directory.show', $p) }}" class="pp-idc-p">@include('components.avatar', ['name' => $p->name, 'url' => $p->avatarUrl(), 'tone' => 'pp-av-green'])<span>{{ $p->name }}</span></a>@endforeach</div></div>
  @endif
</div>
@endsection

@section('scripts')
<script>
document.getElementById('ppCopyLink').addEventListener('click', function () {
  var b = this, u = b.getAttribute('data-url');
  (navigator.clipboard ? navigator.clipboard.writeText(u) : Promise.reject()).then(function () { window.siproToast && window.siproToast(@json(__('Tautan disalin.')), 'success', 2); })
    .catch(function () { window.prompt(@json(__('Salin tautan:')), u); });
});
</script>
@endsection
