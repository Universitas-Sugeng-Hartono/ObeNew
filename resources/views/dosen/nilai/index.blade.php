@extends('layout.home')
@section('inti')
<div class="page-breadcrumb">
    <div class="row">
        <div class="col-12">
            <div class="d-flex align-items-center">
                <h4 class="page-title text-dark font-weight-bold">7. Nilai Akhir Kuliah Mahasiswa</h4>
            </div>
        </div>
    </div>
</div>

<div class="px-3 px-md-4 mt-3">
    <div class="row">
        <div class="col-12">
            <div class="card shadow-sm border-0" style="border-radius: 12px;">
                <div class="card-body p-4">

                    <div class="d-flex align-items-center justify-content-between mb-3 flex-wrap gap-2">
                        <h4 class="card-title text-dark font-weight-bold mb-0">
                            <i class="fas fa-star-half-alt text-warning mr-2"></i> Transkrip Nilai Akhir
                        </h4>
                        <div class="d-flex gap-2 flex-wrap">
                            <a href="{{ route('nilai.create') }}" class="btn btn-rounded btn-primary btn-sm px-3 mb-1">
                                <i class="fas fa-plus mr-1"></i> Tambah Manual
                            </a>
                            <a href="/nilai/sync" class="btn btn-rounded btn-success btn-sm px-3 mb-1"
                               onclick="return confirm('Sinkronkan nilai akhir dari SIAKAD ke database OBE?\n\nPastikan server SIAKAD (siakad.sugenghartono.ac.id) aktif dan Anda sudah login.')">
                                <i class="fas fa-sync-alt mr-1"></i> Sinkronkan dari SIAKAD
                            </a>
                            <a href="/nilai/push" class="btn btn-rounded btn-info btn-sm px-3 mb-1"
                               onclick="return confirm('Kirim semua nilai akhir dari OBE ke database SIAKAD?\n\nPastikan server SIAKAD (siakad.sugenghartono.ac.id) aktif dan Anda sudah login.')">
                                <i class="fas fa-upload mr-1"></i> Kirim ke SIAKAD
                            </a>
                        </div>
                    </div>

                    @if(session('success'))
                        <div class="alert alert-success border-0 shadow-sm" style="border-radius: 8px;">
                            <i class="fas fa-check-circle mr-1"></i> {{ session('success') }}
                        </div>
                    @endif
                    @if(session('error'))
                        <div class="alert alert-danger border-0 shadow-sm" style="border-radius: 8px;">
                            <i class="fas fa-exclamation-triangle mr-1"></i> {{ session('error') }}
                        </div>
                    @endif

                    <!-- Search Bar -->
                    <form method="GET" action="{{ route('nilai.index') }}" class="mb-4 d-flex flex-wrap align-items-center" style="gap: 8px;">
                        <select name="tahun_akademik" class="form-control form-control-sm bg-light text-dark font-weight-bold" style="border-radius: 8px; max-width: 150px; height: 38px;" onchange="this.form.submit()">
                            @foreach($tahunAkademikList ?? [] as $ta)
                                <option value="{{ $ta }}" {{ ($selectedTahun ?? '') == $ta ? 'selected' : '' }}>{{ $ta }}</option>
                            @endforeach
                        </select>

                        <select name="semester" class="form-control form-control-sm bg-light text-dark font-weight-bold" style="border-radius: 8px; max-width: 120px; height: 38px;" onchange="this.form.submit()">
                            <option value="">Semua Sem.</option>
                            @for($i = 1; $i <= 10; $i++)
                                <option value="{{ $i }}" {{ ($selectedSemester ?? '') == $i ? 'selected' : '' }}>Semester {{ $i }}</option>
                            @endfor
                        </select>

                        @if(isset($programs) && count($programs) > 1)
                            <select name="program_id" class="form-control form-control-sm bg-light text-dark font-weight-bold" style="border-radius: 8px; max-width: 220px; height: 38px;" onchange="this.form.submit()">
                                <option value="">-- Semua Prodi Fakultas --</option>
                                @foreach($programs as $p)
                                    <option value="{{ $p->ID_PRODI }}" {{ ($selectedProdi ?? '') == $p->ID_PRODI ? 'selected' : '' }}>
                                        {{ $p->NAMA_PRODI }}
                                    </option>
                                @endforeach
                            </select>
                        @elseif(isset($programs) && count($programs) == 1)
                            <input type="hidden" name="program_id" value="{{ $programs->first()->ID_PRODI }}">
                        @endif

                        <div class="input-group" style="max-width: 480px;">
                            <input type="text" name="search" class="form-control" 
                                   placeholder="Cari NIM, nama mahasiswa, atau kode/nama mata kuliah..."
                                   value="{{ $search ?? '' }}"
                                   style="border-radius: 8px 0 0 8px; border-right: none;">
                            <div class="input-group-append">
                                <button type="submit" class="btn btn-info px-3" style="border-radius: 0 8px 8px 0;">
                                    <i class="fas fa-search"></i>
                                </button>
                                @if(!empty($search))
                                    <a href="{{ route('nilai.index', ['program_id' => $selectedProdi]) }}" class="btn btn-outline-secondary px-3 ml-1" style="border-radius: 8px;" title="Hapus filter pencarian">
                                        <i class="fas fa-times"></i>
                                    </a>
                                @endif
                            </div>
                        </div>
                        @if(!empty($search))
                            <small class="text-muted mt-1 d-block">Menampilkan hasil pencarian untuk: <strong>"{{ $search }}"</strong></small>
                        @endif
                    </form>

                    <!-- Info box penjelasan -->
                    <div class="alert alert-info border-0 mb-4" style="border-radius: 8px; background: #e8f4fd;">
                        <i class="fas fa-info-circle text-info mr-2"></i>
                        <strong>Catatan:</strong> Halaman ini menampilkan <strong>Nilai Akhir (NA)</strong> mata kuliah mahasiswa — yaitu nilai yang masuk ke transkrip/KHS. Nilai ini bisa diisi otomatis dari perhitungan Assessment OBE, atau disinkronkan dari SIAKAD. Untuk input nilai ujian per komponen (UTS, UAS, Tugas), gunakan <a href="{{ route('nilai_assesment.create') }}" class="font-weight-bold text-info">Menu 6 &rsaquo; Input Nilai Assessment</a>.
                    </div>

                    <div class="table-responsive" style="border-radius: 8px; overflow: hidden; border: 1px solid #e9ecef;">
                        <table class="table table-striped table-bordered mb-0 align-middle">
                            <thead class="bg-primary text-white">
                                <tr>
                                    <th class="text-center" style="width:50px;">No</th>
                                    <th>NIM</th>
                                    <th>Nama Mahasiswa</th>
                                    <th>Kode MK</th>
                                    <th>Nama Mata Kuliah</th>
                                    <th class="text-center" style="width:100px;">Nilai Akhir</th>
                                    <th class="text-center" style="width:140px;">Tahun Ajaran</th>
                                    <th class="text-center" style="width:130px;">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($data as $index => $item)
                                <tr>
                                    <td class="text-center text-muted">{{ ($data->firstItem() ?? 0) + $index }}</td>
                                    <td><strong class="text-dark">{{ $item->nim ?? '-' }}</strong></td>
                                    <td>
                                        @if($item->mahasiswas)
                                            {{ $item->mahasiswas->nama }}
                                        @else
                                            <span class="text-muted font-italic">Tidak ditemukan</span>
                                        @endif
                                    </td>
                                    <td><span class="badge badge-light-primary text-primary font-weight-bold">{{ $item->kode_mk ?? '-' }}</span></td>
                                    <td>{{ $item->matkuls->nama_mk ?? '-' }}</td>
                                    <td class="text-center">
                                        @php
                                            $n = floatval($item->nilai ?? 0);
                                            $badgeClass = $n >= 80 ? 'badge-success' : ($n >= 60 ? 'badge-warning' : 'badge-danger');
                                        @endphp
                                        <span class="badge {{ $badgeClass }} px-3 py-2" style="font-size: 1rem; color: black;">
                                            {{ number_format($n, 2) }}
                                        </span>
                                    </td>
                                    <td class="text-center">{{ $item->tahun_ajaran ?? '-' }}</td>
                                    <td class="text-center">
                                        <a href="{{ route('nilai.edit', $item->id) }}" class="btn btn-xs btn-warning btn-rounded mr-1" title="Edit Nilai">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                        <form action="{{ route('nilai.destroy', $item->id) }}" method="POST" style="display:inline;">
                                            @csrf @method('DELETE')
                                            <button type="submit" class="btn btn-xs btn-danger btn-rounded"
                                                    onclick="return confirm('Hapus nilai akhir {{ $item->nim }} - {{ $item->kode_mk }}?')"
                                                    title="Hapus Nilai">
                                                <i class="fas fa-trash-alt"></i>
                                            </button>
                                        </form>
                                    </td>
                                </tr>
                                @empty
                                <tr>
                                    <td colspan="8" class="text-center text-muted py-5">
                                        <i class="fas fa-inbox" style="font-size: 2rem; opacity: 0.3;"></i>
                                        <p class="mt-2 mb-0">
                                            @if(!empty($search))
                                                Tidak ada hasil untuk <strong>"{{ $search }}"</strong>. Coba kata kunci lain.
                                            @else
                                                Belum ada data nilai akhir. Klik <strong>Sinkronkan dari SIAKAD</strong> atau <strong>Tambah Manual</strong>.
                                            @endif
                                        </p>
                                    </td>
                                </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    <div class="mt-3">
                        {{ $data->links() }}
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection