@extends('layout.home')
@section('inti')
<div class="page-breadcrumb">
    <div class="row">
        <div class="col-12">
            <div class="d-flex align-items-center">
                <h4 class="page-title">Portofolio & Nilai CPL Mahasiswa</h4>
            </div>
        </div>
    </div>
</div>

<div class="container-fluid">
    
    <div class="row">
        <div class="col-12">
            @if(session('success'))
                <div class="alert alert-success alert-dismissible fade show" role="alert">
                    {{ session('success') }}
                    <button type="button" class="close" data-dismiss="alert"><span>&times;</span></button>
                </div>
            @endif
            <div class="card">
                <div class="card-body">
                    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-2 mb-4">
                        <div>
                            <h4 class="card-title mb-1">Daftar Mahasiswa</h4>
                            <p class="text-muted small mb-0">
                                <i class="fas fa-info-circle"></i>
                                Klik <strong>Portofolio</strong> untuk melihat capaian CPL, CPMK, dan PL per mahasiswa.
                                Nilai CPL dihitung otomatis dari data <em>Nilai Assessment</em> yang sudah diinputkan.
                            </p>
                        </div>
                        <form method="GET" action="{{ route('hasil.index') }}" class="d-flex flex-wrap gap-2" style="gap:8px;">
                            <select name="program_id" class="form-control form-control-sm" style="min-width:160px;" onchange="this.form.submit()">
                                <option value="">-- Semua Prodi --</option>
                                @foreach($programs as $prog)
                                    <option value="{{ $prog->ID_PRODI }}" {{ request('program_id') == $prog->ID_PRODI ? 'selected' : '' }}>{{ $prog->NAMA_PRODI }}</option>
                                @endforeach
                            </select>
                            <div class="input-group input-group-sm" style="width:220px;">
                                <input type="text" name="search" class="form-control" placeholder="Cari NIM / Nama..." value="{{ request('search') }}">
                                <div class="input-group-append">
                                    <button class="btn btn-primary" type="submit"><i class="fas fa-search"></i></button>
                                </div>
                            </div>
                        </form>
                    </div>

                    <div class="table-responsive">
                        <table class="table table-bordered table-hover align-middle text-dark" style="color: #000;">
                            <thead class="bg-light font-weight-bold text-dark" style="color: #000; border-bottom: 2px solid #ced4da;">
                                <tr>
                                    <th width="5%" class="text-center font-weight-bold" style="color: #000;">No</th>
                                    <th width="15%" class="font-weight-bold" style="color: #000;">NIM</th>
                                    <th class="font-weight-bold" style="color: #000;">Nama Mahasiswa</th>
                                    <th width="20%" class="font-weight-bold" style="color: #000;">Program Studi</th>
                                    <th width="10%" class="text-center font-weight-bold" style="color: #000;">Angkatan</th>
                                    <th width="15%" class="text-center font-weight-bold" style="color: #000;">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($students as $mhs)
                                <tr>
                                    <td class="text-center">{{ $loop->iteration + ($students->currentPage()-1) * $students->perPage() }}</td>
                                    <td><strong>{{ $mhs->nim }}</strong></td>
                                    <td>
                                        <div class="d-flex align-items-center">
                                            <div class="rounded-circle bg-primary text-white d-flex align-items-center justify-content-center mr-2"
                                                style="width:36px;height:36px;font-size:14px;font-weight:bold;flex-shrink:0;">
                                                {{ strtoupper(substr($mhs->nama, 0, 1)) }}
                                            </div>
                                            <span>{{ $mhs->nama }}</span>
                                        </div>
                                    </td>
                                    <td>{{ $mhs->prodis->NAMA_PRODI ?? '-' }}</td>
                                    <td class="text-center">{{ $mhs->angkatan ?? '-' }}</td>
                                    <td class="text-center">
                                        <a href="{{ route('hasil.show', $mhs->nim) }}"
                                            class="btn btn-sm btn-rounded btn-info text-white">
                                            <i class="fas fa-chart-pie"></i> Portofolio
                                        </a>
                                    </td>
                                </tr>
                                @empty
                                <tr>
                                    <td colspan="6" class="text-center py-5">
                                        <div class="text-muted">
                                            <i class="fas fa-users fa-3x mb-3 d-block"></i>
                                            <strong>Belum ada data mahasiswa yang ditemukan.</strong><br>
                                            <small>Pastikan data <em>Nilai Assessment</em> sudah diinputkan terlebih dahulu di menu <strong>Nilai Assessment</strong>.</small>
                                        </div>
                                    </td>
                                </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    {{ $students->appends(request()->query())->links() }}
                </div>
            </div>
        </div>
    </div>
</div>
@endsection