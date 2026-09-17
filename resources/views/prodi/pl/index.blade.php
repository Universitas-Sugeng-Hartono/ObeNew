@extends('layout.home')
@section('inti')
<div class="page-breadcrumb">
    <div class="row">
        <div class="col-12">
            <div class="d-flex align-items-center">
                <h4 class="page-title">Daftar PL</h4>
            </div>
        </div>
    </div>
</div>

<div class="container-fluid">
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-body">
                    <h4 class="card-title">Data PL</h4>
                    <div class="d-flex flex-wrap align-items-center justify-content-between mb-3" style="gap: 10px;">
                        <div>
                            @if(session('siakad_user_role') != 5)
                            <a href="{{ route('pl.create') }}" class="btn btn-rounded btn-primary btn-sm">Tambah PL</a>
                            @endif
                        </div>
                        <form action="{{ route('pl.index') }}" method="GET" class="d-flex flex-wrap align-items-center" style="gap: 8px;">
                            @if(isset($programs) && count($programs) > 1)
                            <select name="program_id" class="form-control form-control-sm bg-light text-dark font-weight-bold border-0" style="border-radius: 8px; min-width: 200px;" onchange="this.form.submit()">
                                <option value="">-- Semua Prodi Fakultas --</option>
                                @foreach($programs as $p)
                                    <option value="{{ $p->ID_PRODI }}" {{ ($selectedProdi ?? '') == $p->ID_PRODI ? 'selected' : '' }}>
                                        {{ $p->NAMA_PRODI }}
                                    </option>
                                @endforeach
                            </select>
                            @elseif(isset($programs) && count($programs) == 1)
                                <input type="hidden" name="program_id" value="{{ $programs->first()->ID_PRODI }}">
                            @endif
                            <select name="id_kurikulum" class="form-control form-control-sm bg-light text-dark font-weight-bold border-0" style="border-radius: 8px; min-width: 180px;" onchange="this.form.submit()">
                                <option value="">-- Semua Kurikulum --</option>
                                @if(isset($kurikulums))
                                    @foreach($kurikulums as $kur)
                                        <option value="{{ $kur->id }}" {{ (isset($selectedKurikulum) && ($selectedKurikulum == $kur->id || $selectedKurikulum == $kur->ID_KURIKULUM)) ? 'selected' : '' }}>
                                            {{ $kur->NAMA_KURIKULUM }}
                                        </option>
                                    @endforeach
                                @endif
                            </select>
                            <input type="text" name="search" class="form-control form-control-sm btn-rounded"
                                placeholder="Cari jenis PL..." value="{{ request('search') }}">
                            <button type="submit" class="btn btn-rounded btn-sm btn-outline-secondary">Cari</button>
                            <span class="badge badge-secondary px-3 py-2 font-weight-bold text-dark bg-light border" style="border-radius: 8px; font-size: 12px;" title="Tahun Akademik & Semester Aktif">
                                <i class="fas fa-calendar-check mr-1 text-info"></i> TA Aktif: {{ $aktifTahunAjaranGlobal ?? '2025/2026' }} ({{ $aktifSemesterGlobal ?? 'Ganjil' }})
                            </span>
                        </form>
                    </div>
                    <div class="table-responsive">
                        <table class="table table-bordered text-dark" style="color: #000;">
                            <thead class="bg-light text-dark font-weight-bold" style="color: #000; border-bottom: 2px solid #ced4da;">
                                <tr>
                                    <th style="color: #000;" class="font-weight-bold">ID</th>
                                    <th style="color: #000;" class="font-weight-bold">Kode PL</th>
                                    <th style="color: #000;" class="font-weight-bold">Jenis PL</th>
                                    <th style="color: #000;" class="font-weight-bold">Prodi</th>
                                    <th style="color: #000;" class="font-weight-bold">Deskripsi PL</th>
                                    <th style="color: #000;" class="font-weight-bold">Capaian PL</th>
                                    <th style="color: #000;" class="font-weight-bold">ID Kurikulum</th>
                                    @if(session('siakad_user_role') != 5)
                                    <th style="color: #000;" class="font-weight-bold">Aksi</th>
                                    @endif
                                </tr>
                            </thead>
                            <tbody id="result">
                                @foreach ($data as $item)
                                <tr>
                                    <td>{{ $item->id }}</td>
                                    <td>{{ $item->kode_pl }}</td>
                                    <td>{{ $item->jenis_pl }}</td>
                                    <td>{{ $item->programs?->NAMA_PRODI ?? 'Prodi tidak ditemukan' }}</td>
                                    <td>{{ $item->deskripsi_pl }}</td>
                                    <td>{{ $item->capaian_pl }}</td>
                                    <td>{{ $item->kurikulums?->NAMA_KURIKULUM ?? 'Kurikulum tidak ditemukan' }}</td>
                                    @if(session('siakad_user_role') != 5)
                                    <td>
                                        <a href="{{ route('pl.edit', $item->id) }}"
                                            class="btn btn-warning btn-sm btn-rounded">Edit</a>
                                        <form action="{{ route('pl.destroy', $item->id) }}" method="POST"
                                            style="display:inline;">
                                            @csrf @method('DELETE')
                                            <button type="submit" class="btn btn-danger btn-sm btn-rounded"
                                                onclick="return confirm('Hapus data ini?')">Hapus</button>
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
        </div>
    </div>
</div>
@endsection