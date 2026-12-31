@php $e = $node['e']; $has = $node['kids']->isNotEmpty(); @endphp
<li>
    <div class="pp-tn {{ $has ? 'has-kids' : '' }}" data-name="{{ \Illuminate\Support\Str::lower($e->name . ' ' . ($e->position?->name ?? '') . ' ' . ($e->department?->name ?? '')) }}">
        @include('components.avatar', ['name' => $e->name, 'url' => $e->avatarUrl(), 'tone' => 'pp-av-navy'])
        <div class="pp-tn-txt">
            @if($canOpen)<a class="pp-tn-name" href="{{ route('appraisal.employees.show', $e) }}">{{ $e->name }}</a>@elseif(\Illuminate\Support\Facades\Route::has('directory.show'))<a class="pp-tn-name" href="{{ route('directory.show', $e) }}">{{ $e->name }}</a>@else<span class="pp-tn-name">{{ $e->name }}</span>@endif
            <span class="pp-tn-pos">{{ $e->position?->name ?? '—' }}</span>
            @if($e->department)<span class="pp-tn-dept">{{ $e->department->name }}</span>@endif
        </div>
        @if($has)<button type="button" class="pp-tn-tog" data-tog aria-label="{{ __('Lipat/buka bawahan') }}" title="{{ __('Lipat/buka bawahan') }}">{{ $node['kids']->count() }}<small>/{{ $node['total'] }}</small></button>@endif
    </div>
    @if($has)
    <ul>
        @foreach($node['kids'] as $kid)
            @include('appraisal.reporting-tree._node', ['node' => $kid])
        @endforeach
    </ul>
    @endif
</li>
