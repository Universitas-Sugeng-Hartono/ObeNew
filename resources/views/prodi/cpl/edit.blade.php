@extends('layout.home')

@section('inti')
<div class="page-breadcrumb">
    <div class="row">
        <div class="col-12">
            <div class="d-flex align-items-center justify-content-between">
                <div>
                    <h4 class="page-title text-dark font-weight-bold mb-1">
                        <i class="fas fa-edit text-warning mr-2"></i> Edit Capaian Pembelajaran Lulusan (CPL)
                    </h4>
                    <p class="text-muted small mb-0">Perbarui data CPL: <strong class="text-dark">{{ strtoupper($cpl->kode_cpl) }}</strong></p>
                </div>
                <a href="{{ route('cpl.index') }}" class="btn btn-rounded btn-outline-secondary btn-sm px-3 shadow-sm font-weight-bold">
                    <i class="fas fa-arrow-left mr-1"></i> Kembali ke Daftar CPL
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
                        <i class="fas fa-list-ol text-primary mr-2"></i> Form Ubah CPL: <span class="badge px-3 py-1 font-weight-bold text-white ml-1" style="background-color: #0f172a; border-radius: 6px;">{{ strtoupper($cpl->kode_cpl) }}</span>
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

                    <form method="POST" action="{{ route('cpl.update', $cpl->id) }}">
                        @csrf
                        @method('PUT')
                        
                        <div class="row">
                            <div class="col-md-6 form-group mb-3">
                                <label class="font-weight-bold text-dark">Program Studi <span class="text-danger">*</span></label>
                                <select id="program_id" name="program_id" class="form-control" required style="border-radius: 8px;">
                                    <option value="">-- Pilih Program Studi --</option>
                                    @foreach ($programs as $prodi)
                                        <option value="{{ $prodi->ID_PRODI }}" {{ old('program_id', $cpl->program_id) == $prodi->ID_PRODI ? 'selected' : '' }}>
                                            {{ $prodi->NAMA_PRODI }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="col-md-6 form-group mb-3">
                                <label class="font-weight-bold text-dark">Kurikulum <span class="text-danger">*</span></label>
                                <select id="id_kurikulum" name="id_kurikulum" class="form-control" required style="border-radius: 8px;">
                                    <option value="">-- Pilih Kurikulum --</option>
                                    @if(isset($kurikulums))
                                        @foreach ($kurikulums as $kur)
                                            <option value="{{ $kur->id }}" {{ (old('id_kurikulum', $cpl->id_kurikulum) == $kur->id || old('id_kurikulum', $cpl->id_kurikulum) == $kur->ID_KURIKULUM) ? 'selected' : '' }}>
                                                {{ $kur->NAMA_KURIKULUM }}
                                            </option>
                                        @endforeach
                                    @endif
                                </select>
                            </div>
                        </div>

                        <div class="form-group mb-3">
                            <label class="font-weight-bold text-dark">Kode CPL <span class="text-danger">*</span></label>
                            <input type="text" name="kode_cpl" value="{{ old('kode_cpl', $cpl->kode_cpl) }}" 
                                   class="form-control font-weight-bold text-dark" required 
                                   style="border-radius: 8px; text-transform: uppercase;">
                        </div>

                        <div class="form-group mb-4">
                            <label class="font-weight-bold text-dark">Deskripsi / Rumusan Capaian Pembelajaran Lulusan (CPL) <span class="text-danger">*</span></label>
                            <textarea name="deskripsi_cpl" class="form-control text-dark" rows="4" required 
                                      style="border-radius: 8px;">{{ old('deskripsi_cpl', $cpl->deskripsi_cpl) }}</textarea>
                        </div>

                        <div class="alert alert-light border font-weight-medium text-secondary mb-4" style="border-radius: 8px; font-size: 12.5px;">
                            <i class="fas fa-info-circle text-primary mr-1"></i>
                            Pemetaan bobot CPL ke Profil Lulusan (PL) dilakukan secara terpadu di menu <strong>Matriks CPL - PL</strong>.
                        </div>

                        <div class="d-flex justify-content-end" style="gap: 10px;">
                            <a href="{{ route('cpl.index') }}" class="btn btn-rounded btn-secondary px-4 font-weight-bold">Batal</a>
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