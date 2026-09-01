@extends('layout.home')
@section('inti')
<div class="page-breadcrumb">
    <div class="row">
        <div class="col-12">
            <div class="d-flex align-items-center">
                <h4 class="page-title">Skala Nilai</h4>
            </div>
        </div>
    </div>
</div>

<div class="container-fluid">
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-body">
                    <h4 class="card-title">Data Skala Nilai</h4>
                    @if(session('success'))
                    <div class="alert alert-success alert-dismissible fade show" role="alert">
                        {{ session('success') }}
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                    @endif
                    @if(session('error'))
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        {{ session('error') }}
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                    @endif
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <div>
                            <a href="/skala-nilai/sync" class="btn btn-rounded btn-primary btn-sm"
                                onclick="return confirm('Sinkronkan data Skala Nilai dari SIAKAD ke database lokal?')">
                                🔄 Sinkronkan Skala Nilai
                            </a>
                        </div>
                    </div>
                    <div class="table-responsive">
                        <table class="table table-bordered table-striped align-middle">
                            <thead class="table-dark">
                                <tr>
                                    <th style="width: 60px;" class="text-center">No</th>
                                    <th class="text-center">Huruf</th>
                                    <th class="text-center">Batas Bawah</th>
                                    <th class="text-center">Batas Atas</th>
                                    <th class="text-center">Nilai Angka</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($data as $index => $item)
                                <tr>
                                    <td class="text-center">{{ $index + 1 }}</td>
                                    <td class="text-center"><strong>{{ $item->nilai_huruf }}</strong></td>
                                    <td class="text-center">{{ number_format($item->batas_bawah, 2) }}</td>
                                    <td class="text-center">{{ number_format($item->batas_atas, 2) }}</td>
                                    <td class="text-center">{{ number_format($item->nilai_angka, 2) }}</td>
                                </tr>
                                @empty
                                <tr>
                                    <td colspan="5" class="text-center text-muted py-4">
                                        <em>Data skala nilai belum ada. Silakan klik <strong>Sinkronkan Skala Nilai</strong> untuk menarik data dari SIAKAD.</em>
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
</div>
@endsection
