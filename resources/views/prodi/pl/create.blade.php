@extends('layout.home')

@section('inti')
<div class="page-breadcrumb">
    <div class="row">
        <div class="col-12">
            <div class="d-flex align-items-center justify-content-between">
                <div>
                    <h4 class="page-title text-dark font-weight-bold mb-1">
                        <i class="fas fa-plus-circle text-primary mr-2"></i> Tambah Profil Lulusan (PL)
                    </h4>
                    <p class="text-muted small mb-0">Tambahkan profil lulusan baru untuk kurikulum dan program studi aktif.</p>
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
                        <i class="fas fa-graduation-cap text-primary mr-2"></i> Form Input Profil Lulusan Baru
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

                    <form method="POST" action="{{ route('pl.store') }}">
                        @csrf
                        
                        <div class="row">
                            <div class="col-md-6 form-group mb-3">
                                <label class="font-weight-bold text-dark">Program Studi <span class="text-danger">*</span></label>
                                @php
                                    $userProdiId = session('siakad_user_prodi_id') ?? (auth()->check() ? (auth()->user()->id_prodi ?? auth()->user()->program_id) : null);
                                @endphp
                                <select name="program_id" class="form-control" required style="border-radius: 8px;">
                                    @if(count($program) > 1)
                                        <option value="">-- Pilih Program Studi --</option>
                                    @endif
                                    @foreach ($program as $p)
                                        <option value="{{ $p->ID_PRODI }}" {{ old('program_id', request('program_id', $userProdiId)) == $p->ID_PRODI ? 'selected' : '' }}>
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
                                        <option value="{{ $k->id }}" {{ (old('id_kurikulum', request('id_kurikulum', $selectedKurikulum)) == $k->id || old('id_kurikulum', request('id_kurikulum', $selectedKurikulum)) == $k->ID_KURIKULUM) ? 'selected' : '' }}>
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
                                       placeholder="Contoh: PL-1" value="{{ old('kode_pl') }}" required 
                                       style="border-radius: 8px; text-transform: uppercase;">
                                <small class="form-text text-muted">Gunakan format terstandar seperti PL-1, PL-2, PL-3.</small>
                            </div>

                            <div class="col-md-6 form-group mb-3">
                                <label class="font-weight-bold text-dark">Jenis Profil Lulusan <span class="text-danger">*</span></label>
                                <select name="jenis_pl" class="form-control" required style="border-radius: 8px;">
                                    <option value="">-- Pilih Jenis PL --</option>
                                    <option value="Prodi" {{ old('jenis_pl') == 'Prodi' ? 'selected' : '' }}>Program Studi (Kekhususan Prodi)</option>
                                    <option value="Fakultas" {{ old('jenis_pl') == 'Fakultas' ? 'selected' : '' }}>Fakultas</option>
                                    <option value="Universitas" {{ old('jenis_pl') == 'Universitas' ? 'selected' : '' }}>Universitas (Institusi)</option>
                                </select>
                            </div>
                        </div>

                        <div class="form-group mb-3">
                            <label class="font-weight-bold text-dark">Deskripsi / Rumusan Profil Lulusan <span class="text-danger">*</span></label>
                            <textarea name="deskripsi_pl" class="form-control text-dark" rows="3" 
                                      placeholder="Tuliskan rumusan peran/profesi lulusan di dunia kerja/masyarakat..." required 
                                      style="border-radius: 8px;">{{ old('deskripsi_pl') }}</textarea>
                            <small class="form-text text-muted">Contoh: Mampu merancang arsitektur sistem informasi enterprise berbasis cloud.</small>
                        </div>

                        <div class="form-group mb-4">
                            <label class="font-weight-bold text-dark">Capaian / Target Kemampuan Profil <span class="text-danger">*</span></label>
                            <textarea name="capaian_pl" class="form-control text-dark" rows="3" 
                                      placeholder="Tuliskan target kompetensi kerja yang dibuktikan oleh profil ini..." required 
                                      style="border-radius: 8px;">{{ old('capaian_pl') }}</textarea>
                        </div>

                        <div class="alert alert-light border font-weight-medium text-secondary mb-4" style="border-radius: 8px; font-size: 12.5px;">
                            <i class="fas fa-info-circle text-primary mr-1"></i>
                            Setelah Profil Lulusan (PL) disimpan, pemetaan bobot ke Capaian Pembelajaran Lulusan (CPL) dilakukan secara terpadu di menu <strong>Matriks CPL - PL</strong>.
                        </div>

                        <div class="d-flex justify-content-end" style="gap: 10px;">
                            <a href="{{ route('pl.index') }}" class="btn btn-rounded btn-secondary px-4 font-weight-bold">Batal</a>
                            <button type="submit" class="btn btn-rounded btn-primary px-4 font-weight-bold shadow-sm">
                                <i class="fas fa-save mr-1"></i> Simpan Profil Lulusan
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection