@extends('layout.home')
@section('inti')
<div class="page-breadcrumb">
    <div class="row">
        <div class="col-12">
            <div class="d-flex align-items-center">
                <h4 class="page-title">Daftar CPMK</h4>
            </div>
        </div>
    </div>
</div>

<div class="container-fluid">
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-body">
                    <h4 class="card-title">Data CPMK CPL</h4>
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <div>
                            <a href="{{ route('cpmkcpl.create', ['id_matkul' => request('id_matkul')]) }}" class="btn btn-rounded btn-primary btn-sm">Tambah CPMK CPL</a>
                            @if(request('id_matkul'))
                                <a href="/matkul?mode=obe" class="btn btn-rounded btn-outline-secondary btn-sm ml-2">🔙 Kembali ke Daftar Matkul OBE</a>
                            @endif
                        </div>
                        <form method="GET" action="{{ route('cpmkcpl.index') }}">
                            @if(request('id_matkul'))
                                <input type="hidden" name="id_matkul" value="{{ request('id_matkul') }}">
                            @endif
                            <div class="row">
                                <div class="col-md-6">
                                    <select name="program_id" class="form-control btn-sm">
                                        <option value="">- Pilih Prodi -</option>
                                        <option value="24" {{ request('program_id') == '24' ? 'selected' : '' }}>
                                            BISNIS DIGITAL</option>
                                        <option value="25" {{ request('program_id') == '25' ? 'selected' : '' }}>
                                            GIZI</option>
                                        <option value="26" {{ request('program_id') == '26' ? 'selected' : '' }}>
                                            INFORMATIKA</option>
                                        <option value="31" {{ request('program_id') == '31' ? 'selected' : '' }}>
                                            MANAJEMEN BISNIS INTERNASIONAL</option>
                                        <option value="32" {{ request('program_id') == '32' ? 'selected' : '' }}>
                                            HUKUM BISNIS</option>
                                        <option value="33" {{ request('program_id') == '33' ? 'selected' : '' }}>
                                            TEKNOLOGI PANGAN</option>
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
                            <tr>
                                <th>ID</th>
                                <th>Kode CPMK</th>
                                <th>Kode CPL</th>
                                <th>Bobot</th>
                                <th>Aksi</th>
                            </tr>
                            @foreach ($data as $item)
                            <tr>
                                <td>{{ $item->id }}</td>
                                <td>{{ $item->cpmks->kode_cpmk ?? '-' }} - {{ $item->cpmks->deskripsi ?? 'CPMK tidak ditemukan' }} <br><small>({{ $item->cpmks->matkuls->kode_mk ?? '-' }} - {{ $item->cpmks->matkuls->nama_mk ?? '-' }})</small>
                                </td>
                                <td>{{ $item->cpls->kode_cpl ?? $item->cpls->id_pl ?? '-' }} - {{ $item->cpls->deskripsi_cpl ?? 'CPL tidak ditemukan' }}</td>
                                <td>{{ $item->bobot }}</td>
                                <td>
                                    <a href="{{ route('cpmkcpl.edit', $item->id) }}"
                                        class="btn btn-rounded btn-warning btn-sm">Edit</a>
                                    <form action="{{ route('cpmkcpl.destroy', $item->id) }}" method="POST"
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