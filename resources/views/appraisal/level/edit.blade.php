@extends('layouts.grain')
@section('title', $level->id ? 'Edit Level' : 'Tambah Level')

@section('content')
@include('components.notification')

<div class="card mb-3 mb-md-4">
    <div class="card-body">
        <nav class="d-none d-md-block" aria-label="breadcrumb">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
                <li class="breadcrumb-item"><a href="{{ route('appraisal.levels.index') }}">{{ __('Level Jabatan') }}</a></li>
                <li class="breadcrumb-item active">{{ $level->id ? 'Edit' : 'Tambah' }}</li>
            </ol>
        </nav>

        <div class="mb-3 mb-md-4">
            <div class="h3 mb-0">{{ $level->id ? 'Edit Level: ' . $level->name : 'Tambah Level Jabatan' }}</div>
        </div>

        <form method="POST" action="{{ $level->id ? route('appraisal.levels.update', $level) : route('appraisal.levels.store') }}">
            @csrf
            @if($level->id) @method('PUT') @endif

            <div class="form-row">
                <div class="form-group col-12 col-md-5">
                    <label for="name">{{ __('Nama Level') }} <span class="text-danger">*</span></label>
                    <input type="text" id="name" name="name"
                           class="form-control{{ $errors->has('name') ? ' is-invalid' : '' }}"
                           value="{{ old('name', $level->name) }}" placeholder="{{ __('cth: SPV, Manager') }}">
                    @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="form-group col-12 col-md-4">
                    <label for="description">{{ __('Deskripsi') }}</label>
                    <input type="text" id="description" name="description"
                           class="form-control{{ $errors->has('description') ? ' is-invalid' : '' }}"
                           value="{{ old('description', $level->description) }}" placeholder="{{ __('Opsional') }}">
                    @error('description')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="form-group col-12 col-md-3">
                    <label for="rank">{{ __('Urutan Tingkatan') }}</label>
                    <input type="number" id="rank" name="rank" min="1" max="99"
                           class="form-control{{ $errors->has('rank') ? ' is-invalid' : '' }}"
                           value="{{ old('rank', $level->rank) }}" placeholder="{{ __('1 = paling senior') }}">
                    <small class="text-muted">{{ __('Dipakai untuk urutan di Struktur Organisasi. Angka lebih kecil = lebih senior/di atas.') }}</small>
                    @error('rank')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
            </div>

            <div class="d-flex justify-content-between mt-2">
                <a href="{{ route('appraisal.levels.index') }}" class="btn btn-secondary">{{ __('Batal') }}</a>
                <button type="submit" class="btn btn-primary">{{ $level->id ? 'Simpan Perubahan' : 'Tambah Level' }}</button>
            </div>
        </form>
    </div>
</div>
@endsection
