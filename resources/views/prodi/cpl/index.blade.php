@extends('layout.home')
@section('inti')
<div class="page-breadcrumb">
    <div class="row">
        <div class="col-12">
            <div class="d-flex align-items-center justify-content-between">
                <h4 class="page-title text-dark font-weight-bold">Daftar CPL (Capaian Pembelajaran Lulusan)</h4>
            </div>
        </div>
    </div>
</div>

<div class="container-fluid">
    {{-- Alerts --}}
    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show border-0 shadow-sm mb-3" role="alert" style="border-radius: 8px;">
            <i class="fas fa-check-circle mr-2"></i> {{ session('success') }}
            <button type="button" class="close" data-dismiss="modal" data-bs-dismiss="alert" aria-label="Close">
                <span aria-hidden="true">&times;</span>
            </button>
        </div>
    @endif

    <div class="card shadow-sm border-0" style="border-radius: 12px;">
        <div class="card-body">
            {{-- Toolbar & Filter --}}
            <div class="d-flex flex-wrap align-items-center justify-content-between mb-4 pb-2 border-bottom" style="gap: 10px;">
                <div>
                    @if(session('siakad_user_role') != 5)
                    <a href="{{ route('cpl.create') }}" class="btn btn-primary btn-rounded px-3 py-2 font-weight-bold shadow-sm" style="font-size: 13px;">
                        <i class="fas fa-plus mr-1"></i> Tambah CPL
                    </a>
                    @endif
                </div>
                <form method="GET" action="{{ route('cpl.index') }}" class="form-inline">
                    <div class="input-group">
                        <select name="program_id" class="form-control form-control-sm bg-light text-dark font-weight-bold border-0 mr-2" style="border-radius: 8px; min-width: 220px;" onchange="this.form.submit()" {{ isset($programs) && count($programs) == 1 ? 'disabled' : '' }}>
                            @if(!isset($programs) || count($programs) > 1)
                                <option value="">- Pilih Prodi -</option>
                            @endif
                            @if(isset($programs))
                                @foreach($programs as $prog)
                                    <option value="{{ $prog->ID_PRODI }}" {{ (request('program_id') == $prog->ID_PRODI || (count($programs) == 1 && $programs->first()->ID_PRODI == $prog->ID_PRODI)) ? 'selected' : '' }}>
                                        {{ $prog->NAMA_PRODI }}
                                    </option>
                                @endforeach
                            @endif
                        </select>
                        <select name="id_kurikulum" class="form-control form-control-sm bg-light text-dark font-weight-bold border-0 mr-2" style="border-radius: 8px; min-width: 180px;" onchange="this.form.submit()">
                            <option value="">-- Semua Kurikulum --</option>
                            @if(isset($kurikulums))
                                @foreach($kurikulums as $kur)
                                    <option value="{{ $kur->id }}" {{ (isset($selectedKurikulum) && ($selectedKurikulum == $kur->id || $selectedKurikulum == $kur->ID_KURIKULUM)) ? 'selected' : '' }}>
                                        {{ $kur->NAMA_KURIKULUM }}
                                    </option>
                                @endforeach
                            @endif
                        </select>
                        <div class="input-group-append mr-2">
                            <button class="btn btn-primary btn-sm btn-rounded font-weight-bold px-3" type="submit">
                                <i class="fas fa-search mr-1"></i> Filter
                            </button>
                        </div>
                        <span class="badge badge-secondary px-3 py-2 font-weight-bold text-dark bg-light border" style="border-radius: 8px; font-size: 12px;" title="Tahun Akademik & Semester Aktif">
                            <i class="fas fa-calendar-check mr-1 text-info"></i> TA Aktif: {{ $aktifTahunAjaranGlobal ?? '2025/2026' }} ({{ $aktifSemesterGlobal ?? 'Ganjil' }})
                        </span>
                    </div>
                </form>
            </div>

            @if($data->isEmpty())
                <div class="text-center py-5 text-muted">
                    <i class="fas fa-folder-open fa-3x mb-3 text-secondary"></i>
                    <p class="font-weight-bold mb-0">Belum ada data CPL yang tersedia.</p>
                </div>
            @else
                @php
                    $groupedByPl = $data->groupBy(function($item) {
                        return $item->id_pl ?? 'unassigned';
                    });
                @endphp

                @foreach($groupedByPl as $plId => $cplList)
                    @php
                        $firstItem = $cplList->first();
                        $plObj = $firstItem->pls ?? null;
                    @endphp
                    <div class="card mb-4 border shadow-sm" style="border-radius: 12px; overflow: hidden;">
                        {{-- Header Pengelompokan PL --}}
                        <div class="card-header bg-white border-bottom d-flex align-items-center justify-content-between py-3 px-3">
                            <div class="d-flex align-items-center">
                                <span class="badge badge-primary text-dark font-weight-bold mr-2 px-3 py-2" style="font-size: 13px; border-radius: 6px;">
                                    <i class="fas fa-graduation-cap mr-1"></i> {{ $plObj->kode_pl ?? 'Profil Lulusan' }}
                                </span>
                                <h5 class="mb-0 text-dark font-weight-bold" style="font-size: 15px;">
                                    {{ $plObj->deskripsi_pl ?? 'CPL Belum Dipetakan ke PL' }}
                                </h5>
                            </div>
                            <span class="badge badge-light border text-dark font-weight-bold px-3 py-2" style="font-size: 12px; border-radius: 12px;">
                                {{ $cplList->count() }} CPL
                            </span>
                        </div>

                        {{-- Tabel CPL Di Bawah PL Terkait --}}
                        <div class="card-body p-0">
                            <div class="table-responsive">
                                <table class="table table-hover table-striped mb-0 align-middle">
                                    <thead class="bg-light font-weight-bold text-dark" style="color: #000; border-bottom: 2px solid #ced4da;">
                                        <tr>
                                            <th style="width: 70px; color: #000;" class="text-center font-weight-bold">No</th>
                                            <th style="width: 140px; color: #000;" class="text-center font-weight-bold">Kode CPL</th>
                                            <th style="width: 150px; color: #000;" class="font-weight-bold">Kurikulum</th>
                                            <th style="color: #000;" class="font-weight-bold">Deskripsi CPL</th>
                                            @if(session('siakad_user_role') != 5)
                                            <th style="width: 160px; color: #000;" class="text-center font-weight-bold">Aksi</th>
                                            @endif
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach($cplList as $item)
                                        <tr>
                                            <td class="text-center align-middle font-weight-bold text-dark" style="color: #000 !important;">{{ $loop->iteration }}</td>
                                            <td class="text-center align-middle">
                                                <strong class="text-dark" style="font-size: 13px; color: #000 !important;">
                                                    {{ $item->kode_cpl }}
                                                </strong>
                                            </td>
                                            <td class="align-middle"><span class="font-weight-bold text-dark" style="font-size: 13px; color: #000 !important;">{{ $item->nama_kurikulum }}</span></td>
                                            <td class="align-middle font-weight-medium text-dark">{{ $item->deskripsi_cpl }}</td>
                                            @if(session('siakad_user_role') != 5)
                                            <td class="text-center align-middle">
                                                <a href="{{ route('cpl.edit', $item->id) }}"
                                                   class="btn btn-warning btn-sm font-weight-bold text-dark px-2 py-1 mr-1" style="border-radius: 6px; font-size: 11px;">
                                                   <i class="fas fa-edit"></i> Edit
                                                </a>
                                                <form action="{{ route('cpl.destroy', $item->id) }}" method="POST" style="display:inline;">
                                                    @csrf @method('DELETE')
                                                    <button type="submit" class="btn btn-danger btn-sm font-weight-bold px-2 py-1" style="border-radius: 6px; font-size: 11px;"
                                                            onclick="return confirm('Hapus data CPL ini?')">
                                                        <i class="fas fa-trash"></i> Hapus
                                                    </button>
                                                </form>
                                            </td>
                                            @endif
                                        </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                @endforeach

                {{-- Pagination Links --}}
                @if(method_exists($data, 'links'))
                    <div class="d-flex justify-content-end mt-3">
                        {{ $data->appends(request()->query())->links() }}
                    </div>
                @endif
            @endif
        </div>
    </div>
</div>
@endsection