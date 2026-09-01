@extends('layout.home')
@section('inti')
<div class="page-breadcrumb">
    <div class="row">
        <div class="col-12">
            <div class="d-flex align-items-center">
                <h4 class="page-title text-dark font-weight-bold">Pengaturan Global OBE</h4>
            </div>
        </div>
    </div>
</div>

<div class="container-fluid">
    <div class="row">
        <div class="col-md-8 col-12">
            <div class="card shadow-sm border-0" style="border-radius: 12px;">
                <div class="card-body p-4">
                    <h4 class="card-title text-dark font-weight-bold mb-4">
                        <i class="fas fa-cog text-primary mr-2"></i> Konfigurasi Sistem OBE
                    </h4>

                    @if(session('success'))
                        <div class="alert alert-success border-0 shadow-sm alert-dismissible fade show" role="alert" style="border-radius: 8px;">
                            <i class="fas fa-check-circle mr-2"></i> {{ session('success') }}
                            <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                                <span aria-hidden="true">&times;</span>
                            </button>
                        </div>
                    @endif

                    <form method="POST" action="{{ route('settings.store') }}">
                        @csrf
                        
                        <!-- 1. Tahun Ajaran Aktif -->
                        <div class="form-group mb-4">
                            <label class="font-weight-bold text-dark mb-1">Tahun Ajaran Aktif</label>
                            <select name="aktif_tahun_ajaran" class="form-control" required style="border-radius: 6px;">
                                @foreach($batchYears as $by)
                                    <option value="{{ $by['name'] }}" {{ $settings['aktif_tahun_ajaran'] == $by['name'] ? 'selected' : '' }}>
                                        {{ $by['name'] }}
                                    </option>
                                @endforeach
                            </select>
                            <small class="text-muted">Tahun ajaran aktif yang disinkronkan langsung dari SIAKAD.</small>
                        </div>

                        <!-- 2. Semester Aktif -->
                        <div class="form-group mb-4">
                            <label class="font-weight-bold text-dark mb-1">Semester Aktif</label>
                            <select name="aktif_semester" class="form-control" required style="border-radius: 6px;">
                                <option value="Ganjil" {{ $settings['aktif_semester'] == 'Ganjil' ? 'selected' : '' }}>Ganjil</option>
                                <option value="Genap" {{ $settings['aktif_semester'] == 'Genap' ? 'selected' : '' }}>Genap</option>
                            </select>
                            <small class="text-muted">Menentukan semester aktif perkuliahan saat ini.</small>
                        </div>

                        <!-- 3. Status Pengisian Nilai -->
                        <div class="form-group mb-4">
                            <label class="font-weight-bold text-dark d-block mb-2">Akses Pengisian Nilai Ujian (Dosen)</label>
                            <div class="custom-control custom-radio custom-control-inline">
                                <input type="radio" id="status_buka" name="status_pengisian_nilai" value="Buka" 
                                       class="custom-control-input" {{ $settings['status_pengisian_nilai'] == 'Buka' ? 'checked' : '' }}>
                                <label class="custom-control-label font-weight-medium text-dark" for="status_buka">
                                    <span class="badge badge-success px-2 py-1"><i class="fas fa-lock-open mr-1"></i> Buka</span> (Dosen Bebas Input/Edit Nilai)
                                </label>
                            </div>
                            <div class="custom-control custom-radio custom-control-inline d-block mt-2">
                                <input type="radio" id="status_kunci" name="status_pengisian_nilai" value="Kunci" 
                                       class="custom-control-input" {{ $settings['status_pengisian_nilai'] == 'Kunci' ? 'checked' : '' }}>
                                <label class="custom-control-label font-weight-medium text-dark" for="status_kunci">
                                    <span class="badge badge-danger px-2 py-1"><i class="fas fa-lock mr-1"></i> Kunci</span> (Kunci Aksi Simpan & Hapus Nilai)
                                </label>
                            </div>
                            <small class="text-muted d-block mt-2">Gunakan opsi "Kunci" jika batas waktu pengisian nilai semester berakhir untuk mengamankan data nilai OBE agar tidak dapat dimodifikasi oleh dosen.</small>
                        </div>

                        <!-- 4. Rumus Nilai Akhir Kuliah -->
                        <div class="form-group mb-4">
                            <label class="font-weight-bold text-dark d-block mb-2">Sumber / Rumus Perhitungan Nilai Akhir Kuliah</label>
                            <div class="custom-control custom-radio">
                                <input type="radio" id="rumus_obe" name="rumus_nilai_akhir" value="obe" 
                                       class="custom-control-input" {{ $settings['rumus_nilai_akhir'] == 'obe' ? 'checked' : '' }}>
                                <label class="custom-control-label font-weight-medium text-dark" for="rumus_obe">
                                    Hitung Otomatis dari Rata-rata Bobot Assessment OBE
                                </label>
                            </div>
                            <small class="text-muted d-block ml-4 mb-3">Sistem akan secara otomatis menghitung Nilai Akhir (NA) mata kuliah berdasarkan akumulasi bobot assessment Dosen (UTS, UAS, Tugas, Kuis, Presensi) dan menyimpannya ke database lokal sebelum didorong ke KHS SIAKAD.</small>

                            <div class="custom-control custom-radio mt-2">
                                <input type="radio" id="rumus_siakad" name="rumus_nilai_akhir" value="siakad" 
                                       class="custom-control-input" {{ $settings['rumus_nilai_akhir'] == 'siakad' ? 'checked' : '' }}>
                                <label class="custom-control-label font-weight-medium text-dark" for="rumus_siakad">
                                    Sinkronisasi Manual dari SIAKAD
                                </label>
                            </div>
                            <small class="text-muted d-block ml-4">Nilai Akhir (NA) mata kuliah tidak akan dihitung dari assessment, melainkan disinkronkan langsung dari data SIAKAD.</small>
                        </div>

                        <hr class="my-4">

                        <button type="submit" class="btn btn-primary btn-rounded btn-lg px-4 shadow-sm">
                            <i class="fas fa-save mr-1"></i> Simpan Konfigurasi
                        </button>
                    </form>
                </div>
            </div>
        </div>
        
        <!-- Info Help Panel (Right) -->
        <div class="col-md-4 col-12">
            <div class="card bg-light border-0 shadow-sm" style="border-radius: 12px;">
                <div class="card-body p-4">
                    <h5 class="font-weight-bold text-dark"><i class="fas fa-info-circle text-info mr-1"></i> Panduan Konfigurasi</h5>
                    <p class="small text-muted mt-3">
                        Halaman ini berfungsi sebagai dashboard kontrol bagi <strong>Kaprodi / Operator Akademik</strong> untuk mengatur parameter waktu pengisian nilai dan integrasi penilaian.
                    </p>
                    <p class="small text-muted">
                        Jika status pengisian nilai dikunci, seluruh input nilai spreadsheet dosen akan otomatis dikunci (Read-Only) demi keamanan validasi data.
                    </p>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
