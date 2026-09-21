@extends('layout.home')

@push('styles')
<style>
    .table-pl thead th {
        background-color: #f8fafc !important;
        color: #1e293b !important;
        font-weight: 700;
        vertical-align: middle !important;
        border-bottom: 2px solid #cbd5e1 !important;
        border-top: none !important;
        font-size: 13px;
    }
    .toolbar-filter select.form-control,
    .toolbar-filter input.form-control {
        border: 1px solid #ced4da;
        border-radius: 6px !important;
        font-size: 13px;
        height: 34px;
        color: #212529;
        background-color: #fff;
    }
    .toolbar-filter select.form-control:focus,
    .toolbar-filter input.form-control:focus {
        border-color: #3b82f6;
        box-shadow: 0 0 0 2px rgba(59,130,246,0.15);
        outline: none;
    }
</style>
@endpush

@section('inti')
<div class="page-breadcrumb">
    <div class="row">
        <div class="col-12">
            <div class="d-flex align-items-center justify-content-between flex-wrap" style="gap: 12px;">
                <div>
                    <h4 class="page-title text-dark font-weight-bold mb-1">
                        <i class="fas fa-graduation-cap text-primary mr-2"></i> Daftar Profil Lulusan (PL)
                    </h4>
                    <p class="text-muted small mb-0">
                        Master data Profil Lulusan program studi. Pemetaan bobot ke Capaian Pembelajaran Lulusan (CPL) dikonfigurasi di Matriks CPL - PL.
                    </p>
                </div>
                <div class="d-flex align-items-center" style="gap: 8px;">
                    <a href="{{ route('cplpl.index', ['program_id' => $selectedProdi, 'id_kurikulum' => $selectedKurikulum]) }}" class="btn btn-outline-primary btn-rounded px-3 py-2 font-weight-bold shadow-sm" style="font-size: 13px;">
                        <i class="fas fa-th mr-1"></i> Matriks CPL - PL
                    </a>
                    @if(session('siakad_user_role') != 5)
                    <a href="{{ route('pl.create', ['program_id' => $selectedProdi, 'id_kurikulum' => $selectedKurikulum]) }}" class="btn btn-primary btn-rounded px-3 py-2 font-weight-bold shadow-sm" style="font-size: 13px;">
                        <i class="fas fa-plus mr-1"></i> Tambah PL
                    </a>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>

<div class="px-3 px-md-4 mt-3">

    {{-- Alert Notifikasi --}}
    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show font-weight-bold border-0 shadow-sm mb-3" role="alert" style="border-radius: 8px; background-color: #ecfdf5; color: #065f46; border: 1px solid #a7f3d0;">
            <i class="fas fa-check-circle mr-2 text-success"></i> {{ session('success') }}
            <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                <span aria-hidden="true">&times;</span>
            </button>
        </div>
    @endif

    @if(session('error'))
        <div class="alert alert-danger alert-dismissible fade show font-weight-bold border-0 shadow-sm mb-3" role="alert" style="border-radius: 8px; background-color: #fef2f2; color: #991b1b; border: 1px solid #fecaca;">
            <i class="fas fa-times-circle mr-2 text-danger"></i> {{ session('error') }}
            <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                <span aria-hidden="true">&times;</span>
            </button>
        </div>
    @endif

    {{-- Main Card --}}
    <div class="card shadow-sm border-0" style="border-radius: 12px;">
        <div class="card-body">

            {{-- Toolbar Filter: Prodi + Kurikulum + Search dalam satu baris rapi --}}
            <div class="mb-4 pb-3 border-bottom">
                <form action="{{ route('pl.index') }}" method="GET" class="toolbar-filter d-flex align-items-center m-0" style="gap: 8px; flex-wrap: nowrap;">

                    {{-- Dropdown Program Studi (hanya jika ada >1 prodi) --}}
                    @if(isset($programs) && count($programs) > 1)
                        <select name="program_id" class="form-control form-control-sm" style="min-width: 180px; max-width: 220px;" onchange="this.form['id_kurikulum'].value=''; this.form.submit()">
                            <option value="">-- Semua Prodi --</option>
                            @foreach($programs as $p)
                                <option value="{{ $p->ID_PRODI }}" {{ ($selectedProdi ?? '') == $p->ID_PRODI ? 'selected' : '' }}>
                                    {{ $p->NAMA_PRODI }}
                                </option>
                            @endforeach
                        </select>
                    @elseif(isset($programs) && count($programs) == 1)
                        <input type="hidden" name="program_id" value="{{ $programs->first()->ID_PRODI }}">
                    @endif

                    {{-- Dropdown Kurikulum --}}
                    <select name="id_kurikulum" class="form-control form-control-sm" style="min-width: 160px; max-width: 200px;" onchange="this.form.submit()">
                        <option value="">-- Semua Kurikulum --</option>
                        @if(isset($kurikulums))
                            @foreach($kurikulums as $kur)
                                <option value="{{ $kur->id }}" {{ (isset($selectedKurikulum) && $selectedKurikulum == $kur->id) ? 'selected' : '' }}>
                                    {{ $kur->NAMA_KURIKULUM }}
                                </option>
                            @endforeach
                        @endif
                    </select>

                    {{-- Input Pencarian --}}
                    <input type="text" name="search" class="form-control form-control-sm" placeholder="Cari kode/deskripsi..." value="{{ request('search') }}" style="min-width: 180px; max-width: 240px;">

                    {{-- Tombol Search --}}
                    <button type="submit" class="btn btn-primary btn-sm px-3 font-weight-bold" style="height: 34px; border-radius: 6px; white-space: nowrap;">
                        <i class="fas fa-search"></i> Cari
                    </button>

                    {{-- Tombol Reset (jika ada search aktif) --}}
                    @if(request('search'))
                        <a href="{{ route('pl.index', ['program_id' => $selectedProdi, 'id_kurikulum' => $selectedKurikulum]) }}" class="btn btn-outline-secondary btn-sm px-3 font-weight-bold" style="height: 34px; border-radius: 6px; white-space: nowrap;">
                            <i class="fas fa-times"></i> Reset
                        </a>
                    @endif

                </form>
            </div>

            {{-- Table Data --}}
            @if($data->isEmpty())
                <div class="text-center py-5 text-muted">
                    <i class="fas fa-folder-open fa-3x mb-3 text-secondary" style="opacity: 0.5;"></i>
                    <p class="font-weight-bold mb-1">Belum ada data Profil Lulusan (PL) yang sesuai.</p>
                    <small class="text-muted d-block mb-3">
                        @if(request('search'))
                            Tidak ada hasil untuk pencarian "<strong>{{ request('search') }}</strong>". Silakan periksa kata kunci atau reset filter.
                        @else
                            Gunakan tombol "Tambah PL" di atas untuk menambahkan profil lulusan baru.
                        @endif
                    </small>
                    @if(request('search'))
                        <a href="{{ route('pl.index', ['program_id' => $selectedProdi, 'id_kurikulum' => $selectedKurikulum]) }}" class="btn btn-sm btn-outline-secondary btn-rounded px-3 font-weight-bold">
                            <i class="fas fa-undo mr-1"></i> Reset Pencarian
                        </a>
                    @endif
                </div>
            @else
                <div class="table-responsive" style="border: 1px solid #ced4da; border-radius: 8px;">
                    <table class="table table-hover table-striped mb-0 align-middle" style="font-size: 13px;">
                        <thead class="table-pl">
                            <tr class="font-weight-bold">
                                <th style="width: 45px;" class="text-center font-weight-bold">No.</th>
                                <th style="width: 100px;" class="text-center font-weight-bold">Kode PL</th>
                                <th style="width: 120px;" class="text-center font-weight-bold">Jenis PL</th>
                                <th style="width: 160px;" class="font-weight-bold">Program Studi & Kurikulum</th>
                                <th class="font-weight-bold" style="min-width: 220px;">Deskripsi / Rumusan Profil Lulusan</th>
                                <th style="min-width: 180px;" class="font-weight-bold">Capaian / Target Kemampuan</th>
                                <th style="min-width: 160px;" class="font-weight-bold">Pemetaan di Matriks CPL</th>
                                @if(session('siakad_user_role') != 5)
                                <th style="width: 120px;" class="text-center font-weight-bold">Aksi</th>
                                @endif
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($data as $item)
                            @php
                                $cplMappings = $item->cpl_pls ?? collect();
                                $totalBobot  = round((float)$cplMappings->sum('bobot') * 100, 1);
                                $jenisLower  = strtolower($item->jenis_pl);
                            @endphp
                            <tr>
                                {{-- No --}}
                                <td class="text-center font-weight-bold text-dark align-middle">
                                    {{ $loop->iteration }}
                                </td>

                                {{-- Kode PL --}}
                                <td class="text-center align-middle">
                                    <strong class="font-weight-bold text-dark" style="font-size: 13.5px; color: #000000 !important;">
                                        {{ strtoupper($item->kode_pl) }}
                                    </strong>
                                </td>

                                {{-- Jenis PL --}}
                                <td class="text-center align-middle">
                                    @if(str_contains($jenisLower, 'universitas'))
                                        <span class="badge badge-light border text-dark font-weight-bold px-2 py-1" style="font-size: 11.5px;">
                                            <i class="fas fa-university text-primary mr-1"></i> Universitas
                                        </span>
                                    @elseif(str_contains($jenisLower, 'fakultas'))
                                        <span class="badge badge-light border text-dark font-weight-bold px-2 py-1" style="font-size: 11.5px;">
                                            <i class="fas fa-building text-info mr-1"></i> Fakultas
                                        </span>
                                    @else
                                        <span class="badge badge-light border text-dark font-weight-bold px-2 py-1" style="font-size: 11.5px;">
                                            <i class="fas fa-graduation-cap text-success mr-1"></i> Program Studi
                                        </span>
                                    @endif
                                </td>

                                {{-- Program Studi & Kurikulum --}}
                                <td class="align-middle">
                                    <div class="font-weight-bold text-dark" style="font-size: 13px;">
                                        {{ $item->programs?->NAMA_PRODI ?? 'Prodi tidak ditemukan' }}
                                    </div>
                                    <span class="badge badge-light border text-secondary font-weight-bold mt-1" style="font-size: 11px;">
                                        <i class="fas fa-book mr-1 text-primary"></i> {{ $item->kurikulums?->NAMA_KURIKULUM ?? '-' }}
                                    </span>
                                </td>

                                {{-- Deskripsi Profil Lulusan --}}
                                <td class="align-middle font-weight-medium text-dark" style="font-size: 13px; line-height: 1.5; color: #000000 !important;">
                                    {{ $item->deskripsi_pl }}
                                </td>

                                {{-- Capaian / Target Kemampuan --}}
                                <td class="align-middle text-dark" style="font-size: 12.5px; line-height: 1.4;">
                                    {{ $item->capaian_pl ?: '-' }}
                                </td>

                                {{-- Pemetaan di Matriks CPL --}}
                                <td class="align-middle">
                                    @if($cplMappings->isNotEmpty())
                                        <div class="d-flex flex-wrap mb-1" style="gap: 4px;">
                                            @foreach($cplMappings as $m)
                                                @php
                                                    $bobotPct = round((float)$m->bobot * 100, 1);
                                                    $cplKode  = $m->cpls->kode_cpl ?? ('CPL-' . $m->id_cpl);
                                                @endphp
                                                <span class="badge badge-light border text-dark font-weight-bold px-2 py-1" style="font-size: 11px;" title="{{ $m->cpls->deskripsi_cpl ?? '' }}">
                                                    {{ strtoupper($cplKode) }}: <strong class="text-primary">{{ $bobotPct }}%</strong>
                                                </span>
                                            @endforeach
                                        </div>
                                        <div class="mt-1">
                                            @if($totalBobot == 100)
                                                <span class="badge badge-success px-2 py-1 font-weight-bold" style="font-size: 11px; background-color: #10b981;">
                                                    <i class="fas fa-check-circle mr-1"></i> Total: 100%
                                                </span>
                                            @else
                                                <span class="badge badge-warning text-dark px-2 py-1 font-weight-bold" style="font-size: 11px; background-color: #fef08a;">
                                                    <i class="fas fa-exclamation-triangle mr-1 text-warning"></i> Total: {{ $totalBobot }}%
                                                </span>
                                            @endif
                                        </div>
                                    @else
                                        <span class="badge badge-light border text-muted" style="font-size: 11px;">
                                            <i class="fas fa-exclamation-circle text-warning mr-1"></i> Belum dibobotkan
                                        </span>
                                    @endif
                                </td>

                                {{-- Aksi --}}
                                @if(session('siakad_user_role') != 5)
                                <td class="text-center align-middle">
                                    <a href="{{ route('pl.edit', $item->id) }}"
                                       class="btn btn-warning btn-sm font-weight-bold text-dark px-2 py-1 mr-1" style="border-radius: 6px; font-size: 11.5px;">
                                        <i class="fas fa-edit"></i> Edit
                                    </a>
                                    <form action="{{ route('pl.destroy', $item->id) }}" method="POST" style="display:inline;">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="btn btn-danger btn-sm font-weight-bold px-2 py-1" style="border-radius: 6px; font-size: 11.5px;"
                                                onclick="return confirm('Hapus data Profil Lulusan {{ strtoupper($item->kode_pl) }}?')">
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
            @endif
        </div>
    </div>
</div>
@endsection