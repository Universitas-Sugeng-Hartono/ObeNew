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
                            <a href="{{ route('bobot_assesment.create', ['id_matkul' => request('id_matkul'), 'tahun_akademik' => $selectedTahun, 'semester' => $selectedSemester]) }}" class="btn btn-rounded btn-primary btn-sm">Tambah / Edit Matriks Bobot</a>
                            <button type="button" class="btn btn-rounded btn-info btn-sm ml-2" data-toggle="modal" data-target="#modalCopyBobot">
                                📋 Salin Matriks Bobot dari TA Lain
                            </button>
                            @if(request('id_matkul'))
                                <a href="/matkul?mode=obe" class="btn btn-rounded btn-outline-secondary btn-sm ml-2">🔙 Kembali ke Daftar Matkul OBE</a>
                            @endif
                        </div>
                        <form method="GET" action="{{ route('bobot_assesment.index') }}" class="d-flex align-items-center" style="gap: 8px;">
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
                        <table class="table table-bordered text-dark" style="color: #000;">
                            <thead class="bg-light font-weight-bold text-dark" style="color: #000; border-bottom: 2px solid #ced4da;">
                                <tr>
                                    <th style="color: #000;" class="font-weight-bold">Program Studi</th>
                                    <th style="color: #000;" class="font-weight-bold">Kurikulum</th>
                                    <th style="color: #000;" class="font-weight-bold">Mata Kuliah</th>
                                    <th class="text-center font-weight-bold" width="8%" style="color: #000;">Semester</th>
                                    <th style="color: #000;" class="font-weight-bold">Sub CPMK Target</th>
                                    <th style="color: #000;" class="font-weight-bold">Digunakan Untuk Ujian</th>
                                    <th style="color: #000;" class="font-weight-bold">Bobot ke Sub CPMK (%)</th>
                                    <th style="color: #000;" class="font-weight-bold">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($data as $item)
                                <tr>
                                    <td>{{ $item->subcpmks->prodis->NAMA_PRODI ?? '-' }}</td>
                                    <td>
                                        <span class="badge badge-info">{{ $item->kurikulums->NAMA_KURIKULUM ?? ($item->subcpmks->kurikulums->NAMA_KURIKULUM ?? ($item->assesments->kurikulums->NAMA_KURIKULUM ?? '-')) }}</span>
                                    </td>
                                    <td>{{ $item->assesments->matkuls->kode_mk ?? '-' }} - {{ $item->assesments->matkuls->nama_mk ?? '-' }}</td>
                                    <td class="text-center align-middle">
                                        <span class="badge badge-dark px-2 py-1 font-weight-bold" style="background-color: #212529 !important; color: #ffffff !important; font-size: 12px; border-radius: 4px;">
                                            {{ $item->assesments->matkuls->semester ?? $item->semester ?? '-' }}
                                        </span>
                                    </td>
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
                                    <td colspan="8" class="text-center">Tidak ada data.</td>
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
<!-- Modal Salin Matriks Bobot -->
<div class="modal fade" id="modalCopyBobot" tabindex="-1" role="dialog" aria-labelledby="modalCopyBobotLabel" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <form action="{{ route('bobot_assesment.copy') }}" method="POST">
                @csrf
                <div class="modal-header">
                    <h5 class="modal-title font-weight-bold" id="modalCopyBobotLabel">Salin Matriks Bobot Assesment dari Tahun Akademik Lain</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body">
                    @if(request('program_id'))
                        <input type="hidden" name="program_id" value="{{ request('program_id') }}">
                    @endif
                    <div class="form-group">
                        <label class="font-weight-bold">Tahun Akademik Sumber (Disalin):</label>
                        <select name="from_tahun_akademik" class="form-control" required>
                            <option value="">-- Pilih TA Sumber --</option>
                            @foreach($tahunAkademikList as $ta)
                                @if($ta !== $selectedTahun)
                                    <option value="{{ $ta }}">{{ $ta }}</option>
                                @endif
                            @endforeach
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="font-weight-bold">Tahun Akademik Tujuan (Penerima):</label>
                        <input type="text" name="to_tahun_akademik" class="form-control bg-light" value="{{ $selectedTahun }}" readonly>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary btn-sm" data-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary btn-sm">Salin Matriks Bobot</button>
                </div>
            </form>
        </div>
    </div>
</div>

@endsection
