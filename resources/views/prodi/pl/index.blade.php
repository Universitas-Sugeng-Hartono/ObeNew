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
                    <div class="d-flex justify-content-between mb-3">
                        @if(session('siakad_user_role') != 5)
                        <a href="{{ route('pl.create') }}" class="btn btn-rounded btn-primary btn-sm">Tambah PL</a>
                        @else
                        <div></div>
                        @endif
                        <form action="{{ route('pl.index') }}" method="GET" class="d-flex">
                            <input type="text" name="search" class="form-control form-control-sm me-2 btn-rounded"
                                placeholder="Cari jenis PL..." value="{{ request('search') }}">
                            <button type="submit" class="btn btn-rounded btn-sm btn-outline-secondary">Cari</button>
                        </form>
                    </div>
                    <div class="table-responsive">
                        <table class="table table-bordered">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Kode PL</th>
                                    <th>Jenis PL</th>
                                    <th>Prodi</th>
                                    <th>Deskripsi PL</th>
                                    <th>Capaian PL</th>
                                    <th>ID Kurikulum</th>
                                    @if(session('siakad_user_role') != 5)
                                    <th>Aksi</th>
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