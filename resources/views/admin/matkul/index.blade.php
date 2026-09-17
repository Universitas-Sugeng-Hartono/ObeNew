@extends('layout.home')
@section('inti')
<div class="page-breadcrumb">
    <div class="row">
        <div class="col-12">
            <div class="d-flex align-items-center">
                <h4 class="page-title">Daftar Mata Kuliah</h4>
            </div>
        </div>
    </div>
</div>

<div class="container-fluid">
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-body">
                    <h4 class="card-title">Data Mata Kuliah</h4>
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <div>
                            <a href="{{ route('matkul.create') }}" class="btn btn-rounded btn-primary btn-sm">Tambah</a>
                            <a href="/matkul/sync" class="btn btn-rounded btn-primary btn-sm"
                                onclick="return confirm('Sinkronkan data Mata Kuliah dari SIAKAD ke database lokal?')">
                                🔄 Sinkronkan Data Mata Kuliah
                            </a>
                        </div>
                        <form method="GET" action="{{ route('matkul.index') }}" class="d-flex align-items-center" style="gap: 8px;">
                            <select name="id_prodi" class="form-control form-control-sm" style="min-width: 180px;" onchange="this.form.submit()">
                                <option value="">-- Semua Prodi --</option>
                                @foreach($prodi as $p)
                                    <option value="{{ $p->ID_PRODI }}" {{ request('id_prodi') == $p->ID_PRODI ? 'selected' : '' }}>{{ $p->NAMA_PRODI }}</option>
                                @endforeach
                            </select>
                            <select name="semester" class="form-control form-control-sm" style="width: 140px;" onchange="this.form.submit()">
                                <option value="">-- Sem. (Semua) --</option>
                                @for($s = 1; $s <= 10; $s++)
                                    <option value="{{ $s }}" {{ request('semester') == (string)$s ? 'selected' : '' }}>Semester {{ $s }}</option>
                                @endfor
                            </select>
                            <input type="text" name="search" class="form-control form-control-sm" placeholder="Cari Kode / Nama MK..." value="{{ request('search') }}">
                            <button type="submit" class="btn btn-rounded btn-primary btn-sm">Cari</button>
                        </form>
                    </div>
                    <div class="table-responsive">
                        <table class="table table-bordered">
                            <thead>
                                <tr class="bg-light">
                                    <th width="5%">No.</th>
                                    <th width="14%">Kode Mata Kuliah</th>
                                    <th>Nama Mata Kuliah</th>
                                    <th width="6%">SKS</th>
                                    <th width="8%" class="text-center">Semester</th>
                                    <th width="18%">Prodi</th>
                                    <th width="18%">Kurikulum</th>
                                    <th width="12%">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($data as $item)
                                <tr>
                                    <td>{{ $loop->iteration + ($data->currentPage() - 1) * $data->perPage() }}</td>
                                    <td><strong>{{ $item->kode_mk }}</strong></td>
                                    <td>{{ $item->nama_mk }}</td>
                                    <td>{{ $item->sks }}</td>
                                    <td class="text-center align-middle">
                                        <span class="badge badge-dark px-2 py-1 font-weight-bold" style="background-color: #212529 !important; color: #ffffff !important; font-size: 13px !important; border-radius: 6px; min-width: 28px; display: inline-block;">
                                            {{ $item->semester ?? '-' }}
                                        </span>
                                    </td>
                                    <td>{{ $item->prodis->NAMA_PRODI ?? 'Prodi tidak ditemukan' }}</td>
                                    <td>{{ $item->kurikulums->NAMA_KURIKULUM ?? 'Kurikulum tidak ditemukan' }}</td>
                                    <td>
                                        <div class="d-flex" style="gap: 5px;">
                                            <a href="{{ route('matkul.edit', $item->id) }}" class="btn btn-rounded btn-warning btn-sm">Edit</a>
                                            <form action="{{ route('matkul.destroy', $item->id) }}" method="POST" style="display:inline;">
                                                @csrf @method('DELETE')
                                                <button type="submit" class="btn btn-rounded btn-danger btn-sm" onclick="return confirm('Yakin ingin hapus?')">Hapus</button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                                @empty
                                <tr>
                                    <td colspan="8" class="text-center text-muted">Data mata kuliah tidak ditemukan.</td>
                                </tr>
                                @endforelse
                            </tbody>
                        </table>
                        {{ $data->links() }}
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection