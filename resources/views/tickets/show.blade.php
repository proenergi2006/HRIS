@extends('layouts.grain')
@section('title', $ticket->subject)

@section('content')
@include('components.notification')
<div class="mb-3">
  <a class="small" href="{{ $isOwner ? route('tickets.index') : route('tickets.manage') }}">&lsaquo; {{ $isOwner ? __('Tiket HR') : __('Kelola tiket (HR)') }}</a>
  <div class="h3 mb-1">{{ $ticket->subject }}</div>
  <div class="small text-muted">
    <span class="badge badge-{{ \App\Models\HrTicket::$badges[$ticket->status] ?? 'secondary' }}">{{ $ticket->statusLabel() }}</span>
    · {{ $ticket->categoryLabel() }} · {{ $ticket->employee?->name }} · {{ $ticket->created_at->format('d/m/Y H:i') }}
    @if($ticket->assignee) · {{ __('Ditangani') }}: {{ $ticket->assignee->name }}@endif
    @if($ticket->isActive() && $ticket->due_at) · <span class="{{ $ticket->isOverdue() ? 'text-danger font-weight-bold' : '' }}">{{ __('Batas jawab') }} {{ $ticket->due_at->format('d/m/Y') }}</span>@endif
  </div>
</div>

<div class="card mb-3"><div class="card-body" style="white-space:pre-wrap">{{ $ticket->body }}</div></div>

@foreach($replies as $r)
  @php $mine = $r->user_id === auth()->id(); @endphp
  <div class="card mb-2 {{ $r->is_internal ? 'border-warning' : '' }}"><div class="card-body py-2">
    <div class="small text-muted mb-1"><strong>{{ $r->user?->name ?? '—' }}</strong> · {{ $r->created_at->format('d/m/Y H:i') }}
      @if($r->is_internal)<span class="badge badge-warning ml-1">{{ __('Catatan internal') }}</span>@endif</div>
    <div style="white-space:pre-wrap">{{ $r->body }}</div>
  </div></div>
@endforeach

@if($ticket->status !== 'closed')
<div class="card mt-3"><div class="card-body">
  <form method="POST" action="{{ route('tickets.reply', $ticket) }}">
    @csrf
    @if($macros->isNotEmpty() && $isHr && ! $isOwner)
    <div class="form-group mb-2"><select class="form-control form-control-sm" style="max-width:320px" id="macroPick"><option value="">{{ __('Sisipkan balasan cepat…') }}</option>@foreach($macros as $m)<option value="{{ $m->id }}" data-body="{{ str_replace('{nama}', explode(' ', trim($ticket->employee?->name ?? ''))[0] ?? '', $m->body) }}">{{ $m->title }}</option>@endforeach</select></div>
    @endif
    <div class="form-group mb-2"><textarea name="body" id="replyBody" rows="3" class="form-control" maxlength="4000" required placeholder="{{ __('Tulis balasan…') }}"></textarea></div>
    <div class="d-flex align-items-center flex-wrap" style="gap:.75rem">
      <button class="btn btn-primary btn-sm">{{ __('Kirim balasan') }}</button>
      @if($isHr && ! $isOwner)
        <label class="small mb-0"><input type="checkbox" name="internal" value="1"> {{ __('Catatan internal (tidak terlihat pemohon)') }}</label>
      @endif
    </div>
  </form>
  <div class="d-flex mt-3 pt-3 border-top flex-wrap" style="gap:.5rem">
    @if($isHr && ! $isOwner)
      @foreach(['in_progress' => __('Tandai diproses'), 'resolved' => __('Tandai selesai')] as $st => $lbl)
        @if($ticket->status !== $st)
        <form method="POST" action="{{ route('tickets.status', $ticket) }}" class="m-0">@csrf<input type="hidden" name="status" value="{{ $st }}"><button class="btn btn-sm btn-outline-secondary">{{ $lbl }}</button></form>
        @endif
      @endforeach
    @endif
    <form method="POST" action="{{ route('tickets.close', $ticket) }}" class="m-0" onsubmit="return confirm('{{ __('Tutup tiket ini?') }}')">@csrf<button class="btn btn-sm btn-outline-secondary">{{ __('Tutup tiket') }}</button></form>
  </div>
</div></div>
@endif
@endsection

@section('scripts')
<script>
var mp = document.getElementById('macroPick');
if (mp) mp.addEventListener('change', function () {
  var o = mp.options[mp.selectedIndex]; if (!o.value) return;
  var t = document.getElementById('replyBody'); t.value = (t.value ? t.value + '\n' : '') + o.getAttribute('data-body'); t.focus(); mp.selectedIndex = 0;
});
</script>
@endsection
