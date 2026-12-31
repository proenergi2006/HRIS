@if(\App\Models\Reaction::ready())
@php
    $rx = $summary ?? [];
@endphp
<div class="pp-rx" data-pp-rx data-type="{{ $type }}" data-id="{{ $id }}">
    @foreach(\App\Models\Reaction::EMOJIS as $em)
        @php $r = $rx[$em] ?? ['n' => 0, 'me' => false]; @endphp
        <button type="button" class="pp-rx-btn {{ $r['me'] ? 'is-me' : '' }}" data-emoji="{{ $em }}" aria-pressed="{{ $r['me'] ? 'true' : 'false' }}"><span>{{ $em }}</span><b>{{ $r['n'] ?: '' }}</b></button>
    @endforeach
</div>
@endif
