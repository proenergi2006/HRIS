@extends('layouts.grain')
@section('title', $requisition->id ? 'Edit Requisition' : 'Requisition Baru')

@section('content')
@include('components.notification')

<div class="mb-3"><a href="{{ route('recruitment.requisitions.index') }}" class="text-muted small"><i class="gd-angle-left"></i> {{ __('Kembali') }}</a></div>

<div class="h3 mb-4">{{ $requisition->id ? 'Edit Requisition' : 'Job Requisition Baru' }}</div>

<div class="card">
  <div class="card-body">
    <form method="POST" action="{{ $requisition->id ? route('recruitment.requisitions.update', $requisition) : route('recruitment.requisitions.store') }}">
      @if($requisition->id) @method('PUT') @endif
      @csrf

      <div class="form-row">
        <div class="form-group col-md-6">
          <label>{{ __('Judul Posisi') }} <span class="text-danger">*</span></label>
          <input type="text" name="title" class="form-control @error('title') is-invalid @enderror"
                 value="{{ old('title', $requisition->title) }}" placeholder="{{ __('mis. Staff Accounting') }}" required>
          @error('title')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>
        <div class="form-group col-md-3">
          <label>{{ __('Perusahaan') }} <span class="text-danger">*</span></label>
          <select name="company_id" class="form-control @error('company_id') is-invalid @enderror" required>
            @foreach($companies as $c)
              <option value="{{ $c->id }}" @selected(old('company_id', $requisition->company_id) == $c->id)>{{ $c->short_name ?? $c->name }}</option>
            @endforeach
          </select>
        </div>
        <div class="form-group col-md-3">
          <label>{{ __('Headcount Diminta') }} <span class="text-danger">*</span></label>
          <input type="number" name="headcount_requested" min="1" class="form-control @error('headcount_requested') is-invalid @enderror"
                 value="{{ old('headcount_requested', $requisition->headcount_requested ?? 1) }}" required>
        </div>
      </div>

      <div class="form-row">
        <div class="form-group col-md-4">
          <label>{{ __('Tipe Permintaan') }} <span class="text-danger">*</span></label>
          <select name="request_type" id="req-type" class="form-control @error('request_type') is-invalid @enderror" required>
            @foreach(\App\Models\JobRequisition::$typeLabels as $val => $lbl)
              <option value="{{ $val }}" @selected(old('request_type', $requisition->request_type ?? 'replacement') === $val)>{{ $lbl }}</option>
            @endforeach
          </select>
          @error('request_type')<div class="invalid-feedback">{{ $message }}</div>@enderror
          <small class="form-text text-muted">
            <strong>{{ __('Pengganti') }}</strong>{{ __(': isi kekosongan karena karyawan keluar (tidak menambah headcount).') }}
            <strong>{{ __('Tambahan / Posisi Baru') }}</strong>{{ __(': menambah headcount — wajib ada kuota Rencana Manpower.') }}
          </small>
        </div>
        <div class="form-group col-md-5" data-when="additional new_position">
          <label>{{ __('Rencana Manpower (MPP)') }} <span class="text-danger">*</span></label>
          <select name="manpower_plan_id" id="req-mpp" class="form-control @error('manpower_plan_id') is-invalid @enderror">
            <option value="">{{ __('-- Pilih rencana yang disetujui --') }}</option>
            @foreach($manpowerPlans as $mp)
              @php $sisa = $mp->remainingBudget(); @endphp
              <option value="{{ $mp->id }}" data-company="{{ $mp->company_id }}" data-sisa="{{ $sisa }}"
                      @selected(old('manpower_plan_id', $requisition->manpower_plan_id) == $mp->id)>
                {{ $mp->company?->short_name ?? $mp->company?->name }} · {{ $mp->scopeLabel() }} · {{ $mp->periodLabel() }}
                — rencana {{ $mp->planned_headcount }}, sisa kuota {{ $sisa }}
              </option>
            @endforeach
          </select>
          @error('manpower_plan_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
          <small class="form-text text-muted" id="req-mpp-hint">{{ __('Hanya rencana berstatus') }} <em>{{ __('Disetujui') }}</em> {{ __('untuk perusahaan yang dipilih.') }}</small>
        </div>
        <div class="form-group col-md-5" data-when="replacement">
          <label>{{ __('Karyawan yang Digantikan') }}</label>
          <select name="replaces_employee_id" id="req-replaces" class="form-control">
            <option value="">{{ __('-- Pilih (opsional) --') }}</option>
            @foreach($replaceableEmployees as $emp)
              <option value="{{ $emp->id }}" @selected(old('replaces_employee_id', $requisition->replaces_employee_id) == $emp->id)>{{ $emp->name }}</option>
            @endforeach
          </select>
          <small class="form-text text-muted">{{ __('Karyawan resign/pindah yang posisinya diisi ulang.') }}</small>
        </div>
      </div>

      <div class="form-row">
        <div class="form-group col-md-3">
          <label>{{ __('Departemen') }}</label>
          <select name="department_id" class="form-control req-department">
            <option value="">{{ __('-- Pilih --') }}</option>
            @foreach($departments as $d)
              <option value="{{ $d->id }}" @selected(old('department_id', $requisition->department_id) == $d->id)>{{ $d->name }}</option>
            @endforeach
          </select>
        </div>
        <div class="form-group col-md-3">
          <label>{{ __('Section') }}</label>
          <select name="section_id" class="form-control req-section">
            <option value="">{{ __('-- Pilih --') }}</option>
            @foreach($sections as $s)
              <option value="{{ $s->id }}" data-department="{{ $s->department_id }}" @selected(old('section_id', $requisition->section_id) == $s->id)>{{ $s->name }}</option>
            @endforeach
          </select>
        </div>
        <div class="form-group col-md-3">
          <label>{{ __('Isi Jabatan Kosong Existing') }}</label>
          <select name="position_id" class="form-control">
            <option value="">{{ __('-- Jabatan Baru --') }}</option>
            @foreach($positions as $p)
              <option value="{{ $p->id }}" @selected(old('position_id', $requisition->position_id) == $p->id)>{{ $p->name }}</option>
            @endforeach
          </select>
        </div>
        <div class="form-group col-md-3">
          <label>{{ __('Tipe Karyawan') }}</label>
          <select name="employment_type_id" class="form-control">
            <option value="">{{ __('-- Pilih --') }}</option>
            @foreach($employmentTypes as $et)
              <option value="{{ $et->id }}" @selected(old('employment_type_id', $requisition->employment_type_id) == $et->id)>{{ $et->name }}</option>
            @endforeach
          </select>
        </div>
      </div>

      <div class="form-row">
        <div class="form-group col-md-3">
          <label>{{ __('Target Tanggal Bergabung') }}</label>
          <input type="date" name="target_join_date" class="form-control"
                 value="{{ old('target_join_date', optional($requisition->target_join_date)->format('Y-m-d')) }}">
        </div>
      </div>

      <div class="form-group">
        <label>{{ __('Alasan / Justifikasi') }}</label>
        <textarea name="reason" rows="3" class="form-control">{{ old('reason', $requisition->reason) }}</textarea>
      </div>

      <div class="d-flex justify-content-between mt-3">
        <a href="{{ route('recruitment.requisitions.index') }}" class="btn btn-secondary">{{ __('Batal') }}</a>
        <button type="submit" class="btn btn-primary">{{ $requisition->id ? 'Simpan Perubahan' : 'Simpan Draft' }}</button>
      </div>
    </form>
  </div>
</div>

<script>
(function () {
  // ── Toggle field per tipe permintaan + filter MPP per company ──────────
  var typeSel = document.getElementById('req-type');
  var mppSel  = document.getElementById('req-mpp');
  var compSel = document.querySelector('select[name="company_id"]');

  function applyType() {
    var t = typeSel.value;
    document.querySelectorAll('[data-when]').forEach(function (el) {
      var show = el.getAttribute('data-when').split(' ').indexOf(t) !== -1;
      el.style.display = show ? '' : 'none';
      el.querySelectorAll('select, input').forEach(function (f) { f.disabled = !show; });
    });
    if (mppSel) mppSel.required = (t === 'additional' || t === 'new_position');
  }

  function filterMpp() {
    if (!mppSel || !compSel) return;
    var cid = compSel.value, cur = mppSel.value, ok = false;
    Array.from(mppSel.options).forEach(function (opt) {
      if (!opt.value) return;
      var vis = opt.dataset.company === cid;
      opt.hidden = !vis;
      if (opt.value === cur && vis) ok = true;
    });
    if (!ok) mppSel.value = '';
  }

  if (typeSel) {
    applyType(); filterMpp();
    typeSel.addEventListener('change', applyType);
    if (compSel) compSel.addEventListener('change', filterMpp);
  }
})();

(function () {
  var deptSelect = document.querySelector('.req-department');
  var secSelect  = document.querySelector('.req-section');
  if (!deptSelect || !secSelect) return;

  function filterSections() {
    var deptId = deptSelect.value;
    var current = secSelect.value;
    var stillValid = false;
    Array.from(secSelect.options).forEach(function (opt) {
      if (!opt.value) return;
      var visible = !deptId || opt.dataset.department === deptId;
      opt.hidden = !visible;
      if (opt.value === current && visible) stillValid = true;
    });
    if (!stillValid) secSelect.value = '';
  }

  filterSections();
  deptSelect.addEventListener('change', filterSections);
})();
</script>
@endsection
