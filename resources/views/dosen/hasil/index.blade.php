@extends('layout.home')
@section('inti')
<div class="page-breadcrumb">
    <div class="row">
        <div class="col-12">
            <div class="d-flex align-items-center">
                <h4 class="page-title">Daftar Hasil Nilai Mahasiswa</h4>
            </div>
        </div>
    </div>
</div>

<div class="container-fluid">
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-body">
                    <h4 class="card-title">Data Hasil Nilai Mahasiswa</h4>
                    <div class="d-flex justify-content-between mb-3">
                        <a href="{{ route('hasil.create') }}" class="btn btn-rounded btn-primary">Tambah</a>
                    </div>
                    <div class="table-responsive">
                        <table class="table table-bordered">
                            <tr>
                                <th>ID</th>
                                <th>NIM</th>
                                <th>ID CPL</th>
                                <th>Nilai CPL</th>
                                <th>Tahun Ajaran</th>
                                <th>Aksi</th>
                            </tr>
                            @foreach ($data as $item)
                            <tr>
                                <td>{{ $item->id }}</td>
                                <td>{{$item->nim}}-{{ $item->mahasiswa->nama ?? 'NIM tidak ditemukan' }}</td>
                                <td>{{ $item->cpls->deskripsi_cpl ?? 'MK tidak ditemukan' }}</td>
                                <td>{{ $item->nilai_cpl }}</td>
                                <td>{{ $item->tahun_akademik }}</td>
                                <td>
                                    <a href="{{ route('hasil.show', $item->nim) }}"
                                        class="btn btn-rounded btn-info btn-sm text-white"><i class="fas fa-chart-pie"></i> Portofolio</a>
                                    <a href="{{ route('hasil.edit', $item->id) }}"
                                        class="btn btn-rounded btn-warning btn-sm">Edit</a>
                                    <form action="{{ route('hasil.destroy', $item->id) }}" method="POST"
                                        style="display:inline;">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="btn btn-rounded btn-danger btn-sm"
                                            onclick="return confirm('Hapus data ini?')">Hapus</button>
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