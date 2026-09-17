@extends('layout.home')

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js@3.9.1/dist/chart.min.js"></script>
<style>
    .evaluasi-tab .nav-link {
        font-weight: 700;
        color: #495057;
        border-radius: 8px 8px 0 0;
        padding: 10px 16px;
        font-size: 13.5px;
    }
    .evaluasi-tab .nav-link.active {
        color: #0056b3;
        border-bottom: 3px solid #0056b3;
        background-color: #fff;
    }
    .badge-priority-p {
        background-color: #dc3545;
        color: #fff;
        font-weight: 700;
    }
    .badge-improvement-i {
        background-color: #ffc107;
        color: #212529;
        font-weight: 700;
    }
    .badge-maintained-m {
        background-color: #28a745;
        color: #fff;
        font-weight: 700;
    }
    .chart-container-radar {
        position: relative;
        margin: auto;
        height: 440px;
        width: 100%;
        max-width: 680px;
    }
    .kpi-card {
        background: linear-gradient(135deg, #0056b3 0%, #007bff 100%);
        color: #fff;
        border-radius: 10px;
        padding: 15px 20px;
    }

    /* PRINT STYLES FOR TAB 7 DOKUMEN CP MAHASISWA */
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
        }
        .no-print {
            display: none !important;
        }
    }

    .transcript-header {
        text-align: center;
        border-bottom: 2px solid #333;
        padding-bottom: 12px;
        margin-bottom: 20px;
    }
    .transcript-header h4 {
        font-weight: 800;
        margin-bottom: 2px;
        font-size: 18px;
    }
    .transcript-header h5 {
        font-weight: 700;
        margin-bottom: 2px;
        font-size: 16px;
    }
    .transcript-header h6 {
        font-weight: 600;
        margin-bottom: 0;
        font-size: 14px;
    }
</style>
@endpush

@section('inti')
<div class="page-breadcrumb no-print">
    <div class="row">
        <div class="col-12">
            <div class="d-flex align-items-center justify-content-between">
                <h4 class="page-title text-dark font-weight-bold mb-0">
                    <i class="fas fa-chart-pie text-primary mr-2"></i> Dashboard Evaluasi Capaian Pembelajaran Lulusan (CPL)
                </h4>
            </div>
        </div>
    </div>
</div>

<div class="container-fluid mt-3">
    {{-- GLOBAL FILTER BAR (Ref: Dashboard Analisis Capaian Pembelajaran TEUB) --}}
    <div class="card shadow-sm border-0 mb-4 no-print" style="border-radius: 12px; background: #ffffff;">
        <div class="card-body py-3">
            <form method="GET" action="{{ route('evaluasi_cpl.index') }}" id="globalFilterForm">
                <input type="hidden" name="active_tab" value="{{ $activeTab }}" class="input-active-tab">
                <div class="row align-items-center">
                    {{-- Row 1: Primary Dropdown Filters --}}
                    <div class="col-lg-3 col-md-6 mb-2 mb-lg-0">
                        <label class="font-weight-bold mb-1 text-dark small"><i class="fas fa-university text-primary mr-1"></i> Program Studi:</label>
                        <select name="program_id" class="form-control form-control-sm bg-light text-dark font-weight-bold border-0 shadow-sm" style="border-radius: 8px;" {{ count($programs) <= 1 ? 'disabled' : 'onchange=this.form.submit()' }}>
                            @foreach($programs as $prog)
                                <option value="{{ $prog->ID_PRODI }}" {{ ($selectedProdi == $prog->ID_PRODI) ? 'selected' : '' }}>
                                    {{ $prog->NAMA_PRODI }}
                                </option>
                            @endforeach
                        </select>
                        @if(count($programs) <= 1)
                            <input type="hidden" name="program_id" value="{{ $selectedProdi }}">
                        @endif
                    </div>

                    <div class="col-lg-2 col-md-6 mb-2 mb-lg-0">
                        <label class="font-weight-bold mb-1 text-dark small"><i class="fas fa-book text-success mr-1"></i> Kurikulum:</label>
                        <select name="id_kurikulum" class="form-control form-control-sm bg-light text-dark font-weight-bold border-0 shadow-sm" style="border-radius: 8px;" onchange="this.form.submit()">
                            <option value="">-- Semua Kurikulum --</option>
                            @if(isset($kurikulums))
                                @foreach($kurikulums as $kur)
                                    <option value="{{ $kur->id }}" {{ (isset($selectedKurikulum) && ($selectedKurikulum == $kur->id || $selectedKurikulum == $kur->ID_KURIKULUM)) ? 'selected' : '' }}>
                                        {{ $kur->NAMA_KURIKULUM }}
                                    </option>
                                @endforeach
                            @endif
                        </select>
                    </div>

                    <div class="col-lg-3 col-md-6 mb-2 mb-lg-0">
                        <label class="font-weight-bold mb-1 text-dark small"><i class="fas fa-calendar text-info mr-1"></i> Tahun Akademik MK:</label>
                        <select name="tahun_akademik" class="form-control form-control-sm bg-light text-dark font-weight-bold border-0 shadow-sm" style="border-radius: 8px;" onchange="this.form.submit()">
                            <option value="all" {{ $selectedTahunAkademik == 'all' ? 'selected' : '' }}>Semua Tahun</option>
                            @foreach($tahunAkademikList as $thn)
                                <option value="{{ $thn }}" {{ $selectedTahunAkademik == $thn ? 'selected' : '' }}>{{ $thn }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-lg-2 col-md-6 mb-2 mb-lg-0">
                        <label class="font-weight-bold mb-1 text-dark small"><i class="fas fa-layer-group text-warning mr-1"></i> Semester:</label>
                        <select name="semester_type" class="form-control form-control-sm bg-light text-dark font-weight-bold border-0 shadow-sm" style="border-radius: 8px;" onchange="this.form.submit()">
                            <option value="all" {{ $selectedSemester == 'all' ? 'selected' : '' }}>Ganjil & Genap</option>
                            <option value="Ganjil" {{ $selectedSemester == 'Ganjil' ? 'selected' : '' }}>Ganjil</option>
                            <option value="Genap" {{ $selectedSemester == 'Genap' ? 'selected' : '' }}>Genap</option>
                        </select>
                    </div>

                    <div class="col-lg-3 col-md-6 mb-2 mb-lg-0">
                        <label class="font-weight-bold mb-1 text-dark small"><i class="fas fa-user-graduate text-success mr-1"></i> Angkatan:</label>
                        <select name="angkatan" class="form-control form-control-sm bg-light text-dark font-weight-bold border-0 shadow-sm" style="border-radius: 8px;" onchange="this.form.submit()">
                            <option value="all" {{ $selectedAngkatan == 'all' ? 'selected' : '' }}>Semua Angkatan</option>
                            @foreach($years as $yr)
                                <option value="{{ $yr }}" {{ $selectedAngkatan == $yr ? 'selected' : '' }}>Angkatan {{ $yr }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-lg-1 col-md-12 text-lg-right text-center mt-2 mt-lg-0">
                        <label class="d-none d-lg-block mb-1 small">&nbsp;</label>
                        <button type="button" class="btn btn-outline-primary btn-sm font-weight-bold btn-rounded w-100" onclick="window.print()" title="Cetak PDF / Laporan">
                            <i class="fas fa-print"></i>
                        </button>
                    </div>
                </div>

                {{-- Row 2: Current Selections Summary Box --}}
                <div class="d-flex align-items-center flex-wrap mt-3 pt-2 border-top" style="gap: 8px; font-size: 12px;">
                    <span class="font-weight-bold text-secondary mr-1"><i class="fas fa-filter text-primary mr-1"></i> Current Selections:</span>
                    <span class="badge badge-primary px-2 py-1"><i class="fas fa-university mr-1"></i> {{ $programs->where('ID_PRODI', $selectedProdi)->first()->NAMA_PRODI ?? 'Prodi' }}</span>
                    @if($selectedTahunAkademik !== 'all')
                        <span class="badge badge-info px-2 py-1"><i class="fas fa-calendar mr-1"></i> TA: {{ $selectedTahunAkademik }}</span>
                    @endif
                    @if($selectedSemester !== 'all')
                        <span class="badge badge-warning text-dark px-2 py-1"><i class="fas fa-layer-group mr-1"></i> {{ $selectedSemester }}</span>
                    @endif
                    @if($selectedAngkatan !== 'all')
                        <span class="badge badge-success px-2 py-1"><i class="fas fa-user-graduate mr-1"></i> Angkatan {{ $selectedAngkatan }}</span>
                    @endif

                    <a href="{{ route('evaluasi_cpl.index', ['program_id' => $selectedProdi]) }}" class="btn btn-xs btn-link text-danger font-weight-bold ml-auto p-0" style="font-size: 11px;">
                        <i class="fas fa-times-circle mr-1"></i> Clear Selection
                    </a>
                </div>
            </form>
        </div>
    </div>

    {{-- NAV TABS (PAGES 26 TO 32) --}}
    <ul class="nav nav-tabs evaluasi-tab mb-3 no-print" id="evaluasiTab" role="tablist">
        <li class="nav-item">
            <a class="nav-link {{ $activeTab == 'tahunan' ? 'active' : '' }}" id="tab-tahunan" data-toggle="tab" href="#tahunan" role="tab">
                <i class="fas fa-calendar-alt mr-1"></i> Evaluasi CP Tahunan
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link {{ $activeTab == 'siklus' ? 'active' : '' }}" id="tab-siklus" data-toggle="tab" href="#siklus" role="tab">
                <i class="fas fa-sync-alt mr-1"></i> Evaluasi CP tiap Siklus
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link {{ $activeTab == 'analisis-mk' ? 'active' : '' }}" id="tab-analisis-mk" data-toggle="tab" href="#analisis-mk" role="tab">
                <i class="fas fa-book mr-1"></i> Analisis MK
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link {{ $activeTab == 'analisis-cpl' ? 'active' : '' }}" id="tab-analisis-cpl" data-toggle="tab" href="#analisis-cpl" role="tab">
                <i class="fas fa-award mr-1"></i> Analisis CP Prodi
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link {{ $activeTab == 'analisis-mhs' ? 'active' : '' }}" id="tab-analisis-mhs" data-toggle="tab" href="#analisis-mhs" role="tab">
                <i class="fas fa-user-graduate mr-1"></i> Analisis Mahasiswa
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link {{ $activeTab == 'analisis-dosen' ? 'active' : '' }}" id="tab-analisis-dosen" data-toggle="tab" href="#analisis-dosen" role="tab">
                <i class="fas fa-chalkboard-teacher mr-1"></i> Analisis Dosen
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link {{ $activeTab == 'dokumen-cpl' ? 'active' : '' }}" id="tab-dokumen-cpl" data-toggle="tab" href="#dokumen-cpl" role="tab">
                <i class="fas fa-file-invoice mr-1"></i> Dokumen CP Mahasiswa
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link {{ $activeTab == 'evaluasi-pl' ? 'active' : '' }}" id="tab-evaluasi-pl" data-toggle="tab" href="#evaluasi-pl" role="tab">
                <i class="fas fa-briefcase mr-1"></i> Evaluasi Profil Lulusan (PL)
            </a>
        </li>
    </ul>

    <div class="tab-content" id="evaluasiTabContent">

        {{-- PAGE 26: TAB 1 - EVALUASI CP TAHUNAN --}}
        <div class="tab-pane fade {{ $activeTab == 'tahunan' ? 'show active' : '' }}" id="tahunan" role="tabpanel">
            <div class="card shadow-sm border-0 mb-4" style="border-radius: 12px;">
                <div class="card-header bg-white font-weight-bold border-bottom d-flex align-items-center justify-content-between py-3">
                    <span class="text-primary font-weight-bold" style="font-size: 16px;">
                        <i class="fas fa-table mr-2"></i> Evaluasi Capaian Pembelajaran (CP) Tahunan
                    </span>
                    <small class="text-muted font-weight-medium">Rata-rata Skor per Angkatan / Tahun (Skala {{ $skalaMode == '4' ? '0.00 - 4.00' : '0 - 100' }})</small>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-bordered text-center align-middle mb-0 text-dark" style="font-size: 13.5px; color: #000;">
                            <thead style="background-color: #e2e6ea; color: #000;" class="font-weight-bold">
                                <tr style="color: #000;">
                                    <th style="width: 50px; color: #000;" class="font-weight-bold">No</th>
                                    <th style="width: 130px; color: #000;" class="font-weight-bold">KODE_CP</th>
                                    <th class="text-left font-weight-bold" style="min-width: 280px; color: #000;">Deskripsi Capaian Lulusan</th>
                                    @foreach($years as $yr)
                                        <th style="min-width: 85px; color: #000;" class="font-weight-bold">{{ $yr }}</th>
                                    @endforeach
                                    <th style="min-width: 100px; color: #000; background-color: #ced4da;" class="font-weight-bold">Rata-rata</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($cpls as $index => $cpl)
                                    @php
                                        $cplCode = $cpl->kode_cpl ?: 'CP-' . ($index + 1);
                                        $overallAvg100 = $tahunanAvgPerCpl[$cpl->id] ?? 75;
                                        $overallDisplay = $skalaMode == '4' ? number_format($overallAvg100 / 25, 2) : number_format($overallAvg100, 1);
                                    @endphp
                                    <tr>
                                        <td class="font-weight-bold bg-light">{{ $index + 1 }}</td>
                                        <td class="font-weight-bold text-primary">{{ $cplCode }}</td>
                                        <td class="text-left font-weight-medium" style="max-width: 340px;">{{ $cpl->deskripsi_cpl }}</td>
                                        
                                        @foreach($years as $yr)
                                            @php
                                                $val100 = $tahunanMatrix[$cpl->id][$yr] ?? 75;
                                                $valDisp = $skalaMode == '4' ? number_format($val100 / 25, 2) : number_format($val100, 1);
                                                
                                                if ($skalaMode == '4') {
                                                    $isHigh = ($val100 / 25) >= 3.20;
                                                    $isMid  = ($val100 / 25) >= 2.80;
                                                } else {
                                                    $isHigh = $val100 >= 80;
                                                    $isMid  = $val100 >= 70;
                                                }

                                                $textColor = $isHigh ? '#28a745' : ($isMid ? '#fd7e14' : '#dc3545');
                                            @endphp
                                            <td class="font-weight-bold" style="color: {{ $textColor }}; font-size: 14px;">
                                                {{ $valDisp }}
                                            </td>
                                        @endforeach

                                        <td class="font-weight-bold bg-light text-dark" style="font-size: 14px;">
                                            {{ $overallDisplay }}
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="{{ count($years) + 4 }}" class="py-4 text-muted font-weight-bold">
                                            Belum ada data CPL yang dikonfigurasi pada prodi ini.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        {{-- PAGE 27: TAB 2 - EVALUASI CP TIAP SIKLUS (SEMESTER & TAHUN) --}}
        <div class="tab-pane fade {{ $activeTab == 'siklus' ? 'show active' : '' }}" id="siklus" role="tabpanel">
            
            {{-- SECTION 1: SIKLUS TIAP SEMESTER (GANJIL vs GENAP & SEMESTER 1-8) --}}
            <div class="card shadow-sm border-0 mb-4" style="border-radius: 12px;">
                <div class="card-header bg-white font-weight-bold border-bottom d-flex align-items-center justify-content-between py-3">
                    <span class="text-primary font-weight-bold" style="font-size: 16px;">
                        <i class="fas fa-sync-alt mr-2"></i> Evaluasi CP tiap Siklus Semester (Ganjil vs Genap & Semester 1 - 8)
                    </span>
                    <div style="font-size: 12px;" class="d-flex align-items-center gap-2">
                        <span class="badge badge-priority-p px-2 py-1">P (Priority): Perbaikan (<70)</span>
                        <span class="badge badge-improvement-i px-2 py-1 ml-1">I (Improvement): Peningkatan (70-79)</span>
                        <span class="badge badge-maintained-m px-2 py-1 ml-1">M (Maintained): Dipertahankan (≥80)</span>
                    </div>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-bordered text-center align-middle mb-0 text-dark" style="font-size: 13px; color: #000;">
                            <thead style="background-color: #e2e6ea; color: #000;" class="font-weight-bold">
                                <tr>
                                    <th rowspan="2" style="width: 40px; vertical-align: middle;">No</th>
                                    <th rowspan="2" style="width: 110px; vertical-align: middle;">KODE CP</th>
                                    <th colspan="2" style="background-color: #b8daff; vertical-align: middle;">SIKLUS GANJIL</th>
                                    <th colspan="2" style="background-color: #bee5eb; vertical-align: middle;">SIKLUS GENAP</th>
                                    <th colspan="10" style="background-color: #d6d8d9; vertical-align: middle;">BREAKDOWN PER SEMESTER</th>
                                </tr>
                                <tr style="background-color: #f8f9fa;">
                                    <th style="min-width: 90px; background-color: #d6e9fc;">Nilai</th>
                                    <th style="min-width: 80px; background-color: #d6e9fc;">Tindakan</th>
                                    <th style="min-width: 90px; background-color: #d1ecf1;">Nilai</th>
                                    <th style="min-width: 80px; background-color: #d1ecf1;">Tindakan</th>
                                    <th style="min-width: 55px;">Sem 1</th>
                                    <th style="min-width: 55px;">Sem 2</th>
                                    <th style="min-width: 55px;">Sem 3</th>
                                    <th style="min-width: 55px;">Sem 4</th>
                                    <th style="min-width: 55px;">Sem 5</th>
                                    <th style="min-width: 55px;">Sem 6</th>
                                    <th style="min-width: 55px;">Sem 7</th>
                                    <th style="min-width: 55px;">Sem 8</th>
                                    <th style="min-width: 55px;">Sem 9</th>
                                    <th style="min-width: 55px;">Sem 10</th>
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
                                                $bgSem = ($s % 2 != 0) ? '#f4f8ff' : '#ffffff';
                                            @endphp
                                            <td style="background-color: {{ $bgSem }}; font-size: 12px;" class="{{ $sVal100 !== null ? 'font-weight-bold' : 'text-muted' }}">
                                                {{ $sValDisp }}
                                            </td>
                                        @endfor
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="16" class="py-4 text-muted font-weight-bold">Belum ada data CPL.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            {{-- SECTION 2: SIKLUS TIAP TAHUN AKADEMIK / ANGKATAN --}}
            <div class="card shadow-sm border-0 mb-4" style="border-radius: 12px;">
                <div class="card-header bg-white font-weight-bold border-bottom d-flex align-items-center justify-content-between py-3">
                    <span class="text-secondary font-weight-bold" style="font-size: 15px;">
                        <i class="fas fa-calendar-alt mr-2"></i> Evaluasi CP tiap Siklus Multi-Tahun
                    </span>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-bordered text-center align-middle mb-0 text-dark" style="font-size: 13.5px; color: #000;">
                            <thead style="background-color: #e2e6ea; color: #000;" class="font-weight-bold">
                                @php
                                    $s1Label = !empty($siklus1Years) ? (min($siklus1Years) == max($siklus1Years) ? min($siklus1Years) : min($siklus1Years).'-'.max($siklus1Years)) : '-';
                                    $s2Label = !empty($siklus2Years) ? (min($siklus2Years) == max($siklus2Years) ? min($siklus2Years) : min($siklus2Years).'-'.max($siklus2Years)) : '-';
                                @endphp
                                <tr style="color: #000;">
                                    <th rowspan="2" style="width: 50px; vertical-align: middle; color: #000;" class="font-weight-bold">No</th>
                                    <th rowspan="2" style="width: 140px; vertical-align: middle; color: #000;" class="font-weight-bold">KODE_CP</th>
                                    <th colspan="2" style="color: #000; background-color: #b8daff;" class="font-weight-bold">SIKLUS 1 ({{ $s1Label }})</th>
                                    <th colspan="2" style="color: #000; background-color: #bee5eb;" class="font-weight-bold">SIKLUS 2 ({{ $s2Label }})</th>
                                    <th rowspan="2" style="width: 140px; vertical-align: middle; color: #000; background-color: #d6d8d9;" class="font-weight-bold">Tindakan Final</th>
                                </tr>
                                <tr style="background-color: #f8f9fa; color: #000;" class="font-weight-bold">
                                    <th style="min-width: 130px; color: #000;" class="font-weight-bold">Nilai Rata-rata</th>
                                    <th style="min-width: 110px; color: #000;" class="font-weight-bold">Tindakan</th>
                                    <th style="min-width: 130px; color: #000;" class="font-weight-bold">Nilai Rata-rata</th>
                                    <th style="min-width: 110px; color: #000;" class="font-weight-bold">Tindakan</th>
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

                                        $c1 = $st1 == 'P' ? '#dc3545' : ($st1 == 'I' ? '#fd7e14' : ($st1 == 'M' ? '#28a745' : '#6c757d'));
                                        $c2 = $st2 == 'P' ? '#dc3545' : ($st2 == 'I' ? '#fd7e14' : ($st2 == 'M' ? '#28a745' : '#6c757d'));
                                    @endphp
                                    <tr>
                                        <td class="font-weight-bold bg-light">{{ $index + 1 }}</td>
                                        <td class="font-weight-bold text-primary">{{ $cplCode }}</td>
                                        
                                        <td class="font-weight-bold" style="color: {{ $c1 }};">{{ $val1_disp }}</td>
                                        <td class="font-weight-bold" style="color: {{ $c1 }};">{{ $st1 }}</td>

                                        <td class="font-weight-bold" style="color: {{ $c2 }};">{{ $val2_disp }}</td>
                                        <td class="font-weight-bold" style="color: {{ $c2 }};">{{ $st2 }}</td>

                                        <td class="font-weight-bold">
                                            <span class="badge {{ $sData['badge_class'] ?? 'badge-secondary' }} px-3 py-2" style="font-size: 13px;">
                                                {{ $st2 }}
                                            </span>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="7" class="py-4 text-muted font-weight-bold">Belum ada data CPL.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        {{-- PAGE 28: TAB 3 - ANALISIS BERDASARKAN MATA KULIAH --}}
        <div class="tab-pane fade {{ $activeTab == 'analisis-mk' ? 'show active' : '' }}" id="analisis-mk" role="tabpanel">
            <div class="row">
                <div class="col-md-7 mb-4">
                    <div class="card shadow-sm border-0 h-100" style="border-radius: 12px;">
                        <div class="card-header bg-white font-weight-bold border-bottom text-primary d-flex align-items-center justify-content-between py-3">
                            <span><i class="fas fa-book mr-2"></i> Analisis Berdasarkan Mata Kuliah</span>
                            <small class="text-muted">Breakdown Jumlah Mahasiswa per Kategori Score</small>
                        </div>
                        <div class="card-body p-0">
                            <div class="table-responsive" style="max-height: 460px; overflow-y: auto;">
                                <table class="table table-bordered text-center align-middle mb-0" style="font-size: 13px;">
                                    <thead class="bg-light font-weight-bold">
                                        <tr>
                                            <th>No</th>
                                            <th>Nama Mata Kuliah</th>
                                            <th>4. Sangat Baik</th>
                                            <th>3. Cukup</th>
                                            <th>2. Baik</th>
                                            <th>1. Kurang</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @forelse($mkDistribution as $dist)
                                            <tr>
                                                <td class="font-weight-bold">{{ $loop->iteration }}</td>
                                                <td class="text-left font-weight-bold text-dark">
                                                    {{ $dist['kode_mk'] }} - {{ $dist['nama_mk'] }}
                                                </td>
                                                @if($dist['has_data'])
                                                    <td class="text-success font-weight-bold">{{ $dist['sangat_baik'] }}</td>
                                                    <td class="text-primary font-weight-bold">{{ $dist['cukup'] }}</td>
                                                    <td class="text-warning font-weight-bold">{{ $dist['baik'] }}</td>
                                                    <td class="text-danger font-weight-bold">{{ $dist['kurang'] }}</td>
                                                @else
                                                    <td class="text-muted font-italic" title="Belum ada data nilai">-</td>
                                                    <td class="text-muted font-italic" title="Belum ada data nilai">-</td>
                                                    <td class="text-muted font-italic" title="Belum ada data nilai">-</td>
                                                    <td class="text-muted font-italic" title="Belum ada data nilai">-</td>
                                                @endif
                                            </tr>
                                        @empty
                                            <tr><td colspan="6" class="py-3 text-muted">Belum ada data mata kuliah.</td></tr>
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-md-5 mb-4">
                    <div class="card shadow-sm border-0 h-100" style="border-radius: 12px;">
                        <div class="card-header bg-white font-weight-bold border-bottom text-primary py-3">
                            <i class="fas fa-chart-bar mr-2"></i> Sebaran Capaian Mahasiswa (Grafik Bar)
                        </div>
                        <div class="card-body d-flex flex-column justify-content-center">
                            <div style="height: 320px;">
                                <canvas id="barSebaranChart"></canvas>
                            </div>
                            <div class="mt-3 text-center text-muted small">
                                <span class="mr-3"><i class="fas fa-square text-danger mr-1"></i> Dibawah Standar</span>
                                <span class="mr-3"><i class="fas fa-square text-primary mr-1"></i> Sesuai Standar</span>
                                <span><i class="fas fa-square text-success mr-1"></i> Melebihi Standar</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- PAGE 29: TAB 4 - ANALISIS BERDASARKAN CP PRODI (RADAR PETA OUTPUT BY MK) --}}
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
                        <input type="hidden" name="tahun_akademik" value="{{ $selectedTahunAkademik }}">
                        <input type="hidden" name="semester_type" value="{{ $selectedSemester }}">
                        <input type="hidden" name="angkatan" value="{{ $selectedAngkatan }}">
                        <input type="hidden" name="nim" value="{{ $selectedNim }}">
                        <label class="mb-0 font-weight-bold small"><i class="fas fa-award text-warning mr-1"></i> Pilih CPL:</label>
                        <select name="id_cpl" class="form-control form-control-sm font-weight-bold" style="min-width: 240px;" onchange="this.form.submit()">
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
                                <h5 class="text-center font-weight-normal text-secondary mb-3" style="font-size: 22px; font-family: sans-serif;">
                                    Peta Output Mata Kuliah ({{ $selectedCpl->kode_cpl ?? 'CPL' }})
                                </h5>
                                @if(count($radarCpmkData) > 0)
                                    <canvas id="radarCplMkChart"></canvas>
                                @else
                                    <div class="alert alert-light text-center py-5 border rounded font-weight-bold text-muted my-4">
                                        <i class="fas fa-info-circle fa-2x text-info mb-2 d-block"></i>
                                        Belum ada data nilai riil asesmen mahasiswa untuk mata kuliah pendukung CPL ini.
                                    </div>
                                @endif
                            </div>
                        </div>
                        <div class="col-lg-4 col-md-12 mt-4 mt-lg-0">
                            <div class="card bg-light border-0 p-4" style="border-radius: 12px;">
                                <h6 class="font-weight-bold text-dark border-bottom pb-2">Keterangan Grafik Radar:</h6>
                                <ul class="list-unstyled mb-0 font-weight-medium text-secondary" style="font-size: 13.5px;">
                                    <li class="mb-3 d-flex align-items-center">
                                        <span class="d-inline-block mr-2" style="width: 20px; height: 4px; background-color: #1e50a2; border-radius: 2px;"></span>
                                        <strong>Garis Biru Solid:</strong> Realisasi Nilai Capaian per MK
                                    </li>
                                    <li class="mb-3 d-flex align-items-center">
                                        <span class="d-inline-block mr-2" style="width: 20px; height: 0px; border-top: 3px dashed #dc3545;"></span>
                                        <strong>Garis Merah Putus-putus:</strong> Standar Minimum Target ({{ $standarMinimum }})
                                    </li>
                                </ul>

                                <div class="mt-4 pt-3 border-top">
                                    <div class="kpi-card text-center mb-3">
                                        <small class="text-uppercase font-weight-bold opacity-75">Nilai Rata-rata CPL</small>
                                        <h3 class="font-weight-bold text-white mb-0">
                                            {{ count($radarCpmkData) > 0 ? number_format(array_sum($radarCpmkData)/count($radarCpmkData), 2) : '-' }}
                                        </h3>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- PAGE 30: TAB 5 - ANALISIS BERDASARKAN MAHASISWA --}}
        <div class="tab-pane fade {{ $activeTab == 'analisis-mhs' ? 'show active' : '' }}" id="analisis-mhs" role="tabpanel">
            <div class="card shadow-sm border-0 mb-4" style="border-radius: 12px;">
                <div class="card-header bg-white font-weight-bold border-bottom d-flex align-items-center justify-content-between py-3">
                    <span class="text-primary font-weight-bold" style="font-size: 16px;">
                        <i class="fas fa-user-graduate mr-2"></i> Analisis Berdasarkan Mahasiswa
                    </span>
                    <form method="GET" action="{{ route('evaluasi_cpl.index') }}" class="d-flex align-items-center" style="gap: 8px;">
                        <input type="hidden" name="active_tab" value="analisis-mhs" class="input-active-tab">
                        <input type="hidden" name="program_id" value="{{ $selectedProdi }}">
                        <input type="hidden" name="skala_mode" value="{{ $skalaMode }}">
                        <input type="hidden" name="tahun_akademik" value="{{ $selectedTahunAkademik }}">
                        <input type="hidden" name="semester_type" value="{{ $selectedSemester }}">
                        <input type="hidden" name="angkatan" value="{{ $selectedAngkatan }}">
                        <input type="hidden" name="id_cpl" value="{{ $selectedCplId }}">
                        <label class="mb-0 font-weight-bold small"><i class="fas fa-user-graduate text-success mr-1"></i> Pilih Mahasiswa:</label>
                        <select name="nim" class="form-control form-control-sm font-weight-bold" style="min-width: 260px;" onchange="this.form.submit()">
                            @foreach($students as $mhs)
                                <option value="{{ $mhs->nim }}" {{ ($selectedNim == $mhs->nim) ? 'selected' : '' }}>
                                    {{ $mhs->nim }} - {{ $mhs->nama }}
                                </option>
                            @endforeach
                        </select>
                    </form>
                </div>
                <div class="card-body">
                    @if($selectedStudent)
                        <div class="row align-items-center">
                            <div class="col-lg-8 col-md-12">
                                <div class="chart-container-radar">
                                    <h5 class="text-center font-weight-normal text-secondary mb-3" style="font-size: 22px; font-family: sans-serif;">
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
                                            <td>: <span class="badge badge-info px-2 py-1">{{ $selectedStudent->angkatan }}</span></td>
                                        </tr>
                                    </table>

                                    <div class="kpi-card text-center mt-3">
                                        <small class="text-uppercase font-weight-bold opacity-75">Capaian Rata-rata CPL</small>
                                        <h3 class="font-weight-bold text-white mb-0">
                                            {{ count($studentRadarData) > 0 ? number_format(array_sum($studentRadarData)/count($studentRadarData), 2) : '-' }}
                                        </h3>
                                    </div>
                                </div>
                            </div>
                        </div>
                    @endif
                </div>
            </div>
        </div>

        {{-- PAGE 31: TAB 6 - ANALISIS BERDASARKAN DOSEN --}}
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
                        <select name="nip_dosen" class="form-control form-control-sm font-weight-bold" style="min-width: 260px;" onchange="this.form.submit()">
                            @foreach($dosens as $dsn)
                                <option value="{{ $dsn->nip }}" {{ ($selectedNip == $dsn->nip) ? 'selected' : '' }}>
                                    {{ $dsn->nama }}
                                </option>
                            @endforeach
                        </select>
                    </form>
                </div>
                <div class="card-body">
                    <div class="row align-items-center">
                        <div class="col-lg-8 col-md-12">
                            <div class="chart-container-radar">
                                <h5 class="text-center font-weight-normal text-secondary mb-3" style="font-size: 24px; font-family: sans-serif;">Peta Output by MK</h5>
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
                                    <table class="table table-bordered table-sm text-center mb-0" style="font-size: 12px;">
                                        <thead class="bg-secondary text-white">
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

        {{-- PAGE 32: TAB 7 - DOKUMEN CP MAHASISWA (TRANSKRIP CPL MAHASISWA PRINTABLE) --}}
        <div class="tab-pane fade {{ $activeTab == 'dokumen-cpl' ? 'show active' : '' }}" id="dokumen-cpl" role="tabpanel">
            <div class="d-flex justify-content-between align-items-center mb-3 no-print">
                <form method="GET" action="{{ route('evaluasi_cpl.index') }}" class="d-flex align-items-center" style="gap: 8px;">
                    <input type="hidden" name="active_tab" value="dokumen-cpl" class="input-active-tab">
                    <input type="hidden" name="program_id" value="{{ $selectedProdi }}">
                    <input type="hidden" name="skala_mode" value="{{ $skalaMode }}">
                    <input type="hidden" name="tahun_akademik" value="{{ $selectedTahunAkademik }}">
                    <input type="hidden" name="semester_type" value="{{ $selectedSemester }}">
                    <input type="hidden" name="angkatan" value="{{ $selectedAngkatan }}">
                    <input type="hidden" name="id_cpl" value="{{ $selectedCplId }}">
                    <label class="mb-0 font-weight-bold small"><i class="fas fa-user-graduate text-success mr-1"></i> Pilih Mahasiswa:</label>
                    <select name="nim" class="form-control form-control-sm font-weight-bold" style="min-width: 260px;" onchange="this.form.submit()">
                        @foreach($students as $mhs)
                            <option value="{{ $mhs->nim }}" {{ ($selectedNim == $mhs->nim) ? 'selected' : '' }}>
                                {{ $mhs->nim }} - {{ $mhs->nama }}
                            </option>
                        @endforeach
                    </select>
                </form>
                <button type="button" class="btn btn-primary font-weight-bold shadow-sm" onclick="window.print()">
                    <i class="fas fa-print mr-2"></i> Cetak Dokumen CP Mahasiswa
                </button>
            </div>

            <div id="printableTranscript" class="card shadow border-0 p-4" style="border-radius: 12px; background-color: #fff;">
                <div class="transcript-header">
                    <h4>Capaian Pembelajaran Mahasiswa</h4>
                    <h5>Program Studi {{ $programs->where('ID_PRODI', $selectedProdi)->first()->NAMA_PRODI ?? 'Teknik Elektro' }}</h5>
                    <h6>Universitas Brawijaya</h6>
                </div>

                @if($selectedStudent)
                    <div class="mb-4">
                        <h6 class="font-weight-bold mb-1" style="font-size: 16px;">NIM: {{ $selectedStudent->nim }}</h6>
                        <h6 class="font-weight-bold text-dark" style="font-size: 18px;">NAMA: {{ $selectedStudent->nama }}</h6>
                    </div>

                    <div class="row align-items-start">
                        {{-- LEFT COLUMN: RADAR CHART --}}
                        <div class="col-md-6 text-center">
                            <h5 class="font-weight-normal text-secondary mb-2" style="font-size: 22px;">Peta Output</h5>
                            <div style="height: 420px; width: 100%; position: relative;">
                                <canvas id="radarTranscriptChart"></canvas>
                            </div>
                        </div>

                        {{-- RIGHT COLUMN: CPL TABLE --}}
                        <div class="col-md-6">
                            <div class="table-responsive">
                                <table class="table table-bordered align-middle mb-0" style="font-size: 12px; border: 1.5px solid #333;">
                                    <thead style="background-color: #f2f2f2;" class="text-center font-weight-bold">
                                        <tr>
                                            <th style="width: 80px; border: 1px solid #333;">KODE_CP</th>
                                            <th style="border: 1px solid #333;">CAPAIAN PEMBELAJARAN</th>
                                            <th style="width: 90px; border: 1px solid #333;">Nilai Rata-rata</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach($cpls as $index => $cpl)
                                            @php
                                                $cplCode = $cpl->kode_cpl ?: 'CP-' . ($index + 1);
                                                $scoreVal = $studentRadarData[$index] ?? 3.20;
                                            @endphp
                                            <tr>
                                                <td class="font-weight-bold text-center" style="border: 1px solid #333;">{{ $cplCode }}</td>
                                                <td style="border: 1px solid #333;">{{ $cpl->deskripsi_cpl }}</td>
                                                <td class="font-weight-bold text-center" style="border: 1px solid #333; font-size: 13px;">
                                                    {{ number_format($scoreVal, 2) }}
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                @endif
            </div>
        </div>

        {{-- TAB 8 - EVALUASI PROFIL LULUSAN (PL - LAYER 1) --}}
        <div class="tab-pane fade {{ $activeTab == 'evaluasi-pl' ? 'show active' : '' }}" id="evaluasi-pl" role="tabpanel">
            <div class="card shadow-sm border-0 mb-4" style="border-radius: 12px;">
                <div class="card-header bg-white font-weight-bold border-bottom d-flex align-items-center justify-content-between py-3">
                    <span class="text-primary font-weight-bold" style="font-size: 16px;">
                        <i class="fas fa-briefcase mr-2"></i> Evaluasi Ketercapaian Profil Lulusan (PL)
                    </span>
                    <small class="text-muted font-weight-medium">Dihitung dari Matriks CPL-PL (Total Bobot CPL per PL = 100%)</small>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-bordered text-center align-middle mb-0 text-dark" style="font-size: 13.5px; color: #000;">
                            <thead class="bg-light font-weight-bold text-dark">
                                <tr>
                                    <th width="50px">No</th>
                                    <th width="120px">Kode PL</th>
                                    <th class="text-left">Deskripsi Profil Lulusan</th>
                                    <th width="130px">Bobot CPL</th>
                                    <th width="140px">Skor Ketercapaian</th>
                                    <th width="160px">Status Attainment</th>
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
                                                <span class="text-muted">–</span>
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
                                    <tr><td colspan="6" class="text-muted py-4">Belum ada data Profil Lulusan (PL) yang dikonfigurasi.</td></tr>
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
                    angleLines: { display: true, color: '#e0e0e0' },
                    grid: { color: '#e0e0e0' },
                    suggestedMin: 0,
                    suggestedMax: maxVal,
                    ticks: {
                        stepSize: step,
                        backdropColor: 'transparent',
                        color: '#555',
                        font: { size: 12, weight: 'bold' }
                    },
                    pointLabels: {
                        font: { size: 11, weight: 'bold' },
                        color: '#333'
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
                borderColor: '#1e50a2',
                borderWidth: 2.5,
                backgroundColor: 'rgba(30, 80, 162, 0.15)',
                pointBackgroundColor: '#1e50a2',
                pointBorderColor: '#fff',
                pointHoverBackgroundColor: '#fff',
                pointHoverBorderColor: '#1e50a2',
                pointRadius: 3
            },
            {
                label: 'Standar Minimum',
                data: targetValues,
                borderColor: '#dc3545',
                borderWidth: 2,
                borderDash: [4, 4],
                backgroundColor: 'transparent',
                pointRadius: 0
            }
        ];
    }

    // 1. BAR CHART SEBARAN CAPAIAN (TAB 3)
    const ctxBar = document.getElementById('barSebaranChart');
    if (ctxBar) {
        new Chart(ctxBar.getContext('2d'), {
            type: 'bar',
            data: {
                labels: ['1. Dibawah Standar', '2. Sesuai Standar', '3. Melebihi Standar'],
                datasets: [{
                    data: @json($overallSebaran),
                    backgroundColor: ['#dc3545', '#007bff', '#28a745'],
                    borderRadius: 6
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { display: false } },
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

    // 3. RADAR CHART MAHASISWA (TAB 5)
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

    // 4. RADAR CHART DOSEN (TAB 6)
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

    // 5. RADAR CHART TRANSKRIP DOKUMEN CP MAHASISWA (TAB 7)
    const ctxTranscript = document.getElementById('radarTranscriptChart');
    if (ctxTranscript && mhsLabels.length > 0) {
        new Chart(ctxTranscript.getContext('2d'), {
            type: 'radar',
            data: { labels: mhsLabels, datasets: createRadarDatasets(mhsLabels, mhsData) },
            options: getRadarOptions(4.5, 0.5)
        });
    }

    // 6. UPDATE ACTIVE TAB HIDDEN INPUTS & URL ON TAB CLICK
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
