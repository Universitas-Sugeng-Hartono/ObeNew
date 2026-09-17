@extends('layout.home')
@section('inti')
<div class="page-breadcrumb">
    <div class="row">
        <div class="col-12">
            <div class="d-flex align-items-center justify-content-between">
                <h4 class="page-title text-dark font-weight-bold">Tambah Capaian Pembelajaran Lulusan (CPL)</h4>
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
                        <i class="fas fa-plus-circle text-primary mr-2"></i> Form Input CPL Baru
                    </h5>
                </div>
                <div class="card-body p-4">
                    <form method="POST" action="{{ route('cpl.store') }}">
                        @csrf
                        
                        <div class="form-group mb-3">
                            <label class="font-weight-bold text-dark">Program Studi <span class="text-danger">*</span></label>
                            <select id="program_id" name="program_id" class="form-control" required style="border-radius: 8px;">
                                @if(count($programs) > 1)
                                    <option value="">-- Pilih Program Studi --</option>
                                @endif
                                @foreach ($programs as $prodi)
                                    <option value="{{ $prodi->ID_PRODI }}" {{ count($programs) == 1 ? 'selected' : '' }}>{{ $prodi->NAMA_PRODI }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="form-group mb-3">
                            <label class="font-weight-bold text-dark">Kurikulum <span class="text-danger">*</span></label>
                            <select id="id_kurikulum" name="id_kurikulum" class="form-control" required style="border-radius: 8px;">
                                <option value="">-- Pilih Kurikulum --</option>
                                @if(isset($kurikulums))
                                    @foreach ($kurikulums as $kur)
                                        <option value="{{ $kur->id }}" {{ (isset($selectedKurikulum) && ($selectedKurikulum == $kur->id || $selectedKurikulum == $kur->ID_KURIKULUM)) ? 'selected' : '' }}>{{ $kur->NAMA_KURIKULUM }}</option>
                                    @endforeach
                                @endif
                            </select>
                        </div>

                        <div class="form-group mb-3">
                            <label class="font-weight-bold text-dark">Kode CPL <span class="text-danger">*</span></label>
                            <input type="text" name="kode_cpl" class="form-control font-weight-bold text-dark" placeholder="Contoh: CPL-1" required style="border-radius: 8px; text-transform: uppercase; color: #000000 !important;">
                            <small class="form-text text-muted">Gunakan format standar seperti CPL-1, CPL-2, dst.</small>
                        </div>

                        <div class="form-group mb-4">
                            <label class="font-weight-bold text-dark">Deskripsi / Rumusan CPL <span class="text-danger">*</span></label>
                            <textarea name="deskripsi_cpl" class="form-control text-dark" rows="4" placeholder="Tuliskan rumusan lengkap Capaian Pembelajaran Lulusan..." required style="border-radius: 8px; color: #000000 !important;"></textarea>
                            <small class="form-text text-muted">
                                <i class="fas fa-info-circle mr-1 text-info"></i> Pemetaan bobot CPL ke Profil Lulusan (PL) dilakukan secara terpadu di menu <strong>Matriks CPL - PL</strong>.
                            </small>
                        </div>

                        <div class="d-flex justify-content-end" style="gap: 10px;">
                            <a href="{{ route('cpl.index') }}" class="btn btn-rounded btn-secondary px-4 font-weight-bold">Batal</a>
                            <button type="submit" class="btn btn-rounded btn-primary px-4 font-weight-bold">
                                <i class="fas fa-save mr-1"></i> Simpan CPL
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection