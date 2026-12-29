@extends('layouts.grain')
                @section('title', __('Data Karyawan'))
                
                @section('content')
                @include('components.notification')
                
                <nav class="d-none d-md-block" aria-label="breadcrumb">
                <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
                <li class="breadcrumb-item active">{{ __('Data Karyawan') }}</li>
                </ol>
                </nav>
                
                <div class="mb-3 mb-md-4 d-flex justify-content-between align-items-center flex-wrap" style="gap:.5rem">
                <h1 class="h3 mb-0">{{ __('Data Karyawan') }}</h1>
                <div class="d-flex flex-wrap" style="gap:.5rem">
                  <a href="{{ route('appraisal.departments.index') }}" class="btn btn-outline-secondary">
                    <i class="gd-layers mr-1"></i> {{ __('Departemen') }}
                  </a>
                  <a href="{{ route('appraisal.positions.index') }}" class="btn btn-outline-secondary">
                    <i class="gd-layers mr-1"></i> {{ __('Jabatan') }}
                  </a>
                  <a href="{{ route('appraisal.employees.import.form') }}" class="btn btn-outline-primary">
                    <i class="gd-upload mr-1"></i> {{ __('Import Excel') }}
                  </a>
                  <a href="{{ route('laporan.export.karyawan') }}" class="btn btn-outline-secondary">
                    <i class="gd-download mr-1"></i> {{ __('Export Excel') }}
                  </a>
                  <a href="{{ route('appraisal.employees.create') }}" class="btn btn-primary">{{ __('Tambah Karyawan') }}</a>
                </div>
                </div>

                <form method="GET" class="form-row align-items-end mb-3">
                  <div class="form-group col-auto mb-0">
                    <label class="small font-weight-bold">{{ __('Filter Perusahaan') }}</label>
                    <select name="company_id" class="form-control form-control-sm" onchange="siproClearEmpState(); this.form.submit()">
                      <option value="">{{ __('Semua Perusahaan') }}</option>
                      @foreach($companies as $c)
                        <option value="{{ $c->id }}" {{ request('company_id') == $c->id ? 'selected' : '' }}>
                          {{ $c->short_name ?? $c->name }}
                        </option>
                      @endforeach
                    </select>
                  </div>
                  <div class="form-group col-auto mb-0 ml-2">
                    <label class="small font-weight-bold">{{ __('Filter Branch') }}</label>
                    <select name="branch_id" class="form-control form-control-sm" onchange="siproClearEmpState(); this.form.submit()">
                      <option value="">{{ __('Semua Branch') }}</option>
                      @foreach($branches as $b)
                        <option value="{{ $b->id }}" {{ request('branch_id') == $b->id ? 'selected' : '' }}>
                          {{ $b->name }}
                        </option>
                      @endforeach
                    </select>
                  </div>
                  @if(request('company_id') || request('branch_id'))
                  <div class="form-group col-auto mb-0 ml-2">
                    <a href="{{ route('appraisal.employees.index') }}" class="btn btn-sm btn-outline-secondary" onclick="siproClearEmpState()">{{ __('Reset') }}</a>
                  </div>
                  @endif
                </form>

                <div class="card"><div class="card-body pp-dt">
                <div class="table-responsive-xl">
                <table id="dt-employees" class="table table-hover mb-0 pp-table-dense">
                <thead>
                <tr>
                <th class="font-weight-semi-bold border-top-0 py-2"></th>
                <th class="font-weight-semi-bold border-top-0 py-2">#</th>
                <th class="font-weight-semi-bold border-top-0 py-2">{{ __('Nama') }}</th>
                <th class="font-weight-semi-bold border-top-0 py-2">{{ __('Perusahaan') }}</th>
                <th class="font-weight-semi-bold border-top-0 py-2">{{ __('Branch') }}</th>
                <th class="font-weight-semi-bold border-top-0 py-2">{{ __('Dept / LOB') }}</th>
                <th class="font-weight-semi-bold border-top-0 py-2">{{ __('Jabatan') }}</th>
                <th class="font-weight-semi-bold border-top-0 py-2">{{ __('Level') }}</th>
                <th class="font-weight-semi-bold border-top-0 py-2">{{ __('Status') }}</th>
                <th class="font-weight-semi-bold border-top-0 py-2">{{ __('Kontrak Berakhir') }}</th>
                <th class="font-weight-semi-bold border-top-0 py-2">{{ __('Aksi') }}</th>
                </tr>
                </thead>
                <tbody>
                @foreach($employees as $employee)
                <tr>
                <td class="py-2">
                  <div class="rounded-circle d-flex align-items-center justify-content-center overflow-hidden"
                       style="width:28px;height:28px;background:#eef1f5">
                    @if($employee->photo)
                      <img src="{{ route('appraisal.employees.photo', $employee) }}" style="width:100%;height:100%;object-fit:cover">
                    @else
                      <i class="gd-user" style="font-size:13px;color:#9ca3af"></i>
                    @endif
                  </div>
                </td>
                <td class="py-2">{{ $loop->iteration }}</td>
                <td class="py-2 font-weight-bold" style="min-width:150px">{{ $employee->name }}</td>
                <td class="py-2">
                  @if($employee->company)
                    <span class="badge badge-secondary" style="font-size:.75rem">{{ $employee->company->short_name ?? $employee->company->name }}</span>
                  @else
                    <span class="text-muted">-</span>
                  @endif
                </td>
                <td class="py-2">{{ $employee->branchLocation->name ?? ($employee->branch ?: '-') }}</td>
                <td class="py-2" style="min-width:170px">
                {{ $employee->department->name ?? '-' }}
                @if($employee->lob) <small class="text-muted">/ {{ $employee->lob }}</small>@endif
                </td>
                <td class="py-2">{{ $employee->position->name ?? '-' }}</td>
                <td class="py-2">
                @if($employee->level)
                <span class="badge badge-info">{{ $employee->level->name }}</span>
                @else
                <span class="text-muted">-</span>
                @endif
                </td>
                <td class="py-2 text-nowrap">
                @if($employee->is_active)
                <span class="badge badge-success">{{ __('Aktif') }}</span>
                @else
                <span class="badge badge-secondary">{{ __('Nonaktif') }}</span>
                @endif
                <small class="text-muted ml-1">{{ $employee->employment_status_label }}</small>
                </td>
                <td class="py-2">
                @if($employee->employment_status === 'contract' && $employee->contract_end_date)
                    @php $sisa = now()->diffInDays($employee->contract_end_date, false); @endphp
                    @if($sisa < 0)
                        <span class="badge badge-danger">Berakhir {{ $employee->contract_end_date->format('d/m/Y') }}</span>
                    @elseif($sisa <= 14)
                        <span class="badge badge-danger">{{ $employee->contract_end_date->format('d/m/Y') }}</span>
                        <br><small class="text-danger font-weight-bold">{{ __(':sisa hari lagi', ['sisa' => $sisa]) }}</small>
                    @elseif($sisa <= 60)
                        <span class="badge badge-warning">{{ $employee->contract_end_date->format('d/m/Y') }}</span>
                        <br><small class="text-warning">{{ __(':sisa hari lagi', ['sisa' => $sisa]) }}</small>
                    @else
                        <span class="text-muted">{{ $employee->contract_end_date->format('d/m/Y') }}</span>
                    @endif
                @else
                    <span class="text-muted">—</span>
                @endif
                </td>
                <td class="py-2 text-nowrap">
                <a href="{{ route('appraisal.employees.show', $employee) }}" class="link-dark d-inline-block mr-2" title="{{ __('Profil') }}">
                <i class="gd-eye icon-text"></i>
                </a>
                <a href="{{ route('appraisal.employees.edit', $employee) }}" class="link-dark d-inline-block mr-2" title="{{ __('Edit') }}">
                <i class="gd-pencil icon-text"></i>
                </a>
                <a href="{{ route('appraisal.employees.documents.index', $employee) }}" class="link-dark d-inline-block mr-2" title="{{ __('Dokumen') }}">
                <i class="gd-file icon-text"></i>
                </a>
                <a href="#" class="link-dark d-inline-block"
                data-confirm="Hapus karyawan &ldquo;{{ $employee->name }}&rdquo;? Data yang terkait juga akan ikut terhapus."
                data-confirm-title="{{ __('Hapus Karyawan') }}"
                data-form="del-emp-{{ $employee->id }}">
                <i class="gd-trash icon-text"></i>
                </a>
                <form id="del-emp-{{ $employee->id }}" action="{{ route('appraisal.employees.destroy', $employee) }}" method="POST" class="d-none">
                @csrf @method('DELETE')
                </form>
                </td>
                </tr>
                @endforeach
                </tbody>
                </table>
                </div>
                </div></div>
                @endsection
                
                @section('scripts')
                <script>
                  // Ingat halaman/urutan/pencarian tabel (stateSave) supaya setelah buka detail/edit
                  // lalu kembali, posisi tetap di halaman yang sama. Direset saat ganti filter.
                  var empDt;
                  function siproClearEmpState() { if (empDt) { empDt.state.clear(); } }
                  $(function(){
                    empDt = $('#dt-employees').DataTable({
                      language: window.siproDtLang,
                      order: [[2,'asc']],
                      columnDefs: [{orderable:false,targets:[0,3,-1]}],
                      stateSave: true,
                      stateDuration: 60 * 60 * 8
                    });
                  });
                </script>
                @endsection
                