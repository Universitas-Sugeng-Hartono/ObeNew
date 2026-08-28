@extends('layout.home')
@section('inti')
<div class="page-breadcrumb">
    <div class="row">
        <div class="col-12">
            <div class="d-flex align-items-center">
                <h4 class="page-title">Daftar Statistik</h4>
            </div>
        </div>
    </div>
</div>

<div class="container-fluid">
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-body">
                    <h4 class="card-title">Data Statistik</h4>
                    <div class="d-flex justify-content-between mb-3">
                        <a href="{{ route('statisik.create') }}" class=""></a>
                        <form method="GET" action="{{ route('statisik.index') }}">
                            <div class="row">
                                <div class="col-md-6">
                                    <select name="program_id" class="form-control btn-sm">
                                        <option value="">- Pilih Prodi -</option>
                                        <option value="24" {{ request('program_id') == '24' ? 'selected' : '' }}>
                                            BISNIS DIGITAL</option>
                                        <option value="25" {{ request('program_id') == '25' ? 'selected' : '' }}>
                                            GIZI</option>
                                        <option value="26" {{ request('program_id') == '26' ? 'selected' : '' }}>
                                            INFORMATIKA</option>
                                        <option value="31" {{ request('program_id') == '31' ? 'selected' : '' }}>
                                            MANAJEMEN BISNIS INTERNASIONAL</option>
                                        <option value="32" {{ request('program_id') == '32' ? 'selected' : '' }}>
                                            HUKUM BISNIS</option>
                                        <option value="33" {{ request('program_id') == '33' ? 'selected' : '' }}>
                                            TEKNOLOGI PANGAN</option>
                                    </select>
                                </div>
                                <div class="col-md-2">
                                    <button class="btn btn-rounded btn-primary btn-sm" type="submit">Search</button>
                                </div>
                            </div>
                        </form>
                    </div>
                    <div class="table-responsive">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>ID CPMK</th>
                                    <th>ID CPL</th>
                                    <th>Rata-rata Nilai</th>
                                    <th>Evaluasi Siklus</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($rata_rata_per_grup as $item)
                                <tr>
                                    <td>{{ $item['id_cpmk'] }} - {{ $item['deskripsi_cpmk'] }}</td>
                                    <td>{{ $item['id_cpl'] }} - {{ $item['deskripsi_cpl'] }}</td>
                                    <td>
                                        <span class="badge bg-primary text-white font-weight-medium rounded-pill px-3 py-2">
                                            {{ number_format($item['rata_rata_cpmk'], 2) }}
                                        </span>
                                    </td>
                                    <td>
                                        @if($item['rata_rata_cpmk'] < 50)
                                            <span class="badge bg-danger text-white px-3 py-2 rounded"><i class="fas fa-exclamation-triangle"></i> P (Priority - Perbaikan)</span>
                                        @elseif($item['rata_rata_cpmk'] < 70)
                                            <span class="badge bg-warning text-dark px-3 py-2 rounded"><i class="fas fa-arrow-up"></i> I (Improvement - Peningkatan)</span>
                                        @else
                                            <span class="badge bg-success text-white px-3 py-2 rounded"><i class="fas fa-check-circle"></i> M (Maintained - Dipertahankan)</span>
                                        @endif
                                    </td>
                                </tr>
                                @empty
                                <tr>
                                    <td colspan="4" class="text-center text-muted">Belum ada data statistik CPL & CPMK. Silakan input nilai assessment terlebih dahulu.</td>
                                </tr>
                                @endforelse
                            </tbody>
                        </table>
                        <h4>Jumlah Rata-rata Semua: <strong>{{ number_format($jumlah_rata_rata_global, 2) }}</strong>
                        </h4>
                    </div>

                    @if(!empty($rata_rata_per_grup))
                        <hr class="my-4">
                        <h4 class="card-title mb-4">Grafik Analisis Capaian CPMK - CPL</h4>
                        <div style="position: relative; height:40vh; width:100%">
                            <canvas id="statistikChart"></canvas>
                        </div>

                        <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
                        <script>
                        document.addEventListener('DOMContentLoaded', function() {
                            const ctx = document.getElementById('statistikChart').getContext('2d');
                            
                            const dataGrup = @json($rata_rata_per_grup);
                            const labels = dataGrup.map(item => `CPMK ${item.id_cpmk} ➔ CPL ${item.id_cpl}`);
                            const values = dataGrup.map(item => item.rata_rata_cpmk);

                            new Chart(ctx, {
                                type: 'bar',
                                data: {
                                    labels: labels,
                                    datasets: [{
                                        label: 'Rata-rata Nilai Capaian',
                                        data: values,
                                        backgroundColor: 'rgba(103, 87, 217, 0.7)',
                                        borderColor: 'rgba(103, 87, 217, 1)',
                                        borderWidth: 2,
                                        borderRadius: 8,
                                        barPercentage: 0.5
                                    }]
                                },
                                options: {
                                    responsive: true,
                                    maintainAspectRatio: false,
                                    scales: {
                                        y: {
                                            beginAtZero: true,
                                            max: 100,
                                            ticks: {
                                                stepSize: 10
                                            },
                                            title: {
                                                display: true,
                                                text: 'Skala Nilai (0 - 100)'
                                            }
                                        },
                                        x: {
                                            title: {
                                                display: true,
                                                text: 'Pemetaan CPMK ke CPL'
                                            }
                                        }
                                    }
                                }
                            });
                        });
                        </script>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>
@endsection