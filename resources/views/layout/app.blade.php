@extends('layout.home')
@section('inti')
<div class="page-breadcrumb">
    <div class="row">
        <div class="col-7 align-self-center">
            <h3 class="page-title text-truncate text-dark font-weight-medium mb-1">Halo, {{ session('siakad_user_name', 'Pengguna') }}</h3>
            <div class="d-flex align-items-center">
                <nav aria-label="breadcrumb">
                    <ol class="breadcrumb m-0 p-0">
                        <li class="breadcrumb-item"><a href="/home">Dashboard</a>
                        </li>
                    </ol>
                </nav>
            </div>
        </div>
        <div class="col-5 align-self-center">
            <div class="customize-input float-end">
                <select
                    class="custom-select custom-select-set form-control bg-white border-0 custom-shadow custom-radius">
                    <option>
                    </option>
                </select>
            </div>
        </div>
    </div>
</div>
<!-- ============================================================== -->
<!-- End Bread crumb and right sidebar toggle -->
<!-- ============================================================== -->
<!-- ============================================================== -->
<!-- Container fluid  -->
<!-- ============================================================== -->
<div class="container-fluid">
    <!-- *************************************************************** -->
    <!-- Start First Cards -->
    <!-- *************************************************************** -->
    <div class="row">
        @if(session('siakad_user_role') == 5)
        <!-- Dashboard untuk Dosen -->
        <div class="col-sm-6 col-lg-3">
            <div class="card border-end ">
                <div class="card-body">
                    <div class="d-flex align-items-center">
                        <div>
                            <div class="d-inline-flex align-items-center">
                                <h2 class="text-dark mb-1 font-weight-medium">
                                    {{ count($datas['data']['mahasiswa'] ?? []) }}
                                </h2>
                                <span
                                    class="badge bg-primary font-12 text-white font-weight-medium rounded-pill ms-2 d-lg-block d-md-none">
                                    Mahasiswa Bimbingan
                                </span>
                            </div>
                            <h6 class="text-muted font-weight-normal mb-0 w-100 text-truncate">Mahasiswa Bimbingan</h6>
                        </div>
                        <div class="ms-auto mt-md-3 mt-lg-0">
                            <span class="opacity-7 text-muted"><i data-feather="users"></i></span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-sm-6 col-lg-3">
            <div class="card border-end ">
                <div class="card-body">
                    <div class="d-flex align-items-center">
                        <div>
                            <div class="d-inline-flex align-items-center">
                                <h2 class="text-dark mb-1 font-weight-medium">
                                    {{ $datas['data']['jml_kelas'] ?? 0 }}
                                </h2>
                                <span
                                    class="badge bg-success font-12 text-white font-weight-medium rounded-pill ms-2 d-md-none d-lg-block">Kelas</span>
                            </div>
                            <h6 class="text-muted font-weight-normal mb-0 w-100 text-truncate">Jumlah Kelas</h6>
                        </div>
                        <div class="ms-auto mt-md-3 mt-lg-0">
                            <span class="opacity-7 text-muted"><i data-feather="grid"></i></span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-sm-6 col-lg-3">
            <div class="card border-end ">
                <div class="card-body">
                    <div class="d-flex align-items-center">
                        <div>
                            <div class="d-inline-flex align-items-center">
                                <h2 class="text-dark mb-1 font-weight-medium">
                                    {{ $datas['data']['total_sks'] ?? 0 }}
                                </h2>
                                <span
                                    class="badge bg-danger font-12 text-white font-weight-medium rounded-pill ms-2 d-md-none d-lg-block">Total SKS</span>
                            </div>
                            <h6 class="text-muted font-weight-normal mb-0 w-100 text-truncate">Total SKS diampu</h6>
                        </div>
                        <div class="ms-auto mt-md-3 mt-lg-0">
                            <span class="opacity-7 text-muted"><i data-feather="award"></i></span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-sm-6 col-lg-3">
            <div class="card border-end">
                <div class="card-body">
                    <div class="d-flex align-items-center">
                        <div>
                            <div class="d-inline-flex align-items-center">
                                <h2 class="text-dark mb-1 font-weight-medium">
                                    {{ $datas['data']['jml_matkul'] ?? 0 }}
                                </h2>
                                <span
                                    class="badge bg-primary font-12 text-white font-weight-medium rounded-pill ms-2 d-lg-block d-md-none">Mata Kuliah</span>
                            </div>
                            <h6 class="text-muted font-weight-normal mb-0 w-100 text-truncate">Mata Kuliah diampu</h6>
                        </div>
                        <div class="ms-auto mt-md-3 mt-lg-0">
                            <span class="opacity-7 text-muted"><i data-feather="book-open"></i></span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        @else
        <!-- Dashboard untuk Admin/Prodi/Akademik -->
        <div class="col-sm-6 col-lg-3">
            <div class="card border-end ">
                <div class="card-body">
                    <div class="d-flex align-items-center">
                        <div>
                            <div class="d-inline-flex align-items-center">
                                <h2 class="text-dark mb-1 font-weight-medium">
                                    {{ $datas['data']['jml_mhs'] ?? 0 }}
                                </h2>
                                <span
                                    class="badge bg-primary font-12 text-white font-weight-medium rounded-pill ms-2 d-lg-block d-md-none">
                                    Mahasiswa
                                </span>
                            </div>
                            <h6 class="text-muted font-weight-normal mb-0 w-100 text-truncate">Jumlah Mahasiswa</h6>
                        </div>
                        <div class="ms-auto mt-md-3 mt-lg-0">
                            <span class="opacity-7 text-muted"><i data-feather="users"></i></span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-sm-6 col-lg-3">
            <div class="card border-end ">
                <div class="card-body">
                    <div class="d-flex align-items-center">
                        <div>
                            <div class="d-inline-flex align-items-center">
                                <h2 class="text-dark mb-1 font-weight-medium">
                                    {{ $datas['data']['jml_dosen'] ?? 0 }}
                                </h2>
                                <span
                                    class="badge bg-success font-12 text-white font-weight-medium rounded-pill ms-2 d-md-none d-lg-block">Dosen</span>
                            </div>
                            <h6 class="text-muted font-weight-normal mb-0 w-100 text-truncate">Jumlah Dosen</h6>
                        </div>
                        <div class="ms-auto mt-md-3 mt-lg-0">
                            <span class="opacity-7 text-muted"><i data-feather="users"></i></span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-sm-6 col-lg-3">
            <div class="card border-end ">
                <div class="card-body">
                    <div class="d-flex align-items-center">
                        <div>
                            <div class="d-inline-flex align-items-center">
                                <h2 class="text-dark mb-1 font-weight-medium">
                                    6
                                </h2>
                                <span
                                    class="badge bg-danger font-12 text-white font-weight-medium rounded-pill ms-2 d-md-none d-lg-block">Program Studi</span>
                            </div>
                            <h6 class="text-muted font-weight-normal mb-0 w-100 text-truncate">Jumlah Program Studi</h6>
                        </div>
                        <div class="ms-auto mt-md-3 mt-lg-0">
                            <span class="opacity-7 text-muted"><i data-feather="file"></i></span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-sm-6 col-lg-3">
            <div class="card border-end">
                <div class="card-body">
                    <div class="d-flex align-items-center">
                        <div>
                            <div class="d-inline-flex align-items-center">
                                <h2 class="text-dark mb-1 font-weight-medium">
                                    {{ $datas['data']['jml_matkul'] ?? 0 }}
                                </h2>
                                <span
                                    class="badge bg-primary font-12 text-white font-weight-medium rounded-pill ms-2 d-lg-block d-md-none">Mata Kuliah</span>
                            </div>
                            <h6 class="text-muted font-weight-normal mb-0 w-100 text-truncate">Jumlah Mata Kuliah</h6>
                        </div>
                        <div class="ms-auto mt-md-3 mt-lg-0">
                            <span class="opacity-7 text-muted"><i data-feather="book"></i></span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        @endif
    </div>    
    @php
        $user = auth()->user();
        @endphp
        
        @if($user && $user->email === 'akademik@sugenghartono.ac.id')
        <div class="col-sm-6 col-lg-6">
            <div class="card border-end">
                <div class="card-body">
                    @php
                    $labels = collect($datas['data']['mhs_prodi'])->pluck('name');
                    $data = collect($datas['data']['mhs_prodi'])->pluck('jml');
                    @endphp
                    <canvas id="mhsChart" width="400" height="300"></canvas>
                </div>
            </div>
        </div>
        <div class="col-sm-6 col-lg-6">
            <div class="card border-end">
                <div class="card-body">
                    <canvas id="grafikDosenWali" width="400" height="300"></canvas>
                </div>
            </div>
        </div>
        <pre>Token: {{ session('siakad_token') }}</pre>
        @if(isset($datas) && is_array($datas))
        <table border="1" cellpadding="8" cellspacing="0" style="border-collapse: collapse; width: 100%;">
            <thead style="background-color: #f2f2f2;">
                <tr>
                    <th style="width: 200px;">Kunci</th>
                    <th>Nilai</th>
                </tr>
            </thead>
            <tbody>
                @foreach($datas as $key => $value)
                <tr>
                    <td><strong>{{ $key }}</strong></td>
                    <td>
                        @if(is_array($value) && $key === 'mahasiswa')

                        @elseif(is_array($value))
                        <pre>{{ json_encode($value, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) }}</pre>
                        @else
                        {{ $value }}
                        @endif
                    </td>
                </tr>
                @endforeach
            </tbody>
        </table>
        @else
        <p>Data tidak tersedia atau format salah.</p>
        @endif
    </div>
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function() {
    const chartEl = document.getElementById('mhsChart');
    if (chartEl) {
        const ctx = chartEl.getContext('2d');
        const labels = @json($labels ?? []);
        const data = @json($data ?? []);

        new Chart(ctx, {
            type: 'bar',
            data: {
                labels: labels,
                datasets: [{
                    label: 'Jumlah Mahasiswa per Prodi',
                    data: data,
                    backgroundColor: 'rgba(103, 87, 217, 0.7)',
                    borderColor: 'rgba(103, 87, 217, 1)',
                    borderWidth: 1,
                    borderRadius: 5
                }]
            },
            options: {
                responsive: true,
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            precision: 0
                        }
                    }
                }
            }
        });
    }
});
</script>
<script>
document.addEventListener('DOMContentLoaded', function() {
    const chartDosenEl = document.getElementById('grafikDosenWali');
    if (chartDosenEl) {
        const rawData = @json($datas['data']['mhs_dosen_wali'] ?? []);
        const filteredData = Object.entries(rawData)
            .filter(([dosen, jumlah]) => jumlah > 0);
        const labelsDosen = filteredData.map(([dosen]) => dosen);
        const dataDosen = filteredData.map(([_, jumlah]) => jumlah);

        const ctxDosen = chartDosenEl.getContext('2d');
        new Chart(ctxDosen, {
            type: 'bar',
            data: {
                labels: labelsDosen,
                datasets: [{
                    label: 'Jumlah Mahasiswa Bimbingan',
                    data: dataDosen,
                    backgroundColor: 'rgba(54, 162, 235, 0.7)',
                    borderColor: 'rgba(54, 162, 235, 1)',
                    borderWidth: 1
                }]
            },
            options: {
                indexAxis: 'y',
                responsive: true,
                plugins: {
                    legend: {
                        display: false
                    },
                    title: {
                        display: true,
                        text: 'Grafik Mahasiswa per Dosen Wali'
                    }
                },
                scales: {
                    x: {
                        beginAtZero: true,
                        ticks: {
                            precision: 0
                        }
                    }
                }
            }
        });
    }
});
</script>
 @endif
     </div>
</div>
@endsection