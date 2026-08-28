@extends('layout.home')

@push('scripts')
<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<style>
    .select2-container--default .select2-selection--single {
        height: 42px !important; border-radius: 6px !important;
        border: 1px solid #ced4da !important; padding: 5px 10px; font-size: 14px;
    }
    .select2-container--default .select2-selection--single .select2-selection__arrow { height: 40px !important; }
    .select2-container--default .select2-selection--single .select2-selection__rendered { line-height: 30px !important; color: #495057; }
    .select2-dropdown { border-radius: 6px !important; border: 1px solid #ced4da !important; }
    .select2-search__field { border-radius: 4px !important; border: 1px solid #ced4da !important; padding: 6px 10px !important; }
    .select2-container { width: 100% !important; }
    .select2-results__option { padding: 8px 12px; }
    .select2-results__option--highlighted { background-color: #007bff !important; }
</style>
<script>
$(document).ready(function() {
    $('#sel_nim').select2({
        placeholder: '🔍 Ketik nama atau NIM mahasiswa...',
        allowClear: true, width: '100%',
        language: { noResults: function() { return 'Mahasiswa tidak ditemukan'; } }
    });
    $('#sel_mk').select2({
        placeholder: '🔍 Ketik kode atau nama mata kuliah...',
        allowClear: true, width: '100%',
        language: { noResults: function() { return 'Mata kuliah tidak ditemukan'; } }
    });
    $('#sel_dosen').select2({
        placeholder: '-- Tidak Ditentukan --',
        allowClear: true, width: '100%',
        language: { noResults: function() { return 'Tidak ditemukan'; } }
    });
});
</script>
@endpush

@section('inti')
<div class="page-breadcrumb">
    <div class="row">
        <div class="col-12">
            <div class="d-flex align-items-center">
                <h4 class="page-title text-dark font-weight-bold">Edit Nilai Akhir Kuliah</h4>
            </div>
        </div>
    </div>
</div>

<div class="container-fluid">
    <div class="row justify-content-center">
        <div class="col-md-7 col-12">
            <div class="card shadow-sm border-0" style="border-radius: 12px;">
                <div class="card-body p-4">
                    <h4 class="card-title text-dark font-weight-bold mb-1">
                        <i class="fas fa-edit text-warning mr-2"></i> Edit Nilai Akhir
                    </h4>
                    <p class="text-muted small mb-4">Ubah nilai akhir (transkrip) mahasiswa di bawah ini.</p>

                    @if ($errors->any())
                        <div class="alert alert-danger border-0 mb-3" style="border-radius: 8px;">
                            <ul class="mb-0 pl-3">
                                @foreach ($errors->all() as $err)<li>{{ $err }}</li>@endforeach
                            </ul>
                        </div>
                    @endif

                    {{-- Info Card --}}
                    <div class="alert alert-light border mb-4" style="border-radius: 8px;">
                        <p class="mb-1 small text-muted">Data yang sedang diedit:</p>
                        <strong class="text-dark">{{ $nilai->nim }} — {{ $nilai->mahasiswas->nama ?? 'Mahasiswa tidak ditemukan' }}</strong><br>
                        <span class="badge badge-light-primary text-primary mt-1">{{ $nilai->kode_mk }}</span>
                        <span class="text-muted small ml-1">{{ $nilai->matkuls->nama_mk ?? '' }}</span>
                        &nbsp;|&nbsp; Nilai saat ini: <strong>{{ $nilai->nilai }}</strong>
                    </div>

                    <form method="POST" action="{{ route('nilai.update', $nilai->id) }}">
                        @csrf
                        @method('PUT')

                        {{-- Mahasiswa --}}
                        <div class="form-group">
                            <label class="font-weight-bold text-dark">Mahasiswa <span class="text-danger">*</span></label>
                            <select id="sel_nim" name="nim" class="form-control" required>
                                <option value="">-- Pilih Mahasiswa --</option>
                                @foreach ($mahasiswa as $p)
                                    <option value="{{ $p->nim }}" {{ $nilai->nim == $p->nim ? 'selected' : '' }}>
                                        {{ $p->nim }} — {{ $p->nama }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        {{-- Mata Kuliah --}}
                        <div class="form-group">
                            <label class="font-weight-bold text-dark">Mata Kuliah <span class="text-danger">*</span></label>
                            <select id="sel_mk" name="kode_mk" class="form-control" required>
                                <option value="">-- Pilih Mata Kuliah --</option>
                                @foreach ($matkul as $p)
                                    <option value="{{ $p->kode_mk }}" {{ $nilai->kode_mk == $p->kode_mk ? 'selected' : '' }}>
                                        {{ $p->kode_mk }} — {{ $p->nama_mk }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        {{-- Nilai Akhir --}}
                        <div class="form-group">
                            <label class="font-weight-bold text-dark">Nilai Akhir (0 – 100) <span class="text-danger">*</span></label>
                            <input type="number" name="nilai" step="0.01" min="0" max="100"
                                   value="{{ old('nilai', $nilai->nilai) }}"
                                   class="form-control" required style="border-radius: 6px;">
                        </div>

                        {{-- Tahun Ajaran --}}
                        <div class="form-group">
                            <label class="font-weight-bold text-dark">Tahun Ajaran <span class="text-danger">*</span></label>
                            <input type="text" name="tahun_ajaran"
                                   value="{{ old('tahun_ajaran', $nilai->tahun_ajaran) }}"
                                   class="form-control" required placeholder="Contoh: 2023/2024"
                                   style="border-radius: 6px;">
                        </div>

                        {{-- Dosen (Opsional) --}}
                        <div class="form-group">
                            <label class="font-weight-bold text-dark">
                                Dosen Pengampu <small class="text-muted font-weight-normal">(opsional)</small>
                            </label>
                            <select id="sel_dosen" name="id_dosen_mata_kuliah" class="form-control">
                                <option value="">-- Tidak Ditentukan --</option>
                                @foreach ($dosenmatkul as $p)
                                    <option value="{{ $p->id }}" {{ $nilai->id_dosen_mata_kuliah == $p->id ? 'selected' : '' }}>
                                        @if($p->dosens) {{ $p->dosens->nama ?? "ID #{$p->id}" }} @else ID #{{ $p->id }} @endif
                                        @if($p->matkuls) — {{ $p->matkuls->kode_mk ?? '' }} @endif
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <hr class="my-4">
                        <div class="d-flex">
                            <button type="submit" class="btn btn-warning btn-rounded px-4">
                                <i class="fas fa-save mr-1"></i> Simpan Perubahan
                            </button>
                            <a href="{{ route('nilai.index') }}" class="btn btn-secondary btn-rounded px-4 ml-2">
                                <i class="fas fa-arrow-left mr-1"></i> Kembali
                            </a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection