@extends('layout.home')
@section('inti')
<div class="page-breadcrumb">
    <div class="row">
        <div class="col-12">
            <div class="d-flex align-items-center">
                <h4 class="page-title">Daftar Dosen-Matkul</h4>
            </div>
        </div>
    </div>
</div>

<div class="container-fluid">
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-body">
                    <h4 class="card-title">Data Dosen-Matkul</h4>
                    <div class="d-flex justify-content-between mb-3">
                        <a href="{{ route('dosenmatkul.create') }}"
                            class="btn btn-rounded btn-primary btn-sm">Tambah</a>
                    </div>
                    <div class="table-responsive">
                        <table class="table table-bordered">
                            <tr>
                                <th>ID</th>
                                <th>Nama Dosen</th>
                                <th>Nama Matkul</th>
                                <th>Angkatan</th>
                                <th>Aksi</th>
                            </tr>
                            @foreach ($data as $item)
                            <tr>
                                <td>{{ $item->id }}</td>
                                <td>{{ $item->dosens->nama ?? 'Dosen tidak ditemukan' }}</td>
                                <td>{{ $item->matkuls->kode_mk ?? 'Matkul tidak ditemukan' }}</td>
                                <td>{{ $item->akademik }}</td>
                                <td>
                                    <a href="{{ route('dosenmatkul.edit', $item->id) }}"
                                        class="btn btn-rounded btn-warning btn-sm">Edit</a>
                                    <form action="{{ route('dosenmatkul.destroy', $item->id) }}" method="POST"
                                        style="display:inline;">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="btn btn-rounded btn-danger btn-sm"
                                            onclick="return confirm('Yakin ingin hapus?')">Hapus</button>
                                    </form>
                                </td>
                            </tr>
                            @endforeach
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection