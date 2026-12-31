<x-mail::message>
# Ringkasan SDM Mingguan

Halo {{ $name ?: 'Bapak/Ibu' }},

Berikut ringkasan SDM grup untuk periode **{{ $d['period'] }}**.

<x-mail::table>
| Indikator | Nilai |
|:----------|------:|
| Karyawan aktif | {{ $d['headcount'] }} |
| Bergabung minggu ini | {{ $d['joined']->count() }} |
| Keluar minggu ini | {{ $d['left']->count() }} |
| Sedang/akan cuti (7 hari) | {{ $d['onLeave'] }} |
| Tingkat alpha pekan lalu | {{ $d['alphaRate'] !== null ? number_format($d['alphaRate'], 1, ',', '.') . '%' : '—' }} |
| Persetujuan menunggu | {{ $d['approvalsPending'] }} |
</x-mail::table>

@if($d['contracts']->isNotEmpty() || $d['overdue'] > 0)
## Kontrak perlu perhatian

@if($d['overdue'] > 0)
**{{ $d['overdue'] }} kontrak sudah lewat** tetapi karyawan masih berstatus aktif.

@endif
@foreach($d['contracts'] as $c)
- {{ $c->name }} — berakhir {{ $c->contract_end_date->format('d M Y') }}
@endforeach

@endif
@if($d['birthdays']->isNotEmpty())
## Ulang tahun 7 hari ke depan

@foreach($d['birthdays'] as $b)
- {{ $b['name'] }} — {{ $b['date']->format('d M') }}
@endforeach

@endif
@if($d['joined']->isNotEmpty())
## Karyawan baru

@foreach($d['joined'] as $j)
- {{ $j->name }} — mulai {{ $j->start_date->format('d M Y') }}
@endforeach

@endif
<x-mail::button :url="route('dashboard')">
Buka Dashboard
</x-mail::button>

Terima kasih,<br>
{{ config('app.name') }}
</x-mail::message>
