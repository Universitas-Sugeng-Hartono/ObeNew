@extends('layout.home')
@section('inti')
<div class="page-breadcrumb">
    <div class="row">
        <div class="col-12">
            <div class="d-flex align-items-center justify-content-between">
                <h4 class="page-title text-dark font-weight-bold">Edit Capaian Pembelajaran Lulusan (CPL)</h4>
                <a href="{{ route('cpl.index') }}" class="btn btn-rounded btn-outline-secondary btn-sm px-3">
                    <i class="fas fa-arrow-left mr-1"></i> Kembali ke Daftar CPL
                </a>
            </div>
        </div>
    </div>
</div>

<div class="container-fluid">
    <div class="row">
        <div class="col-lg-8 col-12 mx-auto">
            <div class="card shadow-sm border-0" style="border-radius: 12px;">
                <div class="card-header bg-white border-bottom py-3">
                    <h5 class="card-title font-weight-bold text-dark mb-0">
                        <i class="fas fa-edit text-warning mr-2"></i> Edit Data CPL: <span style="color: #000000 !important;">{{ $cpl->kode_cpl }}</span>
                    </h5>
                </div>
                <div class="card-body p-4">
                    <form method="POST" action="{{ route('cpl.update', $cpl->id) }}">
                        @csrf
                        @method('PUT')
                        
                        <div class="form-group mb-3">
                            <label class="font-weight-bold text-dark">Program Studi <span class="text-danger">*</span></label>
                            <select id="program_id" name="program_id" class="form-control text-dark" required style="border-radius: 8px; color: #000000 !important;">
                                <option value="">-- Pilih Program Studi --</option>
                                @foreach ($programs as $prodi)
                                <option value="{{ $prodi->ID_PRODI }}" {{ $cpl->program_id == $prodi->ID_PRODI ? 'selected' : '' }}>
                                    {{ $prodi->NAMA_PRODI }}
                                </option>
                                @endforeach
                            </select>
                        </div>

                        <div class="form-group mb-3">
                            <label class="font-weight-bold text-dark">Kurikulum <span class="text-danger">*</span></label>
                            <select id="id_kurikulum" name="id_kurikulum" class="form-control text-dark" required style="border-radius: 8px; color: #000000 !important;">
                                <option value="">-- Pilih Kurikulum --</option>
                                @if(isset($kurikulums))
                                    @foreach ($kurikulums as $kur)
                                        <option value="{{ $kur->id }}" {{ ($cpl->id_kurikulum == $kur->id || $cpl->id_kurikulum == $kur->ID_KURIKULUM) ? 'selected' : '' }}>
                                            {{ $kur->NAMA_KURIKULUM }}
                                        </option>
                                    @endforeach
                                @endif
                            </select>
                        </div>

                        <div class="form-group mb-3">
                            <label class="font-weight-bold text-dark">Kode CPL <span class="text-danger">*</span></label>
                            <input type="text" name="kode_cpl" value="{{ $cpl->kode_cpl }}" class="form-control font-weight-bold text-dark" required style="border-radius: 8px; text-transform: uppercase; color: #000000 !important;">
                        </div>

                        <div class="form-group mb-4">
                            <label class="font-weight-bold text-dark">Deskripsi / Rumusan CPL <span class="text-danger">*</span></label>
                            <textarea name="deskripsi_cpl" class="form-control text-dark" rows="4" required style="border-radius: 8px; color: #000000 !important;">{{ $cpl->deskripsi_cpl }}</textarea>
                            <small class="form-text text-muted">
                                <i class="fas fa-info-circle mr-1 text-info"></i> Pemetaan bobot CPL ke Profil Lulusan (PL) dilakukan secara terpadu di menu <strong>Matriks CPL - PL</strong>.
                            </small>
                        </div>

                        <div class="d-flex justify-content-end" style="gap: 10px;">
                            <a href="{{ route('cpl.index') }}" class="btn btn-rounded btn-secondary px-4 font-weight-bold">Batal</a>
                            <button type="submit" class="btn btn-rounded btn-primary px-4 font-weight-bold">
                                <i class="fas fa-save mr-1"></i> Simpan Perubahan
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection