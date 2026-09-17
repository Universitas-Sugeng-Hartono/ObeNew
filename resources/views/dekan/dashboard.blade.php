@extends('layout.home')
@section('inti')
<div class="page-breadcrumb">
    <div class="row">
        <div class="col-7 align-self-center">
            <h3 class="page-title text-truncate text-dark font-weight-medium mb-1">
                Halo, {{ session('siakad_user_name', 'Bapak/Ibu Dekan') }}
            </h3>
            <div class="d-flex align-items-center">
                <nav aria-label="breadcrumb">
                    <ol class="breadcrumb m-0 p-0">
                        <li class="breadcrumb-item"><a href="/home">Dashboard Dekan</a></li>
                        <li class="breadcrumb-item active" aria-current="page">{{ $fakultasShort ?? 'Fakultas' }}</li>
                    </ol>
                </nav>
            </div>
        </div>
        <div class="col-5 align-self-center text-end">
            <span class="badge bg-primary px-3 py-2 fs-6 rounded-pill shadow-sm">
                <i data-feather="award" class="feather-icon me-1" style="width: 16px; height: 16px;"></i>
                {{ $fakultasShort ?? 'Dekan' }}
            </span>
        </div>
    </div>
</div>

<!-- ============================================================== -->
<!-- Container fluid  -->
<!-- ============================================================== -->
<div class="container-fluid">
    <!-- Banner Fakultas -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="card border-0 shadow-sm text-white" style="background: linear-gradient(135deg, #1e3c72 0%, #2a5298 100%); border-radius: 14px;">
                <div class="card-body p-4">
                    <div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between">
                        <div class="mb-3 mb-md-0">
                            <span class="badge bg-light text-primary font-weight-bold px-3 py-1 mb-2 rounded-pill text-uppercase">
                                Ringkasan Eksekutif Fakultas
                            </span>
                            <h2 class="text-white font-weight-bold mb-1">{{ $fakultasName ?? 'Fakultas Universitas Sugeng Hartono' }}</h2>
                            <p class="text-white-50 mb-0">
                                Monitoring implementasi Kurikulum Outcome-Based Education (OBE), pemetaan CPL/CPMK, dan evaluasi capaian prodi.
                            </p>
                        </div>
                        <div class="d-flex gap-2">
                            <a href="/evaluasi-cpl" class="btn btn-light text-primary font-weight-medium px-3 shadow-sm">
                                <i data-feather="bar-chart-2" style="width: 16px; height: 16px;" class="me-1"></i> Evaluasi CPL
                            </a>
                            <a href="/statisik" class="btn btn-outline-light font-weight-medium px-3">
                                <i data-feather="pie-chart" style="width: 16px; height: 16px;" class="me-1"></i> Analisis & Statistik
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Stat Cards -->
    <div class="row">
        <!-- Card 1: Total Prodi -->
        <div class="col-sm-6 col-lg-3">
            <div class="card border-0 shadow-sm" style="border-radius: 12px;">
                <div class="card-body">
                    <div class="d-flex align-items-center">
                        <div>
                            <h2 class="text-dark mb-1 font-weight-bold">{{ count($prodis ?? []) }}</h2>
                            <h6 class="text-muted font-weight-normal mb-0">Program Studi</h6>
                        </div>
                        <div class="ms-auto">
                            <span class="btn btn-light-info text-info btn-circle d-flex align-items-center justify-content-center" style="width: 48px; height: 48px; border-radius: 12px; background: rgba(23, 162, 184, 0.12);">
                                <i data-feather="grid" class="text-info"></i>
                            </span>
                        </div>
                    </div>
                    <div class="mt-3 text-muted font-12">
                        <span class="text-success font-weight-bold">100%</span> di bawah naungan {{ $fakultasShort ?? 'Fakultas' }}
                    </div>
                </div>
            </div>
        </div>

        <!-- Card 2: Total Mata Kuliah -->
        <div class="col-sm-6 col-lg-3">
            <div class="card border-0 shadow-sm" style="border-radius: 12px;">
                <div class="card-body">
                    <div class="d-flex align-items-center">
                        <div>
                            <h2 class="text-dark mb-1 font-weight-bold">{{ $totalMatkul ?? 0 }}</h2>
                            <h6 class="text-muted font-weight-normal mb-0">Mata Kuliah OBE</h6>
                        </div>
                        <div class="ms-auto">
                            <span class="btn btn-light-primary text-primary btn-circle d-flex align-items-center justify-content-center" style="width: 48px; height: 48px; border-radius: 12px; background: rgba(95, 118, 232, 0.12);">
                                <i data-feather="book-open" class="text-primary"></i>
                            </span>
                        </div>
                    </div>
                    <div class="mt-3 text-muted font-12">
                        <a href="/matkul?mode=obe" class="text-primary text-decoration-none">
                            Kelola Parameter OBE <i data-feather="arrow-right" style="width: 12px; height: 12px;"></i>
                        </a>
                    </div>
                </div>
            </div>
        </div>

        <!-- Card 3: Total Mahasiswa -->
        <div class="col-sm-6 col-lg-3">
            <div class="card border-0 shadow-sm" style="border-radius: 12px;">
                <div class="card-body">
                    <div class="d-flex align-items-center">
                        <div>
                            <h2 class="text-dark mb-1 font-weight-bold">{{ $totalMahasiswa ?? ($datas['data']['jml_mhs'] ?? 0) }}</h2>
                            <h6 class="text-muted font-weight-normal mb-0">Total Mahasiswa</h6>
                        </div>
                        <div class="ms-auto">
                            <span class="btn btn-light-success text-success btn-circle d-flex align-items-center justify-content-center" style="width: 48px; height: 48px; border-radius: 12px; background: rgba(40, 167, 69, 0.12);">
                                <i data-feather="users" class="text-success"></i>
                            </span>
                        </div>
                    </div>
                    <div class="mt-3 text-muted font-12">
                        <a href="/mahasiswa" class="text-success text-decoration-none">
                            Lihat Data Mahasiswa <i data-feather="arrow-right" style="width: 12px; height: 12px;"></i>
                        </a>
                    </div>
                </div>
            </div>
        </div>

        <!-- Card 4: Total CPL Terdaftar -->
        <div class="col-sm-6 col-lg-3">
            <div class="card border-0 shadow-sm" style="border-radius: 12px;">
                <div class="card-body">
                    <div class="d-flex align-items-center">
                        <div>
                            <h2 class="text-dark mb-1 font-weight-bold">{{ $totalCpl ?? 0 }}</h2>
                            <h6 class="text-muted font-weight-normal mb-0">Total Butir CPL</h6>
                        </div>
                        <div class="ms-auto">
                            <span class="btn btn-light-warning text-warning btn-circle d-flex align-items-center justify-content-center" style="width: 48px; height: 48px; border-radius: 12px; background: rgba(255, 193, 7, 0.15);">
                                <i data-feather="target" class="text-warning"></i>
                            </span>
                        </div>
                    </div>
                    <div class="mt-3 text-muted font-12">
                        <a href="/cpl" class="text-warning text-decoration-none">
                            Lihat Rincian CPL <i data-feather="arrow-right" style="width: 12px; height: 12px;"></i>
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Tabel Daftar Program Studi di Fakultas -->
    <div class="row mt-3">
        <div class="col-12">
            <div class="card border-0 shadow-sm" style="border-radius: 12px;">
                <div class="card-body">
                    <div class="d-flex align-items-center justify-content-between mb-3">
                        <div>
                            <h4 class="card-title text-dark font-weight-bold mb-1">Daftar Program Studi & Implementasi OBE</h4>
                            <p class="card-subtitle text-muted mb-0">Status profil lulusan (PL), CPL, dan mata kuliah per prodi di naungan {{ $fakultasShort ?? 'Fakultas' }}</p>
                        </div>
                    </div>
                    <div class="table-responsive">
                        <table class="table table-hover table-striped align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th class="border-0 text-center" style="width: 60px;">No</th>
                                    <th class="border-0">Nama Program Studi</th>
                                    <th class="border-0 text-center">Jml Matkul</th>
                                    <th class="border-0 text-center">Jml PL</th>
                                    <th class="border-0 text-center">Jml CPL</th>
                                    <th class="border-0 text-center">Status Pemetaan</th>
                                    <th class="border-0 text-center" style="width: 220px;">Aksi Dekan</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($prodis as $idx => $p)
                                <tr>
                                    <td class="text-center font-weight-bold text-muted">{{ $idx + 1 }}</td>
                                    <td>
                                        <div class="font-weight-bold text-dark fs-6">{{ $p->NAMA_PRODI }}</div>
                                        <small class="text-muted">Kode ID: {{ $p->ID_PRODI }}</small>
                                    </td>
                                    <td class="text-center">
                                        <span class="badge bg-light text-dark px-2 py-1 font-12 border">
                                            {{ $p->matkul_count ?? 0 }} MK
                                        </span>
                                    </td>
                                    <td class="text-center">
                                        <span class="badge bg-light text-primary px-2 py-1 font-12 border">
                                            {{ $p->pl_count ?? 0 }} PL
                                        </span>
                                    </td>
                                    <td class="text-center">
                                        <span class="badge bg-light text-info px-2 py-1 font-12 border">
                                            {{ $p->cpl_count ?? 0 }} CPL
                                        </span>
                                    </td>
                                    <td class="text-center">
                                        @if(($p->cpl_count ?? 0) > 0 && ($p->matkul_count ?? 0) > 0)
                                            <span class="badge bg-success font-12 text-white rounded-pill px-3 py-1">
                                                <i data-feather="check-circle" style="width: 12px; height: 12px;" class="me-1"></i> Aktif
                                            </span>
                                        @else
                                            <span class="badge bg-warning font-12 text-dark rounded-pill px-3 py-1">
                                                <i data-feather="alert-circle" style="width: 12px; height: 12px;" class="me-1"></i> Pengisian Data
                                            </span>
                                        @endif
                                    </td>
                                    <td class="text-center">
                                        <div class="btn-group btn-group-sm">
                                            <a href="/evaluasi-cpl?program_id={{ $p->ID_PRODI }}" class="btn btn-outline-primary" title="Lihat Evaluasi CPL">
                                                <i data-feather="trending-up" style="width: 14px; height: 14px;"></i> Evaluasi
                                            </a>
                                            <a href="/mkcpl?program_id={{ $p->ID_PRODI }}" class="btn btn-outline-info" title="Lihat Matriks MK-CPL">
                                                <i data-feather="grid" style="width: 14px; height: 14px;"></i> Matriks
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                                @empty
                                <tr>
                                    <td colspan="7" class="text-center py-4 text-muted">
                                        Belum ada data program studi yang terdaftar untuk fakultas ini.
                                    </td>
                                </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Pintasan Menu Cepat Dekan -->
    <div class="row mt-2">
        <div class="col-md-4 mb-3">
            <div class="card border-0 shadow-sm h-100" style="border-radius: 12px;">
                <div class="card-body">
                    <div class="d-flex align-items-center mb-3">
                        <div class="btn btn-light-primary text-primary me-3 p-3 rounded-circle">
                            <i data-feather="award" style="width: 24px; height: 24px;"></i>
                        </div>
                        <div>
                            <h5 class="card-title text-dark font-weight-bold mb-0">Profil Lulusan & CPL</h5>
                            <small class="text-muted">Kelola & pantau target kompetensi</small>
                        </div>
                    </div>
                    <p class="text-muted font-13">
                        Lihat capaian pembelajaran lulusan (CPL), profil lulusan (PL), dan pemetaan matriks CPL-PL untuk semua prodi.
                    </p>
                    <div class="d-flex gap-2">
                        <a href="/pl" class="btn btn-sm btn-outline-primary">Profil Lulusan</a>
                        <a href="/cpl" class="btn btn-sm btn-outline-primary">Daftar CPL</a>
                        <a href="/cplpl" class="btn btn-sm btn-outline-primary">Matriks CPL-PL</a>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-md-4 mb-3">
            <div class="card border-0 shadow-sm h-100" style="border-radius: 12px;">
                <div class="card-body">
                    <div class="d-flex align-items-center mb-3">
                        <div class="btn btn-light-success text-success me-3 p-3 rounded-circle">
                            <i data-feather="layers" style="width: 24px; height: 24px;"></i>
                        </div>
                        <div>
                            <h5 class="card-title text-dark font-weight-bold mb-0">Matriks Kurikulum & MK</h5>
                            <small class="text-muted">Struktur pembobotan OBE</small>
                        </div>
                    </div>
                    <p class="text-muted font-13">
                        Pantau distribusi bobot CPL ke Mata Kuliah (MK-CPL) dan CPMK serta evaluasi CPMK per program studi.
                    </p>
                    <div class="d-flex gap-2">
                        <a href="/mkcpl" class="btn btn-sm btn-outline-success">MK-CPL</a>
                        <a href="/cpmk" class="btn btn-sm btn-outline-success">CPMK</a>
                        <a href="/cpmkcpl" class="btn btn-sm btn-outline-success">CPL-CPMK</a>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-md-4 mb-3">
            <div class="card border-0 shadow-sm h-100" style="border-radius: 12px;">
                <div class="card-body">
                    <div class="d-flex align-items-center mb-3">
                        <div class="btn btn-light-warning text-warning me-3 p-3 rounded-circle">
                            <i data-feather="check-square" style="width: 24px; height: 24px;"></i>
                        </div>
                        <div>
                            <h5 class="card-title text-dark font-weight-bold mb-0">Nilai & Portofolio</h5>
                            <small class="text-muted">Hasil evaluasi pembelajaran</small>
                        </div>
                    </div>
                    <p class="text-muted font-13">
                        Pantau nilai asesmen mahasiswa, portofolio per kelas, dan nilai akhir mata kuliah se-fakultas.
                    </p>
                    <div class="d-flex gap-2">
                        <a href="/nilai_assesment" class="btn btn-sm btn-outline-warning">Nilai Asesmen</a>
                        <a href="/nilai" class="btn btn-sm btn-outline-warning">Nilai Akhir</a>
                        <a href="/statisik" class="btn btn-sm btn-outline-warning">Statistik</a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
