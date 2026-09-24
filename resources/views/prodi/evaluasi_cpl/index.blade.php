@extends('layout.home')

@push('scripts')
<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/chart.js@3.9.1/dist/chart.min.js"></script>
<style>
    /* Select2 High-End Theme for Live Search */
    .select2-container--default .select2-selection--single {
        height: 34px !important;
        border: 1px solid #ced4da !important;
        border-radius: 6px !important;
        padding: 3px 8px !important;
        background-color: #fff !important;
        display: flex !important;
        align-items: center !important;
    }
    .select2-container--default .select2-selection--single .select2-selection__arrow {
        height: 32px !important;
        right: 6px !important;
    }
    .select2-container--default .select2-selection--single .select2-selection__rendered {
        line-height: 26px !important;
        font-size: 13px !important;
        font-weight: 600 !important;
        color: #1e293b !important;
        padding-left: 0 !important;
    }
    .select2-dropdown {
        border-radius: 8px !important;
        border: 1px solid #cbd5e1 !important;
        box-shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.1), 0 8px 10px -6px rgba(0, 0, 0, 0.1) !important;
        font-size: 13px !important;
        z-index: 9999 !important;
    }
    .select2-search--dropdown {
        padding: 8px !important;
    }
    .select2-search--dropdown .select2-search__field {
        border-radius: 6px !important;
        border: 1px solid #cbd5e1 !important;
        padding: 6px 10px !important;
        font-size: 13px !important;
    }
    .select2-results__option {
        padding: 8px 12px !important;
        font-size: 13px !important;
    }
    .select2-results__option--highlighted[aria-selected] {
        background-color: #2563eb !important;
        color: #fff !important;
    }

    .kpi-stat-card {
        border-radius: 12px;
        border: none;
        box-shadow: 0 4px 14px rgba(0, 0, 0, 0.05);
        transition: transform 0.2s ease, box-shadow 0.2s ease;
        overflow: hidden;
        position: relative;
    }
    .kpi-stat-card:hover {
        transform: translateY(-2px);
        box-shadow: 0 8px 20px rgba(0, 0, 0, 0.08);
    }
    .kpi-stat-card .card-body {
        padding: 18px 20px;
    }
    .kpi-icon-bg {
        position: absolute;
        right: 12px;
        bottom: 8px;
        font-size: 54px;
        opacity: 0.12;
        pointer-events: none;
    }

    .evaluasi-tab .nav-link {
        font-weight: 700;
        color: #475569;
        border: none;
        border-bottom: 3px solid transparent;
        border-radius: 0;
        padding: 12px 18px;
        font-size: 13.5px;
        transition: all 0.2s ease;
    }
    .evaluasi-tab .nav-link:hover {
        color: #1e3a8a;
        background-color: #f8fafc;
    }
    .evaluasi-tab .nav-link.active {
        color: #1e3a8a;
        border-bottom: 3px solid #1e3a8a;
        background-color: #ffffff;
        font-weight: 800;
    }

    .badge-priority-p {
        background-color: #ef4444;
        color: #fff;
        font-weight: 700;
        border-radius: 6px;
    }
    .badge-improvement-i {
        background-color: #f59e0b;
        color: #1e293b;
        font-weight: 700;
        border-radius: 6px;
    }
    .badge-maintained-m {
        background-color: #10b981;
        color: #fff;
        font-weight: 700;
        border-radius: 6px;
    }

    /* HIGH-CONTRAST SOLID BADGES (Fix for Bootstrap 5 text-white/transparent issue) */
    .badge {
        display: inline-block !important;
        font-weight: 700 !important;
        border-radius: 6px !important;
        padding: 4px 9px !important;
        letter-spacing: 0.3px;
        line-height: 1.2 !important;
        text-shadow: none !important;
    }
    .badge-primary, .badge.bg-primary {
        background-color: #1e40af !important;
        color: #ffffff !important;
    }
    .badge-info, .badge.bg-info {
        background-color: #0284c7 !important;
        color: #ffffff !important;
    }
    .badge-success, .badge.bg-success {
        background-color: #059669 !important;
        color: #ffffff !important;
    }
    .badge-danger, .badge.bg-danger {
        background-color: #dc2626 !important;
        color: #ffffff !important;
    }
    .badge-warning, .badge.bg-warning {
        background-color: #d97706 !important;
        color: #ffffff !important;
    }
    .badge-secondary, .badge.bg-secondary {
        background-color: #475569 !important;
        color: #ffffff !important;
    }
    .badge-dark, .badge.bg-dark {
        background-color: #0f172a !important;
        color: #ffffff !important;
    }
    .badge-light, .badge.bg-light {
        background-color: #f1f5f9 !important;
        color: #1e293b !important;
        border: 1px solid #cbd5e1 !important;
    }

    .chart-container-radar {
        position: relative;
        margin: auto;
        height: 440px;
        width: 100%;
        max-width: 680px;
    }

    .custom-table-header th {
        background-color: #1e293b !important;
        color: #ffffff !important;
        font-weight: 700;
        vertical-align: middle !important;
        border: 1px solid #334155 !important;
    }
    .custom-table-subhead th {
        background-color: #334155 !important;
        color: #f8fafc !important;
        font-weight: 600;
        vertical-align: middle !important;
        border: 1px solid #475569 !important;
    }

    .scale-toggle-btn {
        border-radius: 20px;
        font-size: 11.5px;
        font-weight: 700;
        padding: 4px 12px;
        cursor: pointer;
        transition: all 0.2s ease;
    }

    /* PRINT STYLES FOR TAB 7 DOKUMEN CP MAHASISWA (SKPI USH) */
    @media print {
        body * {
            visibility: hidden;
        }
        #printableTranscript, #printableTranscript * {
            visibility: visible;
        }
        #printableTranscript {
            position: absolute;
            left: 0;
            top: 0;
            width: 100%;
            padding: 20px !important;
            box-shadow: none !important;
        }
        .no-print {
            display: none !important;
        }
    }

    .transcript-header-ush {
        text-align: center;
        padding-bottom: 8px;
        margin-bottom: 16px;
    }
</style>
@endpush

@section('inti')
<div class="page-breadcrumb no-print">
    <div class="row">
        <div class="col-12">
            <div class="d-flex align-items-center justify-content-between">
                <div>
                    <h4 class="page-title text-dark font-weight-bold mb-0">
                        <i class="fas fa-chart-pie text-primary mr-2"></i> Dashboard Evaluasi Capaian Pembelajaran Lulusan (CPL)
                    </h4>
                    <p class="text-muted small mb-0 mt-1">
                        Sistem Penilaian Mutu Berbasis Outcome-Based Education (OBE) & Kurikulum {{ $currentProdiName }}
                    </p>
                </div>
                <div class="d-flex align-items-center gap-2">
                    {{-- Scale Mode Quick Switcher --}}
                    <div class="btn-group bg-light p-1 shadow-sm" style="border-radius: 24px;">
                        <a href="{{ request()->fullUrlWithQuery(['skala_mode' => '4']) }}" 
                           class="btn btn-sm scale-toggle-btn {{ $skalaMode === '4' ? 'btn-primary shadow-sm text-white' : 'btn-light text-dark' }}">
                            <i class="fas fa-star mr-1"></i> Skala 0.00 - 4.00 (IPK)
                        </a>
                        <a href="{{ request()->fullUrlWithQuery(['skala_mode' => '100']) }}" 
                           class="btn btn-sm scale-toggle-btn {{ $skalaMode === '100' ? 'btn-primary shadow-sm text-white' : 'btn-light text-dark' }}">
                            <i class="fas fa-percentage mr-1"></i> Skala 0 - 100
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="px-3 px-md-4 mt-3">

    {{-- EXECUTIVE KPI SUMMARY METRICS (TOP CARDS) --}}
    <div class="row mb-3 no-print">
        {{-- Card 1: Rata-rata Capaian CPL --}}
        <div class="col-xl-3 col-md-6 mb-3">
            <div class="card kpi-stat-card text-white h-100" style="background: linear-gradient(135deg, #1e3a8a 0%, #2563eb 100%);">
                <div class="card-body">
                    <span class="text-uppercase small font-weight-bold text-white-50 d-block mb-1">Rata-rata Capaian CPL</span>
                    <h2 class="font-weight-bold mb-1 text-white">
                        @if($kpiOverallAvg100 !== null)
                            {{ $skalaMode === '4' ? number_format($kpiOverallAvg4, 2) : number_format($kpiOverallAvg100, 1) }}
                            <span class="small" style="font-size: 14px; opacity: 0.85;">/ {{ $skalaMode === '4' ? '4.00' : '100' }}</span>
                        @else
                            <span style="font-size: 18px;" class="badge badge-light text-primary font-weight-bold px-2 py-1">Belum Ada Nilai</span>
                        @endif
                    </h2>
                    <p class="small mb-0 text-white-50">
                        <i class="fas fa-info-circle mr-1"></i> Standar Minimum: <strong>{{ $skalaMode === '4' ? '3.0' : '70.0' }}</strong>
                    </p>
                    <i class="fas fa-award kpi-icon-bg text-white"></i>
                </div>
            </div>
        </div>

        {{-- Card 2: Status Ketercapaian Mutu CPL --}}
        <div class="col-xl-3 col-md-6 mb-3">
            <div class="card kpi-stat-card text-white h-100" style="background: linear-gradient(135deg, #065f46 0%, #059669 100%);">
                <div class="card-body">
                    <span class="text-uppercase small font-weight-bold text-white-50 d-block mb-1">Ketercapaian Target Mutu</span>
                    <h2 class="font-weight-bold mb-1 text-white">
                        @if($kpiTotalCpl > 0 && $kpiOverallAvg100 !== null)
                            {{ $kpiCplTercapaiCount }} <span class="small font-weight-normal" style="font-size: 16px;">dari {{ $kpiTotalCpl }} CPL</span>
                        @else
                            <span style="font-size: 18px;" class="badge badge-light text-success font-weight-bold px-2 py-1">Menunggu Data</span>
                        @endif
                    </h2>
                    <p class="small mb-0 text-white-50">
                        @if($kpiTotalCpl > 0 && $kpiOverallAvg100 !== null)
                            <strong>{{ round(($kpiCplTercapaiCount / $kpiTotalCpl) * 100, 1) }}%</strong> CPL memenuhi target kelulusan
                        @else
                            <i class="fas fa-clock mr-1"></i> Belum ada rekaman nilai asesmen
                        @endif
                    </p>
                    <i class="fas fa-check-circle kpi-icon-bg text-white"></i>
                </div>
            </div>
        </div>

        {{-- Card 3: CPL Perlu Prioritas Perbaikan (P) --}}
        <div class="col-xl-3 col-md-6 mb-3">
            <div class="card kpi-stat-card text-white h-100" style="background: linear-gradient(135deg, #991b1b 0%, #dc2626 100%);">
                <div class="card-body">
                    <span class="text-uppercase small font-weight-bold text-white-50 d-block mb-1">CPL Perlu Perbaikan (Priority)</span>
                    <h2 class="font-weight-bold mb-1 text-white">
                        @if($kpiOverallAvg100 !== null)
                            {{ $kpiCplPriorityCount }} <span class="small font-weight-normal" style="font-size: 16px;">CPL</span>
                        @else
                            0 <span class="small font-weight-normal" style="font-size: 16px;">CPL</span>
                        @endif
                    </h2>
                    <p class="small mb-0 text-white-50">
                        <i class="fas fa-exclamation-triangle mr-1"></i> Nilai di bawah {{ $skalaMode === '4' ? '3.0' : '70.0' }} (Kategori P)
                    </p>
                    <i class="fas fa-fire kpi-icon-bg text-white"></i>
                </div>
            </div>
        </div>

        {{-- Card 4: Basis Data Asesmen Riil --}}
        <div class="col-xl-3 col-md-6 mb-3">
            <div class="card kpi-stat-card text-white h-100" style="background: linear-gradient(135deg, #334155 0%, #475569 100%);">
                <div class="card-body">
                    <span class="text-uppercase small font-weight-bold text-white-50 d-block mb-1">Basis Data Penilaian Asesmen</span>
                    <h2 class="font-weight-bold mb-1 text-white">
                        {{ number_format($kpiTotalAssessments) }}
                        <span class="small font-weight-normal" style="font-size: 15px;">Nilai Riil</span>
                    </h2>
                    <p class="small mb-0 text-white-50">
                        <i class="fas fa-user-graduate mr-1"></i> Terdata dari <strong>{{ $kpiTotalStudentsWithScores }}</strong> mahasiswa
                    </p>
                    <i class="fas fa-database kpi-icon-bg text-white"></i>
                </div>
            </div>
        </div>
    </div>

    {{-- GLOBAL FILTER TOOLBAR (Refined Modern Toolbar) --}}
    <div class="card shadow-sm border-0 mb-4 no-print" style="border-radius: 12px; background: #ffffff;">
        <div class="card-body py-3">
            <form method="GET" action="{{ route('evaluasi_cpl.index') }}" id="globalFilterForm">
                <input type="hidden" name="active_tab" value="{{ $activeTab }}" class="input-active-tab">
                <input type="hidden" name="skala_mode" value="{{ $skalaMode }}">

                <div class="d-flex align-items-center flex-wrap" style="gap: 8px;">
                    {{-- Role-Based Faculty & Prodi Selector --}}
                    @if(!in_array((int)$userRole, [4, 7, 17]))
                        {{-- 1. Filter Fakultas (Khusus Admin / Akademik) --}}
                        <div class="d-flex align-items-center">
                            <label class="mb-0 mr-1 font-weight-bold small text-secondary" style="white-space: nowrap;">
                                <i class="fas fa-university text-primary mr-1"></i> Fakultas:
                            </label>
                            <select name="fakultas" class="form-control form-control-sm" style="min-width: 155px; height: 34px; border-radius: 6px;" onchange="this.form['program_id'].value=''; this.form['id_kurikulum'].value='all'; this.form.submit()">
                                <option value="all" {{ ($selectedFakultas === 'all') ? 'selected' : '' }}>Semua Fakultas</option>
                                <option value="FTHB" {{ ($selectedFakultas === 'FTHB') ? 'selected' : '' }}>Fakultas THB (FTHB)</option>
                                <option value="FITH" {{ ($selectedFakultas === 'FITH') ? 'selected' : '' }}>Fakultas ITH (FITH)</option>
                            </select>
                        </div>

                        {{-- 2. Program Studi (Admin) --}}
                        <div class="d-flex align-items-center">
                            <label class="mb-0 mr-1 font-weight-bold small text-secondary" style="white-space: nowrap;">
                                <i class="fas fa-graduation-cap text-primary mr-1"></i> Prodi:
                            </label>
                            <select name="program_id" class="form-control form-control-sm" style="min-width: 175px; max-width: 220px; height: 34px; border-radius: 6px;" onchange="this.form['id_kurikulum'].value='all'; this.form.submit()">
                                @if($selectedFakultas === 'all')
                                    <optgroup label="FAKULTAS TEKNOLOGI, HUKUM DAN BISNIS (FTHB)">
                                        @foreach($allPrograms->filter(fn($p) => str_contains($p->FAKULTAS, 'TEKNOLOGI')) as $prog)
                                            <option value="{{ $prog->ID_PRODI }}" {{ ($selectedProdi == $prog->ID_PRODI) ? 'selected' : '' }}>
                                                {{ $prog->NAMA_PRODI }}
                                            </option>
                                        @endforeach
                                    </optgroup>
                                    <optgroup label="FAKULTAS ILMU TERAPAN DAN HUMANIORA (FITH)">
                                        @foreach($allPrograms->filter(fn($p) => str_contains($p->FAKULTAS, 'TERAPAN') || str_contains($p->FAKULTAS, 'HUMANIORA')) as $prog)
                                            <option value="{{ $prog->ID_PRODI }}" {{ ($selectedProdi == $prog->ID_PRODI) ? 'selected' : '' }}>
                                                {{ $prog->NAMA_PRODI }}
                                            </option>
                                        @endforeach
                                    </optgroup>
                                @else
                                    @foreach($programs as $prog)
                                        <option value="{{ $prog->ID_PRODI }}" {{ ($selectedProdi == $prog->ID_PRODI) ? 'selected' : '' }}>
                                            {{ $prog->NAMA_PRODI }}
                                        </option>
                                    @endforeach
                                @endif
                            </select>
                        </div>
                    @elseif((int)$userRole === 17)
                        {{-- Dekan (Role 17): Terkunci di Fakultas Sendiri dengan Pilihan Prodi Fakultas --}}
                        <div class="d-flex align-items-center">
                            <span class="badge badge-primary px-2 mr-2" style="font-size: 12px; height: 34px; display: inline-flex; align-items: center;" title="{{ $fakultasName }}">
                                <i class="fas fa-university mr-1"></i> {{ $dekanFacultyInfo['short'] ?? 'DEKAN' }}
                            </span>
                            <label class="mb-0 mr-1 font-weight-bold small text-secondary" style="white-space: nowrap;">
                                <i class="fas fa-graduation-cap text-primary mr-1"></i> Prodi Fakultas:
                            </label>
                            <select name="program_id" class="form-control form-control-sm" style="min-width: 175px; max-width: 220px; height: 34px; border-radius: 6px;" onchange="this.form['id_kurikulum'].value='all'; this.form.submit()">
                                @foreach($programs as $prog)
                                    <option value="{{ $prog->ID_PRODI }}" {{ ($selectedProdi == $prog->ID_PRODI) ? 'selected' : '' }}>
                                        {{ $prog->NAMA_PRODI }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    @else
                        {{-- Kaprodi (Role 4, 7): Terkunci di Prodinya --}}
                        <div class="d-flex align-items-center">
                            <span class="badge badge-primary px-3 mr-1" style="font-size: 12.5px; height: 34px; display: inline-flex; align-items: center;">
                                <i class="fas fa-graduation-cap mr-1"></i> {{ $currentProdiName }}
                            </span>
                            <input type="hidden" name="program_id" value="{{ $selectedProdi }}">
                        </div>
                    @endif

                    {{-- 2. Kurikulum --}}
                    <select name="id_kurikulum" class="form-control form-control-sm" style="min-width: 150px; max-width: 190px; height: 34px; border-radius: 6px;" onchange="this.form.submit()">
                        <option value="all" {{ $selectedKurikulum === 'all' ? 'selected' : '' }}>-- Semua Kurikulum --</option>
                        @if(isset($kurikulums))
                            @foreach($kurikulums as $kur)
                                <option value="{{ $kur->id }}" {{ ($selectedKurikulum == $kur->id || $selectedKurikulum == $kur->ID_KURIKULUM) ? 'selected' : '' }}>
                                    {{ $kur->NAMA_KURIKULUM }}
                                </option>
                            @endforeach
                        @endif
                    </select>

                    {{-- 3. Jalur Konsentrasi --}}
                    <select name="konsentrasi" class="form-control form-control-sm" style="min-width: 160px; max-width: 200px; height: 34px; border-radius: 6px;" onchange="this.form.submit()">
                        <option value="all" {{ $selectedKonsentrasi === 'all' ? 'selected' : '' }}>Semua Konsentrasi</option>
                        <option value="umum" {{ $selectedKonsentrasi === 'umum' ? 'selected' : '' }}>MK Umum (Sem 1-4)</option>
                        @if(!empty($konsentrasiList))
                            <optgroup label="Jalur Paket Peminatan (144 SKS)">
                                @foreach($konsentrasiList as $k)
                                    <option value="{{ $k }}" {{ $selectedKonsentrasi === $k ? 'selected' : '' }}>
                                        Jalur {{ $k }}
                                    </option>
                                @endforeach
                            </optgroup>
                        @endif
                    </select>

                    {{-- 4. Tahun Akademik --}}
                    <select name="tahun_akademik" class="form-control form-control-sm" style="min-width: 130px; max-width: 160px; height: 34px; border-radius: 6px;" onchange="this.form.submit()">
                        <option value="all" {{ $selectedTahunAkademik == 'all' ? 'selected' : '' }}>Semua Tahun</option>
                        @foreach($tahunAkademikList as $thn)
                            <option value="{{ $thn }}" {{ $selectedTahunAkademik == $thn ? 'selected' : '' }}>{{ $thn }}</option>
                        @endforeach
                    </select>

                    {{-- 4B. Semester --}}
                    <select name="semester" class="form-control form-control-sm" style="min-width: 140px; max-width: 170px; height: 34px; border-radius: 6px;" onchange="this.form.submit()">
                        <option value="all" {{ ($selectedSemester === 'all') ? 'selected' : '' }}>Semua Semester</option>
                        <optgroup label="Semester Tertentu">
                            @for($s = 1; $s <= 10; $s++)
                                <option value="{{ $s }}" {{ ($selectedSemester == (string)$s) ? 'selected' : '' }}>Semester {{ $s }}</option>
                            @endfor
                        </optgroup>
                        <optgroup label="Tipe Semester">
                            <option value="Ganjil" {{ ($selectedSemester === 'Ganjil') ? 'selected' : '' }}>Semester Ganjil</option>
                            <option value="Genap" {{ ($selectedSemester === 'Genap') ? 'selected' : '' }}>Semester Genap</option>
                        </optgroup>
                    </select>

                    {{-- 5. Tombol Cetak --}}
                    <button type="button" class="btn btn-outline-primary btn-sm font-weight-bold btn-rounded px-3 shadow-sm" onclick="window.print()" title="Cetak Dokumen Transkrip / Laporan" style="height: 34px; white-space: nowrap;">
                        <i class="fas fa-print mr-1"></i> Cetak Laporan
                    </button>
                </div>

                {{-- Row 2: Secondary Filter Badges & Reset --}}
                <div class="d-flex align-items-center flex-wrap mt-2 pt-2 border-top" style="gap: 8px; font-size: 12px;">
                    <span class="font-weight-bold text-secondary mr-1"><i class="fas fa-filter text-primary mr-1"></i> Filter Aktif:</span>
                    <span class="badge badge-primary px-2 py-1"><i class="fas fa-university mr-1"></i> {{ $fakultasName }}</span>
                    <span class="badge badge-info px-2 py-1"><i class="fas fa-graduation-cap mr-1"></i> {{ $currentProdiName }}</span>
                    
                    @if($selectedKurikulum !== 'all' && $kurikulumObj)
                        <span class="badge badge-success px-2 py-1"><i class="fas fa-book mr-1"></i> {{ $kurikulumObj->NAMA_KURIKULUM }}</span>
                    @endif

                    @if($selectedKonsentrasi !== 'all')
                        <span class="badge badge-info px-2 py-1">
                            <i class="fas fa-compass mr-1"></i> {{ $selectedKonsentrasi === 'umum' ? 'MK Umum (Sem 1-4)' : 'Jalur '.$selectedKonsentrasi }}
                        </span>
                    @endif

                    @if($selectedTahunAkademik !== 'all')
                        <span class="badge badge-secondary px-2 py-1"><i class="fas fa-calendar mr-1"></i> TA: {{ $selectedTahunAkademik }}</span>
                    @endif

                    @if($selectedSemester !== 'all')
                        <span class="badge badge-warning text-dark px-2 py-1"><i class="fas fa-calendar-day mr-1"></i> {{ is_numeric($selectedSemester) ? 'Semester '.$selectedSemester : 'Semester '.$selectedSemester }}</span>
                    @endif

                    <span class="badge badge-light border text-dark px-2 py-1">
                        <i class="fas fa-balance-scale mr-1"></i> Skala: <strong>{{ $skalaMode === '4' ? '0.00 - 4.00' : '0 - 100' }}</strong>
                    </span>

                    <a href="{{ route('evaluasi_cpl.index', ['program_id' => $selectedProdi, 'skala_mode' => $skalaMode]) }}" class="btn btn-xs btn-link text-danger font-weight-bold ml-auto p-0" style="font-size: 11.5px;">
                        <i class="fas fa-undo mr-1"></i> Reset Filter
                    </a>
                </div>
            </form>
        </div>
    </div>

    {{-- NAV TABS (10 TABS OBE EVALUATION) --}}
    <ul class="nav nav-tabs evaluasi-tab mb-3 no-print bg-white p-2 rounded shadow-sm border-0" id="evaluasiTab" role="tablist">
        <li class="nav-item">
            <a class="nav-link {{ $activeTab == 'tahunan' ? 'active' : '' }}" id="tab-tahunan" data-toggle="tab" href="#tahunan" role="tab">
                <i class="fas fa-calendar-alt mr-1"></i> 1. Evaluasi Tahunan
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link {{ $activeTab == 'siklus' ? 'active' : '' }}" id="tab-siklus" data-toggle="tab" href="#siklus" role="tab">
                <i class="fas fa-sync-alt mr-1"></i> 2. Evaluasi Siklus
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link {{ $activeTab == 'analisis-mk' ? 'active' : '' }}" id="tab-analisis-mk" data-toggle="tab" href="#analisis-mk" role="tab">
                <i class="fas fa-book mr-1"></i> 3. Analisis MK
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link {{ $activeTab == 'analisis-cpl' ? 'active' : '' }}" id="tab-analisis-cpl" data-toggle="tab" href="#analisis-cpl" role="tab">
                <i class="fas fa-award mr-1"></i> 4. Analisis CP Prodi
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link {{ $activeTab == 'analisis-cpmk' ? 'active' : '' }}" id="tab-analisis-cpmk" data-toggle="tab" href="#analisis-cpmk" role="tab">
                <i class="fas fa-bullseye mr-1"></i> 5. Analisis CPMK
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link {{ $activeTab == 'analisis-subcpmk' ? 'active' : '' }}" id="tab-analisis-subcpmk" data-toggle="tab" href="#analisis-subcpmk" role="tab">
                <i class="fas fa-tasks mr-1"></i> 6. Analisis Sub-CPMK
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link {{ $activeTab == 'analisis-mhs' ? 'active' : '' }}" id="tab-analisis-mhs" data-toggle="tab" href="#analisis-mhs" role="tab">
                <i class="fas fa-user-graduate mr-1"></i> 7. Analisis Mahasiswa
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link {{ $activeTab == 'analisis-dosen' ? 'active' : '' }}" id="tab-analisis-dosen" data-toggle="tab" href="#analisis-dosen" role="tab">
                <i class="fas fa-chalkboard-teacher mr-1"></i> 8. Analisis Dosen
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link {{ $activeTab == 'dokumen-cpl' ? 'active' : '' }}" id="tab-dokumen-cpl" data-toggle="tab" href="#dokumen-cpl" role="tab">
                <i class="fas fa-file-invoice mr-1 text-primary"></i> 9. Dokumen CP (SKPI)
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link {{ $activeTab == 'evaluasi-pl' ? 'active' : '' }}" id="tab-evaluasi-pl" data-toggle="tab" href="#evaluasi-pl" role="tab">
                <i class="fas fa-briefcase mr-1"></i> 10. Evaluasi PL
            </a>
        </li>
    </ul>

    <div class="tab-content" id="evaluasiTabContent">

        {{-- TAB 1 - EVALUASI CP TAHUNAN --}}
        <div class="tab-pane fade {{ $activeTab == 'tahunan' ? 'show active' : '' }}" id="tahunan" role="tabpanel">
            <div class="card shadow-sm border-0 mb-4" style="border-radius: 12px;">
                <div class="card-header bg-white font-weight-bold border-bottom d-flex align-items-center justify-content-between py-3">
                    <div>
                        <span class="text-primary font-weight-bold" style="font-size: 16px;">
                            <i class="fas fa-table mr-2"></i> Evaluasi Capaian Pembelajaran (CP) Tahunan
                        </span>
                        <div class="small text-muted mt-1">Rata-rata Skor per Angkatan Mahasiswa (Skala {{ $skalaMode == '4' ? '0.00 - 4.00' : '0 - 100' }})</div>
                    </div>
                    <div>
                        <span class="badge badge-light border text-muted px-2 py-1 small">
                            <i class="fas fa-check-circle text-success mr-1"></i> Data Terintegrasi Asesmen Riil
                        </span>
                    </div>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-bordered text-center align-middle mb-0 text-dark" style="font-size: 13.5px;">
                            <thead class="custom-table-header">
                                <tr>
                                    <th style="width: 50px;">No</th>
                                    <th style="width: 130px;">Kode CPL</th>
                                    <th class="text-left" style="min-width: 280px;">Deskripsi Capaian Pembelajaran</th>
                                    @foreach($years as $yr)
                                        <th style="min-width: 90px;">Angkatan {{ $yr }}</th>
                                    @endforeach
                                    <th style="min-width: 110px; background-color: #0f172a !important;">Rata-rata</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($cpls as $index => $cpl)
                                    @php
                                        $cplCode = $cpl->kode_cpl ?: 'CP-' . ($index + 1);
                                        $overallAvg100 = $tahunanAvgPerCpl[$cpl->id] ?? null;
                                        $overallDisplay = ($overallAvg100 !== null)
                                            ? ($skalaMode == '4' ? number_format($overallAvg100 / 25, 2) : number_format($overallAvg100, 1))
                                            : null;
                                    @endphp
                                    <tr>
                                        <td class="font-weight-bold bg-light">{{ $index + 1 }}</td>
                                        <td class="font-weight-bold text-primary">{{ $cplCode }}</td>
                                        <td class="text-left font-weight-medium text-dark" style="max-width: 360px;">
                                            {{ $cpl->deskripsi_cpl }}
                                        </td>
                                        
                                        @foreach($years as $yr)
                                            @php
                                                $val100 = $tahunanMatrix[$cpl->id][$yr] ?? null;
                                                $valDisp = ($val100 !== null)
                                                    ? ($skalaMode == '4' ? number_format($val100 / 25, 2) : number_format($val100, 1))
                                                    : null;
                                                
                                                if ($val100 !== null) {
                                                    $isHigh = ($skalaMode == '4') ? (($val100 / 25) >= 3.20) : ($val100 >= 80);
                                                    $isMid  = ($skalaMode == '4') ? (($val100 / 25) >= 3.0) : ($val100 >= 70);
                                                    $textColor = $isHigh ? '#10b981' : ($isMid ? '#f59e0b' : '#ef4444');
                                                }
                                            @endphp
                                            <td class="font-weight-bold" style="font-size: 13.5px;">
                                                @if($valDisp !== null)
                                                    <span style="color: {{ $textColor }};">{{ $valDisp }}</span>
                                                @else
                                                    <span class="text-muted font-italic font-weight-normal" title="Belum ada data nilai asesmen">-</span>
                                                @endif
                                            </td>
                                        @endforeach

                                        <td class="font-weight-bold bg-light text-dark" style="font-size: 14px;">
                                            @if($overallDisplay !== null)
                                                <span class="text-dark">{{ $overallDisplay }}</span>
                                            @else
                                                <span class="badge badge-secondary px-2 py-1 font-weight-normal">Belum Ada Data</span>
                                            @endif
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="{{ count($years) + 4 }}" class="py-5 text-muted font-weight-bold text-center">
                                            <i class="fas fa-info-circle fa-2x text-muted mb-2 d-block"></i>
                                            Belum ada data CPL yang dikonfigurasi pada kurikulum / prodi ini.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        {{-- TAB 2 - EVALUASI CP TIAP SIKLUS (SEMESTER & MULTI-TAHUN) --}}
        <div class="tab-pane fade {{ $activeTab == 'siklus' ? 'show active' : '' }}" id="siklus" role="tabpanel">
            
            {{-- SECTION 1: SIKLUS TIAP SEMESTER (GANJIL vs GENAP & SEMESTER 1-10 SPESIFIK PER CPL) --}}
            <div class="card shadow-sm border-0 mb-4" style="border-radius: 12px;">
                <div class="card-header bg-white font-weight-bold border-bottom d-flex align-items-center justify-content-between py-3">
                    <div>
                        <span class="text-primary font-weight-bold" style="font-size: 16px;">
                            <i class="fas fa-sync-alt mr-2"></i> Evaluasi CP tiap Siklus Semester (Ganjil vs Genap & Semester 1 - 10)
                        </span>
                        <div class="small text-muted mt-1">Dihitung spesifik hanya dari mata kuliah kurikulum yang memetakan ke CPL terkait</div>
                    </div>
                    <div style="font-size: 11.5px;" class="d-flex align-items-center gap-2">
                        <span class="badge badge-priority-p px-2 py-1" title="Perlu remedial & evaluasi pembelajaran">P (< 70 / 3.0)</span>
                        <span class="badge badge-improvement-i px-2 py-1 ml-1" title="Perlu penguatan materi">I (70 - 79.9)</span>
                        <span class="badge badge-maintained-m px-2 py-1 ml-1" title="Target tercapai & dipertahankan">M (≥ 80 / 3.20)</span>
                    </div>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-bordered text-center align-middle mb-0 text-dark" style="font-size: 13px;">
                            <thead>
                                <tr class="custom-table-header">
                                    <th rowspan="2" style="width: 40px; vertical-align: middle;">No</th>
                                    <th rowspan="2" style="width: 120px; vertical-align: middle;">Kode CPL</th>
                                    <th colspan="2" style="background-color: #2563eb !important; border-color: #1d4ed8 !important;">SIKLUS GANJIL</th>
                                    <th colspan="2" style="background-color: #0d9488 !important; border-color: #0f766e !important;">SIKLUS GENAP</th>
                                    <th colspan="10" style="background-color: #475569 !important; border-color: #334155 !important;">BREAKDOWN SEMESTER (MK PENDUKUNG CPL)</th>
                                </tr>
                                <tr class="custom-table-subhead">
                                    <th style="min-width: 75px; background-color: #1d4ed8 !important;">Nilai</th>
                                    <th style="min-width: 65px; background-color: #1d4ed8 !important;">Status</th>
                                    <th style="min-width: 75px; background-color: #0f766e !important;">Nilai</th>
                                    <th style="min-width: 65px; background-color: #0f766e !important;">Status</th>
                                    <th style="min-width: 50px;">S1</th>
                                    <th style="min-width: 50px;">S2</th>
                                    <th style="min-width: 50px;">S3</th>
                                    <th style="min-width: 50px;">S4</th>
                                    <th style="min-width: 50px;">S5</th>
                                    <th style="min-width: 50px;">S6</th>
                                    <th style="min-width: 50px;">S7</th>
                                    <th style="min-width: 50px;">S8</th>
                                    <th style="min-width: 50px;">S9</th>
                                    <th style="min-width: 50px;">S10</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($cpls as $index => $cpl)
                                    @php
                                        $cplCode = $cpl->kode_cpl ?: 'CP-' . ($index + 1);
                                        $semData = $siklusSemesterMatrix[$cpl->id] ?? [];
                                        
                                        $valGanjil100 = $semData['ganjil'] ?? null;
                                        $valGenap100  = $semData['genap'] ?? null;

                                        $valGanjilDisp = ($valGanjil100 !== null) ? ($skalaMode == '4' ? number_format($valGanjil100 / 25, 2) : number_format($valGanjil100, 1)) : '-';
                                        $valGenapDisp  = ($valGenap100 !== null)  ? ($skalaMode == '4' ? number_format($valGenap100 / 25, 2)  : number_format($valGenap100, 1))  : '-';

                                        $stGanjil = $semData['status_ganjil'] ?? ['status' => '-', 'badge' => 'badge-secondary'];
                                        $stGenap  = $semData['status_genap'] ?? ['status' => '-', 'badge' => 'badge-secondary'];
                                    @endphp
                                    <tr>
                                        <td class="font-weight-bold bg-light">{{ $index + 1 }}</td>
                                        <td class="font-weight-bold text-primary">{{ $cplCode }}</td>
                                        
                                        {{-- Ganjil --}}
                                        <td class="font-weight-bold">{{ $valGanjilDisp }}</td>
                                        <td>
                                            <span class="badge {{ $stGanjil['badge'] }} px-2 py-1" style="font-size: 11px;">
                                                {{ $stGanjil['status'] }}
                                            </span>
                                        </td>

                                        {{-- Genap --}}
                                        <td class="font-weight-bold">{{ $valGenapDisp }}</td>
                                        <td>
                                            <span class="badge {{ $stGenap['badge'] }} px-2 py-1" style="font-size: 11px;">
                                                {{ $stGenap['status'] }}
                                            </span>
                                        </td>

                                        {{-- Semester 1 - 10 Breakdown --}}
                                        @for($s = 1; $s <= 10; $s++)
                                            @php
                                                $sVal100 = $semData['semesters'][$s] ?? null;
                                                $sValDisp = ($sVal100 !== null) ? ($skalaMode == '4' ? number_format($sVal100 / 25, 2) : number_format($sVal100, 1)) : '-';
                                                $bgSem = ($s % 2 != 0) ? '#f8fafc' : '#ffffff';
                                            @endphp
                                            <td style="background-color: {{ $bgSem }}; font-size: 12px;" class="{{ $sVal100 !== null ? 'font-weight-bold text-dark' : 'text-muted' }}">
                                                {{ $sValDisp }}
                                            </td>
                                        @endfor
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="16" class="py-4 text-muted font-weight-bold text-center">Belum ada data CPL.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            {{-- SECTION 2: SIKLUS TIAP TAHUN AKADEMIK / MULTI-TAHUN --}}
            <div class="card shadow-sm border-0 mb-4" style="border-radius: 12px;">
                <div class="card-header bg-white font-weight-bold border-bottom d-flex align-items-center justify-content-between py-3">
                    <span class="text-dark font-weight-bold" style="font-size: 15px;">
                        <i class="fas fa-history mr-2 text-primary"></i> Evaluasi CP tiap Siklus Multi-Tahun
                    </span>
                    <small class="text-muted">Perbandingan Kinerja Antar Siklus Angkatan</small>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-bordered text-center align-middle mb-0 text-dark" style="font-size: 13.5px;">
                            <thead>
                                @php
                                    $s1Label = !empty($siklus1Years) ? (min($siklus1Years) == max($siklus1Years) ? min($siklus1Years) : min($siklus1Years).'-'.max($siklus1Years)) : '-';
                                    $s2Label = !empty($siklus2Years) ? (min($siklus2Years) == max($siklus2Years) ? min($siklus2Years) : min($siklus2Years).'-'.max($siklus2Years)) : '-';
                                @endphp
                                <tr class="custom-table-header">
                                    <th rowspan="2" style="width: 50px; vertical-align: middle;">No</th>
                                    <th rowspan="2" style="width: 140px; vertical-align: middle;">Kode CPL</th>
                                    <th colspan="2" style="background-color: #1e3a8a !important;">SIKLUS 1 ({{ $s1Label }})</th>
                                    <th colspan="2" style="background-color: #0d9488 !important;">SIKLUS 2 ({{ $s2Label }})</th>
                                    <th rowspan="2" style="width: 140px; vertical-align: middle; background-color: #0f172a !important;">Tindakan Mutu Final</th>
                                </tr>
                                <tr class="custom-table-subhead">
                                    <th style="min-width: 120px;">Nilai Rata-rata</th>
                                    <th style="min-width: 100px;">Tindakan</th>
                                    <th style="min-width: 120px;">Nilai Rata-rata</th>
                                    <th style="min-width: 100px;">Tindakan</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($cpls as $index => $cpl)
                                    @php
                                        $cplCode = $cpl->kode_cpl ?: 'CP-' . ($index + 1);
                                        $sData = $siklusMatrix[$cpl->id] ?? [];
                                        $val1_100 = $sData['siklus1'] ?? null;
                                        $val2_100 = $sData['siklus2'] ?? null;

                                        $val1_disp = ($val1_100 !== null) ? ($skalaMode == '4' ? number_format($val1_100 / 25, 2) : number_format($val1_100, 1)) : '-';
                                        $val2_disp = ($val2_100 !== null) ? ($skalaMode == '4' ? number_format($val2_100 / 25, 2) : number_format($val2_100, 1)) : '-';

                                        $st1 = ($val1_100 === null) ? '-' : ($val1_100 < 70 ? 'P' : ($val1_100 < 80 ? 'I' : 'M'));
                                        $st2 = ($val2_100 === null) ? '-' : ($val2_100 < 70 ? 'P' : ($val2_100 < 80 ? 'I' : 'M'));

                                        $c1 = $st1 == 'P' ? '#ef4444' : ($st1 == 'I' ? '#f59e0b' : ($st1 == 'M' ? '#10b981' : '#64748b'));
                                        $c2 = $st2 == 'P' ? '#ef4444' : ($st2 == 'I' ? '#f59e0b' : ($st2 == 'M' ? '#10b981' : '#64748b'));
                                    @endphp
                                    <tr>
                                        <td class="font-weight-bold bg-light">{{ $index + 1 }}</td>
                                        <td class="font-weight-bold text-primary">{{ $cplCode }}</td>
                                        
                                        <td class="font-weight-bold" style="color: {{ $c1 }};">{{ $val1_disp }}</td>
                                        <td class="font-weight-bold" style="color: {{ $c1 }};">{{ $st1 }}</td>

                                        <td class="font-weight-bold" style="color: {{ $c2 }};">{{ $val2_disp }}</td>
                                        <td class="font-weight-bold" style="color: {{ $c2 }};">{{ $st2 }}</td>

                                        <td class="font-weight-bold">
                                            <span class="badge {{ $sData['badge_class'] ?? 'badge-secondary' }} px-3 py-2" style="font-size: 12.5px;">
                                                {{ $sData['status_label'] ?? '-' }}
                                            </span>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="7" class="py-4 text-muted font-weight-bold text-center">Belum ada data CPL.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        {{-- TAB 3 - ANALISIS BERDASARKAN MATA KULIAH --}}
        <div class="tab-pane fade {{ $activeTab == 'analisis-mk' ? 'show active' : '' }}" id="analisis-mk" role="tabpanel">
            <div class="row">
                <div class="col-md-7 mb-4">
                    <div class="card shadow-sm border-0 h-100" style="border-radius: 12px;">
                        <div class="card-header bg-white font-weight-bold border-bottom text-primary d-flex align-items-center justify-content-between py-2 flex-wrap" style="gap: 8px;">
                            <div class="d-flex align-items-center">
                                <span class="font-weight-bold mr-2"><i class="fas fa-book mr-1 text-primary"></i> Analisis Berdasarkan Mata Kuliah</span>
                                <span class="badge badge-light border text-primary font-weight-bold" id="badgeMkCountTab3">
                                    <i class="fas fa-layer-group mr-1"></i> {{ count($mkDistribution) }} MK
                                </span>
                            </div>
                            <div class="d-flex align-items-center" style="gap: 6px;">
                                <label for="filterSemTab3" class="mb-0 font-weight-bold small text-secondary" style="white-space: nowrap;">
                                    <i class="fas fa-filter text-primary mr-1"></i> Semester:
                                </label>
                                <select id="filterSemTab3" class="form-control form-control-sm font-weight-bold shadow-sm" style="min-width: 140px; height: 32px; border-radius: 6px;">
                                    <option value="all">Semua Semester</option>
                                    <optgroup label="Semester Tertentu">
                                        @for($s = 1; $s <= 10; $s++)
                                            <option value="{{ $s }}" {{ ($selectedSemester == (string)$s) ? 'selected' : '' }}>Semester {{ $s }}</option>
                                        @endfor
                                    </optgroup>
                                    <optgroup label="Tipe Semester">
                                        <option value="Ganjil" {{ ($selectedSemester === 'Ganjil') ? 'selected' : '' }}>Semester Ganjil</option>
                                        <option value="Genap" {{ ($selectedSemester === 'Genap') ? 'selected' : '' }}>Semester Genap</option>
                                    </optgroup>
                                </select>
                            </div>
                        </div>
                        <div class="card-body p-0">
                            <div class="table-responsive" style="max-height: 480px; overflow-y: auto;">
                                <table class="table table-bordered text-center align-middle mb-0" id="tableSebaranMkTab3" style="font-size: 13px;">
                                    <thead class="bg-light font-weight-bold text-dark">
                                        <tr>
                                            <th style="width: 45px;">No</th>
                                            <th class="text-left">Mata Kuliah</th>
                                            <th style="width: 75px;">Sem</th>
                                            <th style="width: 85px;">Sangat Baik (≥80)</th>
                                            <th style="width: 85px;">Baik (70-79)</th>
                                            <th style="width: 85px;">Cukup (60-69)</th>
                                            <th style="width: 85px;">Kurang (<60)</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @forelse($mkDistribution as $dist)
                                            <tr class="tab3-mk-row" 
                                                data-semester="{{ $dist['semester'] }}"
                                                data-has-data="{{ $dist['has_data'] ? '1' : '0' }}"
                                                data-sb="{{ $dist['sangat_baik'] }}"
                                                data-b="{{ $dist['baik'] }}"
                                                data-c="{{ $dist['cukup'] }}"
                                                data-k="{{ $dist['kurang'] }}"
                                                data-total="{{ $dist['total_mhs'] }}">
                                                <td class="font-weight-bold row-num">{{ $loop->iteration }}</td>
                                                <td class="text-left font-weight-bold text-dark">
                                                    {{ $dist['kode_mk'] }} - {{ $dist['nama_mk'] }}
                                                </td>
                                                <td>
                                                    @if(is_numeric($dist['semester']))
                                                        <span class="badge badge-secondary px-2 py-1 font-weight-bold" style="font-size: 11px;">Sem {{ $dist['semester'] }}</span>
                                                    @else
                                                        <span class="badge badge-light border text-muted px-2 py-1" style="font-size: 11px;">{{ $dist['semester'] }}</span>
                                                    @endif
                                                </td>
                                                @if($dist['has_data'])
                                                    <td class="text-success font-weight-bold">{{ $dist['sangat_baik'] }}</td>
                                                    <td class="text-primary font-weight-bold">{{ $dist['baik'] }}</td>
                                                    <td class="text-warning font-weight-bold">{{ $dist['cukup'] }}</td>
                                                    <td class="text-danger font-weight-bold">{{ $dist['kurang'] }}</td>
                                                @else
                                                    <td class="text-muted font-italic">-</td>
                                                    <td class="text-muted font-italic">-</td>
                                                    <td class="text-muted font-italic">-</td>
                                                    <td class="text-muted font-italic">-</td>
                                                @endif
                                            </tr>
                                        @empty
                                            <tr id="emptyRowInitial">
                                                <td colspan="7" class="py-4 text-muted text-center">Belum ada data mata kuliah pada kurikulum/konsentrasi ini.</td>
                                            </tr>
                                        @endforelse
                                        <tr id="emptySemTab3" style="display: none;">
                                            <td colspan="7" class="py-4 text-muted text-center">
                                                <i class="fas fa-info-circle mr-1 text-info"></i> Tidak ada mata kuliah pada semester yang dipilih.
                                            </td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-md-5 mb-4">
                    <div class="card shadow-sm border-0 h-100" style="border-radius: 12px;">
                        <div class="card-header bg-white font-weight-bold border-bottom text-primary d-flex align-items-center justify-content-between py-2">
                            <span><i class="fas fa-chart-bar mr-2"></i> Sebaran Capaian Mahasiswa</span>
                            <span class="badge badge-light border text-muted" id="chartSemInfoBadge">Semua Semester</span>
                        </div>
                        <div class="card-body d-flex flex-column justify-content-center">
                            <div style="height: 320px;">
                                <canvas id="barSebaranChart"></canvas>
                            </div>
                            <div class="mt-3 text-center text-muted small">
                                <span class="mr-3"><i class="fas fa-square mr-1" style="color: #10b981;"></i> Sangat Baik (≥80)</span>
                                <span class="mr-3"><i class="fas fa-square mr-1" style="color: #2563eb;"></i> Baik (70-79)</span>
                                <span class="mr-3"><i class="fas fa-square mr-1" style="color: #f59e0b;"></i> Cukup (60-69)</span>
                                <span><i class="fas fa-square mr-1" style="color: #ef4444;"></i> Kurang (<60)</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- TAB 4 - ANALISIS BERDASARKAN CP PRODI (RADAR PETA OUTPUT BY MK) --}}
        <div class="tab-pane fade {{ $activeTab == 'analisis-cpl' ? 'show active' : '' }}" id="analisis-cpl" role="tabpanel">
            <div class="card shadow-sm border-0 mb-4" style="border-radius: 12px;">
                <div class="card-header bg-white font-weight-bold border-bottom d-flex align-items-center justify-content-between py-3">
                    <span class="text-primary font-weight-bold" style="font-size: 16px;">
                        <i class="fas fa-award mr-2"></i> Analisis Berdasarkan CP Prodi - Peta Output by MK
                    </span>
                    <form method="GET" action="{{ route('evaluasi_cpl.index') }}" class="d-flex align-items-center" style="gap: 8px;">
                        <input type="hidden" name="active_tab" value="analisis-cpl" class="input-active-tab">
                        <input type="hidden" name="program_id" value="{{ $selectedProdi }}">
                        <input type="hidden" name="skala_mode" value="{{ $skalaMode }}">
                        <input type="hidden" name="id_kurikulum" value="{{ $selectedKurikulum }}">
                        <input type="hidden" name="konsentrasi" value="{{ $selectedKonsentrasi }}">
                        <input type="hidden" name="tahun_akademik" value="{{ $selectedTahunAkademik }}">
                        <input type="hidden" name="semester" value="{{ $selectedSemester }}">
                        <input type="hidden" name="angkatan" value="{{ $selectedAngkatan }}">
                        <label class="mb-0 font-weight-bold small"><i class="fas fa-award text-warning mr-1"></i> Pilih CPL:</label>
                        <select name="id_cpl" class="form-control form-control-sm font-weight-bold shadow-sm" style="min-width: 260px;" onchange="this.form.submit()">
                            @foreach($cpls as $index => $cpl)
                                <option value="{{ $cpl->id }}" {{ ($selectedCplId == $cpl->id) ? 'selected' : '' }}>
                                    {{ $cpl->kode_cpl ?: 'CP-' . ($index + 1) }} - {{ Str::limit($cpl->deskripsi_cpl, 40) }}
                                </option>
                            @endforeach
                        </select>
                    </form>
                </div>
                <div class="card-body">
                    <div class="row align-items-center">
                        <div class="col-lg-8 col-md-12">
                            <div class="chart-container-radar">
                                <h5 class="text-center font-weight-normal text-secondary mb-3" style="font-size: 20px;">
                                    Peta Output Mata Kuliah ({{ $selectedCpl->kode_cpl ?? 'CPL' }})
                                </h5>
                                @if(count($radarCpmkData) > 0)
                                    <canvas id="radarCplMkChart"></canvas>
                                @else
                                    <div class="alert alert-light text-center py-5 border rounded font-weight-bold text-muted my-4 shadow-sm">
                                        <i class="fas fa-info-circle fa-2x text-info mb-2 d-block"></i>
                                        Belum ada data nilai riil asesmen mahasiswa untuk mata kuliah pendukung CPL ini.
                                    </div>
                                @endif
                            </div>
                        </div>
                        <div class="col-lg-4 col-md-12 mt-4 mt-lg-0">
                            <div class="card bg-light border-0 p-4" style="border-radius: 12px;">
                                <h6 class="font-weight-bold text-dark border-bottom pb-2">Keterangan Grafik Radar:</h6>
                                <ul class="list-unstyled mb-0 font-weight-medium text-secondary small">
                                    <li class="mb-3 d-flex align-items-center">
                                        <span class="d-inline-block mr-2" style="width: 20px; height: 4px; background-color: #1e3a8a; border-radius: 2px;"></span>
                                        <strong>Garis Biru Navy:</strong> Realisasi Nilai Capaian per MK
                                    </li>
                                    <li class="mb-3 d-flex align-items-center">
                                        <span class="d-inline-block mr-2" style="width: 20px; height: 0px; border-top: 3px dashed #ef4444;"></span>
                                        <strong>Garis Merah Putus-putus:</strong> Standar Target ({{ $standarMinimum }})
                                    </li>
                                </ul>

                                <div class="mt-4 pt-3 border-top">
                                    <div class="card p-3 text-center text-white border-0 shadow-sm" style="border-radius: 10px; background: linear-gradient(135deg, #1e3a8a 0%, #3b82f6 100%);">
                                        <small class="text-uppercase font-weight-bold opacity-75">Nilai Rata-rata CPL</small>
                                        <h3 class="font-weight-bold text-white mb-0">
                                            {{ count($radarCpmkData) > 0 ? number_format(array_sum($radarCpmkData)/count($radarCpmkData), 2) : '-' }}
                                        </h3>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- Peta Hirarki Hubungan & Capaian CPMK dan Sub-CPMK Pendukung CPL --}}
                    <div class="mt-4 pt-3 border-top">
                        <div class="d-flex align-items-center justify-content-between mb-3 flex-wrap" style="gap: 10px;">
                            <div>
                                <h6 class="font-weight-bold text-dark mb-0" style="font-size: 15px;">
                                    <i class="fas fa-sitemap text-primary mr-2"></i> Peta Hirarki Capaian CPMK & Sub-CPMK untuk {{ $selectedCpl->kode_cpl ?? 'CPL Terpilih' }}
                                </h6>
                                <small class="text-muted">Daftar CPMK dan Sub-CPMK penyusun capaian lulusan ini beserta kontribusi pembobotan dan status pemenuhan asesmen</small>
                            </div>
                            <span class="badge badge-primary px-3 py-1 font-weight-bold" style="font-size: 12px; border-radius: 6px;">
                                {{ count($cplCpmkBreakdown) }} CPMK Terkait
                            </span>
                        </div>

                        {{-- Mini KPI Cards Tab 4 --}}
                        <div class="row mb-3">
                            <div class="col-6 col-md-3 mb-2 mb-md-0">
                                <div class="card bg-light border-0 p-3 mb-0 shadow-sm" style="border-radius: 10px; border-left: 4px solid #2563eb !important;">
                                    <small class="text-muted font-weight-bold text-uppercase" style="font-size: 11px;">CPMK Terkait</small>
                                    <h4 class="font-weight-bold text-primary mb-0 mt-1">{{ count($cplCpmkBreakdown) }} <span style="font-size: 13px; font-weight: normal;">CPMK</span></h4>
                                </div>
                            </div>
                            <div class="col-6 col-md-3 mb-2 mb-md-0">
                                <div class="card bg-light border-0 p-3 mb-0 shadow-sm" style="border-radius: 10px; border-left: 4px solid #0891b2 !important;">
                                    <small class="text-muted font-weight-bold text-uppercase" style="font-size: 11px;">Mata Kuliah Terlibat</small>
                                    <h4 class="font-weight-bold text-info mb-0 mt-1">
                                        @php
                                            $allMks = [];
                                            foreach($cplCpmkBreakdown as $b) {
                                                if (isset($b['mk_groups'])) {
                                                    foreach($b['mk_groups'] as $mg) {
                                                        $allMks[$mg['id_matkul']] = true;
                                                    }
                                                }
                                            }
                                        @endphp
                                        {{ count($allMks) }} <span style="font-size: 13px; font-weight: normal;">MK</span>
                                    </h4>
                                </div>
                            </div>
                            <div class="col-6 col-md-3 mb-2 mb-md-0">
                                <div class="card bg-light border-0 p-3 mb-0 shadow-sm" style="border-radius: 10px; border-left: 4px solid #6366f1 !important;">
                                    <small class="text-muted font-weight-bold text-uppercase" style="font-size: 11px;">Total Sub-CPMK</small>
                                    <h4 class="font-weight-bold text-dark mb-0 mt-1">
                                        @php
                                            $totalAllSubs = 0;
                                            foreach($cplCpmkBreakdown as $b) {
                                                if (isset($b['mk_groups'])) {
                                                    foreach($b['mk_groups'] as $mg) {
                                                        $totalAllSubs += $mg['subs_count'];
                                                    }
                                                }
                                            }
                                        @endphp
                                        {{ $totalAllSubs }} <span style="font-size: 13px; font-weight: normal;">Sub-CPMK</span>
                                    </h4>
                                </div>
                            </div>
                            <div class="col-6 col-md-3 mb-2 mb-md-0">
                                <div class="card bg-light border-0 p-3 mb-0 shadow-sm" style="border-radius: 10px; border-left: 4px solid {{ (count($radarCpmkData) > 0 && (array_sum($radarCpmkData)/count($radarCpmkData)) >= ($skalaMode === '4' ? 3.0 : 70)) ? '#059669' : '#dc2626' }} !important;">
                                    <small class="text-muted font-weight-bold text-uppercase" style="font-size: 11px;">Rata-rata Skor CPL</small>
                                    <h4 class="font-weight-bold mb-0 mt-1" style="color: {{ (count($radarCpmkData) > 0 && (array_sum($radarCpmkData)/count($radarCpmkData)) >= ($skalaMode === '4' ? 3.0 : 70)) ? '#059669' : '#dc2626' }};">
                                        {{ count($radarCpmkData) > 0 ? number_format(array_sum($radarCpmkData)/count($radarCpmkData), 2) : '-' }}
                                    </h4>
                                </div>
                            </div>
                        </div>

                        <div class="table-responsive">
                            <table class="table table-bordered align-middle mb-0 text-dark" style="font-size: 13px;">
                                <thead class="custom-table-header text-center">
                                    <tr>
                                        <th style="width: 250px;">CPMK Induk & Capaian</th>
                                        <th class="text-left" style="min-width: 170px;">Mata Kuliah</th>
                                        <th style="width: 55px;">SKS</th>
                                        <th style="width: 120px;">Kode Sub-CPMK</th>
                                        <th class="text-left" style="min-width: 240px;">Kemampuan Akhir (Sub-CPMK)</th>
                                        <th style="width: 95px;">Bobot Sub</th>
                                        <th style="width: 95px;">Skor Nilai</th>
                                        <th style="width: 125px;">Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse($cplCpmkBreakdown as $bCpmk)
                                        @if(!empty($bCpmk['has_subs']) && !empty($bCpmk['mk_groups']))
                                            @php $isFirstCpmkRow = true; @endphp
                                            @foreach($bCpmk['mk_groups'] as $mkGroup)
                                                @php $isFirstMkRow = true; @endphp
                                                @foreach($mkGroup['subs'] as $subItem)
                                                    <tr>
                                                        {{-- Rowspan CPMK Level --}}
                                                        @if($isFirstCpmkRow)
                                                            <td rowspan="{{ $bCpmk['total_subs_count'] }}" class="align-middle bg-light" style="vertical-align: middle; background-color: #f8fafc;">
                                                                <div class="d-flex align-items-center justify-content-between mb-2">
                                                                    <span class="badge badge-info px-2 py-1 font-weight-bold" style="background-color: #2563eb; color: #fff; font-size: 12px; border-radius: 4px;">
                                                                        {{ strtoupper($bCpmk['kode_cpmk']) }}
                                                                    </span>
                                                                    @if(!empty($bCpmk['bobot_thd_cpl']) && $bCpmk['bobot_thd_cpl'] > 0)
                                                                        <span class="badge badge-dark px-2 py-1 font-weight-bold" style="background-color: #1e293b; color: #fff; font-size: 11px; border-radius: 4px;">
                                                                            Bobot: {{ $bCpmk['bobot_thd_cpl'] }}%
                                                                        </span>
                                                                    @endif
                                                                </div>
                                                                <div class="small font-weight-medium text-dark mb-3" style="line-height: 1.45;">
                                                                    {{ $bCpmk['deskripsi'] }}
                                                                </div>
                                                                <div class="p-2 rounded bg-white border shadow-sm">
                                                                    <div class="d-flex align-items-center justify-content-between mb-1">
                                                                        <span class="text-muted small font-weight-bold" style="font-size: 10.5px;">RATA-RATA CPMK:</span>
                                                                        <strong class="font-weight-bold" style="font-size: 13.5px; color: {{ ($bCpmk['nilai_100'] ?? 0) >= 70 ? '#059669' : '#dc2626' }};">
                                                                            @if($bCpmk['nilai_100'] !== null)
                                                                                {{ $skalaMode === '4' ? number_format($bCpmk['nilai_4'], 2) : number_format($bCpmk['nilai_100'], 1) }}
                                                                            @else
                                                                                -
                                                                            @endif
                                                                        </strong>
                                                                    </div>
                                                                    <div class="text-center">
                                                                        @if($bCpmk['status'] === 'Tercapai')
                                                                            <span class="badge badge-success w-100 py-1 font-weight-bold" style="font-size: 10.5px; background-color: #059669; color: #fff; border-radius: 4px;">
                                                                                <i class="fas fa-check-circle mr-1"></i> Tercapai
                                                                            </span>
                                                                        @elseif($bCpmk['status'] === 'Perlu Perbaikan')
                                                                            <span class="badge badge-danger w-100 py-1 font-weight-bold" style="font-size: 10.5px; background-color: #dc2626; color: #fff; border-radius: 4px;">
                                                                                <i class="fas fa-exclamation-triangle mr-1"></i> Perlu Perbaikan
                                                                            </span>
                                                                        @else
                                                                            <span class="badge badge-secondary w-100 py-1 font-weight-bold" style="font-size: 10.5px; background-color: #64748b; color: #fff; border-radius: 4px;">
                                                                                Belum Ada Data
                                                                            </span>
                                                                        @endif
                                                                    </div>
                                                                </div>
                                                            </td>
                                                            @php $isFirstCpmkRow = false; @endphp
                                                        @endif

                                                        {{-- Rowspan MK Level --}}
                                                        @if($isFirstMkRow)
                                                            <td rowspan="{{ $mkGroup['subs_count'] }}" class="text-left font-weight-bold align-middle" style="color: #0f172a; max-width: 190px;">
                                                                <span class="badge badge-dark px-1.5 py-0.5 mr-1 font-weight-bold" style="background-color: #334155; color: #fff; font-size: 10px; border-radius: 3px;">
                                                                    S{{ $mkGroup['semester'] }}
                                                                </span>
                                                                {{ $mkGroup['nama_mk'] }}
                                                            </td>
                                                            <td rowspan="{{ $mkGroup['subs_count'] }}" class="text-center font-weight-bold align-middle bg-light text-muted">
                                                                {{ $mkGroup['sks'] }}
                                                            </td>
                                                            @php $isFirstMkRow = false; @endphp
                                                        @endif

                                                        {{-- Sub-CPMK Level --}}
                                                        <td class="text-center align-middle">
                                                            <span class="badge badge-dark px-2 py-1 font-weight-bold" style="background-color: #334155; color: #fff; font-size: 11px; border-radius: 4px;">
                                                                {{ strtoupper($subItem['kode']) }}
                                                            </span>
                                                        </td>
                                                        <td class="text-left font-weight-medium text-dark align-middle" style="max-width: 290px;">
                                                            {{ $subItem['deskripsi'] }}
                                                        </td>
                                                        <td class="text-center font-weight-bold text-primary align-middle">
                                                            {{ $subItem['bobot'] }}%
                                                        </td>
                                                        <td class="text-center font-weight-bold align-middle" style="font-size: 13.5px;">
                                                            @if($subItem['nilai_100'] !== null)
                                                                <span style="color: {{ $subItem['nilai_100'] >= 70 ? '#059669' : '#dc2626' }};">
                                                                    {{ $skalaMode === '4' ? number_format($subItem['nilai_4'], 2) : number_format($subItem['nilai_100'], 1) }}
                                                                </span>
                                                            @else
                                                                <span class="text-muted font-italic">-</span>
                                                            @endif
                                                        </td>
                                                        <td class="text-center align-middle">
                                                            @if($subItem['status'] === 'Tercapai')
                                                                <span class="badge badge-success px-2 py-1 font-weight-bold" style="background-color: #059669; color: #fff; font-size: 11px; border-radius: 4px;">
                                                                    <i class="fas fa-check-circle mr-1"></i> Tercapai
                                                                </span>
                                                            @elseif($subItem['status'] === 'Perlu Perbaikan')
                                                                <span class="badge badge-danger px-2 py-1 font-weight-bold" style="background-color: #dc2626; color: #fff; font-size: 11px; border-radius: 4px;">
                                                                    <i class="fas fa-exclamation-triangle mr-1"></i> Perlu Perbaikan
                                                                </span>
                                                            @else
                                                                <span class="badge badge-secondary px-2 py-1 font-weight-bold" style="background-color: #64748b; color: #fff; font-size: 11px; border-radius: 4px;">
                                                                    Belum Ada Data
                                                                </span>
                                                            @endif
                                                        </td>
                                                    </tr>
                                                @endforeach
                                            @endforeach
                                        @else
                                            {{-- CPMK without Sub-CPMK --}}
                                            <tr>
                                                <td class="align-middle bg-light" style="vertical-align: middle; background-color: #f8fafc;">
                                                    <div class="d-flex align-items-center justify-content-between mb-2">
                                                        <span class="badge badge-info px-2 py-1 font-weight-bold" style="background-color: #2563eb; color: #fff; font-size: 12px; border-radius: 4px;">
                                                            {{ strtoupper($bCpmk['kode_cpmk']) }}
                                                        </span>
                                                        @if(!empty($bCpmk['bobot_thd_cpl']) && $bCpmk['bobot_thd_cpl'] > 0)
                                                            <span class="badge badge-dark px-2 py-1 font-weight-bold" style="background-color: #1e293b; color: #fff; font-size: 11px; border-radius: 4px;">
                                                                Bobot: {{ $bCpmk['bobot_thd_cpl'] }}%
                                                            </span>
                                                        @endif
                                                    </div>
                                                    <div class="small font-weight-medium text-dark">
                                                        {{ $bCpmk['deskripsi'] }}
                                                    </div>
                                                </td>
                                                <td colspan="7" class="text-center text-muted font-italic py-4 align-middle">
                                                    Belum ada data Sub-CPMK yang dipetakan pada CPMK ini untuk mata kuliah di kurikulum ini.
                                                </td>
                                            </tr>
                                        @endif
                                    @empty
                                        <tr>
                                            <td colspan="8" class="text-center text-muted py-5 font-weight-bold">
                                                <i class="fas fa-info-circle fa-2x mb-2 d-block text-muted"></i>
                                                Belum ada CPMK yang dipetakan ke CPL ini.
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

        {{-- TAB 5 - ANALISIS BERDASARKAN CPMK --}}
        <div class="tab-pane fade {{ $activeTab == 'analisis-cpmk' ? 'show active' : '' }}" id="analisis-cpmk" role="tabpanel">
            <div class="row">
                <div class="col-lg-5 mb-4">
                    <div class="card shadow-sm border-0 h-100" style="border-radius: 12px;">
                        <div class="card-header bg-white font-weight-bold border-bottom text-primary py-3">
                            <i class="fas fa-chart-pie mr-2"></i> Radar Capaian CPMK
                        </div>
                        <div class="card-body">
                            <div class="chart-container-radar" style="height: 380px;">
                                @if(count($cpmkRadarData) > 0)
                                    <canvas id="radarCpmkOverviewChart"></canvas>
                                @else
                                    <div class="alert alert-light text-center py-5 border rounded text-muted font-weight-bold">
                                        <i class="fas fa-info-circle fa-2x mb-2 text-info d-block"></i>
                                        Belum ada data nilai riil asesmen untuk CPMK pada kurikulum ini.
                                    </div>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-lg-7 mb-4">
                    <div class="card shadow-sm border-0 h-100" style="border-radius: 12px;">
                        <div class="card-header bg-white font-weight-bold border-bottom d-flex align-items-center justify-content-between py-3">
                            <span class="text-primary font-weight-bold"><i class="fas fa-bullseye mr-2"></i> Daftar Capaian CPMK</span>
                            <span class="badge badge-light border text-muted">Total: {{ count($cpmkAttainmentList) }} CPMK</span>
                        </div>
                        <div class="card-body p-0">
                            <div class="table-responsive" style="max-height: 480px; overflow-y: auto;">
                                <table class="table table-bordered text-center align-middle mb-0" style="font-size: 13px;">
                                    <thead class="bg-light font-weight-bold text-dark">
                                        <tr>
                                            <th style="width: 40px;">No</th>
                                            <th style="width: 110px;">Kode CPMK</th>
                                            <th class="text-left" style="min-width: 220px;">Deskripsi CPMK</th>
                                            <th style="width: 100px;">Terkait CPL</th>
                                            <th style="width: 80px;">Sub-CPMK</th>
                                            <th style="width: 100px;">Skor Nilai</th>
                                            <th style="width: 120px;">Status</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @forelse($cpmkAttainmentList as $item)
                                            <tr>
                                                <td class="font-weight-bold bg-light">{{ $loop->iteration }}</td>
                                                <td><span class="badge badge-info px-2 py-1 font-weight-bold" style="font-size: 12px;">{{ strtoupper($item['kode_cpmk'] ?: 'CPMK-'.$item['id']) }}</span></td>
                                                <td class="text-left font-weight-medium text-dark">{{ $item['deskripsi'] }}</td>
                                                <td>
                                                    @if(!empty($item['cpl_codes']))
                                                        @foreach($item['cpl_codes'] as $cCode)
                                                            <span class="badge badge-primary px-2 py-1 mr-1 mb-1 font-weight-bold" style="font-size: 11px;">{{ strtoupper($cCode) }}</span>
                                                        @endforeach
                                                    @else
                                                        <span class="text-muted small">-</span>
                                                    @endif
                                                </td>
                                                <td class="font-weight-bold">{{ $item['sub_count'] }}</td>
                                                <td class="font-weight-bold" style="font-size: 13.5px;">
                                                    @if($item['nilai_100'] !== null)
                                                        <span style="color: {{ $item['nilai_100'] >= 70 ? '#059669' : '#dc2626' }};">
                                                            {{ $skalaMode === '4' ? number_format($item['nilai_4'], 2) : number_format($item['nilai_100'], 1) }}
                                                        </span>
                                                    @else
                                                        <span class="text-muted font-italic">-</span>
                                                    @endif
                                                </td>
                                                <td>
                                                    @if($item['status'] === 'Tercapai')
                                                        <span class="badge badge-success px-2 py-1" style="font-size: 11.5px;">
                                                            <i class="fas fa-check-circle mr-1"></i> Tercapai
                                                        </span>
                                                    @elseif($item['status'] === 'Perlu Perbaikan')
                                                        <span class="badge badge-danger px-2 py-1" style="font-size: 11.5px;">
                                                            <i class="fas fa-exclamation-triangle mr-1"></i> Perlu Perbaikan
                                                        </span>
                                                    @else
                                                        <span class="badge badge-secondary px-2 py-1" style="font-size: 11.5px;">
                                                            Belum Ada Data
                                                        </span>
                                                    @endif
                                                </td>
                                            </tr>
                                        @empty
                                            <tr><td colspan="7" class="py-4 text-muted text-center">Belum ada data CPMK untuk prodi/kurikulum ini.</td></tr>
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- TAB 6 - ANALISIS BERDASARKAN SUB-CPMK --}}
        <div class="tab-pane fade {{ $activeTab == 'analisis-subcpmk' ? 'show active' : '' }}" id="analisis-subcpmk" role="tabpanel">
            <div class="card shadow-sm border-0 mb-4" style="border-radius: 12px;">
                <div class="card-header bg-white font-weight-bold border-bottom d-flex align-items-center justify-content-between py-3 flex-wrap" style="gap: 10px;">
                    <div>
                        <span class="text-primary font-weight-bold" style="font-size: 16px;">
                            <i class="fas fa-tasks mr-2"></i> Analisis Capaian Sub-CPMK
                        </span>
                        <div class="small text-muted mt-1">Detail Pemenuhan Asesmen Berbasis Komponen Sub-CPMK & Mata Kuliah</div>
                    </div>
                    <form method="GET" action="{{ route('evaluasi_cpl.index') }}" class="d-flex align-items-center" style="gap: 8px;">
                        <input type="hidden" name="active_tab" value="analisis-subcpmk" class="input-active-tab">
                        <input type="hidden" name="program_id" value="{{ $selectedProdi }}">
                        <input type="hidden" name="skala_mode" value="{{ $skalaMode }}">
                        <input type="hidden" name="id_kurikulum" value="{{ $selectedKurikulum }}">
                        <input type="hidden" name="konsentrasi" value="{{ $selectedKonsentrasi }}">
                        <input type="hidden" name="tahun_akademik" value="{{ $selectedTahunAkademik }}">
                        <input type="hidden" name="semester" value="{{ $selectedSemester }}">
                        <input type="hidden" name="angkatan" value="{{ $selectedAngkatan }}">
                        <label class="mb-0 font-weight-bold small"><i class="fas fa-filter text-primary mr-1"></i> Filter Mata Kuliah:</label>
                        <select name="id_sub_mk" class="form-control form-control-sm font-weight-bold shadow-sm" style="min-width: 240px; max-width: 320px;" onchange="this.form.submit()">
                            <option value="all" {{ $selectedSubMkId === 'all' ? 'selected' : '' }}>-- Semua Mata Kuliah --</option>
                            @foreach($matkuls as $mk)
                                <option value="{{ $mk->id }}" {{ $selectedSubMkId == $mk->id ? 'selected' : '' }}>
                                    {{ $mk->kode_mk }} - {{ Str::limit($mk->nama_mk, 35) }}
                                </option>
                            @endforeach
                        </select>
                    </form>
                </div>
                <div class="card-body">
                    @if(count($subCpmkChartData) > 0)
                        <div class="mb-4 p-3 bg-light rounded">
                            <h6 class="font-weight-bold text-dark mb-3"><i class="fas fa-chart-bar mr-2 text-primary"></i> Grafik Ketercapaian Sub-CPMK (Sampel 15 Teratas)</h6>
                            <div style="height: 240px;">
                                <canvas id="barSubCpmkChart"></canvas>
                            </div>
                        </div>
                    @endif

                    <div class="table-responsive">
                        <table class="table table-bordered align-middle mb-0 text-dark" style="font-size: 13px;">
                            <thead class="custom-table-header text-center">
                                <tr>
                                    <th style="width: 50px;">Sem</th>
                                    <th class="text-left" style="min-width: 180px;">Mata Kuliah</th>
                                    <th style="width: 55px;">SKS</th>
                                    <th style="width: 110px;">CPMK Induk</th>
                                    <th style="width: 95px;">Bobot CPMK</th>
                                    <th style="width: 120px;">Kode Sub-CPMK</th>
                                    <th class="text-left" style="min-width: 250px;">Rumusan Sub-CPMK</th>
                                    <th style="width: 110px;">Bobot thd CPMK</th>
                                    <th style="width: 110px;">Bobot thd MK</th>
                                    <th style="width: 95px;">Skor Nilai</th>
                                    <th style="width: 125px;">Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($subCpmkHierarchical as $mkGroup)
                                    @php $isFirstMkRow = true; @endphp
                                    @foreach($mkGroup['cpmk_groups'] as $cg)
                                        @php $isFirstCpmkRow = true; @endphp
                                        @foreach($cg['sub_items'] as $subItem)
                                            <tr>
                                                {{-- Rowspan MK Level --}}
                                                @if($isFirstMkRow)
                                                    <td rowspan="{{ $mkGroup['total_count'] }}" class="text-center font-weight-bold bg-light align-middle" style="font-size: 13.5px;">
                                                        <span class="badge badge-dark px-2 py-1" style="background-color: #1e293b; color: #fff;">
                                                            S{{ $mkGroup['semester'] }}
                                                        </span>
                                                    </td>
                                                    <td rowspan="{{ $mkGroup['total_count'] }}" class="text-left font-weight-bold align-middle" style="color: #0f172a; max-width: 200px;">
                                                        {{ $mkGroup['nama_mk'] }}
                                                    </td>
                                                    <td rowspan="{{ $mkGroup['total_count'] }}" class="text-center font-weight-bold align-middle bg-light text-muted">
                                                        {{ $mkGroup['sks'] }}
                                                    </td>
                                                    @php $isFirstMkRow = false; @endphp
                                                @endif

                                                {{-- Rowspan CPMK Level --}}
                                                @if($isFirstCpmkRow)
                                                    <td rowspan="{{ $cg['count'] }}" class="text-center align-middle" style="background-color: #f8fafc;">
                                                        <span class="badge badge-info font-weight-bold px-2 py-1" style="font-size: 12px; background-color: #2563eb; color: #fff;">
                                                            {{ strtoupper($cg['kode_cpmk']) }}
                                                        </span>
                                                    </td>
                                                    <td rowspan="{{ $cg['count'] }}" class="text-center font-weight-bold align-middle" style="background-color: #f8fafc; color: #1e3a8a;">
                                                        {{ $cg['bobot_cpmk'] }}%
                                                    </td>
                                                    @php $isFirstCpmkRow = false; @endphp
                                                @endif

                                                {{-- Sub-CPMK Level --}}
                                                <td class="text-center">
                                                    <span class="badge badge-dark px-2 py-1 font-weight-bold" style="background-color: #334155; color: #fff; font-size: 11.5px;">
                                                        {{ strtoupper($subItem['kode_sub_cpmk']) }}
                                                    </span>
                                                </td>
                                                <td class="text-left font-weight-medium text-dark" style="max-width: 320px;">
                                                    {{ $subItem['deskripsi'] }}
                                                </td>
                                                <td class="text-center font-weight-bold text-primary">
                                                    {{ $subItem['bobot_thd_cpmk'] }}%
                                                </td>
                                                <td class="text-center font-weight-bold text-indigo" style="color: #4f46e5;">
                                                    {{ $subItem['bobot_thd_mk'] }}%
                                                </td>
                                                <td class="text-center font-weight-bold" style="font-size: 13.5px;">
                                                    @if($subItem['nilai_100'] !== null)
                                                        <span style="color: {{ $subItem['nilai_100'] >= 70 ? '#059669' : '#dc2626' }};">
                                                            {{ $skalaMode === '4' ? number_format($subItem['nilai_4'], 2) : number_format($subItem['nilai_100'], 1) }}
                                                        </span>
                                                    @else
                                                        <span class="text-muted font-italic">-</span>
                                                    @endif
                                                </td>
                                                <td class="text-center">
                                                    @if($subItem['status'] === 'Tercapai')
                                                        <span class="badge badge-success px-2 py-1" style="background-color: #059669; color: #fff; font-size: 11.5px;">
                                                            <i class="fas fa-check-circle mr-1"></i> Tercapai
                                                        </span>
                                                    @elseif($subItem['status'] === 'Perlu Perbaikan')
                                                        <span class="badge badge-danger px-2 py-1" style="background-color: #dc2626; color: #fff; font-size: 11.5px;">
                                                            <i class="fas fa-exclamation-triangle mr-1"></i> Perlu Perbaikan
                                                        </span>
                                                    @else
                                                        <span class="badge badge-secondary px-2 py-1" style="background-color: #64748b; color: #fff; font-size: 11.5px;">
                                                            Belum Ada Data
                                                        </span>
                                                    @endif
                                                </td>
                                            </tr>
                                        @endforeach
                                    @endforeach
                                @empty
                                    <tr>
                                        <td colspan="11" class="py-5 text-muted text-center font-weight-bold">
                                            <i class="fas fa-info-circle fa-2x mb-2 d-block text-muted"></i>
                                            Belum ada data Sub-CPMK yang dipetakan untuk mata kuliah pada filter ini.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        {{-- TAB 7 - ANALISIS BERDASARKAN MAHASISWA --}}
        <div class="tab-pane fade {{ $activeTab == 'analisis-mhs' ? 'show active' : '' }}" id="analisis-mhs" role="tabpanel">
            <div class="card shadow-sm border-0 mb-4" style="border-radius: 12px;">
                <div class="card-header bg-white font-weight-bold border-bottom d-flex flex-wrap align-items-center justify-content-between py-3" style="gap: 12px;">
                    <div>
                        <span class="text-primary font-weight-bold" style="font-size: 16px;">
                            <i class="fas fa-user-graduate mr-2"></i> Analisis Berdasarkan Mahasiswa
                        </span>
                        <div class="mt-1">
                            <span class="badge badge-light border text-dark font-weight-bold mr-1" style="font-size: 11.5px;">
                                <i class="fas fa-university text-primary mr-1"></i> {{ $fakultasName }}
                            </span>
                            <span class="badge badge-info font-weight-bold mr-1" style="font-size: 11.5px;">
                                <i class="fas fa-graduation-cap mr-1"></i> {{ $currentProdiName }}
                            </span>
                            <span class="badge badge-secondary" style="font-size: 11px;">
                                {{ count($students) }} Mahasiswa Terdata
                            </span>
                        </div>
                    </div>
                    <form method="GET" action="{{ route('evaluasi_cpl.index') }}" class="d-flex align-items-center flex-wrap" style="gap: 8px;">
                        <input type="hidden" name="active_tab" value="analisis-mhs" class="input-active-tab">
                        <input type="hidden" name="fakultas" value="{{ $selectedFakultas }}">
                        <input type="hidden" name="skala_mode" value="{{ $skalaMode }}">
                        <input type="hidden" name="id_kurikulum" value="{{ $selectedKurikulum }}">
                        <input type="hidden" name="konsentrasi" value="{{ $selectedKonsentrasi }}">
                        <input type="hidden" name="tahun_akademik" value="{{ $selectedTahunAkademik }}">
                        <input type="hidden" name="semester" value="{{ $selectedSemester }}">
                        <input type="hidden" name="angkatan" value="{{ $selectedAngkatan }}">

                        @if(count($programs) > 1)
                            <div class="d-flex align-items-center">
                                <label class="mb-0 font-weight-bold small text-muted mr-1" style="white-space: nowrap;">Prodi:</label>
                                <select name="program_id" class="form-control form-control-sm" style="min-width: 150px; max-width: 180px; height: 34px; border-radius: 6px;" onchange="this.form['nim'].value=''; this.form.submit()">
                                    @foreach($programs as $prog)
                                        <option value="{{ $prog->ID_PRODI }}" {{ ($selectedProdi == $prog->ID_PRODI) ? 'selected' : '' }}>
                                            {{ $prog->NAMA_PRODI }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                        @else
                            <input type="hidden" name="program_id" value="{{ $selectedProdi }}">
                        @endif

                        <div class="d-flex align-items-center" style="min-width: 290px;">
                            <label class="mb-0 font-weight-bold small text-muted mr-1" style="white-space: nowrap;"><i class="fas fa-search text-primary mr-1"></i> Cari Mhs:</label>
                            <select name="nim" id="select2MahasiswaTab7" class="form-control form-control-sm select2-searchable-mhs font-weight-bold" style="min-width: 240px; width: 300px;" onchange="this.form.submit()">
                                @forelse($students as $mhs)
                                    <option value="{{ $mhs->nim }}" {{ ($selectedNim == $mhs->nim) ? 'selected' : '' }}>
                                        {{ $mhs->nim }} - {{ $mhs->nama }} (Angkatan {{ $mhs->angkatan }})
                                    </option>
                                @empty
                                    <option value="">(Belum Ada Mahasiswa pada Prodi ini)</option>
                                @endforelse
                            </select>
                        </div>
                    </form>
                </div>
                <div class="card-body">
                    @if($selectedStudent)
                        <div class="row align-items-center">
                            <div class="col-lg-8 col-md-12">
                                <div class="chart-container-radar">
                                    <h5 class="text-center font-weight-normal text-secondary mb-3" style="font-size: 20px;">
                                        Peta Capaian CPL - {{ $selectedStudent->nama }}
                                    </h5>
                                    <canvas id="radarMhsCplChart"></canvas>
                                </div>
                            </div>
                            <div class="col-lg-4 col-md-12 mt-4 mt-lg-0">
                                <div class="card bg-light border-0 p-4" style="border-radius: 12px;">
                                    <h6 class="font-weight-bold text-dark border-bottom pb-2">Data Mahasiswa:</h6>
                                    <table class="table table-borderless table-sm mb-3" style="font-size: 13.5px;">
                                        <tr>
                                            <td class="text-muted font-weight-bold" style="width: 90px;">NIM</td>
                                            <td>: <span class="font-weight-bold text-dark">{{ $selectedStudent->nim }}</span></td>
                                        </tr>
                                        <tr>
                                            <td class="text-muted font-weight-bold">NAMA</td>
                                            <td>: <span class="font-weight-bold text-primary">{{ $selectedStudent->nama }}</span></td>
                                        </tr>
                                        <tr>
                                            <td class="text-muted font-weight-bold">ANGKATAN</td>
                                            <td>: <span class="badge badge-info px-2 py-1">{{ $selectedStudent->angkatan ?? '-' }}</span></td>
                                        </tr>
                                    </table>

                                    @php
                                        $validScores = array_filter($studentRadarData, fn($v) => $v !== null);
                                    @endphp
                                    <div class="card p-3 text-center text-white border-0 shadow-sm mt-3" style="border-radius: 10px; background: linear-gradient(135deg, #1e3a8a 0%, #3b82f6 100%);">
                                        <small class="text-uppercase font-weight-bold opacity-75">Capaian Rata-rata CPL</small>
                                        <h3 class="font-weight-bold text-white mb-0">
                                            {{ !empty($validScores) ? number_format(array_sum($validScores)/count($validScores), 2) : '-' }}
                                        </h3>
                                    </div>
                                </div>
                            </div>
                        </div>
                    @else
                        <div class="alert alert-light text-center py-5 border rounded text-muted font-weight-bold my-3 shadow-sm">
                            <i class="fas fa-user-graduate fa-2x mb-2 text-info d-block"></i>
                            Belum ada data mahasiswa yang terdaftar atau memiliki rekaman nilai untuk filter Kurikulum / Tahun Akademik yang dipilih.
                        </div>
                    @endif
                </div>
            </div>
        </div>

        {{-- TAB 8 - ANALISIS BERDASARKAN DOSEN --}}
        <div class="tab-pane fade {{ $activeTab == 'analisis-dosen' ? 'show active' : '' }}" id="analisis-dosen" role="tabpanel">
            <div class="card shadow-sm border-0 mb-4" style="border-radius: 12px;">
                <div class="card-header bg-white font-weight-bold border-bottom d-flex align-items-center justify-content-between py-3">
                    <span class="text-primary font-weight-bold" style="font-size: 16px;">
                        <i class="fas fa-chalkboard-teacher mr-2"></i> Analisis Berdasarkan Dosen
                    </span>
                    <form method="GET" action="{{ route('evaluasi_cpl.index') }}" class="d-flex align-items-center" style="gap: 8px;">
                        <input type="hidden" name="active_tab" value="analisis-dosen" class="input-active-tab">
                        <input type="hidden" name="program_id" value="{{ $selectedProdi }}">
                        <input type="hidden" name="skala_mode" value="{{ $skalaMode }}">
                        <label class="mb-0 font-weight-bold small">Pilih Dosen:</label>
                        <select name="nip_dosen" class="form-control form-control-sm font-weight-bold shadow-sm" style="min-width: 260px;" onchange="this.form.submit()">
                            @forelse($dosens as $dsn)
                                <option value="{{ $dsn->nip }}" {{ ($selectedNip == $dsn->nip) ? 'selected' : '' }}>
                                    {{ $dsn->nama }}
                                </option>
                            @empty
                                <option value="">(Belum Ada Dosen Terdata)</option>
                            @endforelse
                        </select>
                    </form>
                </div>
                <div class="card-body">
                    <div class="row align-items-center">
                        <div class="col-lg-8 col-md-12">
                            <div class="chart-container-radar">
                                <h5 class="text-center font-weight-normal text-secondary mb-3" style="font-size: 20px;">Peta Output by MK Pengampu</h5>
                                <canvas id="radarDosenChart"></canvas>
                            </div>
                        </div>
                        <div class="col-lg-4 col-md-12 mt-4 mt-lg-0">
                            <div class="card bg-light border-0 p-4" style="border-radius: 12px;">
                                <h6 class="font-weight-bold text-dark border-bottom pb-2">Informasi Dosen Pengampu:</h6>
                                <p class="font-weight-bold text-primary mb-1" style="font-size: 15px;">
                                    {{ $selectedDosen->nama ?? 'Semua Dosen' }}
                                </p>
                                <p class="text-muted small mb-3">NIP: {{ $selectedDosen->nip ?? '-' }}</p>

                                <div class="table-responsive">
                                    <table class="table table-bordered table-sm text-center mb-0 bg-white" style="font-size: 12px;">
                                        <thead class="bg-dark text-white">
                                            <tr>
                                                <th>Nama MK</th>
                                                <th>Sangat Baik</th>
                                                <th>Kurang</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @forelse($dosenMkDistribution as $dmk)
                                                <tr>
                                                    <td class="text-left font-weight-bold">{{ $dmk['nama_mk'] }}</td>
                                                    <td class="text-success font-weight-bold">{{ $dmk['sangat_baik'] }}</td>
                                                    <td class="text-danger font-weight-bold">{{ $dmk['kurang'] }}</td>
                                                </tr>
                                            @empty
                                                <tr><td colspan="3" class="text-muted">Tidak ada data MK.</td></tr>
                                            @endforelse
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- TAB 9 - DOKUMEN CP MAHASISWA (TRANSKRIP RESMI USH - SKPI) --}}
        <div class="tab-pane fade {{ $activeTab == 'dokumen-cpl' ? 'show active' : '' }}" id="dokumen-cpl" role="tabpanel">
            <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 no-print" style="gap: 10px;">
                <form method="GET" action="{{ route('evaluasi_cpl.index') }}" class="d-flex align-items-center flex-wrap" style="gap: 8px;">
                    <input type="hidden" name="active_tab" value="dokumen-cpl" class="input-active-tab">
                    <input type="hidden" name="fakultas" value="{{ $selectedFakultas }}">
                    <input type="hidden" name="skala_mode" value="{{ $skalaMode }}">
                    <input type="hidden" name="id_kurikulum" value="{{ $selectedKurikulum }}">
                    <input type="hidden" name="konsentrasi" value="{{ $selectedKonsentrasi }}">
                    <input type="hidden" name="tahun_akademik" value="{{ $selectedTahunAkademik }}">
                    <input type="hidden" name="semester" value="{{ $selectedSemester }}">
                    <input type="hidden" name="angkatan" value="{{ $selectedAngkatan }}">

                    @if(count($programs) > 1)
                        <div class="d-flex align-items-center">
                            <label class="mb-0 font-weight-bold small text-muted mr-1" style="white-space: nowrap;">Prodi:</label>
                            <select name="program_id" class="form-control form-control-sm" style="min-width: 150px; max-width: 180px; height: 34px; border-radius: 6px;" onchange="this.form['nim'].value=''; this.form.submit()">
                                @foreach($programs as $prog)
                                    <option value="{{ $prog->ID_PRODI }}" {{ ($selectedProdi == $prog->ID_PRODI) ? 'selected' : '' }}>
                                        {{ $prog->NAMA_PRODI }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    @else
                        <input type="hidden" name="program_id" value="{{ $selectedProdi }}">
                    @endif

                    <div class="d-flex align-items-center" style="min-width: 290px;">
                        <label class="mb-0 font-weight-bold small text-muted mr-1" style="white-space: nowrap;"><i class="fas fa-search text-primary mr-1"></i> Cari Mhs:</label>
                        <select name="nim" id="select2MahasiswaTab9" class="form-control form-control-sm select2-searchable-mhs font-weight-bold shadow-sm" style="min-width: 240px; width: 300px;" onchange="this.form.submit()">
                            @forelse($students as $mhs)
                                <option value="{{ $mhs->nim }}" {{ ($selectedNim == $mhs->nim) ? 'selected' : '' }}>
                                    {{ $mhs->nim }} - {{ $mhs->nama }} (Angkatan {{ $mhs->angkatan }})
                                </option>
                            @empty
                                <option value="">(Belum Ada Mahasiswa pada Prodi ini)</option>
                            @endforelse
                        </select>
                    </div>
                </form>
                <button type="button" class="btn btn-primary font-weight-bold shadow-sm px-4" onclick="window.print()">
                    <i class="fas fa-print mr-2"></i> Cetak Dokumen CP Mahasiswa (SKPI)
                </button>
            </div>

            {{-- PRINTABLE TRANSCRIPT OFFICIAL USH --}}
            <div id="printableTranscript" class="card shadow border-0 p-4" style="border-radius: 12px; background-color: #fff;">
                <div class="transcript-header-ush">
                    <h3 class="font-weight-bold mb-0 text-dark" style="letter-spacing: 1px; font-size: 20px;">UNIVERSITAS SUGENG HARTONO</h3>
                    <h5 class="text-secondary font-weight-bold mb-1" style="font-size: 15px;">
                        {{ $fakultasName }}
                    </h5>
                    <h6 class="font-weight-bold text-primary mb-1" style="font-size: 14px;">
                        PROGRAM STUDI {{ strtoupper($currentProdiName) }}
                    </h6>
                    <div class="small text-muted mb-2">
                        Jl. Sugeng Hartono No. 1, Telp: (0271) 123456 | Website: https://sugenghartono.ac.id
                    </div>
                    <hr style="border-top: 2px solid #000; margin-top: 6px; margin-bottom: 2px;">
                    <hr style="border-top: 1px solid #000; margin-top: 0; margin-bottom: 14px;">
                    <h5 class="font-weight-bold text-center text-dark text-uppercase mb-0" style="letter-spacing: 0.5px;">
                        TRANSKRIP CAPAIAN PEMBELAJARAN LULUSAN (OBE - SKPI)
                    </h5>
                </div>

                @if($selectedStudent)
                    <div class="mb-4 bg-light p-3 rounded border">
                        <div class="row">
                            <div class="col-md-6">
                                <table class="table table-borderless table-sm mb-0 small">
                                    <tr>
                                        <td class="font-weight-bold" style="width: 130px;">NIM</td>
                                        <td>: <strong>{{ $selectedStudent->nim }}</strong></td>
                                    </tr>
                                    <tr>
                                        <td class="font-weight-bold">NAMA MAHASISWA</td>
                                        <td>: <strong>{{ strtoupper($selectedStudent->nama) }}</strong></td>
                                    </tr>
                                </table>
                            </div>
                            <div class="col-md-6">
                                <table class="table table-borderless table-sm mb-0 small">
                                    <tr>
                                        <td class="font-weight-bold" style="width: 130px;">PROGRAM STUDI</td>
                                        <td>: {{ $currentProdiName }}</td>
                                    </tr>
                                    <tr>
                                        <td class="font-weight-bold">ANGKATAN</td>
                                        <td>: {{ $selectedStudent->angkatan ?? '-' }}</td>
                                    </tr>
                                </table>
                            </div>
                        </div>
                    </div>

                    <div class="row align-items-start">
                        {{-- LEFT COLUMN: RADAR CHART --}}
                        <div class="col-md-6 text-center">
                            <h6 class="font-weight-bold text-secondary mb-2">Grafik Radar Capaian CPL</h6>
                            <div style="height: 400px; width: 100%; position: relative;">
                                <canvas id="radarTranscriptChart"></canvas>
                            </div>
                        </div>

                        {{-- RIGHT COLUMN: CPL TABLE --}}
                        <div class="col-md-6">
                            <div class="table-responsive">
                                <table class="table table-bordered align-middle mb-0" style="font-size: 12px; border: 1.5px solid #333;">
                                    <thead style="background-color: #f2f2f2;" class="text-center font-weight-bold text-dark">
                                        <tr>
                                            <th style="width: 80px; border: 1px solid #333;">Kode CPL</th>
                                            <th style="border: 1px solid #333;">Capaian Pembelajaran Lulusan</th>
                                            <th style="width: 100px; border: 1px solid #333;">Nilai ({{ $skalaMode == '4' ? '0-4.00' : '0-100' }})</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach($cpls as $index => $cpl)
                                            @php
                                                $cplCode = $cpl->kode_cpl ?: 'CP-' . ($index + 1);
                                                $scoreVal = $studentRadarData[$index] ?? null;
                                            @endphp
                                            <tr>
                                                <td class="font-weight-bold text-center" style="border: 1px solid #333;">{{ $cplCode }}</td>
                                                <td style="border: 1px solid #333;">{{ $cpl->deskripsi_cpl }}</td>
                                                <td class="font-weight-bold text-center" style="border: 1px solid #333; font-size: 13px;">
                                                    @if($scoreVal !== null)
                                                        {{ number_format($scoreVal, 2) }}
                                                    @else
                                                        <span class="text-muted font-italic">-</span>
                                                    @endif
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>

                    {{-- SIGNATURE SECTION FOR SKPI USH --}}
                    <div class="row mt-4 pt-4" style="page-break-inside: avoid;">
                        <div class="col-7"></div>
                        <div class="col-5 text-center">
                            <p class="mb-1 text-dark small">Sukoharjo, {{ \Carbon\Carbon::now()->translatedFormat('d F Y') }}</p>
                            <p class="font-weight-bold text-dark mb-5 small">Ketua Program Studi {{ $currentProdiName }},</p>
                            <p class="font-weight-bold text-dark mb-0 text-decoration-underline" style="border-bottom: 1px solid #333; display: inline-block; min-width: 220px;">
                                ( ...................................................... )
                            </p>
                            <p class="text-muted small mb-0">NIDN / NIP. ........................................</p>
                        </div>
                    </div>
                @else
                    <div class="alert alert-light text-center py-5 border rounded text-muted font-weight-bold my-3 shadow-sm">
                        <i class="fas fa-info-circle fa-2x mb-2 text-info d-block"></i>
                        Belum ada data mahasiswa yang terdaftar atau memiliki rekaman nilai untuk filter Kurikulum / Tahun Akademik yang dipilih.
                    </div>
                @endif
            </div>
        </div>

        {{-- TAB 10 - EVALUASI PROFIL LULUSAN (PL) --}}
        <div class="tab-pane fade {{ $activeTab == 'evaluasi-pl' ? 'show active' : '' }}" id="evaluasi-pl" role="tabpanel">
            <div class="card shadow-sm border-0 mb-4" style="border-radius: 12px;">
                <div class="card-header bg-white font-weight-bold border-bottom d-flex align-items-center justify-content-between py-3">
                    <span class="text-primary font-weight-bold" style="font-size: 16px;">
                        <i class="fas fa-briefcase mr-2"></i> Evaluasi Ketercapaian Profil Lulusan (PL)
                    </span>
                    <small class="text-muted font-weight-medium">Dihitung otomatis dari bobot Matriks CPL-PL</small>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-bordered text-center align-middle mb-0 text-dark" style="font-size: 13.5px;">
                            <thead class="bg-light font-weight-bold text-dark">
                                <tr>
                                    <th width="50px">No</th>
                                    <th width="130px">Kode PL</th>
                                    <th class="text-left">Deskripsi Profil Lulusan</th>
                                    <th width="140px">Bobot CPL</th>
                                    <th width="150px">Skor Ketercapaian</th>
                                    <th width="170px">Status Attainment</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($pls as $index => $pl)
                                    @php $att = $plAttainment[$pl->id] ?? null; @endphp
                                    <tr>
                                        <td class="font-weight-bold bg-light">{{ $loop->iteration }}</td>
                                        <td><span class="badge badge-primary px-3 py-1 font-weight-bold" style="font-size:12.5px;">{{ $pl->kode_pl }}</span></td>
                                        <td class="text-left font-weight-bold">{{ $pl->deskripsi_pl }}</td>
                                        <td>
                                            <span class="badge badge-info px-2 py-1" style="font-size:12px;">
                                                {{ $att['weight_sum'] ?? 100 }}% CPL
                                            </span>
                                        </td>
                                        <td class="font-weight-bold">
                                            @if($att && $att['score_100'] !== null)
                                                <span class="text-success" style="font-size:14px;">
                                                    {{ $skalaMode === '4' ? number_format($att['score_4'], 2) : number_format($att['score_100'], 1) }}
                                                </span>
                                            @else
                                                <span class="text-muted font-italic">-</span>
                                            @endif
                                        </td>
                                        <td>
                                            @if($att && $att['status'] === 'Tercapai')
                                                <span class="badge badge-success px-3 py-2 font-weight-bold" style="font-size:12px;">
                                                    <i class="fas fa-check-circle mr-1"></i> Tercapai
                                                </span>
                                            @elseif($att && $att['status'] === 'Perlu Peningkatan')
                                                <span class="badge badge-warning text-dark px-3 py-2 font-weight-bold" style="font-size:12px;">
                                                    <i class="fas fa-exclamation-triangle mr-1"></i> Perlu Peningkatan
                                                </span>
                                            @else
                                                <span class="badge badge-secondary px-3 py-2 font-weight-bold" style="font-size:12px;">
                                                    Belum Ada Data
                                                </span>
                                            @endif
                                        </td>
                                    </tr>
                                @empty
                                    <tr><td colspan="6" class="text-muted py-4 text-center">Belum ada data Profil Lulusan (PL) yang dikonfigurasi.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

    </div>
</div>
@endsection

@push('scripts')
<script>
$(document).ready(function() {
    const minTarget = {{ $standarMinimum }};
    const isGpaScale = "{{ $skalaMode }}" === "4";

    function getRadarOptions(maxVal = (isGpaScale ? 4.5 : 100), step = (isGpaScale ? 1.0 : 20)) {
        return {
            responsive: true,
            maintainAspectRatio: false,
            scales: {
                r: {
                    angleLines: { display: true, color: '#e2e8f0' },
                    grid: { color: '#e2e8f0' },
                    suggestedMin: 0,
                    suggestedMax: maxVal,
                    ticks: {
                        stepSize: step,
                        backdropColor: 'transparent',
                        color: '#64748b',
                        font: { size: 11, weight: 'bold' }
                    },
                    pointLabels: {
                        font: { size: 11, weight: 'bold' },
                        color: '#1e293b'
                    }
                }
            },
            plugins: {
                legend: { display: false }
            }
        };
    }

    function createRadarDatasets(labels, dataValues) {
        const targetValues = new Array(labels.length).fill(minTarget);
        return [
            {
                label: 'Realisasi Capaian',
                data: dataValues,
                borderColor: '#1e3a8a',
                borderWidth: 2.5,
                backgroundColor: 'rgba(30, 58, 138, 0.15)',
                pointBackgroundColor: '#1e3a8a',
                pointBorderColor: '#fff',
                pointHoverBackgroundColor: '#fff',
                pointHoverBorderColor: '#1e3a8a',
                pointRadius: 4
            },
            {
                label: 'Standar Target Minimum',
                data: targetValues,
                borderColor: '#ef4444',
                borderWidth: 2,
                borderDash: [4, 4],
                backgroundColor: 'transparent',
                pointRadius: 0
            }
        ];
    }

    // 1. BAR CHART SEBARAN CAPAIAN (TAB 3)
    let barSebaranChartInstance = null;
    const ctxBar = document.getElementById('barSebaranChart');
    if (ctxBar) {
        barSebaranChartInstance = new Chart(ctxBar.getContext('2d'), {
            type: 'bar',
            data: {
                labels: ['Sangat Baik (≥80)', 'Baik (70-79)', 'Cukup (60-69)', 'Kurang (<60)'],
                datasets: [{
                    data: @json($overallSebaran),
                    backgroundColor: ['#10b981', '#2563eb', '#f59e0b', '#ef4444'],
                    borderRadius: 6
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { 
                    legend: { display: false },
                    tooltip: {
                        callbacks: {
                            label: function(ctx) {
                                return ctx.raw + '%';
                            }
                        }
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        max: 100,
                        ticks: { callback: v => v + '%' }
                    }
                }
            }
        });
    }

    // Filter Semester Tab 3 (Realtime Filter & Chart Recalculation)
    const filterSemTab3 = document.getElementById('filterSemTab3');
    if (filterSemTab3) {
        function applyTab3SemesterFilter(selectedSem) {
            const rows = document.querySelectorAll('#tableSebaranMkTab3 tbody tr.tab3-mk-row');
            let visibleCount = 0;
            let sumSb = 0;
            let sumB = 0;
            let sumC = 0;
            let sumK = 0;
            let sumTotalMhs = 0;

            rows.forEach(row => {
                const rowSem = (row.getAttribute('data-semester') || '').trim();
                let isMatch = false;

                if (selectedSem === 'all') {
                    isMatch = true;
                } else if (selectedSem === 'Ganjil') {
                    const num = parseInt(rowSem, 10);
                    isMatch = !isNaN(num) && (num % 2 !== 0);
                } else if (selectedSem === 'Genap') {
                    const num = parseInt(rowSem, 10);
                    isMatch = !isNaN(num) && (num % 2 === 0);
                } else {
                    isMatch = (rowSem === selectedSem);
                }

                if (isMatch) {
                    row.style.display = '';
                    visibleCount++;
                    const numCell = row.querySelector('.row-num');
                    if (numCell) numCell.textContent = visibleCount;

                    const hasData = row.getAttribute('data-has-data') === '1';
                    if (hasData) {
                        sumSb += parseInt(row.getAttribute('data-sb') || '0', 10);
                        sumB  += parseInt(row.getAttribute('data-b') || '0', 10);
                        sumC  += parseInt(row.getAttribute('data-c') || '0', 10);
                        sumK  += parseInt(row.getAttribute('data-k') || '0', 10);
                        sumTotalMhs += parseInt(row.getAttribute('data-total') || '0', 10);
                    }
                } else {
                    row.style.display = 'none';
                }
            });

            // Update badge MK count
            const badgeCount = document.getElementById('badgeMkCountTab3');
            if (badgeCount) {
                badgeCount.innerHTML = '<i class="fas fa-layer-group mr-1"></i> ' + visibleCount + ' MK';
            }

            // Update chart header badge
            const chartBadge = document.getElementById('chartSemInfoBadge');
            if (chartBadge) {
                if (selectedSem === 'all') {
                    chartBadge.textContent = 'Semua Semester';
                } else if (selectedSem === 'Ganjil' || selectedSem === 'Genap') {
                    chartBadge.textContent = 'Semester ' + selectedSem;
                } else {
                    chartBadge.textContent = 'Semester ' + selectedSem;
                }
            }

            // Toggle empty row indicator
            const emptySemRow = document.getElementById('emptySemTab3');
            if (emptySemRow) {
                emptySemRow.style.display = (visibleCount === 0 && rows.length > 0) ? '' : 'none';
            }

            // Recalculate Chart data
            if (barSebaranChartInstance) {
                if (sumTotalMhs > 0) {
                    const pctSb = Math.round((sumSb / sumTotalMhs) * 1000) / 10;
                    const pctB  = Math.round((sumB / sumTotalMhs) * 1000) / 10;
                    const pctC  = Math.round((sumC / sumTotalMhs) * 1000) / 10;
                    const pctK  = Math.round((sumK / sumTotalMhs) * 1000) / 10;
                    barSebaranChartInstance.data.datasets[0].data = [pctSb, pctB, pctC, pctK];
                } else {
                    barSebaranChartInstance.data.datasets[0].data = [0, 0, 0, 0];
                }
                barSebaranChartInstance.update();
            }
        }

        filterSemTab3.addEventListener('change', function() {
            applyTab3SemesterFilter(this.value);
        });

        if (filterSemTab3.value && filterSemTab3.value !== 'all') {
            applyTab3SemesterFilter(filterSemTab3.value);
        }
    }

    // 2. RADAR CHART CP PRODI (TAB 4)
    const cplMkLabels = @json($radarCpmkLabels);
    const cplMkData = @json($radarCpmkData);
    const ctxCplMk = document.getElementById('radarCplMkChart');
    if (ctxCplMk && cplMkLabels.length > 0) {
        new Chart(ctxCplMk.getContext('2d'), {
            type: 'radar',
            data: { labels: cplMkLabels, datasets: createRadarDatasets(cplMkLabels, cplMkData) },
            options: getRadarOptions()
        });
    }

    // 2B. RADAR CHART CPMK (TAB 5)
    const cpmkLabels = @json($cpmkRadarLabels);
    const cpmkData = @json($cpmkRadarData);
    const ctxCpmk = document.getElementById('radarCpmkOverviewChart');
    if (ctxCpmk && cpmkLabels.length > 0) {
        new Chart(ctxCpmk.getContext('2d'), {
            type: 'radar',
            data: { labels: cpmkLabels, datasets: createRadarDatasets(cpmkLabels, cpmkData) },
            options: getRadarOptions()
        });
    }

    // 2C. BAR CHART SUB-CPMK (TAB 6)
    const subCpmkLabels = @json($subCpmkChartLabels);
    const subCpmkData = @json($subCpmkChartData);
    const ctxSubCpmk = document.getElementById('barSubCpmkChart');
    if (ctxSubCpmk && subCpmkLabels.length > 0) {
        new Chart(ctxSubCpmk.getContext('2d'), {
            type: 'bar',
            data: {
                labels: subCpmkLabels,
                datasets: [{
                    label: 'Skor Sub-CPMK',
                    data: subCpmkData,
                    backgroundColor: subCpmkData.map(v => (v >= (isGpaScale ? 3.0 : 70) ? '#10b981' : '#ef4444')),
                    borderRadius: 4
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { display: false } },
                scales: {
                    y: {
                        beginAtZero: true,
                        max: (isGpaScale ? 4.0 : 100)
                    }
                }
            }
        });
    }

    // 3. RADAR CHART MAHASISWA (TAB 7)
    const mhsLabels = @json($studentRadarLabels);
    const mhsData = @json($studentRadarData);
    const ctxMhsCpl = document.getElementById('radarMhsCplChart');
    if (ctxMhsCpl && mhsLabels.length > 0) {
        new Chart(ctxMhsCpl.getContext('2d'), {
            type: 'radar',
            data: { labels: mhsLabels, datasets: createRadarDatasets(mhsLabels, mhsData) },
            options: getRadarOptions()
        });
    }

    // 4. RADAR CHART DOSEN (TAB 8)
    const dosenLabels = @json($dosenRadarLabels);
    const dosenData = @json($dosenRadarData);
    const ctxDosen = document.getElementById('radarDosenChart');
    if (ctxDosen && dosenLabels.length > 0) {
        new Chart(ctxDosen.getContext('2d'), {
            type: 'radar',
            data: { labels: dosenLabels, datasets: createRadarDatasets(dosenLabels, dosenData) },
            options: getRadarOptions()
        });
    }

    // 5. RADAR CHART TRANSKRIP DOKUMEN CP MAHASISWA (TAB 9)
    const ctxTranscript = document.getElementById('radarTranscriptChart');
    if (ctxTranscript && mhsLabels.length > 0) {
        new Chart(ctxTranscript.getContext('2d'), {
            type: 'radar',
            data: { labels: mhsLabels, datasets: createRadarDatasets(mhsLabels, mhsData) },
            options: getRadarOptions(isGpaScale ? 4.5 : 100, isGpaScale ? 0.5 : 20)
        });
    }

    // 5B. SELECT2 SEARCHABLE MAHASISWA (TAB 7 & TAB 9)
    if ($.fn.select2) {
        $('.select2-searchable-mhs').select2({
            placeholder: "Ketik NIM atau Nama Mahasiswa...",
            allowClear: false,
            width: '100%',
            dropdownAutoWidth: true
        });

        // Re-adjust select2 width when switching tabs
        $('a[data-toggle="tab"]').on('shown.bs.tab', function (e) {
            $('.select2-searchable-mhs').select2({
                placeholder: "Ketik NIM atau Nama Mahasiswa...",
                allowClear: false,
                width: '100%',
                dropdownAutoWidth: true
            });
        });
    }

    // 6. PERSISTENCE TAB ACTIVE ON CLICK
    $('a[data-toggle="tab"]').on('shown.bs.tab', function (e) {
        const targetHref = $(e.target).attr("href");
        if (targetHref) {
            const tabName = targetHref.replace('#', '');
            $('.input-active-tab').val(tabName);
            if (window.history && window.history.replaceState) {
                const urlParams = new URLSearchParams(window.location.search);
                urlParams.set('active_tab', tabName);
                window.history.replaceState(null, '', '?' + urlParams.toString());
            }
        }
    });
});
</script>
@endpush
