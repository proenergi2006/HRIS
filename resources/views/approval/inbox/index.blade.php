@extends('layouts.grain')
@section('title', __('Kotak Persetujuan'))

@section('content')
@include('components.notification')

<div class="card mb-3 mb-md-4">
  <div class="card-body">
    <div class="d-flex justify-content-between align-items-center mb-4">
      <div class="h3 mb-0">{{ __('Kotak Persetujuan') }}</div>
      <div>
        <a href="{{ route('approval.inbox.history') }}" class="btn btn-sm btn-outline-secondary">{{ __('Riwayat') }}</a>
        <a href="{{ route('approval.delegations.index') }}" class="btn btn-sm btn-outline-secondary">{{ __('Delegasi') }}</a>
      </div>
    </div>

    @if($steps->isEmpty())
      <p class="text-muted">{{ __('Tidak ada pengajuan yang menunggu persetujuan Anda.') }}</p>
    @else
      <form method="POST" action="{{ route('approval.inbox.bulk-approve') }}" id="ppBulk" data-pp-nofilter>@csrf
      <div class="pp-bulkbar" id="ppBulkBar" hidden>
        <span><strong id="ppBulkN">0</strong> {{ __('dipilih') }}</span>
        <button type="submit" class="btn btn-sm btn-primary">{{ __('Setujui terpilih') }}</button>
      </div>
      <div class="table-responsive">
        <table class="table table-sm" data-pp-nocols data-pp-nocsv>
          <thead class="thead-light">
            <tr><th style="width:34px"><input type="checkbox" id="ppBulkAll" aria-label="{{ __('Pilih semua') }}"></th><th>{{ __('Jenis') }}</th><th>{{ __('Ringkasan') }}</th><th>{{ __('Pengaju') }}</th><th>{{ __('Diajukan') }}</th><th style="width:130px">{{ __('Peran Anda') }}</th><th style="width:90px"></th></tr>
          </thead>
          <tbody>
          @foreach($steps as $step)
            <tr class="{{ $step->isOverdue() ? 'table-warning' : '' }}">
              <td class="align-middle"><input type="checkbox" name="steps[]" value="{{ $step->id }}" class="pp-bulk-cb" data-sum="{{ $step->request->type_label }}: {{ $step->request->summary }}"></td>
              <td class="align-middle"><span class="badge badge-info">{{ $step->request->type_label }}</span></td>
              <td class="align-middle">{{ $step->request->summary }}</td>
              <td class="align-middle small">{{ $step->request->requester?->name ?? '-' }}</td>
              <td class="align-middle small">{{ $step->request->submitted_at?->format('d/m/Y H:i') }}</td>
              <td class="align-middle small">{{ $step->approver_label }}{{ $step->approver_user_id !== auth()->id() && $step->approver_user_id ? ' (delegasi)' : '' }}</td>
              <td class="align-middle"><a href="{{ route('approval.inbox.show', $step) }}" class="btn btn-sm btn-primary">{{ __('Tinjau') }}</a></td>
            </tr>
          @endforeach
          </tbody>
        </table>
      </div>
      </form>
      <script>
      (function () {
        var f = document.getElementById('ppBulk'), all = document.getElementById('ppBulkAll'), bar = document.getElementById('ppBulkBar'), n = document.getElementById('ppBulkN');
        var cbs = function () { return Array.prototype.slice.call(f.querySelectorAll('.pp-bulk-cb')); };
        function sync() { var c = cbs().filter(function (x) { return x.checked; }).length; n.textContent = c; bar.hidden = c === 0; all.checked = c > 0 && c === cbs().length; }
        f.addEventListener('change', function (e) { if (e.target === all) { cbs().forEach(function (x) { x.checked = all.checked; }); } sync(); });
        f.addEventListener('submit', function (e) {
          var sel = cbs().filter(function (x) { return x.checked; });
          var msg = {!! json_encode(__('Setujui :n pengajuan berikut? Tindakan ini tidak bisa diurungkan.')) !!}.replace(':n', sel.length) + '\n\n' + sel.slice(0, 8).map(function (x) { return '• ' + x.getAttribute('data-sum'); }).join('\n') + (sel.length > 8 ? '\n… +' + (sel.length - 8) : '');
          if (!sel.length || !window.confirm(msg)) e.preventDefault();
        });
      })();
      </script>
    @endif
  </div>
</div>
@endsection
