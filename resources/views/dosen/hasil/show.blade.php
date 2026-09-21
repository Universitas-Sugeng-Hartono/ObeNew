@extends('layout.home')
@section('inti')
<style>
    /* CSS Premium styling for the portfolio page */
    .portfolio-header {
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        color: white;
        border-radius: 12px;
        padding: 30px;
        box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1);
        margin-bottom: 25px;
    }
    .profile-avatar {
        width: 80px;
        height: 80px;
        background-color: rgba(255, 255, 255, 0.2);
        color: white;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 32px;
        font-weight: bold;
        margin-bottom: 15px;
        border: 3px solid rgba(255, 255, 255, 0.4);
    }
    .metric-badge {
        font-size: 14px;
        padding: 6px 12px;
        border-radius: 20px;
    }
    .card-premium {
        border-radius: 12px;
        box-shadow: 0 4px 20px rgba(0,0,0,0.05);
        border: none;
        margin-bottom: 25px;
        transition: transform 0.2s;
    }
    .chart-container-radar {
        position: relative;
        height: 350px;
        width: 100%;
        margin: 20px auto;
    }

    /* Print-specific style overrides */
    @media print {
        header, footer, .left-sidebar, .sidebar-nav, .no-print, .page-breadcrumb, .navbar {
            display: none !important;
        }
        .page-wrapper {
            margin-left: 0 !important;
            padding-top: 0 !important;
        }
        body {
            background-color: #fff !important;
            color: #000 !important;
        }
        .container-fluid {
            padding: 0 !important;
        }
        .card-premium {
            box-shadow: none !important;
            border: none !important;
            margin-bottom: 10px !important;
        }
        .portfolio-header {
            background: #fff !important;
            color: #000 !important;
            border: 2px solid #333 !important;
            border-radius: 0 !important;
            box-shadow: none !important;
            padding: 20px !important;
        }
        .profile-avatar {
            color: #000 !important;
            border: 2px solid #000 !important;
            background-color: #eee !important;
        }
        table {
            page-break-inside: avoid;
        }
    }
</style>

<div class="page-breadcrumb no-print">
    <div class="row">
        <div class="col-12 d-flex justify-content-between align-items-center flex-wrap" style="gap: 10px;">
            <h4 class="page-title mb-0 font-weight-bold text-dark">Portofolio Capaian OBE Mahasiswa</h4>
            <div class="d-flex align-items-center flex-wrap" style="gap: 8px;">
                @if(isset($kurikulums) && count($kurikulums) > 1)
                    <form method="GET" action="{{ route('hasil.show', $mahasiswa->nim) }}" class="d-inline-flex align-items-center no-print">
                        @if(request('from'))
                            <input type="hidden" name="from" value="{{ request('from') }}">
                        @endif
                        <label class="mr-2 mb-0 font-weight-bold text-dark small"><i class="fas fa-book text-primary mr-1"></i> Kurikulum:</label>
                        <select name="id_kurikulum" class="form-control form-control-sm font-weight-bold" style="border-radius: 6px; min-width: 170px; height: 34px;" onchange="this.form.submit()">
                            @foreach($kurikulums as $kur)
                                <option value="{{ $kur->id }}" {{ $resolvedKurikulumId == $kur->id ? 'selected' : '' }}>
                                    {{ $kur->NAMA_KURIKULUM }}
                                </option>
                            @endforeach
                        </select>
                    </form>
                @endif
                <button onclick="window.print()" class="btn btn-primary btn-sm btn-rounded font-weight-bold shadow-sm" style="height: 34px;"><i class="fas fa-print mr-1"></i> Cetak Portofolio (PDF)</button>
                <a href="{{ request('from') === 'nilai_assesment' ? route('nilai_assesment.index') : route('hasil.index') }}" class="btn btn-outline-secondary btn-sm btn-rounded font-weight-bold" style="height: 34px; line-height: 22px;">Kembali</a>
            </div>
        </div>
    </div>
</div>

<div class="container-fluid">
    <!-- Header Portofolio / Profil Mahasiswa -->
    <div class="portfolio-header">
        <div class="row align-items-center">
            <div class="col-md-2 d-flex flex-column align-items-center">
                <div class="profile-avatar">
                    {{ substr($mahasiswa->nama, 0, 1) }}
                </div>
            </div>
            <div class="col-md-10 text-center text-md-left">
                <h2 class="font-weight-bold mb-1 print-color-black">{{ $mahasiswa->nama }}</h2>
                <h5 class="opacity-9 mb-2 print-color-black">NIM: <strong>{{ $mahasiswa->nim }}</strong></h5>
                <hr style="border-top: 1px solid rgba(255,255,255,0.3); margin: 10px 0;" class="no-print">
                <div class="row text-md-left text-center">
                    <div class="col-md-3 col-6 mb-2">
                        <span class="d-block text-white-50 small print-color-black">Fakultas</span>
                        <strong>{{ $mahasiswa->prodis->FAKULTAS ?? '-' }}</strong>
                    </div>
                    <div class="col-md-3 col-6 mb-2">
                        <span class="d-block text-white-50 small print-color-black">Program Studi</span>
                        <strong>{{ $mahasiswa->prodis->NAMA_PRODI ?? '-' }}</strong>
                    </div>
                    <div class="col-md-3 col-6 mb-2">
                        <span class="d-block text-white-50 small print-color-black">Angkatan</span>
                        <strong>{{ $mahasiswa->angkatan }}</strong>
                    </div>
                    <div class="col-md-3 col-6 mb-2">
                        <span class="d-block text-white-50 small print-color-black">Kurikulum OBE</span>
                        <strong>{{ $activeKurikulum->NAMA_KURIKULUM ?? 'Kurikulum 2024' }}</strong>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="row">
        <!-- Grafik Radar Capaian CPMK -->
        <div class="col-lg-6 col-md-12">
            <div class="card card-premium">
                <div class="card-body">
                    <h4 class="card-title text-center font-weight-bold"><i class="fas fa-chart-line text-primary"></i> Grafik Radar Capaian CPMK</h4>
                    @if(count($cpmkAchievements) > 0)
                        <div class="chart-container-radar">
                            <canvas id="radarCpmkChart"></canvas>
                        </div>
                    @else
                        <div class="text-center py-5">
                            <i class="fas fa-chart-area fa-3x text-muted mb-3"></i>
                            <p class="text-muted">Belum ada data nilai ujian/tugas masuk untuk menggambar radar chart CPMK.</p>
                        </div>
                    @endif
                </div>
            </div>
        </div>

        <!-- Tabel Capaian CPL Mahasiswa -->
        <div class="col-lg-6 col-md-12">
            <div class="card card-premium">
                <div class="card-body">
                    <h4 class="card-title font-weight-bold"><i class="fas fa-graduation-cap text-success"></i> Capaian CPL Kelulusan</h4>
                    <div class="table-responsive">
                        <table class="table table-bordered table-striped">
                            <thead class="bg-success text-white">
                                <tr>
                                    <th width="30%">Kode CPL</th>
                                    <th>Deskripsi Capaian Lulusan</th>
                                    <th width="20%" class="text-center">Nilai</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($cplAchievements as $cpl)
                                <tr>
                                    <td><strong>{{ $cpl->kode_cpl ?? $cpl->cpls->kode_cpl ?? '-' }}</strong></td>
                                    <td>{{ $cpl->deskripsi ?? $cpl->cpls->deskripsi_cpl ?? '-' }}</td>
                                    <td class="text-center">
                                        @php
                                            $val = $cpl->nilai_cpl;
                                            $badgeClass = 'bg-success';
                                            if($val < 50) $badgeClass = 'bg-danger';
                                            elseif($val < 70) $badgeClass = 'bg-warning text-dark';
                                        @endphp
                                        <span class="badge {{ $badgeClass }} metric-badge">
                                            <strong>{{ number_format($val, 2) }}</strong>
                                        </span>
                                    </td>
                                </tr>
                                @empty
                                <tr>
                                    <td colspan="3" class="text-center text-muted">Belum ada kalkulasi nilai capaian CPL. Pastikan data Nilai Assessment, Bobot Assessment, dan mapping CPMK-CPL sudah diisi.</td>
                                </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Tabel Capaian PL (Profil Lulusan) Mahasiswa -->
    <div class="row">
        <div class="col-12">
            <div class="card card-premium">
                <div class="card-body">
                    <h4 class="card-title font-weight-bold"><i class="fas fa-user-graduate text-primary"></i> Capaian Profil Lulusan (PL)</h4>
                    <div class="table-responsive">
                        <table class="table table-bordered table-striped">
                            <thead class="bg-primary text-white">
                                <tr>
                                    <th width="15%">Kode PL</th>
                                    <th>Deskripsi Profil Lulusan</th>
                                    <th width="15%" class="text-center">Nilai Capaian</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($plAchievements as $pl)
                                <tr>
                                    <td><strong>{{ $pl['kode_pl'] }}</strong></td>
                                    <td>{{ $pl['deskripsi'] }}</td>
                                    <td class="text-center">
                                        @php
                                            $val = $pl['nilai'];
                                            $badgeClass = 'bg-success';
                                            if($val < 50) $badgeClass = 'bg-danger';
                                            elseif($val < 70) $badgeClass = 'bg-warning text-dark';
                                        @endphp
                                        <span class="badge {{ $badgeClass }} metric-badge">
                                            <strong>{{ number_format($val, 2) }}</strong>
                                        </span>
                                    </td>
                                </tr>
                                @empty
                                <tr>
                                    <td colspan="3" class="text-center text-muted">Belum ada kalkulasi nilai capaian PL (matriks CPL-PL belum diisi atau CPL belum dinilai).</td>
                                </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Tabel Detil Capaian CPMK per Mata Kuliah -->
    <div class="row">
        <div class="col-12">
            <div class="card card-premium">
                <div class="card-body">
                    <h4 class="card-title font-weight-bold"><i class="fas fa-book-open text-info"></i> Rincian Capaian CPMK Berdasarkan Mata Kuliah</h4>
                    <div class="table-responsive">
                        <table class="table table-bordered table-striped">
                            <thead class="bg-dark text-white">
                                <tr>
                                    <th width="15%">Kode MK</th>
                                    <th width="25%">Nama Mata Kuliah</th>
                                    <th width="15%">Kode CPMK</th>
                                    <th>Capaian Kompetensi (CPMK)</th>
                                    <th width="12%" class="text-center">Nilai Capaian</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($cpmkAchievements as $cpmk)
                                <tr>
                                    <td>{{ $cpmk['kode_mk'] }}</td>
                                    <td>{{ $cpmk['nama_mk'] }}</td>
                                    <td><strong>{{ $cpmk['kode_cpmk'] }}</strong></td>
                                    <td>{{ $cpmk['deskripsi'] }}</td>
                                    <td class="text-center">
                                        @php
                                            $val = $cpmk['nilai'];
                                            $badgeClass = 'bg-success';
                                            if($val < 50) $badgeClass = 'bg-danger';
                                            elseif($val < 70) $badgeClass = 'bg-warning text-dark';
                                        @endphp
                                        <span class="badge {{ $badgeClass }} metric-badge">
                                            {{ number_format($val, 2) }}
                                        </span>
                                    </td>
                                </tr>
                                @empty
                                <tr>
                                    <td colspan="5" class="text-center text-muted">Belum ada rincian capaian CPMK yang diinput nilainya.</td>
                                </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Printable Signature Footer -->
    <div class="row d-none print-only d-print-block mt-5" style="page-break-inside: avoid;">
        <div class="col-8"></div>
        <div class="col-4 text-center">
            <p class="mb-5">Surakarta, {{ date('d F Y') }}<br>Ketua Program Studi</p>
            <br><br>
            <p class="font-weight-bold" style="text-decoration: underline;">( ____________________________ )</p>
        </div>
    </div>
</div>

@if(count($cpmkAchievements) > 0)
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function() {
    const ctx = document.getElementById('radarCpmkChart').getContext('2d');
    
    const cpmkData = @json($cpmkAchievements);
    const labels = cpmkData.map(item => `${item.kode_cpmk} (${item.kode_mk})`);
    const values = cpmkData.map(item => item.nilai);

    const isBarChart = labels.length < 3;
    const chartType  = isBarChart ? 'bar' : 'radar';

    const barColors = [
        'rgba(102, 126, 234, 0.85)',
        'rgba(40, 167, 69, 0.85)',
        'rgba(255, 193, 7, 0.85)'
    ];

    const chartData = {
        labels: labels,
        datasets: [{
            label: 'Capaian CPMK Mahasiswa',
            data: values,
            backgroundColor: isBarChart ? barColors.slice(0, labels.length) : 'rgba(102, 126, 234, 0.2)',
            borderColor: 'rgba(102, 126, 234, 1)',
            borderWidth: 2,
            borderRadius: isBarChart ? 8 : 0,
            barThickness: isBarChart ? Math.min(60, Math.max(30, 120 / labels.length)) : undefined,
            pointBackgroundColor: 'rgba(118, 75, 162, 1)',
            pointBorderColor: '#fff',
            pointHoverBackgroundColor: '#fff',
            pointHoverBorderColor: 'rgba(118, 75, 162, 1)'
        }]
    };

    const chartOptions = isBarChart ? {
        responsive: true,
        maintainAspectRatio: false,
        scales: {
            y: {
                min: 0,
                max: 100,
                ticks: { stepSize: 20 },
                grid: { color: '#e9ecef' }
            },
            x: {
                grid: { display: false },
                ticks: { font: { size: 12, weight: 'bold' } }
            }
        },
        plugins: {
            legend: { display: false }
        }
    } : {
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
            legend: { display: false }
        }
    };

    new Chart(ctx, {
        type: chartType,
        data: chartData,
        options: chartOptions
    });
});
</script>
@endif
@endsection
