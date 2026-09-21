@extends('layout.home')

@section('inti')
<div class="page-breadcrumb">
    <div class="row">
        <div class="col-12">
            <div class="d-flex align-items-center justify-content-between">
                <div>
                    <h4 class="page-title text-dark font-weight-bold mb-1">
                        <i class="fas fa-edit text-warning mr-2"></i> Edit Profil Lulusan (PL)
                    </h4>
                    <p class="text-muted small mb-0">Perbarui data Profil Lulusan: <strong class="text-dark">{{ strtoupper($pl->kode_pl) }}</strong></p>
                </div>
                <a href="{{ route('pl.index') }}" class="btn btn-rounded btn-outline-secondary btn-sm px-3 shadow-sm font-weight-bold">
                    <i class="fas fa-arrow-left mr-1"></i> Kembali ke Daftar PL
                </a>
            </div>
        </div>
    </div>
</div>

<div class="container-fluid mt-3">
    <div class="row">
        <div class="col-lg-8 col-12 mx-auto">
            <div class="card shadow-sm border-0" style="border-radius: 12px; overflow: hidden;">
                <div class="card-header bg-white border-bottom py-3">
                    <h5 class="card-title font-weight-bold text-dark mb-0">
                        <i class="fas fa-graduation-cap text-primary mr-2"></i> Form Ubah Profil Lulusan: <span class="badge px-3 py-1 font-weight-bold text-white ml-1" style="background-color: #1e293b; border-radius: 6px;">{{ strtoupper($pl->kode_pl) }}</span>
                    </h5>
                </div>
                <div class="card-body p-4">
                    @if (isset($errors) && $errors->any())
                        <div class="alert alert-danger alert-dismissible fade show font-weight-bold" role="alert" style="border-radius: 8px;">
                            <ul class="mb-0 pl-3">
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                            <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                                <span aria-hidden="true">&times;</span>
                            </button>
                        </div>
                    @endif

                    <form method="POST" action="{{ route('pl.update', $pl->id) }}">
                        @csrf
                        @method('PUT')
                        
                        <div class="row">
                            <div class="col-md-6 form-group mb-3">
                                <label class="font-weight-bold text-dark">Program Studi <span class="text-danger">*</span></label>
                                <select name="program_id" class="form-control" required style="border-radius: 8px;">
                                    <option value="">-- Pilih Program Studi --</option>
                                    @foreach ($program as $p)
                                        <option value="{{ $p->ID_PRODI }}" {{ old('program_id', $pl->program_id) == $p->ID_PRODI ? 'selected' : '' }}>
                                            {{ $p->NAMA_PRODI }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="col-md-6 form-group mb-3">
                                <label class="font-weight-bold text-dark">Kurikulum <span class="text-danger">*</span></label>
                                <select name="id_kurikulum" class="form-control" required style="border-radius: 8px;">
                                    <option value="">-- Pilih Kurikulum --</option>
                                    @foreach ($kurikulum as $k)
                                        <option value="{{ $k->id }}" {{ (old('id_kurikulum', $pl->id_kurikulum) == $k->id || old('id_kurikulum', $pl->id_kurikulum) == $k->ID_KURIKULUM) ? 'selected' : '' }}>
                                            {{ $k->NAMA_KURIKULUM }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-6 form-group mb-3">
                                <label class="font-weight-bold text-dark">Kode PL <span class="text-danger">*</span></label>
                                <input type="text" name="kode_pl" class="form-control font-weight-bold text-dark" 
                                       value="{{ old('kode_pl', $pl->kode_pl) }}" required 
                                       style="border-radius: 8px; text-transform: uppercase;">
                                <small class="form-text text-muted">Contoh: PL-1, PL-2, PL-3.</small>
                            </div>

                            <div class="col-md-6 form-group mb-3">
                                <label class="font-weight-bold text-dark">Jenis Profil Lulusan <span class="text-danger">*</span></label>
                                <select name="jenis_pl" class="form-control" required style="border-radius: 8px;">
                                    <option value="">-- Pilih Jenis PL --</option>
                                    <option value="Prodi" {{ old('jenis_pl', $pl->jenis_pl) == 'Prodi' ? 'selected' : '' }}>Program Studi (Kekhususan Prodi)</option>
                                    <option value="Fakultas" {{ old('jenis_pl', $pl->jenis_pl) == 'Fakultas' ? 'selected' : '' }}>Fakultas</option>
                                    <option value="Universitas" {{ old('jenis_pl', $pl->jenis_pl) == 'Universitas' ? 'selected' : '' }}>Universitas (Institusi)</option>
                                </select>
                            </div>
                        </div>

                        <div class="form-group mb-3">
                            <label class="font-weight-bold text-dark">Deskripsi / Rumusan Profil Lulusan <span class="text-danger">*</span></label>
                            <textarea name="deskripsi_pl" class="form-control text-dark" rows="3" required 
                                      style="border-radius: 8px;">{{ old('deskripsi_pl', $pl->deskripsi_pl) }}</textarea>
                        </div>

                        <div class="form-group mb-4">
                            <label class="font-weight-bold text-dark">Capaian / Target Kemampuan Profil <span class="text-danger">*</span></label>
                            <textarea name="capaian_pl" class="form-control text-dark" rows="3" required 
                                      style="border-radius: 8px;">{{ old('capaian_pl', $pl->capaian_pl) }}</textarea>
                        </div>

                        <div class="alert alert-light border font-weight-medium text-secondary mb-4" style="border-radius: 8px; font-size: 12.5px;">
                            <i class="fas fa-info-circle text-primary mr-1"></i>
                            Pemetaan bobot ke Capaian Pembelajaran Lulusan (CPL) dilakukan secara terpadu di menu <strong>Matriks CPL - PL</strong>.
                        </div>

                        <div class="d-flex justify-content-end" style="gap: 10px;">
                            <a href="{{ route('pl.index') }}" class="btn btn-rounded btn-secondary px-4 font-weight-bold">Batal</a>
                            <button type="submit" class="btn btn-rounded btn-primary px-4 font-weight-bold shadow-sm">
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