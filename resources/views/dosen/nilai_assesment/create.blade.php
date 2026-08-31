@extends('layout.home')
@section('inti')
<div class="page-breadcrumb">
    <div class="row">
        <div class="col-12">
            <div class="d-flex align-items-center">
                <h4 class="page-title text-dark font-weight-bold">Input Nilai Spreadsheet</h4>
            </div>
        </div>
    </div>
</div>

<div class="container-fluid">
    <div class="row">
        <div class="col-12">
            <div class="card shadow-sm border-0" style="border-radius: 12px;">
                <div class="card-body p-4">
                    <h4 class="card-title text-dark font-weight-bold mb-3"><i class="fas fa-filter text-info"></i> Pilih Kelas & Mata Kuliah</h4>
                    
                    <!-- Alerts -->
                    @if(session('success'))
                        <div class="alert alert-success alert-dismissible fade show" role="alert">
                            <strong>Berhasil!</strong> {{ session('success') }}
                            <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                                <span aria-hidden="true">&times;</span>
                            </button>
                        </div>
                    @endif
                    @if(session('error'))
                        <div class="alert alert-danger alert-dismissible fade show" role="alert">
                            <strong>Gagal!</strong> {{ session('error') }}
                            <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                                <span aria-hidden="true">&times;</span>
                            </button>
                        </div>
                    @endif
                    @if($errors->any())
                        <div class="alert alert-danger alert-dismissible fade show" role="alert">
                            <strong>Terdapat Kesalahan:</strong>
                            <ul class="mb-0">
                                @foreach($errors->all() as $err)
                                    <li>{{ $err }}</li>
                                @endforeach
                            </ul>
                            <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                                <span aria-hidden="true">&times;</span>
                            </button>
                        </div>
                    @endif

                    <!-- Filter Form -->
                    <form method="GET" action="{{ route('nilai_assesment.create') }}" id="filterForm">
                        <div class="row mb-3">
                            <div class="col-md-3">
                                <label class="small font-weight-bold text-muted text-uppercase">Program Studi</label>
                                <select id="program_id" name="program_id" class="form-control form-control-line" required style="border-radius: 6px;">
                                    <option value="">Pilih Prodi</option>
                                    @foreach ($programs as $prog)
                                        <option value="{{ $prog->ID_PRODI }}" {{ $selectedProgram == $prog->ID_PRODI ? 'selected' : '' }}>
                                            {{ $prog->NAMA_PRODI }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-3">
                                <label class="small font-weight-bold text-muted text-uppercase">Mata Kuliah</label>
                                <select id="id_matkul" name="id_matkul" class="form-control form-control-line" required style="border-radius: 6px;">
                                    <option value="">Pilih Mata Kuliah</option>
                                    @foreach ($matkuls as $mk)
                                        <option value="{{ $mk->id }}" {{ $selectedMatkul == $mk->id ? 'selected' : '' }}>
                                            {{ $mk->kode_mk }} - {{ $mk->nama_mk }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-3">
                                <label class="small font-weight-bold text-muted text-uppercase">Kelas</label>
                                <select id="kelas" name="kelas" class="form-control form-control-line" style="border-radius: 6px;">
                                    <option value="">Semua Kelas</option>
                                    @foreach ($classes as $cls)
                                        <option value="{{ $cls }}" {{ $selectedKelas == $cls ? 'selected' : '' }}>
                                            Kelas {{ $cls }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-3">
                                <label class="small font-weight-bold text-muted text-uppercase">Tahun Ajaran</label>
                                <select name="tahun_ajaran" class="form-control form-control-line" required style="border-radius: 6px;" onchange="this.form.submit()">
                                    @foreach ($academicYears as $year)
                                        @php
                                            $yearName = is_array($year) ? $year['name'] : $year->name;
                                        @endphp
                                        <option value="{{ $yearName }}" {{ $tahunAjaran == $yearName ? 'selected' : '' }}>
                                            {{ $yearName }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <button type="submit" class="btn btn-info btn-rounded px-4 mb-2">
                            <i class="fas fa-search"></i> Tampilkan Spreadsheet
                        </button>
                    </form>

                    <hr class="my-4">

                    <!-- Grade Spreadsheet Grid -->
                    @if(!empty($students) && !empty($assesments))
                        @php
                            $isLocked = \App\Models\Setting::getByKey('status_pengisian_nilai', 'Buka') === 'Kunci';
                        @endphp

                        @if($isLocked)
                            <div class="alert alert-danger border-0 mb-3 bg-light-danger text-dark" style="border-radius: 8px;">
                                <i class="fas fa-lock text-danger mr-2"></i>
                                <strong>Akses Dikunci:</strong> Pengisian nilai assessment untuk periode ini telah dikunci oleh Kaprodi / Admin. Anda hanya dapat melihat nilai saat ini (Read-Only).
                            </div>
                        @endif

                        <div class="alert alert-info border-0 mb-4 bg-light-info text-dark" style="border-radius: 8px;">
                            <i class="fas fa-info-circle text-info mr-2"></i>
                            <strong>Status Matriks Bobot Assessment:</strong>
                            @php
                                $assessmentIds = $assesments->pluck('id')->toArray();
                                $mappedCount   = \App\Models\BobotAssesment::whereIn('id_assesment', $assessmentIds)->distinct('id_assesment')->count('id_assesment');
                                $totalCount    = count($assessmentIds);
                                $allMapped     = ($mappedCount === $totalCount && $totalCount > 0);
                            @endphp
                            @if($allMapped)
                                <span class="badge badge-success px-2 py-1"><i class="fas fa-check-circle"></i> Lengkap ({{ $mappedCount }}/{{ $totalCount }})</span>
                                <small class="text-success ml-2">Semua assessment sudah dipetakan ke Sub-CPMK.</small>
                            @elseif($mappedCount > 0)
                                <span class="badge badge-warning px-2 py-1">{{ $mappedCount }}/{{ $totalCount }}</span>
                                <small class="text-warning ml-2 d-block d-md-inline">Peringatan: {{ $totalCount - $mappedCount }} assessment belum dipetakan ke Sub-CPMK. Silakan lengkapi di menu <strong>Bobot Assessment</strong> pada halaman OBE.</small>
                            @else
                                <span class="badge badge-danger px-2 py-1">0/{{ $totalCount }}</span>
                                <small class="text-danger ml-2 d-block d-md-inline">Peringatan: Matriks Bobot Assessment belum dikonfigurasi. Nilai akhir tidak dapat dihitung. Silakan isi di menu <strong>Bobot Assessment</strong> pada halaman OBE.</small>
                            @endif
                        </div>

                        <form method="POST" action="{{ route('nilai_assesment.store') }}">
                            @csrf
                            <input type="hidden" name="program_id" value="{{ $selectedProgram }}">
                            <input type="hidden" name="id_matkul" value="{{ $selectedMatkul }}">
                            <input type="hidden" name="tahun_ajaran" value="{{ $tahunAjaran }}">

                            <div class="table-responsive mb-4" style="border-radius: 8px; overflow: hidden; border: 1px solid #e9ecef;">
                                <table class="table table-striped table-bordered mb-0 align-middle">
                                    <thead class="bg-primary text-white">
                                        <tr class="align-middle">
                                            <th class="text-center" style="width: 50px;">No</th>
                                            <th style="width: 130px;">NIM</th>
                                            <th>Nama Mahasiswa</th>
                                            @foreach($assesments as $as)
                                                <th class="text-center" style="width: 150px;">
                                                    <span class="d-block font-weight-bold">{{ $as->nama_assesment }}</span>
                                                    <small class="badge badge-light text-primary mt-1">{{ $as->bobot }}%</small>
                                                </th>
                                            @endforeach
                                            <th class="text-center bg-dark text-white font-weight-bold" style="width: 120px;">
                                                Nilai Akhir (NA)
                                            </th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach($students as $index => $mhs)
                                            <tr>
                                                <td class="text-center">{{ $index + 1 }}</td>
                                                <td><strong class="text-dark">{{ $mhs->nim }}</strong></td>
                                                <td class="font-weight-medium text-dark">{{ $mhs->nama }}</td>
                                                @php
                                                    $mhsGrades = $existingGrades[$mhs->nim] ?? [];
                                                    $nilaiSum = 0;
                                                    $nilaiCount = 0;
                                                @endphp
                                                @foreach($assesments as $as)
                                                    @php
                                                        $val = $mhsGrades[$as->id] ?? null;
                                                        if ($val !== null) {
                                                            $nilaiSum += $val;
                                                            $nilaiCount++;
                                                        }
                                                    @endphp
                                                    <td class="p-1">
                                                        <input type="number" 
                                                               name="nilai[{{ $mhs->nim }}][{{ $as->id }}]" 
                                                               step="0.01" 
                                                               min="0" 
                                                               max="100" 
                                                               class="form-control form-control-sm text-center grade-input"
                                                               value="{{ $val }}"
                                                               data-weight="{{ $as->bobot }}"
                                                               placeholder="-"
                                                               {{ $isLocked ? 'readonly' : '' }}
                                                               style="font-weight: 500; border-radius: 4px; border: 1px solid #cbd5e1;">
                                                    </td>
                                                @endforeach
                                                <td class="text-center bg-light-extra font-weight-bold text-dark fs-5 na-value">
                                                    {{ $nilaiCount > 0 ? number_format($nilaiSum / $nilaiCount, 2) : '-' }}
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>

                            <div class="form-group mb-2">
                                <button type="submit" class="btn btn-rounded btn-primary px-4 btn-lg shadow-sm" {{ $isLocked ? 'disabled' : '' }}>
                                    <i class="fas fa-save mr-1"></i> Simpan & Hitung Capaian OBE
                                </button>
                                <a href="{{ route('nilai_assesment.index') }}" class="btn btn-rounded btn-secondary px-4 btn-lg ml-2">
                                    Kembali
                                </a>
                            </div>
                        </form>
                    @elseif($selectedProgram && $selectedMatkul)
                        <div class="alert alert-warning text-center border-0 p-4 bg-light-warning" style="border-radius: 8px;">
                            <i class="fas fa-exclamation-triangle text-warning mb-2" style="font-size: 2rem;"></i>
                            <h5 class="font-weight-bold text-dark">Data Belum Lengkap</h5>
                            <p class="text-muted mb-0">Tidak ditemukan mahasiswa atau komponen assessment aktif untuk mata kuliah ini. Pastikan Anda telah membuat assessment di dashboard OBE.</p>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script>
$(document).ready(function() {
    // Realtime Nilai Akhir (NA) Calculator — rata-rata semua nilai assessment
    $(document).on('input', '.grade-input', function() {
        const row = $(this).closest('tr');
        let nilaiSum = 0;
        let nilaiCount = 0;

        row.find('.grade-input').each(function() {
            const val = parseFloat($(this).val());
            if (!isNaN(val) && $(this).val() !== '') {
                nilaiSum += val;
                nilaiCount++;
            }
        });

        const naCell = row.find('.na-value');
        if (nilaiCount > 0) {
            naCell.text((nilaiSum / nilaiCount).toFixed(2));
        } else {
            naCell.text('-');
        }
    });

    // Saat Prodi Berubah
    $('#program_id').on('change', function() {
        const programId = $(this).val();
        $('#id_matkul').html('<option value="">Memuat mata kuliah...</option>');
        $('#kelas').html('<option value="">Semua Kelas</option>');

        if (programId) {
            $.ajax({
                url: '/get-matkul-by-prodi/' + programId,
                type: 'GET',
                success: function(response) {
                    let options = '<option value="">Pilih Mata Kuliah</option>';
                    response.forEach(function(mk) {
                        options += `<option value="${mk.id}">${mk.kode_mk} - ${mk.nama_mk}</option>`;
                    });
                    $('#id_matkul').html(options);
                },
                error: function() {
                    alert("Gagal memuat data Mata Kuliah.");
                    $('#id_matkul').html('<option value="">Pilih Mata Kuliah</option>');
                }
            });
        } else {
            $('#id_matkul').html('<option value="">Pilih Mata Kuliah</option>');
        }
    });

    // Saat Mata Kuliah Berubah
    $('#id_matkul').on('change', function() {
        if ($(this).val()) {
            $('#kelas').val(''); // Reset kelas filter
            $('#filterForm').submit();
        }
    });

    // Saat Kelas Berubah
    $('#kelas').on('change', function() {
        $('#filterForm').submit();
    });
});
</script>

<style>
.bg-light-extra {
    background-color: #f8fafc !important;
}
.bg-light-info {
    background-color: #e0f2fe !important;
}
.bg-light-warning {
    background-color: #fef3c7 !important;
}
.align-middle {
    vertical-align: middle !important;
}
</style>
@endsection
