@extends('layout.home')
@section('inti')
<div class="page-breadcrumb">
    <div class="row">
        <div class="col-12">
            <div class="d-flex align-items-center">
                <h4 class="page-title">Daftar Prodi</h4>
            </div>
        </div>
    </div>
</div>

<div class="container-fluid">
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-body">
                    <h4 class="card-title">Data Prodi</h4>
                    <div class="d-flex justify-content-between mb-3">
                        <a href="{{ route('prodi.create') }}" class="btn btn-rounded btn-primary">Tambah</a>
                    </div>
                    <div class="table-responsive">
                        <table class="table table-bordered">
                            <tr>
                                <th>ID</th>
                                <th>Nama Prodi</th>
                                <th>Fakultas</th>
                                <th>Aksi</th>
                            </tr>
                            @foreach ($data as $d)
                            <tr>
                                <td>{{ $d->ID_PRODI }}</td>
                                <td>{{ $d->NAMA_PRODI }}</td>
                                <td>{{ $d->FAKULTAS }}</td>
                                <td>
                                    <a href="{{ route('prodi.edit', $d->id) }}"
                                        class="btn btn-rounded btn-warning btn-sm">Edit</a>
                                    <form action="{{ route('prodi.destroy', $d->id) }}" method="POST"
                                        style="display:inline">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="btn btn-rounded btn-danger btn-sm">Hapus</button>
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