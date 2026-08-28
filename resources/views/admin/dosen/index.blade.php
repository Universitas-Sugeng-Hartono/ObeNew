@extends('layout.home')
@section('inti')
<div class="page-breadcrumb">
    <div class="row">
        <div class="col-12">
            <div class="d-flex align-items-center">
                <h4 class="page-title">Daftar Dosen</h4>
            </div>
        </div>
    </div>
</div>

<div class="container-fluid">
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-body">
                    <h4 class="card-title">Data Dosen</h4>
                    <div class="d-flex justify-content-between mb-3">
                        <a href="{{ route('dosen.create') }}" class="btn btn-rounded btn-primary">Tambah</a>
                    </div>
                    <div class="table-responsive">
                        <table class="table table-bordered">
                            <tr>
                                <th>ID</th>
                                <th>NIP</th>
                                <th>Nama</th>
                                <th>Aksi</th>
                            </tr>
                            @foreach ($data as $d)
                            <tr>
                                <td>{{ $d->id }}</td>
                                <td>{{ $d->nip }}</td>
                                <td>{{ $d->nama }}</td>
                                <td>
                                    <a href="{{ route('dosen.edit', $d->id) }}"
                                        class="btn btn-rounded btn-warning btn-sm">Edit</a>
                                    <form action="{{ route('dosen.destroy', $d->id) }}" method="POST"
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