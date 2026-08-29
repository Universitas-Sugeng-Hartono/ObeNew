@extends('layout.home')
@section('inti')
<div class="page-breadcrumb">
    <div class="row">
        <div class="col-12">
            <div class="d-flex align-items-center">
                <h4 class="page-title">Daftar Sub CPMK</h4>
            </div>
        </div>
    </div>
</div>

<div class="container-fluid">
    <div class="row">
        <div class="col-12">
            @if (session('success'))
                <div class="alert alert-success">{{ session('success') }}</div>
            @endif
            <div class="card">
                <div class="card-body">
                    <h4 class="card-title">Data Sub CPMK</h4>
                    <div class="d-flex justify-content-between mb-3">
                        <a href="{{ route('subcpmk.create') }}" class="btn btn-rounded btn-primary btn-sm">Tambah Sub CPMK</a>
                        <form method="GET" action="{{ route('subcpmk.index') }}">
                            <div class="row">
                                <div class="col-md-6">
                                    <select name="program_id" class="form-control btn-sm">
                                        <option value="">- Pilih Prodi -</option>
                                        @foreach ($programs as $prog)
                                            <option value="{{ $prog->ID_PRODI }}" {{ request('program_id') == $prog->ID_PRODI ? 'selected' : '' }}>
                                                {{ $prog->NAMA_PRODI }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-md-2">
                                    <button class="btn btn-rounded btn-primary btn-sm" type="submit">Search</button>
                                </div>
                            </div>
                        </form>
                    </div>
                    <div class="table-responsive">
                        <table class="table table-bordered">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Program Studi</th>
                                    <th>Matkul</th>
                                    <th>CPMK</th>
                                    <th>Kode Sub CPMK</th>
                                    <th>Deskripsi Sub CPMK</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($data as $item)
                                <tr>
                                    <td>{{ $item->id }}</td>
                                    <td>{{ $item->prodis->NAMA_PRODI ?? '-' }}</td>
                                    <td>{{ $item->cpmks->matkuls->kode_mk ?? '-' }} - {{ $item->cpmks->matkuls->nama_mk ?? '-' }}</td>
                                    <td>{{ $item->cpmks->kode_cpmk ?? '-' }}</td>
                                    <td>{{ $item->kode_sub_cpmk }}</td>
                                    <td>{{ $item->deskripsi }}</td>
                                    <td>
                                        <a href="{{ route('subcpmk.edit', $item->id) }}" class="btn btn-rounded btn-warning btn-sm">Edit</a>
                                        <form action="{{ route('subcpmk.destroy', $item->id) }}" method="POST" style="display:inline;">
                                            @csrf @method('DELETE')
                                            <button type="submit" class="btn btn-rounded btn-danger btn-sm" onclick="return confirm('Hapus data ini?')">Hapus</button>
                                        </form>
                                    </td>
                                </tr>
                                @empty
                                <tr>
                                    <td colspan="7" class="text-center">Tidak ada data.</td>
                                </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                    {{ $data->links() }}
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
