@extends('layout.home')
@section('inti')

<style>
    .page-wrapper > .container-fluid,
    .page-wrapper > .page-breadcrumb {
        max-width: 100% !important;
        padding-left: 28px !important;
        padding-right: 28px !important;
    }
    .filter-card {
        border-radius: 14px;
        background: #ffffff;
        border: 1px solid #e2e8f0;
        box-shadow: 0 4px 20px rgba(15, 23, 42, 0.05);
    }
    .filter-label {
        font-size: 11.5px;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        color: #475569;
        margin-bottom: 6px;
        display: flex;
        align-items: center;
    }
    .filter-control {
        height: 42px !important;
        border-radius: 8px !important;
        border: 1.5px solid #cbd5e1 !important;
        font-size: 13px !important;
        font-weight: 600 !important;
        color: #0f172a !important;
        background-color: #f8fafc !important;
        transition: all 0.2s ease;
    }
    .filter-control:focus {
        border-color: #2563eb !important;
        background-color: #ffffff !important;
        box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.15) !important;
    }
    .filter-control-prodi {
        background-color: #f0f7ff !important;
        border-color: #93c5fd !important;
        color: #1e40af !important;
    }
    .filter-control-kurikulum {
        background-color: #faf5ff !important;
        border-color: #c084fc !important;
        color: #6b21a8 !important;
    }
    .btn-filter-submit {
        height: 42px;
        border-radius: 8px;
        font-weight: 700;
        font-size: 13.5px;
        background: linear-gradient(135deg, #1e40af 0%, #2563eb 100%);
        border: none;
        color: #ffffff;
        box-shadow: 0 2px 8px rgba(37, 99, 235, 0.25);
        display: inline-flex;
        align-items: center;
        justify-content: center;
        transition: all 0.2s ease;
    }
    .btn-filter-submit:hover {
        background: linear-gradient(135deg, #1e3a8a 0%, #1d4ed8 100%);
        color: #ffffff;
        box-shadow: 0 4px 12px rgba(37, 99, 235, 0.35);
        transform: translateY(-1px);
    }
    .btn-reset-kurikulum {
        height: 42px;
        border-radius: 8px;
        font-weight: 700;
        font-size: 13px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        transition: all 0.2s;
    }
</style>

<div class="page-breadcrumb mb-3">
    <div class="row align-items-center">
        <div class="col-md-8 col-12">
            <h4 class="page-title text-dark font-weight-bold mb-1">
                <i class="fas fa-layer-group text-primary mr-2"></i>
                Pengelompokan Mata Kuliah per Kurikulum
            </h4>
            <span class="text-muted small">Kelola dan bentuk struktur Kurikulum Mata Kuliah (SKS, Semester, & Pemetaan SIAKAD)</span>
        </div>
        <div class="col-md-4 col-12 text-md-right mt-2 mt-md-0">
            @if($kurikulumObj)
                <span class="badge badge-primary px-3 py-2 shadow-sm" style="font-size:13px; border-radius:8px;">
                    <i class="fas fa-bookmark mr-1"></i> {{ $kurikulumObj->NAMA_KURIKULUM }}
                </span>
            @endif
        </div>
    </div>
</div>

<div class="container-fluid">

    {{-- ── FILTER BAR MODERN REDESIGN ──────────────────────────────────── --}}
    <div class="card filter-card mb-4">
        <div class="card-body p-3 p-md-4">
            <form method="GET" action="{{ route('kurikulum-matkul.index') }}" id="formFilterKurikulum">
                <div class="row align-items-end">
                    {{-- 1. Program Studi --}}
                    @if(count($programs) > 1)
                        <div class="col-xl-3 col-lg-3 col-md-6 col-12 mb-3 mb-lg-0">
                            <label class="filter-label">
                                <i class="fas fa-university text-primary mr-1.5"></i> Program Studi
                            </label>
                            <select name="program_id" class="form-control filter-control filter-control-prodi" onchange="if(this.form['id_kurikulum']) this.form['id_kurikulum'].value=''; this.form.submit()">
                                <option value="">– Pilih Program Studi –</option>
                                @foreach($programs as $prog)
                                    <option value="{{ $prog->ID_PRODI }}" {{ $selectedProdi == $prog->ID_PRODI ? 'selected' : '' }}>
                                        {{ $prog->NAMA_PRODI }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    @else
                        <input type="hidden" name="program_id" value="{{ $selectedProdi }}">
                        <div class="col-xl-3 col-lg-3 col-md-6 col-12 mb-3 mb-lg-0">
                            <label class="filter-label">
                                <i class="fas fa-university text-primary mr-1.5"></i> Program Studi
                            </label>
                            <div class="d-flex align-items-center filter-control filter-control-prodi px-3 font-weight-bold" style="cursor:default;">
                                <i class="fas fa-graduation-cap mr-2"></i> {{ $programs->first()->NAMA_PRODI ?? 'Prodi' }}
                            </div>
                        </div>
                    @endif

                    {{-- 2. Kurikulum --}}
                    <div class="col-xl-3 col-lg-3 col-md-6 col-12 mb-3 mb-lg-0">
                        <label class="filter-label">
                            <i class="fas fa-bookmark mr-1.5" style="color:#7c3aed;"></i> Kurikulum
                        </label>
                        <select name="id_kurikulum" class="form-control filter-control {{ $selectedKurikulum ? 'filter-control-kurikulum' : '' }}" onchange="this.form.submit()">
                            <option value="">– Pilih Kurikulum –</option>
                            @foreach($kurikulums as $kur)
                                <option value="{{ $kur->id }}" {{ $selectedKurikulum == $kur->id ? 'selected' : '' }}>
                                    {{ $kur->NAMA_KURIKULUM }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    {{-- 3. Status Ditawarkan --}}
                    <div class="col-xl-2 col-lg-2 col-md-6 col-12 mb-3 mb-lg-0">
                        <label class="filter-label">
                            <i class="fas fa-check-circle text-success mr-1.5"></i> Status Ditawarkan
                        </label>
                        <select name="filter_status" class="form-control filter-control" onchange="this.form.submit()">
                            <option value="all" {{ ($filterStatus ?? 'all') == 'all' ? 'selected' : '' }}>– Semua Status –</option>
                            <option value="aktif" {{ ($filterStatus ?? '') == 'aktif' ? 'selected' : '' }}>✓ Ditawarkan Saja</option>
                            <option value="non_aktif" {{ ($filterStatus ?? '') == 'non_aktif' ? 'selected' : '' }}>✗ Non-Aktif Saja</option>
                        </select>
                    </div>

                    {{-- 4. Semester --}}
                    <div class="col-xl-2 col-lg-2 col-md-6 col-12 mb-3 mb-lg-0">
                        <label class="filter-label">
                            <i class="fas fa-calendar-alt text-warning mr-1.5"></i> Semester
                        </label>
                        <select name="filter_periode" class="form-control filter-control" onchange="this.form.submit()">
                            <option value="all" {{ ($filterPeriode ?? 'all') == 'all' ? 'selected' : '' }}>– Semua Semester –</option>
                            <option value="ganjil" {{ ($filterPeriode ?? '') == 'ganjil' ? 'selected' : '' }}>Semester Ganjil (1, 3, 5, 7)</option>
                            <option value="genap" {{ ($filterPeriode ?? '') == 'genap' ? 'selected' : '' }}>Semester Genap (2, 4, 6, 8)</option>
                            <optgroup label="Pilih Semester">
                                @for($s = 1; $s <= 8; $s++)
                                    <option value="{{ $s }}" {{ ($filterPeriode ?? '') == (string)$s ? 'selected' : '' }}>Semester {{ $s }}</option>
                                @endfor
                            </optgroup>
                        </select>
                    </div>

                    {{-- 5. Tombol Aksi --}}
                    <div class="col-xl-2 col-lg-2 col-md-12 col-12 d-flex align-items-center justify-content-between" style="gap:8px;">
                        <button type="submit" class="btn btn-filter-submit flex-fill">
                            <i class="fas fa-search mr-1.5"></i> Tampilkan
                        </button>

                        @if($kurikulumObj && $isAdmin && $matkulKurikulum->isNotEmpty())
                            <button type="button" class="btn btn-outline-danger btn-reset-kurikulum px-3" data-toggle="modal" data-target="#modalResetKurikulum" title="Kosongkan Semua Mata Kuliah Kurikulum Ini">
                                <i class="fas fa-trash-alt"></i>
                            </button>
                        @endif
                    </div>
                </div>
            </form>
        </div>
    </div>

    @if($kurikulumObj)

    {{-- ── STAT CARDS HIGH CONTRAST (DARK TEXT ON LIGHT CARDS) ──────────────── --}}
    <div class="row mb-3">
        <div class="col-xl-3 col-md-6 col-12 mb-2">
            <div class="card border-0 shadow-sm" style="border-radius:12px; background:#ffffff; border-left:4px solid #1e40af !important;">
                <div class="card-body py-3 d-flex align-items-center justify-content-between">
                    <div>
                        <div class="text-uppercase font-weight-bold small text-muted" style="letter-spacing:0.5px;">MK Terdaftar</div>
                        <div class="font-weight-bold" style="font-size:28px; line-height:1.2; color:#0f172a;">{{ $matkulKurikulum->count() }} <span style="font-size:14px; font-weight:600; color:#475569;">MK</span></div>
                        <span class="badge px-2 py-1 font-weight-bold mt-1 d-inline-block" style="background:#dbeafe; color:#1e40af; border:1px solid #93c5fd; font-size:11px;">
                            {{ $totalMkWajib }} Wajib | {{ $totalMkPilihan }} Pilihan
                        </span>
                    </div>
                    <div class="rounded-circle p-3 d-flex align-items-center justify-content-center" style="background:#eff6ff; width:48px; height:48px; color:#1e40af;">
                        <i class="fas fa-book fa-lg"></i>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-xl-3 col-md-6 col-12 mb-2">
            @php
                $targetSKS = $targetSKS ?? 144;
                if ($totalSKS == $targetSKS) {
                    $sksBorderColor = '#059669';
                    $sksBadgeBg = '#dcfce7';
                    $sksBadgeText = '#15803d';
                    $sksBadgeBorder = '#86efac';
                    $sksBadgeLabel = '✓ Pas ' . $targetSKS . ' SKS';
                } elseif ($totalSKS > $targetSKS) {
                    $sksBorderColor = '#dc2626';
                    $sksBadgeBg = '#fee2e2';
                    $sksBadgeText = '#991b1b';
                    $sksBadgeBorder = '#fca5a5';
                    $sksBadgeLabel = '⚠️ Overload (+'.($totalSKS - $targetSKS).' SKS)';
                } else {
                    $sksBorderColor = '#d97706';
                    $sksBadgeBg = '#fef3c7';
                    $sksBadgeText = '#b45309';
                    $sksBadgeBorder = '#fcd34d';
                    $sksBadgeLabel = '⚠️ Kurang (-'.($targetSKS - $totalSKS).' SKS)';
                }
            @endphp
            <div class="card border-0 shadow-sm" style="border-radius:12px; background:#ffffff; border-left:4px solid {{ $sksBorderColor }} !important;">
                <div class="card-body py-3 d-flex align-items-center justify-content-between">
                    <div>
                        <div class="text-uppercase font-weight-bold small text-muted" style="letter-spacing:0.5px;">Total SKS Kurikulum</div>
                        <div class="font-weight-bold" style="font-size:28px; line-height:1.2; color:#0f172a;">{{ $totalSKS }} <span style="font-size:14px; font-weight:600; color:#475569;">/ {{ $targetSKS }}</span></div>
                        <span class="badge px-2 py-1 font-weight-bold mt-1 d-inline-block" style="background:{{ $sksBadgeBg }}; color:{{ $sksBadgeText }}; border:1px solid {{ $sksBadgeBorder }}; font-size:11px;">
                            {{ $totalSksWajib }} Wajib + {{ $totalSksPilihan }} Pilihan
                        </span>
                    </div>
                    <div class="rounded-circle p-3 d-flex align-items-center justify-content-center" style="background:{{ $sksBadgeBg }}; width:48px; height:48px; color:{{ $sksBadgeText }};">
                        <i class="fas fa-calculator fa-lg"></i>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-xl-3 col-md-6 col-12 mb-2">
            <div class="card border-0 shadow-sm" style="border-radius:12px; background:#ffffff; border-left:4px solid #0284c7 !important;">
                <div class="card-body py-3 d-flex align-items-center justify-content-between">
                    <div>
                        <div class="text-uppercase font-weight-bold small text-muted" style="letter-spacing:0.5px;">Semester Terisi</div>
                        <div class="font-weight-bold" style="font-size:28px; line-height:1.2; color:#0f172a;">{{ $bySemester->count() }} <span style="font-size:14px; font-weight:600; color:#475569;">Semester</span></div>
                        <span class="badge px-2 py-1 font-weight-bold mt-1 d-inline-block" style="background:#e0f2fe; color:#0369a1; border:1px solid #7dd3fc; font-size:11px;">
                            distribusi MK aktif
                        </span>
                    </div>
                    <div class="rounded-circle p-3 d-flex align-items-center justify-content-center" style="background:#e0f2fe; width:48px; height:48px; color:#0369a1;">
                        <i class="fas fa-calendar-alt fa-lg"></i>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-xl-3 col-md-6 col-12 mb-2">
            <div class="card border-0 shadow-sm" style="border-radius:12px; background:#ffffff; border-left:4px solid #7c3aed !important;">
                <div class="card-body py-3 d-flex align-items-center justify-content-between">
                    <div>
                        <div class="text-uppercase font-weight-bold small text-muted" style="letter-spacing:0.5px;">SIAKAD Belum Terdaftar</div>
                        <div class="font-weight-bold" style="font-size:28px; line-height:1.2; color:#0f172a;">{{ $matkulBelumTerdaftar->count() }} <span style="font-size:14px; font-weight:600; color:#475569;">MK</span></div>
                        <span class="badge px-2 py-1 font-weight-bold mt-1 d-inline-block" style="background:#f3e8ff; color:#6b21a8; border:1px solid #d8b4fe; font-size:11px;">
                            siap ditambahkan
                        </span>
                    </div>
                    <div class="rounded-circle p-3 d-flex align-items-center justify-content-center" style="background:#f3e8ff; width:48px; height:48px; color:#6b21a8;">
                        <i class="fas fa-database fa-lg"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- ── PROGRESS BAR SKS ─────────────────────────────────────────────── --}}
    @php
        $targetSKS = $targetSKS ?? 144;
        $pct = min(100, round(($totalSKS / max(1, $targetSKS)) * 100));
        $statusClass = $totalSKS == $targetSKS ? 'success' : ($totalSKS > $targetSKS ? 'danger' : 'warning');
    @endphp
    <div class="card shadow-sm border-0 mb-3" style="border-radius:12px; background:#fff;">
        <div class="card-body py-3">
            <div class="d-flex justify-content-between align-items-center mb-1">
                <span class="font-weight-bold text-dark" style="font-size:13px;">
                    <i class="fas fa-tachometer-alt mr-1 text-{{ $statusClass }}"></i>
                    Status SKS Kurikulum — {{ $kurikulumObj->NAMA_KURIKULUM }}
                    @if($selectedTrackName)
                        <span class="badge badge-primary px-2 py-1 ml-1" style="font-size:11.5px; border-radius:6px;">
                            <i class="fas fa-graduation-cap mr-1"></i> Mode: {{ $selectedTrackName }}
                        </span>
                    @endif
                </span>
                <span class="font-weight-bold text-{{ $statusClass }}" style="font-size:13px;">
                    {{ $totalSKS }} / {{ $targetSKS }} SKS ({{ $pct }}%)
                </span>
            </div>
            <div class="progress" style="height:14px; border-radius:10px; background:#e2e8f0;">
                <div class="progress-bar bg-{{ $statusClass }} progress-bar-striped progress-bar-animated"
                     style="width:{{ $pct }}%; border-radius:10px;"></div>
            </div>
            @if($totalSKS != $targetSKS)
                <div class="mt-2 text-{{ $statusClass }} font-weight-bold small">
                    @if($totalSKS < $targetSKS)
                        <i class="fas fa-exclamation-triangle mr-1"></i> Masih kurang <strong>{{ $targetSKS - $totalSKS }} SKS</strong> untuk memenuhi target kelulusan {{ $targetSKS }} SKS.
                    @else
                        @if(!empty($konsentrasiList) && ($filterKonsentrasi ?? 'all') == 'all')
                            <i class="fas fa-info-circle mr-1 text-info"></i> <span class="text-dark">Kurikulum ini memiliki <strong>{{ count($konsentrasiList) }} Konsentrasi</strong> dengan mata kuliah peminatan yang terdaftar bersamaan. Beban riil kelulusan mahasiswa per jalur adalah <strong>{{ $targetSKS }} SKS</strong> (lihat rincian paket jalur di bawah).</span>
                        @else
                            <i class="fas fa-exclamation-circle mr-1"></i> Perhatian: Total SKS melebihi standar target {{ $targetSKS }} SKS sebesar <strong>{{ $totalSKS - $targetSKS }} SKS</strong>. Periksa duplikasi mata kuliah di bawah.
                        @endif
                    @endif
                </div>
            @endif
        </div>
    </div>

    {{-- ── WIDGET REKAPITULASI BEBAN SKS PER KONSENTRASI ─────────────────── --}}
    @if(!empty($rekapKonsentrasi))
    <div class="card shadow-sm border-0 mb-3" style="border-radius:12px; background:#f8fafc; border-left:4px solid #7c3aed !important;">
        <div class="card-body py-3">
            <div class="d-flex align-items-center justify-content-between mb-2">
                <div class="font-weight-bold text-dark" style="font-size:13.5px;">
                    <i class="fas fa-code-branch text-purple mr-1" style="color:#7c3aed;"></i>
                    Rekapitulasi Paket Beban SKS per Konsentrasi (Target: {{ $targetSKS }} SKS Kelulusan)
                </div>
                <span class="badge badge-light border text-muted px-2 py-1 font-weight-bold" style="font-size:11px;">
                    Mata Kuliah Umum/Inti: {{ $sksUmum }} SKS
                </span>
            </div>
            <div class="row" style="gap:10px 0;">
                @foreach($rekapKonsentrasi as $kName => $rk)
                    @php
                        $isCurrent = ($filterKonsentrasi ?? '') === 'jalur_' . $kName;
                        $trackTotal = $rk['total_sks'];
                        $isPasTarget = $trackTotal == $targetSKS || $trackTotal == 144;
                    @endphp
                    <div class="col-xl-3 col-md-6 col-12">
                        <div class="p-2 border rounded bg-white shadow-sm h-100 d-flex flex-column justify-content-between" style="border-color:{{ $isCurrent ? '#7c3aed !important; border-width:2px;' : '#e2e8f0;' }}">
                            <div>
                                <div class="d-flex align-items-center justify-content-between mb-1">
                                    <span class="font-weight-bold text-dark small text-truncate" title="{{ $kName }}">
                                        {{ $kName }}
                                    </span>
                                    @if($trackTotal == $targetSKS)
                                        <span class="badge badge-success px-2 py-0 font-weight-bold" style="font-size:10px;">✓ {{ $trackTotal }} SKS</span>
                                    @elseif($trackTotal > $targetSKS)
                                        <span class="badge badge-danger px-2 py-0 font-weight-bold" style="font-size:10px;">+{{ $trackTotal - $targetSKS }} SKS</span>
                                    @else
                                        <span class="badge badge-warning px-2 py-0 font-weight-bold text-dark" style="font-size:10px;">-{{ $targetSKS - $trackTotal }} SKS</span>
                                    @endif
                                </div>
                                <div class="text-muted small" style="font-size:11px; line-height:1.4;">
                                    Umum: <strong>{{ $rk['sks_umum'] }}</strong> SKS + Khusus: <strong>{{ $rk['sks_khusus'] }}</strong> SKS ({{ $rk['count_mk'] }} MK)
                                </div>
                            </div>
                            <div class="mt-2 text-right">
                                <a href="{{ route('kurikulum-matkul.index', array_merge(request()->all(), ['filter_konsentrasi' => 'jalur_' . $kName])) }}"
                                   class="btn btn-xs btn-{{ $isCurrent ? 'primary' : 'outline-primary' }} font-weight-bold py-1 px-2"
                                   style="border-radius:6px; font-size:10.5px;">
                                    <i class="fas {{ $isCurrent ? 'fa-check' : 'fa-filter' }} mr-1"></i> {{ $isCurrent ? 'Sedang Ditampilkan' : 'Simulasi Jalur Ini' }}
                                </a>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </div>
    @endif

    {{-- ── TOOLBAR AKSI ─────────────────────────────────────────────────── --}}
    <div class="card shadow-sm border-0 mb-3" style="border-radius:12px; background:#f8fafc;">
        <div class="card-body py-2 d-flex flex-wrap align-items-center justify-content-between" style="gap:10px;">
            @if($isAdmin)
            <div class="d-flex flex-wrap align-items-center" style="gap:8px;">
                <button class="btn btn-success btn-rounded btn-sm font-weight-bold px-3" data-toggle="modal" data-target="#modalTambahDariSiakad">
                    <i class="fas fa-plus-circle mr-1"></i> Tambah dari SIAKAD
                </button>
                <button class="btn btn-primary btn-rounded btn-sm font-weight-bold px-3" data-toggle="modal" data-target="#modalTambahManual">
                    <i class="fas fa-pen mr-1"></i> Tambah Manual
                </button>


                <button type="button" id="btnBulkDelete" class="btn btn-danger btn-rounded btn-sm font-weight-bold px-3" style="display:none;" onclick="confirmBulkDelete()">
                    <i class="fas fa-trash-alt mr-1"></i> Hapus Terpilih (<span id="bulkCount">0</span>)
                </button>
            </div>
            @else
            <span class="badge badge-secondary px-3 py-2" style="border-radius:8px; font-size:12px;">
                <i class="fas fa-eye mr-1"></i> Mode Lihat — Hanya Admin/Akademik yang dapat mengubah struktur kurikulum
            </span>
            @endif

            <span class="text-muted small ml-auto">
                <i class="fas fa-info-circle mr-1 text-primary"></i>
                Setiap perubahan MK & SKS di sini otomatis menjadi acuan perhitungan Bobot OBE (MK-CPL 100%).
            </span>
        </div>
    </div>

    {{-- ── ALERT NOTIFIKASI ────────────────────────────────────────────── --}}
    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show font-weight-bold shadow-sm" role="alert" style="border-radius:10px;">
            <i class="fas fa-check-circle mr-2"></i> {{ session('success') }}
            <button type="button" class="close" data-dismiss="alert"><span>&times;</span></button>
        </div>
    @endif
    @if(session('error'))
        <div class="alert alert-danger alert-dismissible fade show font-weight-bold shadow-sm" role="alert" style="border-radius:10px;">
            <i class="fas fa-exclamation-circle mr-2"></i> {{ session('error') }}
            <button type="button" class="close" data-dismiss="alert"><span>&times;</span></button>
        </div>
    @endif
    @if($errors->any())
        <div class="alert alert-danger alert-dismissible fade show font-weight-bold shadow-sm" role="alert" style="border-radius:10px;">
            <i class="fas fa-exclamation-circle mr-2"></i> {{ $errors->first() }}
            <button type="button" class="close" data-dismiss="alert"><span>&times;</span></button>
        </div>
    @endif

    {{-- ── TABEL UTAMA KURIKULUM MATKUL ────────────────────────────────── --}}
    <form id="formBulkDelete" method="POST" action="{{ route('kurikulum-matkul.bulk_delete') }}">
        @csrf
        <input type="hidden" name="id_kurikulum" value="{{ $kurikulumObj->id }}">
        <input type="hidden" name="id_prodi" value="{{ $selectedProdi }}">

        <div class="card shadow-sm border-0 mb-4" style="border-radius:12px; overflow:hidden;">
            <div class="card-body p-0">
                @if($matkulKurikulum->isEmpty())
                    <div class="text-center py-5 text-muted bg-white">
                        <i class="fas fa-folder-open fa-3x mb-3 text-secondary"></i>
                        <h5 class="font-weight-bold text-dark mb-1">Belum Ada Mata Kuliah di {{ $kurikulumObj->NAMA_KURIKULUM }}</h5>
                        <p class="small text-muted mb-3">Silakan tambahkan mata kuliah dari SIAKAD atau buat mata kuliah manual.</p>
                        @if($isAdmin)
                        <button type="button" class="btn btn-success btn-sm btn-rounded font-weight-bold px-4" data-toggle="modal" data-target="#modalTambahDariSiakad">
                            <i class="fas fa-plus-circle mr-1"></i> Tambah dari Data SIAKAD
                        </button>
                        @endif
                    </div>
                @else
                    <div class="table-responsive">
                        <table class="table table-bordered table-hover mb-0" style="font-size:13px; color:#1e293b;">
                            <thead style="background:#f1f5f9; color:#0f172a; border-bottom:2px solid #cbd5e1;">
                                <tr>
                                    @if($isAdmin)
                                    <th class="text-center" style="width:40px; color:#0f172a;">
                                        <input type="checkbox" id="checkAllMain" title="Pilih Semua">
                                    </th>
                                    @endif
                                    <th class="text-center" style="width:50px; color:#0f172a;">No</th>
                                    <th class="text-center" style="width:110px; color:#0f172a;">Semester</th>
                                    <th class="text-center" style="width:110px; color:#0f172a;">Kode MK</th>
                                    <th style="color:#0f172a;">Nama Mata Kuliah</th>
                                    <th class="text-center" style="width:110px; color:#0f172a;">Jenis MK</th>
                                    <th class="text-center" style="width:130px; color:#0f172a;">Konsentrasi</th>
                                    <th class="text-center" style="width:125px; color:#0f172a;">Status Tawar</th>
                                    <th class="text-center" style="width:80px; color:#0f172a;">SKS</th>
                                    <th class="text-center" style="width:90px; color:#0f172a;">Sumber</th>
                                    @if($isAdmin)
                                    <th class="text-center" style="width:130px; color:#0f172a;">Aksi</th>
                                    @endif
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($bySemester->sortKeys() as $sem => $mks)
                                    @php
                                        $semWajibSks = $mks->where('jenis', 'Wajib')->sum('sks');
                                        $semPilihanSks = $mks->where('jenis', 'Pilihan')->sum('sks');
                                    @endphp
                                    {{-- HEADER SEMESTER BANNER --}}
                                    <tr style="background:#e2e8f0; border-top:2px solid #cbd5e1;">
                                        <td colspan="{{ $isAdmin ? 11 : 10 }}" class="py-2 px-3">
                                            <div class="d-flex align-items-center justify-content-between">
                                                <div class="font-weight-bold text-dark" style="font-size:14px;">
                                                    <i class="fas fa-bookmark text-primary mr-2"></i> SEMESTER {{ $sem }}
                                                </div>
                                                <div>
                                                    <span class="badge px-3 py-1 font-weight-bold" style="font-size:12px; background:#ffffff; color:#0f172a; border:1px solid #cbd5e1;">{{ $mks->count() }} MK</span>
                                                    <span class="badge px-3 py-1 font-weight-bold ml-1" style="font-size:12px; background:#e0f2fe; color:#0f172a; border:1px solid #7dd3fc;" title="Rincian SKS Wajib & Pilihan">
                                                        {{ $semWajibSks }} Wajib | {{ $semPilihanSks }} Pilihan
                                                    </span>
                                                    @if($semWajibSks > 24)
                                                        <span class="badge px-3 py-1 font-weight-bold ml-1" style="font-size:12px; background:#fee2e2; color:#991b1b; border:1px solid #fca5a5;" title="SKS Wajib semester ini melebihi batas standar 24 SKS">
                                                            <i class="fas fa-exclamation-triangle mr-1"></i> Wajib: {{ $semWajibSks }} SKS (> 24)
                                                        </span>
                                                    @elseif($semPilihanSks > 0)
                                                        <span class="badge px-3 py-1 font-weight-bold ml-1" style="font-size:12px; background:#f0fdf4; color:#166534; border:1px solid #bbf7d0;" title="Total SKS ditawarkan termasuk mata kuliah pilihan/konsentrasi">
                                                            <i class="fas fa-layer-group mr-1"></i> {{ $mks->sum('sks') }} SKS Ditawarkan
                                                        </span>
                                                    @else
                                                        <span class="badge px-3 py-1 font-weight-bold ml-1" style="font-size:12px; background:#dbeafe; color:#0f172a; border:1px solid #93c5fd;">{{ $mks->sum('sks') }} SKS</span>
                                                    @endif
                                                </div>
                                            </div>
                                        </td>
                                    </tr>
                                    @foreach($mks->sortBy('nama_mk') as $idx => $km)
                                    <tr style="background:#ffffff; {{ !$km->is_aktif ? 'opacity:0.75;' : '' }}">
                                        @if($isAdmin)
                                        <td class="text-center">
                                            <input type="checkbox" name="ids[]" value="{{ $km->id }}" class="main-checkbox">
                                        </td>
                                        @endif
                                        <td class="text-center text-muted font-weight-bold">{{ $loop->parent->iteration }}.{{ $loop->iteration }}</td>
                                        <td class="text-center">
                                            @if($isAdmin)
                                            <select class="form-control form-control-sm font-weight-bold border-secondary text-center select-quick-sem"
                                                    data-id="{{ $km->id }}"
                                                    style="border-radius:6px; font-size:12px; height:28px; padding:0 4px; color:#0f172a; background:#f8fafc;"
                                                    title="Ubah Semester Langsung">
                                                @for($s = 1; $s <= 10; $s++)
                                                    <option value="{{ $s }}" {{ $km->semester == $s ? 'selected' : '' }}>Sem {{ $s }}</option>
                                                @endfor
                                            </select>
                                            @else
                                            <span class="badge badge-dark px-2 py-1 font-weight-bold">Semester {{ $km->semester }}</span>
                                            @endif
                                        </td>
                                        <td class="text-center font-weight-bold text-primary" style="font-size:13px;">{{ $km->kode_mk }}</td>
                                        <td class="font-weight-bold text-dark" style="font-size:13.5px;">
                                            {{ $km->nama_mk }}
                                            @if(!$km->is_aktif)
                                                <small class="badge badge-light border text-muted ml-1">Non-Aktif</small>
                                            @endif
                                        </td>
                                        <td class="text-center">
                                            @if($isAdmin)
                                            <select class="form-control form-control-sm font-weight-bold text-center select-quick-jenis"
                                                    data-id="{{ $km->id }}"
                                                    style="border-radius:6px; font-size:11.5px; height:28px; padding:0 4px; color:{{ $km->jenis == 'Pilihan' ? '#b45309' : '#1d4ed8' }}; background:{{ $km->jenis == 'Pilihan' ? '#fef3c7' : '#dbeafe' }}; border:1px solid {{ $km->jenis == 'Pilihan' ? '#fcd34d' : '#93c5fd' }};"
                                                    title="Ubah Jenis MK (Wajib / Pilihan)">
                                                <option value="Wajib" {{ $km->jenis == 'Wajib' ? 'selected' : '' }}>Wajib</option>
                                                <option value="Pilihan" {{ $km->jenis == 'Pilihan' ? 'selected' : '' }}>Pilihan</option>
                                            </select>
                                            @else
                                            <span class="badge px-2 py-1 font-weight-bold" style="font-size:11px; background:{{ $km->jenis == 'Pilihan' ? '#fef3c7' : '#dbeafe' }}; color:{{ $km->jenis == 'Pilihan' ? '#b45309' : '#1d4ed8' }}; border:1px solid {{ $km->jenis == 'Pilihan' ? '#fcd34d' : '#93c5fd' }};">
                                                {{ $km->jenis ?? 'Wajib' }}
                                            </span>
                                            @endif
                                        <td class="text-center">
                                            @if($km->konsentrasi)
                                                <span class="badge px-2 py-1 font-weight-bold text-white shadow-sm"
                                                      style="font-size:11px; background:#7c3aed; border-radius:6px;"
                                                      title="Mata Kuliah Konsentrasi {{ $km->konsentrasi }}">
                                                    <i class="fas fa-code-branch mr-1"></i> {{ $km->konsentrasi }}
                                                </span>
                                            @else
                                                <span class="badge px-2 py-1 font-weight-bold"
                                                      style="font-size:11px; background:#f1f5f9; color:#64748b; border:1px solid #cbd5e1; border-radius:6px;"
                                                      title="Mata Kuliah Umum / Inti (Diambil Semua Mahasiswa)">
                                                    Umum / Inti
                                                </span>
                                            @endif
                                        </td>
                                        <td class="text-center">
                                            @if($isAdmin)
                                            <button type="button" class="btn btn-sm font-weight-bold btn-quick-status"
                                                    data-id="{{ $km->id }}"
                                                    data-status="{{ $km->is_aktif ? 1 : 0 }}"
                                                    style="border-radius:6px; font-size:11px; padding:2px 8px; {{ $km->is_aktif ? 'background:#dcfce7; color:#15803d; border:1px solid #86efac;' : 'background:#f1f5f9; color:#64748b; border:1px solid #cbd5e1;' }}"
                                                    title="Klik untuk ubah status Ditawarkan / Non-Aktif">
                                                @if($km->is_aktif)
                                                    <i class="fas fa-check-circle mr-1"></i> Ditawarkan
                                                @else
                                                    <i class="fas fa-times-circle mr-1"></i> Non-Aktif
                                                @endif
                                            </button>
                                            @else
                                                @if($km->is_aktif)
                                                    <span class="badge px-2 py-1 font-weight-bold" style="font-size:11px; background:#dcfce7; color:#15803d; border:1px solid #86efac;">
                                                        <i class="fas fa-check-circle mr-1"></i> Ditawarkan
                                                    </span>
                                                @else
                                                    <span class="badge px-2 py-1 font-weight-bold" style="font-size:11px; background:#f1f5f9; color:#64748b; border:1px solid #cbd5e1;">
                                                        <i class="fas fa-times-circle mr-1"></i> Non-Aktif
                                                    </span>
                                                @endif
                                            @endif
                                        </td>
                                        <td class="text-center">
                                            <span class="badge px-3 py-1 font-weight-bold" style="background:#dcfce7; color:#15803d; border:1px solid #86efac; font-size:12px;">
                                                {{ $km->sks }} SKS
                                            </span>
                                        </td>
                                        <td class="text-center">
                                            @if($km->id_matkul)
                                                <span class="badge px-2 py-1 font-weight-bold" style="font-size:10.5px; background:#dbeafe; color:#0f172a; border:1px solid #93c5fd;">SIAKAD</span>
                                            @else
                                                <span class="badge px-2 py-1 font-weight-bold text-dark" style="font-size:10.5px; background:#fef3c7; border:1px solid #fcd34d;">Manual</span>
                                            @endif
                                        </td>
                                        @if($isAdmin)
                                        <td class="text-center">
                                            <button type="button" class="btn btn-sm btn-outline-warning font-weight-bold mr-1 py-0 px-2"
                                                    style="border-radius:6px; font-size:11px; height:26px;"
                                                    onclick="openEditModal({{ $km->id }}, '{{ addslashes($km->kode_mk) }}', '{{ addslashes($km->nama_mk) }}', {{ $km->sks }}, {{ $km->semester }}, '{{ $km->jenis ?? 'Wajib' }}', '{{ addslashes($km->konsentrasi ?? '') }}')"
                                                    title="Edit MK">
                                                <i class="fas fa-edit"></i> Edit
                                            </button>
                                            <button type="button" class="btn btn-sm btn-outline-danger font-weight-bold py-0 px-2"
                                                    style="border-radius:6px; font-size:11px; height:26px;"
                                                    onclick="confirmDeleteSingle({{ $km->id }}, '{{ addslashes($km->nama_mk) }}')"
                                                    title="Hapus MK">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                        </td>
                                        @endif
                                    </tr>
                                    @endforeach
                                @endforeach
                            </tbody>
                            <tfoot style="background:#f1f5f9; font-size:13px;">
                                <tr class="font-weight-bold">
                                    <td colspan="{{ $isAdmin ? 8 : 7 }}" class="text-right py-3 pr-3 text-dark">TOTAL SKS KURIKULUM:</td>
                                    <td class="text-center py-3">
                                        <span class="badge badge-{{ $totalSKS == $targetSKS ? 'success' : ($totalSKS > $targetSKS ? 'danger' : 'warning') }} px-3 py-2" style="font-size:14px;">
                                            {{ $totalSKS }} SKS
                                        </span>
                                    </td>
                                    <td colspan="{{ $isAdmin ? 2 : 1 }}" class="py-3 text-center">
                                        <div class="small font-weight-bold mb-1" style="font-size:12px;">
                                            <span class="text-primary mr-2"><i class="fas fa-check-circle mr-1"></i> Wajib: {{ $totalSksWajib }} SKS</span>
                                            <span class="text-warning"><i class="fas fa-list-ul mr-1"></i> Pilihan: {{ $totalSksPilihan }} SKS</span>
                                        </div>
                                        @if($totalSKS == $targetSKS)
                                            <span class="text-success font-weight-bold"><i class="fas fa-check-circle mr-1"></i> Sesuai Target ({{ $targetSKS }} SKS)</span>
                                        @elseif($totalSKS > $targetSKS)
                                            <span class="text-danger font-weight-bold"><i class="fas fa-exclamation-triangle mr-1"></i> Overload (+{{ $totalSKS - $targetSKS }} SKS)</span>
                                        @else
                                            <span class="text-warning font-weight-bold"><i class="fas fa-exclamation-circle mr-1"></i> Kurang (-{{ $targetSKS - $totalSKS }} SKS)</span>
                                        @endif
                                    </td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                @endif
            </div>
        </div>
    </form>

    @else
    {{-- Belum pilih kurikulum --}}
    <div class="card shadow-sm border-0 mt-3" style="border-radius:14px; background:#ffffff; border: 1.5px dashed #cbd5e1 !important;">
        <div class="card-body text-center py-5">
            <div class="d-inline-flex align-items-center justify-content-center rounded-circle mb-3 shadow-sm" style="width:76px; height:76px; background:linear-gradient(135deg, #eff6ff 0%, #dbeafe 100%); color:#1e40af;">
                <i class="fas fa-layer-group fa-2x"></i>
            </div>
            <h5 class="font-weight-bold text-dark mb-2" style="font-size:18px;">Pilih Kurikulum Terlebih Dahulu</h5>
            <p class="text-muted mx-auto mb-0" style="max-width:540px; font-size:13.5px; line-height:1.6;">
                Silakan gunakan bilah filter di atas untuk memilih <strong>Program Studi</strong> dan <strong>Kurikulum</strong> aktif agar daftar pemetaan mata kuliah dapat ditampilkan secara lengkap.
            </p>
        </div>
    </div>
    @endif

</div>

{{-- FORM DELETE SINGLE HIDDEN --}}
<form id="formSingleDelete" method="POST" action="" style="display:none;">
    @csrf @method('DELETE')
    <input type="hidden" name="program_id" value="{{ $selectedProdi }}">
</form>

{{-- ════ MODAL: TAMBAH DARI SIAKAD ════ --}}
<div class="modal fade" id="modalTambahDariSiakad" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable" role="document">
        <div class="modal-content border-0 shadow-lg" style="border-radius:14px; overflow:hidden;">
            {{-- Modal Header --}}
            <div class="modal-header py-3 px-4 border-bottom align-items-center" style="background:#ffffff;">
                <div class="d-flex align-items-center">
                    <div class="rounded-circle d-flex align-items-center justify-content-center mr-3 shadow-xs" style="width:42px; height:42px; background:#ecfdf5; color:#059669; font-size:19px; flex-shrink:0;">
                        <i class="fas fa-database"></i>
                    </div>
                    <div>
                        <h5 class="modal-title font-weight-bold mb-0" style="color:#0f172a; font-size:17px; letter-spacing:-0.2px;">
                            Tambah Mata Kuliah dari Data SIAKAD
                        </h5>
                        <div class="d-flex flex-wrap align-items-center text-muted mt-1" style="font-size:12px; gap:6px;">
                            <span>Target:</span>
                            <span class="badge px-2.5 py-1 font-weight-bold" style="background:#e0f2fe; color:#0369a1; border-radius:6px;">
                                <i class="fas fa-graduation-cap mr-1"></i>{{ $programs->firstWhere('ID_PRODI', $selectedProdi)->NAMA_PRODI ?? 'Prodi '.$selectedProdi }}
                            </span>
                            <span class="badge px-2.5 py-1 font-weight-bold" style="background:#f1f5f9; color:#475569; border-radius:6px;">
                                <i class="fas fa-book-open mr-1"></i>{{ $kurikulumObj->NAMA_KURIKULUM ?? 'Kurikulum' }}
                            </span>
                        </div>
                    </div>
                </div>
                <button type="button" class="close text-secondary p-2" data-dismiss="modal" aria-label="Close" style="font-size:24px; outline:none;">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>

            <form method="POST" action="{{ route('kurikulum-matkul.store') }}" style="display:flex; flex-direction:column; flex:1 1 auto; min-height:0; overflow:hidden;">
                @csrf
                <input type="hidden" name="id_kurikulum" value="{{ $kurikulumObj->id ?? '' }}">
                <input type="hidden" name="id_prodi" value="{{ $selectedProdi }}">

                <div class="modal-body p-4" style="background:#ffffff;">
                    {{-- Filter & Setup Toolbar Card --}}
                    <div class="card border-0 mb-3 shadow-none" style="background:#f8fafc; border:1px solid #e2e8f0 !important; border-radius:12px;">
                        <div class="card-body p-3">
                            {{-- Row 1: Filter & Search Data SIAKAD --}}
                            <div class="row align-items-center">
                                <div class="col-md-8 col-12 mb-2 mb-md-0">
                                    <label class="font-weight-bold text-dark mb-1" style="font-size:11.5px; letter-spacing:0.3px;">
                                        <i class="fas fa-search text-primary mr-1"></i> PENCARIAN KODE / NAMA MK
                                    </label>
                                    <div class="input-group input-group-sm">
                                        <div class="input-group-prepend">
                                            <span class="input-group-text bg-white border-right-0 text-muted" style="border-radius:8px 0 0 8px; border-color:#cbd5e1;">
                                                <i class="fas fa-search" style="font-size:12px;"></i>
                                            </span>
                                        </div>
                                        <input type="text" id="searchSiakad" class="form-control form-control-sm border-left-0 font-weight-bold px-2" placeholder="Ketik kode atau nama mata kuliah..." style="border-radius:0 8px 8px 0; border-color:#cbd5e1; height:36px; font-size:12.5px;" oninput="applySiakadSearch()">
                                    </div>
                                </div>
                                <div class="col-md-4 col-12 mb-2 mb-md-0">
                                    <label class="font-weight-bold text-dark mb-1" style="font-size:11.5px; letter-spacing:0.3px;">
                                        <i class="fas fa-calendar-alt text-info mr-1"></i> SEMESTER SIAKAD
                                    </label>
                                    <select id="filterSemSiakad" class="form-control form-control-sm font-weight-bold text-dark" style="border-radius:8px; border-color:#cbd5e1; height:36px; font-size:12.5px;" onchange="applySiakadSearch()">
                                        <option value="">Semua Semester</option>
                                        @for($s = 1; $s <= 10; $s++)
                                            <option value="{{ $s }}">Semester {{ $s }}</option>
                                        @endfor
                                    </select>
                                </div>
                            </div>

                            {{-- Row 2: Pengaturan Default saat Ditambahkan ke Kurikulum --}}
                            <div class="pt-2.5 mt-2 border-top" style="border-color:#e2e8f0 !important;">
                                <div class="d-flex flex-wrap align-items-center justify-content-between">
                                    <div class="small font-weight-bold text-uppercase text-muted mr-3 mb-1" style="font-size:11px; letter-spacing:0.5px;">
                                        <i class="fas fa-sliders-h text-success mr-1"></i> Set Atribut Masuk Kurikulum:
                                    </div>
                                    <div class="d-flex flex-wrap align-items-center flex-grow-1 justify-content-end" style="gap:8px;">
                                        <div class="d-flex align-items-center">
                                            <span class="small font-weight-bold text-secondary mr-1.5" style="font-size:11.5px;">Sem Tujuan:</span>
                                            <select name="target_semester" class="form-control form-control-sm font-weight-bold bg-white" style="border-radius:6px; border-color:#cbd5e1; height:32px; font-size:12px; width:150px;">
                                                <option value="" selected>Sesuai SIAKAD</option>
                                                @for($s = 1; $s <= 10; $s++)
                                                    <option value="{{ $s }}">Semester {{ $s }}</option>
                                                @endfor
                                            </select>
                                        </div>
                                        <div class="d-flex align-items-center">
                                            <span class="small font-weight-bold text-secondary mr-1.5" style="font-size:11.5px;">Jenis:</span>
                                            <select name="target_jenis" class="form-control form-control-sm font-weight-bold bg-white" style="border-radius:6px; border-color:#cbd5e1; height:32px; font-size:12px; width:120px;">
                                                <option value="" selected>Otomatis</option>
                                                <option value="Wajib">Wajib</option>
                                                <option value="Pilihan">Pilihan</option>
                                            </select>
                                        </div>
                                        <div class="d-flex align-items-center flex-grow-1" style="min-width:200px; max-width:320px;">
                                            <span class="small font-weight-bold text-secondary mr-1.5" style="font-size:11.5px;">Konsentrasi:</span>
                                            <input type="text" name="target_konsentrasi" class="form-control form-control-sm font-weight-bold bg-white" list="konsentrasiModalSuggestions" placeholder="Kosongkan jika Umum" style="border-radius:6px; border-color:#cbd5e1; height:32px; font-size:12px;">
                                            <datalist id="konsentrasiModalSuggestions">
                                                @foreach($konsentrasiList as $kItem)
                                                    <option value="{{ $kItem }}">
                                                @endforeach
                                            </datalist>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    @if($matkulBelumTerdaftar->isEmpty())
                        <div class="text-center py-5 text-muted bg-light rounded" style="border:1px dashed #cbd5e1;">
                            <i class="fas fa-check-circle fa-3x text-success mb-2"></i>
                            <h6 class="font-weight-bold text-dark mb-1">Semua MK SIAKAD Sudah Terdaftar</h6>
                            <p class="small text-muted mb-0">Semua mata kuliah dari data SIAKAD prodi ini sudah masuk ke {{ $kurikulumObj->NAMA_KURIKULUM ?? 'kurikulum ini' }}.</p>
                        </div>
                    @else
                        {{-- Status Summary Bar --}}
                        <div class="d-flex justify-content-between align-items-center mb-2 px-1">
                            <div class="small text-muted font-weight-semibold" style="font-size:12.5px;">
                                <i class="fas fa-list-ul text-primary mr-1"></i> Menampilkan <strong id="visibleCount" class="text-dark">{{ $matkulBelumTerdaftar->count() }}</strong> dari <strong class="text-dark">{{ $matkulBelumTerdaftar->count() }} MK SIAKAD</strong> yang belum terdaftar:
                            </div>
                            <div>
                                <span class="badge px-3 py-1.5 font-weight-bold shadow-xs" id="selectedCountBadge" style="font-size:12px; background:#f1f5f9; color:#475569; border:1px solid #cbd5e1; border-radius:20px; transition:all 0.2s ease;">
                                    <i class="far fa-square mr-1 text-muted" id="selectedIcon"></i> <span id="selectedCount">0 MK Dipilih (0 SKS)</span>
                                </span>
                            </div>
                        </div>

                        {{-- Table Section --}}
                        <div class="table-responsive border" style="border-radius:10px; max-height:420px; overflow-y:auto; box-shadow:0 1px 3px rgba(0,0,0,0.04);">
                            <table class="table table-sm table-hover mb-0" id="tableSiakad" style="font-size:12.5px;">
                                <thead style="background:#f8fafc; color:#1e293b; position:sticky; top:0; z-index:5; border-bottom:2px solid #e2e8f0;">
                                    <tr>
                                        <th class="text-center align-middle" style="width:45px;">
                                            <input type="checkbox" id="checkAllSiakad" title="Pilih / Batal Pilih Semua yang Tampil" style="width:15px; height:15px; cursor:pointer;">
                                        </th>
                                        <th class="align-middle" style="width:130px; font-weight:700; text-transform:uppercase; font-size:11px; letter-spacing:0.5px;">Kode MK</th>
                                        <th class="align-middle" style="font-weight:700; text-transform:uppercase; font-size:11px; letter-spacing:0.5px;">Nama Mata Kuliah</th>
                                        <th class="align-middle" style="width:190px; font-weight:700; text-transform:uppercase; font-size:11px; letter-spacing:0.5px;">Program Studi</th>
                                        <th class="text-center align-middle" style="width:85px; font-weight:700; text-transform:uppercase; font-size:11px; letter-spacing:0.5px;">SKS</th>
                                        <th class="text-center align-middle" style="width:110px; font-weight:700; text-transform:uppercase; font-size:11px; letter-spacing:0.5px;">Sem Default</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($matkulBelumTerdaftar as $mk)
                                    @php
                                        $code = strtoupper(trim($mk->kode_mk));
                                        $prodiNama = $mk->prodi->NAMA_PRODI ?? ($programs->firstWhere('ID_PRODI', $mk->id_prodi)->NAMA_PRODI ?? 'Prodi ' . ($mk->id_prodi ?? '-'));
                                    @endphp
                                    <tr class="siakad-row"
                                        data-kode="{{ $code }}"
                                        data-nama="{{ e($mk->nama_mk) }}"
                                        data-prodi-id="{{ $mk->id_prodi }}"
                                        data-prodi-nama="{{ strtolower($prodiNama) }}"
                                        data-sem="{{ $mk->calculated_semester ?? $mk->semester ?? 1 }}"
                                        data-sks="{{ $mk->sks ?? 0 }}"
                                        style="background:#ffffff; cursor:pointer; transition:background 0.15s ease;">
                                        <td class="text-center align-middle" onclick="event.stopPropagation();">
                                            <input type="checkbox" name="matkul_ids[]" value="{{ $mk->id }}" class="mk-checkbox" style="width:15px; height:15px; cursor:pointer;">
                                        </td>
                                        <td class="align-middle">
                                            <span class="badge border font-monospace font-weight-bold px-2 py-1" style="background:#eff6ff; color:#1d4ed8; border-color:#bfdbfe !important; font-size:12px; letter-spacing:0.3px; border-radius:6px;">
                                                {{ $mk->kode_mk }}
                                            </span>
                                        </td>
                                        <td class="align-middle">
                                            <div class="font-weight-bold text-dark" style="font-size:13px; line-height:1.35;">{{ $mk->nama_mk }}</div>
                                        </td>
                                        <td class="align-middle">
                                            <span class="badge border px-2.5 py-1 font-weight-semibold text-truncate d-inline-block" style="max-width:180px; background:#f8fafc; color:#334155; border-color:#cbd5e1 !important; font-size:11px; border-radius:6px;" title="{{ $prodiNama }}">
                                                <i class="fas fa-graduation-cap text-muted mr-1"></i>{{ $prodiNama }}
                                            </span>
                                        </td>
                                        <td class="text-center align-middle">
                                            <span class="badge font-weight-bold px-2.5 py-1" style="background:#ecfdf5; color:#065f46; border:1px solid #a7f3d0; font-size:11.5px; border-radius:6px;">
                                                {{ $mk->sks }} SKS
                                            </span>
                                        </td>
                                        <td class="text-center align-middle">
                                            <span class="badge font-weight-bold px-2.5 py-1" style="background:#f0f9ff; color:#0369a1; border:1px solid #bae6fd; font-size:11.5px; border-radius:6px;">
                                                Sem {{ $mk->calculated_semester ?? $mk->semester ?? 1 }}
                                            </span>
                                        </td>
                                    </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </div>

                @if($matkulBelumTerdaftar->isNotEmpty())
                <div class="modal-footer bg-light px-4 py-3 justify-content-between border-top" style="border-radius:0 0 14px 14px;">
                    <button type="button" class="btn btn-outline-secondary btn-sm rounded-pill font-weight-bold px-3 shadow-none" onclick="toggleSelectAllVisible(false)">
                        <i class="fas fa-undo-alt mr-1"></i> Batal Semua Centang
                    </button>
                    <div class="d-flex align-items-center">
                        <button type="button" class="btn btn-light border rounded-pill font-weight-bold px-4 mr-2" data-dismiss="modal">
                            Tutup
                        </button>
                        <button type="submit" class="btn btn-success rounded-pill font-weight-bold px-4 shadow-sm" id="btnSubmitSiakad">
                            <i class="fas fa-plus-circle mr-1.5"></i> Tambahkan MK Terpilih ke Kurikulum
                        </button>
                    </div>
                </div>
                @endif
            </form>
        </div>
    </div>
</div>

{{-- ════ MODAL: TAMBAH MANUAL ════ --}}
<div class="modal fade" id="modalTambahManual" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content border-0 shadow-lg" style="border-radius:12px;">
            <div class="modal-header bg-light border-bottom" style="border-radius:12px 12px 0 0;">
                <h5 class="modal-title font-weight-bold text-dark">
                    <i class="fas fa-pen text-primary mr-2"></i> Tambah Mata Kuliah Manual
                </h5>
                <button type="button" class="close text-dark" data-dismiss="modal"><span>&times;</span></button>
            </div>
            <form method="POST" action="{{ route('kurikulum-matkul.store_manual') }}">
                @csrf
                <input type="hidden" name="id_kurikulum" value="{{ $kurikulumObj->id ?? '' }}">
                <input type="hidden" name="id_prodi" value="{{ $selectedProdi }}">
                <div class="modal-body p-4">
                    <div class="form-group">
                        <label class="font-weight-bold text-dark">Kode MK <span class="text-danger">*</span></label>
                        <input type="text" name="kode_mk" class="form-control font-weight-bold" placeholder="Contoh: SIF601" required style="border-radius:8px; text-transform:uppercase;">
                    </div>
                    <div class="form-group">
                        <label class="font-weight-bold text-dark">Nama Mata Kuliah <span class="text-danger">*</span></label>
                        <input type="text" name="nama_mk" class="form-control font-weight-bold" placeholder="Nama lengkap mata kuliah" required style="border-radius:8px;">
                    </div>
                    <div class="form-group">
                        <label class="font-weight-bold text-dark">Konsentrasi / Peminatan <small class="text-muted">(Kosongkan jika MK Umum/Inti)</small></label>
                        <input type="text" name="konsentrasi" class="form-control font-weight-bold" list="konsentrasiSuggestions" placeholder="Contoh: Digital Marketing, Digital Finance, atau kosongkan" style="border-radius:8px;">
                    </div>
                    <div class="row">
                        <div class="col-4">
                            <div class="form-group">
                                <label class="font-weight-bold text-dark">Jumlah SKS <span class="text-danger">*</span></label>
                                <select name="sks" class="form-control font-weight-bold" required style="border-radius:8px;">
                                    @for($s = 1; $s <= 8; $s++)
                                        <option value="{{ $s }}" {{ $s == 3 ? 'selected' : '' }}>{{ $s }} SKS</option>
                                    @endfor
                                </select>
                            </div>
                        </div>
                        <div class="col-4">
                            <div class="form-group">
                                <label class="font-weight-bold text-dark">Semester <span class="text-danger">*</span></label>
                                <select name="semester" class="form-control font-weight-bold" required style="border-radius:8px;">
                                    @for($s = 1; $s <= 10; $s++)
                                        <option value="{{ $s }}">Semester {{ $s }}</option>
                                    @endfor
                                </select>
                            </div>
                        </div>
                        <div class="col-4">
                            <div class="form-group">
                                <label class="font-weight-bold text-dark">Jenis MK <span class="text-danger">*</span></label>
                                <select name="jenis" class="form-control font-weight-bold" required style="border-radius:8px;">
                                    <option value="Wajib" selected>Wajib</option>
                                    <option value="Pilihan">Pilihan</option>
                                </select>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer bg-light">
                    <button type="button" class="btn btn-secondary btn-rounded font-weight-bold px-3" data-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary btn-rounded font-weight-bold px-4">
                        <i class="fas fa-save mr-1"></i> Simpan MK Manual
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

{{-- ════ MODAL: EDIT MK ════ --}}
<div class="modal fade" id="modalEditMK" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content border-0 shadow-lg" style="border-radius:12px;">
            <div class="modal-header bg-light border-bottom" style="border-radius:12px 12px 0 0;">
                <h5 class="modal-title font-weight-bold text-dark">
                    <i class="fas fa-edit text-warning mr-2"></i> Edit Mata Kuliah Kurikulum
                </h5>
                <button type="button" class="close text-dark" data-dismiss="modal"><span>&times;</span></button>
            </div>
            <form method="POST" id="formEditMK">
                @csrf @method('PUT')
                <input type="hidden" name="id_prodi" value="{{ $selectedProdi }}">
                <div class="modal-body p-4">
                    <div class="alert alert-info border-0 font-weight-bold small mb-3" style="border-radius:8px;">
                        <i class="fas fa-info-circle mr-1"></i> Kode MK bersifat tetap. Anda dapat menyesuaikan Nama, SKS, Semester, dan Jenis.
                    </div>
                    <div class="form-group">
                        <label class="font-weight-bold text-dark">Kode MK</label>
                        <input type="text" id="editKodeMk" class="form-control bg-light font-weight-bold" disabled style="border-radius:8px;">
                    </div>
                    <div class="form-group">
                        <label class="font-weight-bold text-dark">Nama Mata Kuliah</label>
                        <input type="text" name="nama_mk" id="editNamaMk" class="form-control font-weight-bold" required style="border-radius:8px;">
                    </div>
                    <div class="form-group">
                        <label class="font-weight-bold text-dark">Konsentrasi / Peminatan <small class="text-muted">(Kosongkan jika MK Umum/Inti)</small></label>
                        <input type="text" name="konsentrasi" id="editKonsentrasi" class="form-control font-weight-bold" list="konsentrasiSuggestions" placeholder="Contoh: Digital Marketing, Digital Finance, atau kosongkan" style="border-radius:8px;">
                    </div>
                    <div class="row">
                        <div class="col-4">
                            <div class="form-group">
                                <label class="font-weight-bold text-dark">SKS</label>
                                <select name="sks" id="editSks" class="form-control font-weight-bold" required style="border-radius:8px;">
                                    @for($s = 1; $s <= 8; $s++)
                                        <option value="{{ $s }}">{{ $s }} SKS</option>
                                    @endfor
                                </select>
                            </div>
                        </div>
                        <div class="col-4">
                            <div class="form-group">
                                <label class="font-weight-bold text-dark">Semester</label>
                                <select name="semester" id="editSemester" class="form-control font-weight-bold" required style="border-radius:8px;">
                                    @for($s = 1; $s <= 10; $s++)
                                        <option value="{{ $s }}">Semester {{ $s }}</option>
                                    @endfor
                                </select>
                            </div>
                        </div>
                        <div class="col-4">
                            <div class="form-group">
                                <label class="font-weight-bold text-dark">Jenis MK</label>
                                <select name="jenis" id="editJenis" class="form-control font-weight-bold" required style="border-radius:8px;">
                                    <option value="Wajib">Wajib</option>
                                    <option value="Pilihan">Pilihan</option>
                                </select>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer bg-light">
                    <button type="button" class="btn btn-secondary btn-rounded font-weight-bold px-3" data-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-warning btn-rounded font-weight-bold px-4 text-dark">
                        <i class="fas fa-save mr-1"></i> Simpan Perubahan
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>


{{-- ════ MODAL: KOSONGKAN KURIKULUM (RESET) ════ --}}
@if($kurikulumObj)
<div class="modal fade" id="modalResetKurikulum" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content border-0 shadow-lg" style="border-radius:12px;">
            <div class="modal-header bg-light border-bottom" style="border-radius:12px 12px 0 0;">
                <h5 class="modal-title font-weight-bold text-dark"><i class="fas fa-exclamation-triangle text-danger mr-2"></i> Konfirmasi Kosongkan Kurikulum</h5>
                <button type="button" class="close text-dark" data-dismiss="modal"><span>&times;</span></button>
            </div>
            <form method="POST" action="{{ route('kurikulum-matkul.reset') }}">
                @csrf
                <input type="hidden" name="id_kurikulum" value="{{ $kurikulumObj->id }}">
                <input type="hidden" name="id_prodi" value="{{ $selectedProdi }}">
                <div class="modal-body p-4 text-center">
                    <i class="fas fa-trash-alt fa-4x text-danger mb-3"></i>
                    <h5 class="font-weight-bold text-dark">Kosongkan Semua MK dari {{ $kurikulumObj->NAMA_KURIKULUM }}?</h5>
                    <p class="text-muted small">
                        Tindakan ini akan menghapus seluruh <strong>{{ $matkulKurikulum->count() }} Mata Kuliah</strong> dari struktur {{ $kurikulumObj->NAMA_KURIKULUM }}. Data master SIAKAD tidak akan terhapus.
                    </p>
                </div>
                <div class="modal-footer bg-light">
                    <button type="button" class="btn btn-secondary btn-rounded font-weight-bold px-3" data-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-danger btn-rounded font-weight-bold px-4">
                        <i class="fas fa-trash-alt mr-1"></i> Ya, Kosongkan Kurikulum
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endif

<datalist id="konsentrasiSuggestions">
    @if(!empty($konsentrasiList))
        @foreach($konsentrasiList as $kOpt)
            <option value="{{ $kOpt }}">
        @endforeach
    @endif
</datalist>

<script>
// ─── EDIT MODAL ─────────────────────────────────────────────────────────────
function openEditModal(id, kodeMk, namaMk, sks, semester, jenis, konsentrasi) {
    document.getElementById('editKodeMk').value = kodeMk;
    document.getElementById('editNamaMk').value = namaMk;
    document.getElementById('editSks').value = sks;
    document.getElementById('editSemester').value = semester;
    if (document.getElementById('editJenis')) {
        document.getElementById('editJenis').value = jenis || 'Wajib';
    }
    if (document.getElementById('editKonsentrasi')) {
        document.getElementById('editKonsentrasi').value = konsentrasi || '';
    }
    document.getElementById('formEditMK').action = '/kurikulum-matkul/' + id;
    $('#modalEditMK').modal('show');
}

// ─── CONFIRM DELETE SINGLE ───────────────────────────────────────────────────
function confirmDeleteSingle(id, namaMk) {
    if (confirm('Hapus mata kuliah "' + namaMk + '" dari kurikulum ini?')) {
        const form = document.getElementById('formSingleDelete');
        form.action = '/kurikulum-matkul/' + id;
        form.submit();
    }
}

// ─── CONFIRM BULK DELETE ─────────────────────────────────────────────────────
function confirmBulkDelete() {
    const checkedCount = document.querySelectorAll('.main-checkbox:checked').length;
    if (checkedCount === 0) {
        alert('Pilih setidaknya satu mata kuliah untuk dihapus.');
        return;
    }

    if (confirm('Apakah Anda yakin ingin menghapus ' + checkedCount + ' Mata Kuliah terpilih dari kurikulum ini?')) {
        document.getElementById('formBulkDelete').submit();
    }
}

// ─── SEARCH & CHECK ALL SIAKAD MODAL ─────────────────────────────────────────
function applySiakadSearch() {
    const q = (document.getElementById('searchSiakad')?.value || '').toLowerCase().trim();
    const sem = (document.getElementById('filterSemSiakad')?.value || '').trim();
    let visibleCount = 0;

    document.querySelectorAll('.siakad-row').forEach(function(row) {
        const kode = (row.getAttribute('data-kode') || '').toLowerCase();
        const nama = (row.getAttribute('data-nama') || '').toLowerCase();
        const rowSem = (row.getAttribute('data-sem') || '').trim();

        // Search matches kode_mk or nama_mk AND matches selected semester (if any)
        const matchesQuery = !q || kode.includes(q) || nama.includes(q);
        const matchesSem = !sem || rowSem === sem;

        if (matchesQuery && matchesSem) {
            row.style.display = '';
            visibleCount++;
        } else {
            row.style.display = 'none';
        }

        updateRowHighlight(row);
    });

    const visEl = document.getElementById('visibleCount');
    if (visEl) visEl.textContent = visibleCount;

    // Reset check-all header checkbox state
    const checkAllSiakad = document.getElementById('checkAllSiakad');
    if (checkAllSiakad) checkAllSiakad.checked = false;

    updateSelectedCount();
}

function updateRowHighlight(row) {
    const cb = row.querySelector('.mk-checkbox');
    if (cb && cb.checked) {
        row.style.background = '#f0fdf4'; // fresh soft mint green
    } else {
        row.style.background = '#ffffff';
    }
}

function toggleSelectAllVisible(status) {
    document.querySelectorAll('.siakad-row').forEach(function(row) {
        if (row.style.display !== 'none') {
            const cb = row.querySelector('.mk-checkbox');
            if (cb) cb.checked = status;
            updateRowHighlight(row);
        }
    });
    updateSelectedCount();
}

function updateSelectedCount() {
    let count = 0;
    let totalSKS = 0;

    document.querySelectorAll('.mk-checkbox:checked').forEach(function(cb) {
        count++;
        const row = cb.closest('tr');
        if (row) {
            const sks = parseFloat(row.getAttribute('data-sks')) || 0;
            totalSKS += sks;
        }
    });

    const el = document.getElementById('selectedCount');
    const badge = document.getElementById('selectedCountBadge');
    const icon = document.getElementById('selectedIcon');
    const btnSubmit = document.getElementById('btnSubmitSiakad');

    if (el) {
        el.textContent = count + ' MK Dipilih (' + totalSKS + ' SKS)';
    }

    if (badge && icon) {
        if (count > 0) {
            badge.style.background = '#10b981';
            badge.style.color = '#ffffff';
            badge.style.borderColor = '#059669';
            icon.className = 'fas fa-check-circle mr-1 text-white';
        } else {
            badge.style.background = '#f1f5f9';
            badge.style.color = '#475569';
            badge.style.borderColor = '#cbd5e1';
            icon.className = 'far fa-square mr-1 text-muted';
        }
    }
}

document.addEventListener('DOMContentLoaded', function() {
    // ─── QUICK CHANGE SEMESTER INLINE ────────────────────────────────────────
    document.querySelectorAll('.select-quick-sem').forEach(function(select) {
        select.addEventListener('change', function() {
            const id = this.getAttribute('data-id');
            const sem = this.value;

            fetch('{{ route("kurikulum-matkul.quick_semester") }}', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}'
                },
                body: JSON.stringify({ id: id, semester: sem })
            })
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    window.location.reload();
                } else {
                    alert('Gagal memperbarui semester');
                }
            })
            .catch(err => {
                console.error(err);
                window.location.reload();
            });
        });
    });

    // ─── QUICK CHANGE JENIS INLINE ────────────────────────────────────────────
    document.querySelectorAll('.select-quick-jenis').forEach(function(select) {
        select.addEventListener('change', function() {
            const id = this.getAttribute('data-id');
            const jenis = this.value;

            fetch('{{ route("kurikulum-matkul.quick_jenis") }}', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}'
                },
                body: JSON.stringify({ id: id, jenis: jenis })
            })
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    window.location.reload();
                } else {
                    alert('Gagal memperbarui jenis mata kuliah');
                }
            })
            .catch(err => {
                console.error(err);
                window.location.reload();
            });
        });
    });

    // ─── QUICK CHANGE STATUS AKTIF/DITAWARKAN INLINE ─────────────────────────
    document.querySelectorAll('.btn-quick-status').forEach(function(btn) {
        btn.addEventListener('click', function() {
            const id = this.getAttribute('data-id');
            const currentStatus = parseInt(this.getAttribute('data-status')) === 1;
            const newStatus = currentStatus ? 0 : 1;

            fetch('{{ route("kurikulum-matkul.quick_status") }}', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}'
                },
                body: JSON.stringify({ id: id, is_aktif: newStatus })
            })
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    window.location.reload();
                } else {
                    alert('Gagal memperbarui status mata kuliah');
                }
            })
            .catch(err => {
                console.error(err);
                window.location.reload();
            });
        });
    });

    // ─── CHECK ALL MAIN TABLE ────────────────────────────────────────────────
    const checkAllMain = document.getElementById('checkAllMain');
    if (checkAllMain) {
        checkAllMain.addEventListener('change', function() {
            document.querySelectorAll('.main-checkbox').forEach(function(cb) {
                cb.checked = checkAllMain.checked;
            });
            updateBulkDeleteButton();
        });
    }

    document.querySelectorAll('.main-checkbox').forEach(function(cb) {
        cb.addEventListener('change', updateBulkDeleteButton);
    });

    function updateBulkDeleteButton() {
        const checked = document.querySelectorAll('.main-checkbox:checked').length;
        const btn = document.getElementById('btnBulkDelete');
        const countSpan = document.getElementById('bulkCount');

        if (btn && countSpan) {
            countSpan.textContent = checked;
            btn.style.display = checked > 0 ? 'inline-block' : 'none';
        }
    }

    // ─── SIAKAD MODAL ROW CLICK & CHECKBOX ────────────────────────────────────
    document.querySelectorAll('.siakad-row').forEach(function(row) {
        row.addEventListener('click', function(e) {
            if (e.target.tagName !== 'INPUT') {
                const cb = this.querySelector('.mk-checkbox');
                if (cb) {
                    cb.checked = !cb.checked;
                    updateRowHighlight(this);
                    updateSelectedCount();
                }
            }
        });
    });

    const checkAllSiakad = document.getElementById('checkAllSiakad');
    if (checkAllSiakad) {
        checkAllSiakad.addEventListener('change', function() {
            toggleSelectAllVisible(this.checked);
        });
    }

    document.querySelectorAll('.mk-checkbox').forEach(function(cb) {
        cb.addEventListener('change', function() {
            const row = this.closest('tr');
            if (row) updateRowHighlight(row);
            updateSelectedCount();
        });
    });

    // Initial search reset on open
    $('#modalTambahDariSiakad').on('shown.bs.modal', function() {
        applySiakadSearch();
    });
});
</script>
@endsection
