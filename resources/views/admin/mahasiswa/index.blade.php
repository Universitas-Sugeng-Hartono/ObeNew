@extends('layout.home')
@section('inti')
<div class="page-breadcrumb">
    <div class="row">
        <div class="col-12">
            <div class="d-flex align-items-center">
                <h4 class="page-title">Daftar Mahasiswa</h4>
            </div>
        </div>
    </div>
</div>

<div class="container-fluid">
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-body">
                    <h4 class="card-title">Data Mahasiswa</h4>
                    <div class="d-flex justify-content-between mb-3">
                        <a href="{{ route('mahasiswa.create') }}" class="btn btn-rounded btn-primary">Tambah
                            Mahasiswa</a>
                        <a href="/mahasiswa/sync" class="btn btn-rounded btn-primary"
                            onclick="return confirm('Sinkronkan data mahasiswa dari SIAKAD ke database lokal?')">
                            🔄 Sinkronkan Data Mahasiswa
                        </a>
                    </div>
                    <div class="table-responsive">
                        <table class="table table-bordered">
                            <tr>
                                <th>ID</th>
                                <th>NIM</th>
                                <th>Nama Mahasiswa</th>
                                <th>Prodi Mahasiswa</th>
                                <th>Angkatan</th>
                                <th>Aksi</th>
                            </tr>
                            @foreach ($data as $item)
                            <tr>
                                <td>{{ $item->id }}</td>
                                <td>{{ $item->nim }}</td>
                                <td>{{ $item->nama }}</td>
                                <td>{{ $item->prodis->NAMA_PRODI ?? 'Prodi tidak ditemukan' }}</td>
                                <td>{{ $item->angkatan }}</td>
                                <td>
                                    <a href="{{ route('mahasiswa.edit', $item->id) }}"
                                        class="btn btn-rounded btn-warning btn-sm">Edit</a>
                                    <form action="{{ route('mahasiswa.destroy', $item->id) }}" method="POST"
                                        style="display:inline;">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="btn btn-rounded btn-danger btn-sm"
                                            onclick="return confirm('Hapus data ini?')">Hapus</button>
                                    </form>
                                </td>
                            </tr>
                            @endforeach
                        </table>
                        {{ $data->links() }}
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection