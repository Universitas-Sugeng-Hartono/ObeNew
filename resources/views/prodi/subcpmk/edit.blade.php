@extends('layout.home')
@section('inti')
<div class="page-breadcrumb">
    <div class="row">
        <div class="col-12">
            <div class="d-flex align-items-center">
                <h4 class="page-title">Ubah Data Sub CPMK</h4>
            </div>
        </div>
    </div>
</div>

<div class="container-fluid">
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-body">
                    <h4 class="card-title">Ubah Sub CPMK</h4>
                    <form method="POST" action="{{ route('subcpmk.update', $subcpmk->id) }}">
                        @if ($errors->any())
                            <div class="alert alert-danger">
                                <ul>
                                    @foreach ($errors->all() as $error)
                                        <li>{{ $error }}</li>
                                    @endforeach
                                </ul>
                            </div>
                        @endif
                        @csrf
                        @method('PUT')
                        <div class="form-group mb-3">
                            <label>Program Studi</label>
                            <!-- Hanya bisa read-only untuk edit, meminimalisir salah relasi -->
                            <input type="hidden" name="program_id" value="{{ $subcpmk->program_id }}">
                            <input type="text" class="form-control" value="{{ $subcpmk->prodis->NAMA_PRODI ?? '-' }}" readonly>
                        </div>
                        <div class="form-group mb-3">
                            <label>Mata Kuliah</label>
                            <input type="text" class="form-control" value="{{ $subcpmk->cpmks && $subcpmk->cpmks->matkuls->isNotEmpty() ? $subcpmk->cpmks->matkuls->first()->kode_mk . ' - ' . $subcpmk->cpmks->matkuls->first()->nama_mk : '-' }}" readonly>
                        </div>
                        <div class="form-group mb-3">
                            <label>CPMK Induk</label>
                            <input type="hidden" name="id_cpmk" value="{{ $subcpmk->id_cpmk }}">
                            <input type="text" class="form-control" value="{{ $subcpmk->cpmks->kode_cpmk ?? '-' }} - {{ $subcpmk->cpmks->deskripsi ?? '-' }}" readonly>
                        </div>
                        <div class="form-group mb-3">
                            <label>Kode Sub CPMK</label>
                            <input type="text" name="kode_sub_cpmk" class="form-control" value="{{ $subcpmk->kode_sub_cpmk }}" required>
                        </div>
                        <div class="form-group mb-3">
                            <label class="font-weight-bold">Bobot Sub-CPMK terhadap CPMK Induk (%)</label>
                            @php
                                $bVal = $subcpmk->bobot !== null ? (float)$subcpmk->bobot : null;
                                if ($bVal !== null && $bVal <= 1) $bVal = $bVal * 100;
                            @endphp
                            <input type="number" step="0.01" min="0" max="100" name="bobot" class="form-control" value="{{ $bVal !== null ? number_format($bVal, 0) : '' }}" placeholder="Contoh: 20%, 25%, 30%">
                            <small class="text-muted">Kosongkan untuk memakai pola standar OBE (20%, 25%, 25%, 30%).</small>
                        </div>
                        <div class="form-group mb-3">
                            <label>Deskripsi Sub CPMK</label>
                            <textarea name="deskripsi" class="form-control" rows="3" required>{{ $subcpmk->deskripsi }}</textarea>
                        </div>
                        <div class="form-group">
                            <button type="submit" class="btn btn-rounded btn-primary mb-3">Simpan</button>
                            <a href="{{ route('subcpmk.index') }}" class="btn btn-rounded btn-secondary mb-3">Kembali</a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
