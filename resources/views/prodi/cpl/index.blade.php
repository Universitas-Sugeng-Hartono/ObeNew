@extends('layout.home')
@section('inti')
<div class="page-breadcrumb">
    <div class="row">
        <div class="col-12">
            <div class="d-flex align-items-center justify-content-between">
                <div>
                    <h4 class="page-title text-dark font-weight-bold mb-1">Daftar Capaian Pembelajaran Lulusan (CPL)</h4>
                    <p class="text-muted small mb-0">Master data CPL program studi. Pemetaan bobot ke Profil Lulusan dilakukan di Matriks CPL - PL.</p>
                </div>
                <div class="d-flex" style="gap: 8px;">
                    <a href="{{ route('cplpl.index', ['program_id' => $selectedProdi, 'id_kurikulum' => $selectedKurikulum]) }}" class="btn btn-outline-primary btn-rounded px-3 py-2 font-weight-bold shadow-sm" style="font-size: 13px;">
                        <i class="fas fa-th mr-1"></i> Matriks Pemetaan CPL - PL
                    </a>
                    @if(session('siakad_user_role') != 5)
                    <a href="{{ route('cpl.create', ['program_id' => $selectedProdi, 'id_kurikulum' => $selectedKurikulum]) }}" class="btn btn-primary btn-rounded px-3 py-2 font-weight-bold shadow-sm" style="font-size: 13px;">
                        <i class="fas fa-plus mr-1"></i> Tambah CPL
                    </a>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>

<div class="container-fluid">
    {{-- Alerts --}}
    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show border-0 shadow-sm mb-3" role="alert" style="border-radius: 8px;">
            <i class="fas fa-check-circle mr-2"></i> {{ session('success') }}
            <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                <span aria-hidden="true">&times;</span>
            </button>
        </div>
    @endif

    <div class="card shadow-sm border-0" style="border-radius: 12px;">
        <div class="card-body">
            {{-- Toolbar & Filter --}}
            <div class="d-flex flex-wrap align-items-center justify-content-between mb-4 pb-2 border-bottom" style="gap: 10px;">
                <div class="d-flex align-items-center" style="gap: 8px;">
                    <span class="badge badge-pill px-3 py-2" style="background:#e8f4fd; color:#0d6efd; font-size:13px; border:1px solid #b6d4fe;">
                        <i class="fas fa-list mr-1"></i> Total CPL: {{ $data->total() ?? $data->count() }} Data
                    </span>
                </div>
                <form method="GET" action="{{ route('cpl.index') }}" class="form-inline">
                    <div class="input-group">
                        <select name="program_id" class="form-control form-control-sm bg-light text-dark font-weight-bold border-0 mr-2" style="border-radius: 8px; min-width: 220px;" onchange="this.form.submit()" {{ isset($programs) && count($programs) == 1 ? 'disabled' : '' }}>
                            @if(!isset($programs) || count($programs) > 1)
                                <option value="">- Pilih Prodi -</option>
                            @endif
                            @if(isset($programs))
                                @foreach($programs as $prog)
                                    <option value="{{ $prog->ID_PRODI }}" {{ (request('program_id') == $prog->ID_PRODI || (count($programs) == 1 && $programs->first()->ID_PRODI == $prog->ID_PRODI) || ($selectedProdi == $prog->ID_PRODI)) ? 'selected' : '' }}>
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
                    <small class="text-muted">Gunakan tombol "Tambah CPL" di atas untuk menambahkan capaian pembelajaran lulusan.</small>
                </div>
            @else
                <div class="table-responsive" style="border: 1px solid #ced4da; border-radius: 8px;">
                    <table class="table table-hover table-striped mb-0 align-middle">
                        <thead class="bg-light font-weight-bold text-dark" style="color: #000; border-bottom: 2px solid #ced4da;">
                            <tr>
                                <th style="width: 60px; color: #000;" class="text-center font-weight-bold">No</th>
                                <th style="width: 120px; color: #000;" class="text-center font-weight-bold">Kode CPL</th>
                                <th style="width: 180px; color: #000;" class="font-weight-bold">Kurikulum</th>
                                <th style="color: #000;" class="font-weight-bold">Deskripsi / Rumusan Capaian Pembelajaran</th>
                                <th style="width: 220px; color: #000;" class="font-weight-bold">Pemetaan di Matriks PL</th>
                                @if(session('siakad_user_role') != 5)
                                <th style="width: 150px; color: #000;" class="text-center font-weight-bold">Aksi</th>
                                @endif
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($data as $index => $item)
                            <tr>
                                <td class="text-center align-middle font-weight-bold text-dark">{{ $data->firstItem() ? $data->firstItem() + $index : $loop->iteration }}</td>
                                <td class="text-center align-middle">
                                    <strong class="font-weight-bold text-dark" style="font-size: 14px; color: #000000 !important;">
                                        {{ $item->kode_cpl }}
                                    </strong>
                                </td>
                                <td class="align-middle">
                                    <span class="font-weight-bold text-secondary" style="font-size: 12.5px;">
                                        {{ $item->nama_kurikulum }}
                                    </span>
                                </td>
                                <td class="align-middle font-weight-medium text-dark" style="font-size: 13px; line-height: 1.5;">
                                    {{ $item->deskripsi_cpl }}
                                </td>
                                <td class="align-middle">
                                    @php
                                        $plMappings = $item->cplPls ?? collect();
                                    @endphp
                                    @if($plMappings->isNotEmpty())
                                        <div class="d-flex flex-wrap" style="gap: 4px;">
                                            @foreach($plMappings as $m)
                                                @php
                                                    $bobotPct = round((float)$m->bobot * 100, 1);
                                                    $plKode   = $m->pls->kode_pl ?? ('PL-' . $m->id_pl);
                                                @endphp
                                                <span class="badge badge-light border text-dark font-weight-bold px-2 py-1" style="font-size: 11px;" title="{{ $m->pls->deskripsi_pl ?? '' }}">
                                                    {{ $plKode }}: <strong class="text-primary">{{ $bobotPct }}%</strong>
                                                </span>
                                            @endforeach
                                        </div>
                                    @else
                                        <span class="badge badge-light border text-muted" style="font-size: 11px;">
                                            <i class="fas fa-exclamation-circle text-warning mr-1"></i> Belum dipetakan
                                        </span>
                                    @endif
                                </td>
                                @if(session('siakad_user_role') != 5)
                                <td class="text-center align-middle">
                                    <a href="{{ route('cpl.edit', $item->id) }}"
                                       class="btn btn-warning btn-sm font-weight-bold text-dark px-2 py-1 mr-1" style="border-radius: 6px; font-size: 11.5px;">
                                       <i class="fas fa-edit"></i> Edit
                                    </a>
                                    <form action="{{ route('cpl.destroy', $item->id) }}" method="POST" style="display:inline;">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="btn btn-danger btn-sm font-weight-bold px-2 py-1" style="border-radius: 6px; font-size: 11.5px;"
                                                onclick="return confirm('Hapus data CPL {{ $item->kode_cpl }}?')">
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

                {{-- Pagination Links --}}
                @if(method_exists($data, 'links'))
                    <div class="d-flex justify-content-between align-items-center mt-3">
                        <small class="text-muted">
                            Menampilkan {{ $data->firstItem() ?? 0 }} s/d {{ $data->lastItem() ?? 0 }} dari {{ $data->total() ?? 0 }} CPL
                        </small>
                        <div>
                            {{ $data->appends(request()->query())->links() }}
                        </div>
                    </div>
                @endif
            @endif
        </div>
    </div>
</div>
@endsection