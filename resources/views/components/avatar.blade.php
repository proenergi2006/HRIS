@php $tone = $tone ?? ''; @endphp
<span class="pp-av {{ $tone }}">@if(!empty($url))<img src="{{ $url }}" alt="" loading="lazy" onerror="this.remove()">@endif<span class="pp-av-i">{{ \App\Models\Employee::initialsOf($name ?? '') }}</span></span>
