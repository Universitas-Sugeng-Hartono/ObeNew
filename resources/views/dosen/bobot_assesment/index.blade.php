@extends('layout.home')
@section('inti')
<div class="page-breadcrumb">
    <div class="row">
        <div class="col-12">
            <div class="d-flex align-items-center">
                <h4 class="page-title">Daftar Bobot Assesment (Relasi Ujian ke Sub CPMK)</h4>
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
                    <h4 class="card-title">Data Bobot Assesment</h4>
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <div>
                            <a href="{{ route('bobot_assesment.create', ['id_matkul' => request('id_matkul')]) }}" class="btn btn-rounded btn-primary btn-sm">Tambah Bobot Assesment</a>
                            @if(request('id_matkul'))
                                <a href="/matkul?mode=obe" class="btn btn-rounded btn-outline-secondary btn-sm ml-2">🔙 Kembali ke Daftar Matkul OBE</a>
                            @endif
                        </div>
                        <form method="GET" action="{{ route('bobot_assesment.index') }}">
                            @if(request('id_matkul'))
                                <input type="hidden" name="id_matkul" value="{{ request('id_matkul') }}">
                            @endif
                            <div class="row">
                                <div class="col-md-8">
                                    <select name="program_id" class="form-control btn-sm">
                                        <option value="">- Semua Prodi -</option>
                                        @foreach ($programs as $prog)
                                            <option value="{{ $prog->ID_PRODI }}" {{ request('program_id') == $prog->ID_PRODI ? 'selected' : '' }}>
                                                {{ $prog->NAMA_PRODI }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-md-4">
                                    <button class="btn btn-rounded btn-primary btn-sm" type="submit">Cari</button>
                                </div>
                            </div>
                        </form>
                    </div>
                    <div class="table-responsive">
                        <table class="table table-bordered">
                            <thead>
                                <tr>
                                    <th>Program Studi</th>
                                    <th>Mata Kuliah</th>
                                    <th>Sub CPMK Target</th>
                                    <th>Digunakan Untuk Ujian</th>
                                    <th>Bobot ke Sub CPMK (%)</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($data as $item)
                                <tr>
                                    <td>{{ $item->subcpmks->prodis->NAMA_PRODI ?? '-' }}</td>
                                    <td>{{ $item->assesments->matkuls->kode_mk ?? '-' }} - {{ $item->assesments->matkuls->nama_mk ?? '-' }}</td>
                                    <td>{{ $item->subcpmks->kode_sub_cpmk ?? '-' }} ({{ $item->subcpmks->cpmks->kode_cpmk ?? '-' }})</td>
                                    <td>{{ $item->assesments->nama_assesment ?? '-' }}</td>
                                    <td>{{ $item->bobot }}</td>
                                    <td>
                                        <a href="{{ route('bobot_assesment.edit', $item->id) }}" class="btn btn-rounded btn-warning btn-sm">Edit</a>
                                        <form action="{{ route('bobot_assesment.destroy', $item->id) }}" method="POST" style="display:inline;">
                                            @csrf @method('DELETE')
                                            <button type="submit" class="btn btn-rounded btn-danger btn-sm" onclick="return confirm('Hapus data ini?')">Hapus</button>
                                        </form>
                                    </td>
                                </tr>
                                @empty
                                <tr>
                                    <td colspan="6" class="text-center">Tidak ada data.</td>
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
