@extends('layout.home')
@section('inti')
<div class="page-breadcrumb">
    <div class="row">
        <div class="col-12">
            <div class="d-flex align-items-center">
                <h4 class="page-title">Daftar Assesment (Ujian)</h4>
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
                    <h4 class="card-title">Data Assesment</h4>
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <div>
                            <a href="{{ route('assesment.create', ['id_matkul' => request('id_matkul')]) }}" class="btn btn-rounded btn-primary btn-sm">Tambah Assesment</a>
                            @if(request('id_matkul'))
                                <a href="/matkul?mode=obe" class="btn btn-rounded btn-outline-secondary btn-sm ml-2">🔙 Kembali ke Daftar Matkul OBE</a>
                            @endif
                        </div>
                        <form method="GET" action="{{ route('assesment.index') }}" class="d-flex align-items-center" style="gap: 8px;">
                            @if(request('id_matkul'))
                                <input type="hidden" name="id_matkul" value="{{ request('id_matkul') }}">
                            @endif
                            <select name="tahun_akademik" class="form-control form-control-sm" style="width: 130px;" onchange="this.form.submit()">
                                @foreach($tahunAkademikList as $ta)
                                    <option value="{{ $ta }}" {{ $selectedTahun == $ta ? 'selected' : '' }}>TA {{ $ta }}</option>
                                @endforeach
                            </select>
                            <select name="semester" class="form-control form-control-sm" style="width: 145px;" onchange="this.form.submit()">
                                <option value="">-- Sem. (Semua) --</option>
                                <option value="Ganjil" {{ $selectedSemester == 'Ganjil' ? 'selected' : '' }}>Semester Ganjil</option>
                                <option value="Genap" {{ $selectedSemester == 'Genap' ? 'selected' : '' }}>Semester Genap</option>
                                @for($s = 1; $s <= 10; $s++)
                                    <option value="{{ $s }}" {{ $selectedSemester == (string)$s ? 'selected' : '' }}>Semester {{ $s }}</option>
                                @endfor
                            </select>
                            <select name="program_id" class="form-control form-control-sm" style="min-width: 170px;" onchange="this.form.submit()">
                                <option value="">-- Semua Prodi --</option>
                                @foreach ($programs as $prog)
                                    <option value="{{ $prog->ID_PRODI }}" {{ request('program_id') == $prog->ID_PRODI ? 'selected' : '' }}>
                                        {{ $prog->NAMA_PRODI }}
                                    </option>
                                @endforeach
                            </select>
                            <button class="btn btn-rounded btn-primary btn-sm" type="submit">Cari</button>
                        </form>
                    </div>
                    <div class="table-responsive">
                        <table class="table table-bordered">
                            <thead>
                                <tr>
                                    <th>Program Studi</th>
                                    <th>Kurikulum</th>
                                    <th>Mata Kuliah</th>
                                    <th>Nama Assesment</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($data as $item)
                                <tr>
                                    <td>{{ $item->prodis->NAMA_PRODI ?? '-' }}</td>
                                    <td>
                                        <span class="badge badge-info">{{ $item->kurikulums->NAMA_KURIKULUM ?? ($item->matkuls->kurikulums->NAMA_KURIKULUM ?? '-') }}</span>
                                    </td>
                                    <td>{{ $item->matkuls->kode_mk ?? '-' }} - {{ $item->matkuls->nama_mk ?? '-' }}</td>
                                    <td>{{ $item->nama_assesment }}</td>
                                    <td>
                                        <a href="{{ route('assesment.edit', $item->id) }}" class="btn btn-rounded btn-warning btn-sm">Edit</a>
                                        <form action="{{ route('assesment.destroy', $item->id) }}" method="POST" style="display:inline;">
                                            @csrf @method('DELETE')
                                            <button type="submit" class="btn btn-rounded btn-danger btn-sm" onclick="return confirm('Hapus data ini?')">Hapus</button>
                                        </form>
                                    </td>
                                </tr>
                                @empty
                                <tr>
                                    <td colspan="5" class="text-center">Tidak ada data.</td>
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
