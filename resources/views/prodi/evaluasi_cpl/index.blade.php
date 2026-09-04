@extends('layout.home')

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js@3.9.1/dist/chart.min.js"></script>
<style>
    .evaluasi-tab .nav-link {
        font-weight: 700;
        color: #495057;
        border-radius: 8px 8px 0 0;
        padding: 10px 20px;
    }
    .evaluasi-tab .nav-link.active {
        color: #007bff;
        border-bottom: 3px solid #007bff;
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
        height: 420px;
        width: 100%;
        max-width: 650px;
    }
</style>
@endpush

@section('inti')
<div class="page-breadcrumb">
    <div class="row">
        <div class="col-12">
            <div class="d-flex align-items-center justify-content-between">
                <h4 class="page-title text-dark font-weight-bold mb-0">
                    <i class="fas fa-chart-line text-primary mr-2"></i> Evaluasi & Analisis Capaian Pembelajaran Lulusan (CPL)
                </h4>
            </div>
        </div>
    </div>
</div>

<div class="container-fluid mt-3">
    <div class="card shadow-sm border-0 mb-4" style="border-radius: 12px;">
        <div class="card-body py-3">
            <form method="GET" action="{{ route('evaluasi_cpl.index') }}" id="filterForm">
                <div class="d-flex flex-wrap align-items-center justify-content-between" style="gap: 10px;">
                    <div class="d-flex align-items-center" style="gap: 10px;">
                        <label class="font-weight-bold mb-0 text-dark">Program Studi:</label>
                        @if(isset($programs) && count($programs) > 1)
                            <select name="program_id" class="form-control form-control-sm bg-light text-dark font-weight-bold border-0" style="border-radius: 8px; min-width: 220px;" onchange="this.form.submit()">
                                @foreach($programs as $prog)
                                    <option value="{{ $prog->ID_PRODI }}" {{ ($selectedProdi == $prog->ID_PRODI) ? 'selected' : '' }}>
                                        {{ $prog->NAMA_PRODI }}
                                    </option>
                                @endforeach
                            </select>
                        @else
                            <span class="badge badge-info px-3 py-2 font-weight-bold" style="font-size: 14px;">
                                {{ $programs->where('ID_PRODI', $selectedProdi)->first()->NAMA_PRODI ?? 'Prodi' }}
                            </span>
                            <input type="hidden" name="program_id" value="{{ $selectedProdi }}">
                        @endif
                    </div>

                    <div class="text-right">
                        <button type="button" class="btn btn-outline-secondary btn-sm font-weight-bold btn-rounded" onclick="window.print()">
                            <i class="fas fa-print mr-1"></i> Cetak Laporan Evaluasi
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    {{-- NAV TABS --}}
    <ul class="nav nav-tabs evaluasi-tab mb-3" id="evaluasiTab" role="tablist">
        <li class="nav-item">
            <a class="nav-link active" id="tahunan-tab" data-toggle="tab" href="#tahunan" role="tab">
                <i class="fas fa-calendar-alt mr-1"></i> Evaluasi CPL Tahunan & Siklus
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link" id="radar-tab" data-toggle="tab" href="#radar" role="tab">
                <i class="fas fa-project-diagram mr-1"></i> Grafik Radar / Laba-laba CPL
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link" id="analisis-tab" data-toggle="tab" href="#analisis" role="tab">
                <i class="fas fa-layer-group mr-1"></i> Analisis MK, Mahasiswa & Dosen
            </a>
        </li>
    </ul>

    <div class="tab-content" id="evaluasiTabContent">
        {{-- TAB 1: EVALUASI CPL TAHUNAN & SIKLUS --}}
        <div class="tab-pane fade show active" id="tahunan" role="tabpanel">
            <div class="card shadow-sm border-0 mb-4" style="border-radius: 12px;">
                <div class="card-header bg-white font-weight-bold border-bottom d-flex align-items-center justify-content-between">
                    <span class="text-primary"><i class="fas fa-table mr-2"></i> 1. Evaluasi Capaian Pembelajaran (CP) Tahunan</span>
                    <small class="text-muted">Rata-rata Capaian CPL per Angkatan/Tahun</small>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-bordered text-center align-middle mb-0" style="font-size: 13.5px;">
                            <thead class="bg-info text-white font-weight-bold">
                                <tr>
                                    <th style="width: 50px;">No</th>
                                    <th style="width: 120px;">Kode CPL</th>
                                    <th class="text-left" style="min-width: 250px;">Deskripsi Capaian Lulusan</th>
                                    @foreach($years as $yr)
                                        <th style="min-width: 80px;">{{ $yr }}</th>
                                    @endforeach
                                    <th class="bg-dark text-white" style="min-width: 90px;">Rata-rata</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($cpls as $index => $cpl)
                                    @php
                                        $cplCode = $cpl->kode_cpl ?: $cpl->id_pl;
                                        $overallAvg = $tahunanAvgPerCpl[$cpl->id] ?? null;
                                    @endphp
                                    <tr>
                                        <td class="font-weight-bold bg-light">{{ $index + 1 }}</td>
                                        <td class="font-weight-bold text-primary">{{ $cplCode }}</td>
                                        <td class="text-left font-weight-medium" style="max-width: 320px;">{{ $cpl->deskripsi_cpl }}</td>
                                        
                                        @foreach($years as $yr)
                                            @php
                                                $val = $tahunanMatrix[$cpl->id][$yr] ?? null;
                                                $cellBg = '';
                                                $cellColor = '';
                                                if ($val !== null) {
                                                    if ($val >= 80) { $cellBg = '#d4edda'; $cellColor = '#155724'; }
                                                    elseif ($val >= 70) { $cellBg = '#fff3cd'; $cellColor = '#856404'; }
                                                    else { $cellBg = '#f8d7da'; $cellColor = '#721c24'; }
                                                }
                                            @endphp
                                            <td class="font-weight-bold" style="background-color: {{ $cellBg }}; color: {{ $cellColor }};">
                                                {{ $val !== null ? number_format($val, 2) : '-' }}
                                            </td>
                                        @endforeach

                                        <td class="font-weight-bold bg-light text-dark">
                                            {{ $overallAvg !== null ? number_format($overallAvg, 2) : '-' }}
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

            {{-- CARD 2: EVALUASI CPL TIAP SIKLUS --}}
            <div class="card shadow-sm border-0 mb-4" style="border-radius: 12px;">
                <div class="card-header bg-white font-weight-bold border-bottom d-flex align-items-center justify-content-between">
                    <span class="text-primary"><i class="fas fa-sync-alt mr-2"></i> 2. Evaluasi CP tiap Siklus & Tindakan Evaluasi</span>
                    <div style="font-size: 12px;" class="d-flex align-items-center gap-2">
                        <span class="badge badge-priority-p px-2 py-1">P (Priority): Perbaikan</span>
                        <span class="badge badge-improvement-i px-2 py-1 ml-1">I (Improvement): Peningkatan</span>
                        <span class="badge badge-maintained-m px-2 py-1 ml-1">M (Maintained): Dipertahankan</span>
                    </div>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-bordered text-center align-middle mb-0" style="font-size: 13.5px;">
                            <thead class="bg-secondary text-white font-weight-bold">
                                <tr>
                                    <th rowspan="2" style="width: 50px; vertical-align: middle;">No</th>
                                    <th rowspan="2" style="width: 130px; vertical-align: middle;">Kode CPL</th>
                                    <th colspan="2" class="bg-primary text-white">SIKLUS 1 (2020-2022)</th>
                                    <th colspan="2" class="bg-info text-white">SIKLUS 2 (2023-2025)</th>
                                    <th rowspan="2" style="width: 220px; vertical-align: middle;" class="bg-dark text-white">Tindakan Rekomendasi</th>
                                </tr>
                                <tr class="bg-light text-dark font-weight-bold">
                                    <th style="min-width: 120px;">Nilai Rata-rata</th>
                                    <th style="min-width: 100px;">Status</th>
                                    <th style="min-width: 120px;">Nilai Rata-rata</th>
                                    <th style="min-width: 100px;">Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($cpls as $index => $cpl)
                                    @php
                                        $cplCode = $cpl->kode_cpl ?: $cpl->id_pl;
                                        $sData = $siklusMatrix[$cpl->id] ?? [];
                                        $val1 = $sData['siklus1'] ?? null;
                                        $val2 = $sData['siklus2'] ?? null;
                                        $status = $sData['status'] ?? 'M';
                                        $badgeClass = $sData['badge_class'] ?? 'badge-success';
                                    @endphp
                                    <tr>
                                        <td class="font-weight-bold bg-light">{{ $index + 1 }}</td>
                                        <td class="font-weight-bold text-primary">{{ $cplCode }}</td>
                                        
                                        <td class="font-weight-bold">{{ $val1 !== null ? number_format($val1, 2) : '-' }}</td>
                                        <td>
                                            @if($val1 !== null)
                                                <span class="badge {{ $val1 < 70 ? 'badge-danger' : ($val1 < 80 ? 'badge-warning' : 'badge-success') }} px-2 py-1">
                                                    {{ $val1 < 70 ? 'P' : ($val1 < 80 ? 'I' : 'M') }}
                                                </span>
                                            @else - @endif
                                        </td>

                                        <td class="font-weight-bold">{{ $val2 !== null ? number_format($val2, 2) : '-' }}</td>
                                        <td>
                                            @if($val2 !== null)
                                                <span class="badge {{ $val2 < 70 ? 'badge-danger' : ($val2 < 80 ? 'badge-warning' : 'badge-success') }} px-2 py-1">
                                                    {{ $val2 < 70 ? 'P' : ($val2 < 80 ? 'I' : 'M') }}
                                                </span>
                                            @else - @endif
                                        </td>

                                        <td class="font-weight-bold">
                                            <span class="badge {{ $badgeClass }} px-3 py-2" style="font-size: 13px;">
                                                {{ $sData['status_label'] ?? '-' }}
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

        {{-- TAB 2: GRAFIK RADAR / LABA-LABA --}}
        <div class="tab-pane fade" id="radar" role="tabpanel">
            <div class="card shadow-sm border-0 mb-4" style="border-radius: 12px;">
                <div class="card-header bg-white font-weight-bold border-bottom d-flex align-items-center justify-content-between">
                    <span class="text-primary"><i class="fas fa-spider mr-2"></i> Grafik Radar (Laba-laba) Capaian CPL & Ambang Standar Minimum</span>
                    <small class="text-muted">Standar Minimum: {{ $standarMinimum }}</small>
                </div>
                <div class="card-body">
                    <div class="row align-items-center">
                        <div class="col-md-8">
                            <div class="chart-container-radar">
                                <canvas id="radarCplChart"></canvas>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="card bg-light border-0 p-3" style="border-radius: 10px;">
                                <h6 class="font-weight-bold text-dark border-bottom pb-2">Keterangan Grafik Radar:</h6>
                                <ul class="list-unstyled mb-0 style-type-none font-weight-medium text-secondary" style="font-size: 13px;">
                                    <li class="mb-2">
                                        <span class="d-inline-block mr-2" style="width: 14px; height: 14px; background-color: rgba(54, 162, 235, 0.4); border: 2px solid #36a2eb; border-radius: 3px;"></span>
                                        <strong>Area Biru:</strong> Realisasi Nilai Capaian CPL Prodi
                                    </li>
                                    <li class="mb-2">
                                        <span class="d-inline-block mr-2" style="width: 14px; height: 14px; background-color: rgba(255, 99, 132, 0.2); border: 2px dashed #ff6384; border-radius: 3px;"></span>
                                        <strong>Garis Merah Putus-putus:</strong> Ambang Standar Minimum Target ({{ $standarMinimum }})
                                    </li>
                                </ul>

                                <div class="mt-4 pt-3 border-top">
                                    <h6 class="font-weight-bold text-dark mb-2">Ringkasan Evaluasi:</h6>
                                    @php
                                        $passCount = count(array_filter($radarData, fn($d) => $d >= $standarMinimum));
                                        $failCount = count($radarData) - $passCount;
                                    @endphp
                                    <div class="d-flex align-items-center justify-content-between mb-2">
                                        <span>Memenuhi Standar:</span>
                                        <span class="badge badge-success font-weight-bold px-2 py-1">{{ $passCount }} CPL</span>
                                    </div>
                                    <div class="d-flex align-items-center justify-content-between">
                                        <span>Perlu Evaluasi:</span>
                                        <span class="badge badge-danger font-weight-bold px-2 py-1">{{ $failCount }} CPL</span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- TAB 3: ANALISIS MK, MAHASISWA & DOSEN --}}
        <div class="tab-pane fade" id="analisis" role="tabpanel">
            <div class="row">
                <div class="col-md-7 mb-4">
                    <div class="card shadow-sm border-0 h-100" style="border-radius: 12px;">
                        <div class="card-header bg-white font-weight-bold border-bottom text-primary">
                            <i class="fas fa-book mr-2"></i> Analisis Sebaran Capaian per Mata Kuliah
                        </div>
                        <div class="card-body p-0">
                            <div class="table-responsive" style="max-height: 400px; overflow-y: auto;">
                                <table class="table table-bordered text-center align-middle mb-0" style="font-size: 13px;">
                                    <thead class="bg-light font-weight-bold">
                                        <tr>
                                            <th>No</th>
                                            <th>Mata Kuliah</th>
                                            <th>Dibawah Standar (%)</th>
                                            <th>Sesuai Standar (%)</th>
                                            <th>Melebihi Standar (%)</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @forelse($mkDistribution as $index => $dist)
                                            <tr>
                                                <td class="font-weight-bold">{{ $loop->iteration }}</td>
                                                <td class="text-left font-weight-bold text-dark">
                                                    {{ $dist['kode_mk'] }} - {{ $dist['nama_mk'] }}
                                                </td>
                                                <td class="text-danger font-weight-bold">{{ $dist['dibawah_standar'] }}%</td>
                                                <td class="text-primary font-weight-bold">{{ $dist['sesuai_standar'] }}%</td>
                                                <td class="text-success font-weight-bold">{{ $dist['melebihi_standar'] }}%</td>
                                            </tr>
                                        @empty
                                            <tr><td colspan="5" class="py-3 text-muted">Belum ada data mata kuliah.</td></tr>
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- ANALISIS INDIVIDUAL MAHASISWA --}}
                <div class="col-md-5 mb-4">
                    <div class="card shadow-sm border-0 h-100" style="border-radius: 12px;">
                        <div class="card-header bg-white font-weight-bold border-bottom text-primary">
                            <i class="fas fa-user-graduate mr-2"></i> Analisis Radar Capaian Per Mahasiswa
                        </div>
                        <div class="card-body">
                            <form method="GET" action="{{ route('evaluasi_cpl.index') }}">
                                <input type="hidden" name="program_id" value="{{ $selectedProdi }}">
                                <div class="form-group mb-3">
                                    <label class="font-weight-bold text-dark small">Pilih Mahasiswa:</label>
                                    <select name="nim" class="form-control form-control-sm font-weight-bold" onchange="this.form.submit()">
                                        @foreach($students as $mhs)
                                            <option value="{{ $mhs->nim }}" {{ ($selectedNim == $mhs->nim) ? 'selected' : '' }}>
                                                {{ $mhs->nim }} - {{ $mhs->nama }} (Angkatan {{ $mhs->angkatan }})
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                            </form>

                            @if($selectedStudent)
                                <div class="p-3 bg-light rounded text-center mb-3">
                                    <h6 class="font-weight-bold mb-1 text-primary">{{ $selectedStudent->nama }}</h6>
                                    <small class="text-muted">NIM: {{ $selectedStudent->nim }} | Angkatan: {{ $selectedStudent->angkatan }}</small>
                                </div>

                                <div style="height: 250px;">
                                    <canvas id="radarMhsChart"></canvas>
                                </div>
                            @endif
                        </div>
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
    // 1. Render Radar Chart CPL Global
    const radarLabels = @json($radarLabels);
    const radarData = @json($radarData);
    const minTarget = {{ $standarMinimum }};
    const targetData = new Array(radarLabels.length).fill(minTarget);

    const ctxRadar = document.getElementById('radarCplChart');
    if (ctxRadar) {
        new Chart(ctxRadar.getContext('2d'), {
            type: 'radar',
            data: {
                labels: radarLabels,
                datasets: [
                    {
                        label: 'Realisasi Capaian CPL',
                        data: radarData,
                        backgroundColor: 'rgba(54, 162, 235, 0.25)',
                        borderColor: 'rgb(54, 162, 235)',
                        pointBackgroundColor: 'rgb(54, 162, 235)',
                        pointBorderColor: '#fff',
                        pointHoverBackgroundColor: '#fff',
                        pointHoverBorderColor: 'rgb(54, 162, 235)',
                        borderWidth: 2
                    },
                    {
                        label: 'Standar Minimum Target',
                        data: targetData,
                        backgroundColor: 'rgba(255, 99, 132, 0.05)',
                        borderColor: 'rgb(255, 99, 132)',
                        borderDash: [5, 5],
                        pointBackgroundColor: 'rgb(255, 99, 132)',
                        borderWidth: 2
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                scales: {
                    r: {
                        angleLines: { display: true },
                        suggestedMin: 0,
                        suggestedMax: 100,
                        ticks: { stepSize: 20 }
                    }
                },
                plugins: {
                    legend: { position: 'bottom' }
                }
            }
        });
    }

    // 2. Render Radar Chart Mahasiswa
    const mhsCpmkScores = @json($studentCpmkScores ?? []);
    const mhsLabels = Object.keys(mhsCpmkScores);
    const mhsValues = Object.values(mhsCpmkScores);
    const mhsTarget = new Array(mhsLabels.length).fill(70);

    const ctxMhs = document.getElementById('radarMhsChart');
    if (ctxMhs && mhsLabels.length > 0) {
        new Chart(ctxMhs.getContext('2d'), {
            type: 'radar',
            data: {
                labels: mhsLabels,
                datasets: [
                    {
                        label: 'Capaian CPMK Mahasiswa',
                        data: mhsValues,
                        backgroundColor: 'rgba(75, 192, 192, 0.3)',
                        borderColor: 'rgb(75, 192, 192)',
                        borderWidth: 2
                    },
                    {
                        label: 'Target Minimum',
                        data: mhsTarget,
                        borderColor: 'rgb(255, 99, 132)',
                        borderDash: [4, 4],
                        borderWidth: 1.5,
                        fill: false
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                scales: {
                    r: {
                        suggestedMin: 0,
                        suggestedMax: 100,
                        ticks: { stepSize: 25 }
                    }
                },
                plugins: { legend: { display: false } }
            }
        });
    }
});
</script>
@endpush
