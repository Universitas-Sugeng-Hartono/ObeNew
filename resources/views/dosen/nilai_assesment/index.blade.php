@extends('layout.home')
@section('inti')
<div class="page-breadcrumb">
    <div class="row">
        <div class="col-12">
            <div class="d-flex align-items-center">
                <h4 class="page-title text-dark font-weight-bold">Nilai &amp; Portofolio Mahasiswa (Spreadsheet View)</h4>
            </div>
        </div>
    </div>
</div>

{{-- @media print CSS --}}
<style>
@media print {
    .page-breadcrumb, .navbar, .sidebar, .page-wrapper > .page-sidebar,
    #filterForm, .alert, .btn-toolbar-custom, .btn, .no-print {
        display: none !important;
    }
    .print-only { display: block !important; }
    body, .page-wrapper, .page-content, .container-fluid, .card, .card-body {
        padding: 0 !important; margin: 0 !important; border: none !important; box-shadow: none !important;
    }
    table { font-size: 10px; }
    th, td { padding: 4px 6px !important; }
}
.print-only { display: none; }
.bg-light-extra { background-color: #f8fafc !important; }
.bg-light-info  { background-color: #e0f2fe !important; }
.bg-light-warning { background-color: #fef3c7 !important; }
.align-middle { vertical-align: middle !important; }
.assesment-inactive input { background-color: #f0f0f0 !important; color: #aaa !important; pointer-events: none; }
.assesment-inactive th { opacity: 0.5; text-decoration: line-through; }
.btn-toolbar-custom .btn { border-radius: 20px; font-size: 13px; padding: 6px 14px; }
#toastMsg { position: fixed; bottom: 30px; right: 30px; z-index: 9999; min-width: 260px; }
</style>

<div class="container-fluid">
    <div class="row">
        <div class="col-12">
            <div class="card shadow-sm border-0" style="border-radius: 12px;">
                <div class="card-body p-4">
                    <h4 class="card-title text-dark font-weight-bold mb-3"><i class="fas fa-filter text-info"></i> Pilih Kelas &amp; Mata Kuliah</h4>

                    {{-- Alerts --}}
                    @if(session('success'))
                        <div class="alert alert-success alert-dismissible fade show" role="alert">
                            <strong>Berhasil!</strong> {{ session('success') }}
                            <button type="button" class="close" data-dismiss="alert"><span>&times;</span></button>
                        </div>
                    @endif
                    @if(session('error'))
                        <div class="alert alert-danger alert-dismissible fade show" role="alert">
                            <strong>Gagal!</strong> {{ session('error') }}
                            <button type="button" class="close" data-dismiss="alert"><span>&times;</span></button>
                        </div>
                    @endif

                    {{-- Filter Form --}}
                    <form method="GET" action="{{ route('nilai_assesment.index') }}" id="filterForm">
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
                                <select id="id_matkul" name="id_matkul" class="form-control form-control-line" required style="border-radius: 6px;" {{ empty($selectedProgram) ? 'disabled' : '' }}>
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
                                <select id="kelas" name="kelas" class="form-control form-control-line" style="border-radius: 6px;" {{ empty($selectedMatkul) ? 'disabled' : '' }}>
                                    @if(empty($selectedMatkul))
                                        <option value="">Pilih Mata Kuliah Terlebih Dahulu</option>
                                    @else
                                        <option value="">Semua Kelas</option>
                                        @foreach ($classes as $cls)
                                            <option value="{{ is_array($cls) ? $cls['id'] : $cls }}" {{ $selectedKelas == (is_array($cls) ? $cls['id'] : $cls) ? 'selected' : '' }}>
                                                Kelas {{ is_array($cls) ? $cls['name'] : $cls }}
                                            </option>
                                        @endforeach
                                    @endif
                                </select>
                            </div>
                            <div class="col-md-3">
                                <label class="small font-weight-bold text-muted text-uppercase">Tahun Ajaran</label>
                                <select name="tahun_ajaran" class="form-control form-control-line" required style="border-radius: 6px;" onchange="this.form.submit()">
                                    @foreach ($academicYears as $year)
                                        @php $yearName = is_array($year) ? $year['name'] : $year->name; @endphp
                                        <option value="{{ $yearName }}" {{ $tahunAjaran == $yearName ? 'selected' : '' }}>{{ $yearName }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div class="d-flex align-items-center justify-content-between">
                            <button type="submit" class="btn btn-info btn-rounded px-4 mb-2">
                                <i class="fas fa-search"></i> Tampilkan Spreadsheet
                            </button>
                        </div>
                    </form>

                    <hr class="my-4">

                    {{-- Grade Spreadsheet Grid (Read-only View) --}}
                    @if(!empty($students))
                        @php
                            $isLocked = \App\Models\Setting::getByKey('status_pengisian_nilai', 'Buka') === 'Kunci';
                        @endphp

                        @if($isLocked)
                            <div class="alert alert-danger border-0 mb-3" style="border-radius: 8px;">
                                <i class="fas fa-lock text-danger mr-2"></i>
                                <strong>Akses Dikunci:</strong> Perubahan nilai assessment untuk periode ini telah dikunci. Mode Read-Only.
                            </div>
                        @endif

                        {{-- Assessment Bobot Status --}}
                        <div class="alert alert-info border-0 mb-3" style="border-radius: 8px;">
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
                            @elseif($mappedCount > 0)
                                <span class="badge badge-warning px-2 py-1">{{ $mappedCount }}/{{ $totalCount }}</span>
                                <small class="text-warning ml-2">{{ $totalCount - $mappedCount }} assessment belum dipetakan ke Sub-CPMK.</small>
                            @else
                                <span class="badge badge-danger px-2 py-1">0/{{ $totalCount }}</span>
                                <small class="text-danger ml-2">Matriks Bobot Assessment belum dikonfigurasi.</small>
                            @endif

                            @if($rumusKustom)
                                <span class="badge badge-primary px-2 py-1 ml-2"><i class="fas fa-function mr-1"></i>Rumus Kustom Aktif</span>
                            @endif
                        </div>

                        {{-- === ACTION TOOLBAR === --}}
                        <div class="btn-toolbar-custom d-flex flex-wrap gap-2 mb-3 no-print" style="gap: 8px;">
                            {{-- Edit / Input Nilai Baru --}}
                            <a href="{{ route('nilai_assesment.create', ['program_id' => $selectedProgram, 'id_matkul' => $selectedMatkul, 'kelas' => $selectedKelas, 'tahun_ajaran' => $tahunAjaran]) }}"
                               class="btn btn-primary shadow-sm font-weight-bold">
                                <i class="fas fa-edit mr-1"></i> Input / Edit Nilai Baru (Spreadsheet)
                            </a>

                            {{-- Export Excel --}}
                            <button type="button" id="btnExportExcel" class="btn btn-success shadow-sm"
                                    data-matkul="{{ $selectedMatkul }}" data-prodi="{{ $selectedProgram }}">
                                <i class="fas fa-file-excel mr-1"></i> Unduh Template Excel
                            </button>

                            {{-- Cetak PDF --}}
                            <button type="button" class="btn btn-danger shadow-sm" onclick="window.print()">
                                <i class="fas fa-print mr-1"></i> Cetak PDF
                            </button>

                            {{-- Nilai Berlaku --}}
                            <button type="button" class="btn btn-secondary shadow-sm" data-toggle="modal" data-target="#modalNilaiBerlaku">
                                <i class="fas fa-toggle-on mr-1"></i> Nilai Berlaku
                            </button>

                            {{-- Set Rumus --}}
                            @if(\App\Models\Setting::getByKey('rumus_nilai_akhir', 'obe') === 'obe')
                            <button type="button" class="btn btn-info shadow-sm" data-toggle="modal" data-target="#modalSetRumus">
                                <i class="fas fa-calculator mr-1"></i> Set Rumus
                            </button>
                            @endif

                            {{-- Recalculate Portofolio OBE --}}
                            <button type="button" class="btn btn-warning shadow-sm btn-recalculate-all text-dark font-weight-bold"
                                    data-prodi="{{ $selectedProgram }}" data-tahun="{{ $tahunAjaran }}"
                                    title="Hitung ulang nilai CPL & CPMK untuk seluruh mahasiswa prodi ini">
                                <i class="fas fa-sync-alt mr-1"></i> Recalculate Portofolio
                            </button>
                        </div>

                        {{-- Print Header (only visible when printing) --}}
                        <div class="print-only mb-3">
                            <h5>Daftar Nilai Mahasiswa</h5>
                            <p>Tahun Ajaran: {{ $tahunAjaran }} | Mata Kuliah: {{ optional(\App\Models\Matkul::find($selectedMatkul))->nama_mk }}</p>
                        </div>

                        {{-- Read-Only Spreadsheet Table Grid --}}
                        <div class="table-responsive mb-4" style="border-radius: 8px; overflow: hidden; border: 1px solid #e9ecef;">
                            <table class="table table-striped table-bordered mb-0 align-middle" id="gradeTable">
                                <thead class="bg-primary text-white">
                                    <tr class="align-middle">
                                        <th class="text-center" style="width: 50px;">No</th>
                                        <th style="width: 130px;">NIM</th>
                                        <th>Nama Mahasiswa</th>
                                        @foreach($assesments as $as)
                                            <th class="text-center assesment-col-{{ $as->id }} {{ !$as->is_active ? 'assesment-inactive' : '' }}" style="width: 140px;" data-assesment-id="{{ $as->id }}">
                                                <span class="d-block font-weight-bold">{{ $as->nama_assesment }}</span>
                                                <small class="badge badge-light text-primary mt-1">{{ $as->bobot }}%</small>
                                                @if(!$as->is_active)
                                                    <span class="badge badge-secondary d-block mt-1" style="font-size:9px;">Non-Aktif</span>
                                                @endif
                                            </th>
                                        @endforeach
                                        <th class="text-center bg-dark text-white font-weight-bold no-print" style="width: 80px;">CPMK</th>
                                        <th class="text-center bg-dark text-white font-weight-bold" style="width: 120px;">Nilai Akhir (NA)</th>
                                        <th class="text-center bg-dark text-white font-weight-bold" style="width: 80px;">NH</th>
                                        <th class="text-center bg-dark text-white font-weight-bold no-print" style="width: 220px;">Aksi</th>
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
                                                $nilaiSum   = 0;
                                                $nilaiCount = 0;
                                            @endphp
                                            @foreach($assesments as $as)
                                                @php
                                                    $val = $mhsGrades[$as->id] ?? null;
                                                    if ($val !== null && $as->is_active) {
                                                        $nilaiSum += $val;
                                                        $nilaiCount++;
                                                    }
                                                @endphp
                                                <td class="p-1 assesment-col-{{ $as->id }} {{ !$as->is_active ? 'assesment-inactive' : '' }}">
                                                    <input type="number"
                                                           name="nilai[{{ $mhs->nim }}][{{ $as->id }}]"
                                                           step="0.01"
                                                           min="0"
                                                           max="100"
                                                           class="form-control form-control-sm text-center grade-input"
                                                           value="{{ $val }}"
                                                           data-weight="{{ $as->bobot }}"
                                                           data-active="{{ $as->is_active ? '1' : '0' }}"
                                                           data-var-name="{{ preg_replace('/[^A-Z0-9_]/i', '_', strtoupper($as->nama_assesment)) }}"
                                                           placeholder="-"
                                                           readonly disabled
                                                           style="font-weight: 500; border-radius: 4px; border: 1px solid #cbd5e1; background-color: #f8fafc;">
                                                </td>
                                            @endforeach
                                            {{-- CPMK button column --}}
                                            <td class="text-center no-print">
                                                <button type="button" class="btn btn-sm btn-outline-info btn-cpmk"
                                                        data-nim="{{ $mhs->nim }}"
                                                        data-matkul="{{ $selectedMatkul }}"
                                                        data-nama="{{ $mhs->nama }}"
                                                        style="border-radius: 12px; font-size: 11px; padding: 2px 10px;">
                                                    CPMK
                                                </button>
                                            </td>
                                            @php
                                                $finalNa = isset($existingFinalGrades[$mhs->nim]) ? $existingFinalGrades[$mhs->nim] : ($nilaiCount > 0 ? ($nilaiSum / $nilaiCount) : null);
                                                $savedNh = $existingNhGrades[$mhs->nim] ?? '';
                                            @endphp
                                            <td class="text-center bg-light-extra font-weight-bold text-dark fs-5 na-value">
                                                {{ $finalNa !== null ? number_format($finalNa, 2) : '-' }}
                                            </td>
                                            <td class="text-center p-1">
                                                <select name="nh[{{ $mhs->nim }}]" disabled class="form-control form-control-sm text-center nh-select" style="font-weight: 700; border-radius: 4px; min-width: 65px; background-color: #f8fafc;">
                                                    <option value="">-</option>
                                                    @foreach(['A', 'A-', 'B+', 'B', 'B-', 'C+', 'C', 'D', 'E'] as $grade)
                                                        <option value="{{ $grade }}" {{ $savedNh == $grade ? 'selected' : '' }}>{{ $grade }}</option>
                                                    @endforeach
                                                </select>
                                            </td>
                                            {{-- KOLOM AKSI --}}
                                            <td class="text-center p-1 no-print">
                                                <button type="button" class="btn btn-sm btn-info text-white btn-detail-nilai btn-rounded shadow-sm px-2 py-1 mr-1"
                                                        data-nim="{{ $mhs->nim }}" data-nama="{{ $mhs->nama }}" style="font-size: 11px;">
                                                    <i class="fas fa-eye"></i> Detail Ujian
                                                </button>
                                                <button type="button" class="btn btn-sm btn-warning text-dark btn-recalculate-single btn-rounded shadow-sm px-2 py-1 mr-1"
                                                        data-nim="{{ $mhs->nim }}" data-nama="{{ $mhs->nama }}" data-prodi="{{ $selectedProgram }}" data-tahun="{{ $tahunAjaran }}" style="font-size: 11px;"
                                                        title="Hitung Ulang (Recalculate) CPL & CPMK Mahasiswa ini">
                                                    <i class="fas fa-sync-alt"></i> Reload OBE
                                                </button>
                                                <a href="{{ route('hasil.show', [$mhs->nim, 'from' => 'nilai_assesment']) }}"
                                                   class="btn btn-sm btn-success text-white btn-rounded shadow-sm px-2 py-1" style="font-size: 11px;">
                                                    <i class="fas fa-chart-pie"></i> Portofolio CPL
                                                </a>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>

                    @elseif($selectedProgram && $selectedMatkul)
                        <div class="alert alert-warning text-center border-0 p-4" style="border-radius: 8px;">
                            <i class="fas fa-exclamation-triangle text-warning mb-2" style="font-size: 2rem;"></i>
                            <h5 class="font-weight-bold text-dark">Data Mahasiswa Tidak Ditemukan</h5>
                            <p class="text-muted mb-0">Tidak ada mahasiswa yang terdaftar pada mata kuliah ini di SIAKAD untuk tahun ajaran yang dipilih.</p>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>

{{-- MODAL 1: Nilai Berlaku --}}
<div class="modal fade" id="modalNilaiBerlaku" tabindex="-1" role="dialog">
    <div class="modal-dialog modal-dialog-centered modal-lg" role="document">
        <div class="modal-content" style="border-radius: 12px;">
            <div class="modal-header bg-secondary text-white" style="border-radius: 12px 12px 0 0;">
                <h5 class="modal-title"><i class="fas fa-toggle-on mr-2"></i> FORM NILAI BERLAKU</h5>
                <button type="button" class="close text-white" data-dismiss="modal" data-bs-dismiss="modal"><span>&times;</span></button>
            </div>
            <div class="modal-body">
                <div class="card mb-3">
                    <div class="card-header font-weight-bold">Lingkup Akademis</div>
                    <div class="card-body py-2">
                        @php
                            $curMk = optional(\App\Models\Matkul::find($selectedMatkul));
                        @endphp
                        <table class="table table-sm table-borderless mb-0">
                            <tr>
                                <td style="width: 150px;">Kode MK</td>
                                <td style="width: 10px;">:</td>
                                <td class="font-weight-bold">{{ $curMk->kode_mk ?? '-' }}</td>
                            </tr>
                            <tr>
                                <td>Mata Kuliah</td>
                                <td>:</td>
                                <td class="font-weight-bold">{{ $curMk->nama_mk ?? '-' }}</td>
                            </tr>
                            <tr>
                                <td>Kelas</td>
                                <td>:</td>
                                <td class="font-weight-bold">{{ $selectedKelas ?? 'Semua Kelas' }}</td>
                            </tr>
                            <tr>
                                <td>Tahun Akademik</td>
                                <td>:</td>
                                <td class="font-weight-bold">{{ $tahunAjaran }}</td>
                            </tr>
                        </table>
                    </div>
                </div>

                <div class="table-responsive">
                    <table class="table table-bordered table-striped align-middle">
                        <thead class="bg-primary text-white text-center">
                            <tr>
                                <th style="width: 50px;">NO</th>
                                <th>ASSESSMENT</th>
                                <th>KODE</th>
                                <th>STATUS</th>
                            </tr>
                        </thead>
                        <tbody id="assesmentToggleList">
                            @if(!empty($assesments))
                                @php $index = 1; @endphp
                                @foreach($assesments as $as)
                                    @php
                                        $bobotMapping = \App\Models\BobotAssesment::with('subcpmks')->where('id_assesment', $as->id)->first();
                                        $subCpmkKode = $bobotMapping && $bobotMapping->subcpmks ? $bobotMapping->subcpmks->kode_sub_cpmk : '-';
                                    @endphp
                                    <tr id="toggle-row-{{ $as->id }}">
                                        <td class="text-center">{{ $index++ }}</td>
                                        <td class="text-center font-weight-bold">{{ $as->nama_assesment }}</td>
                                        <td class="text-center">{{ $subCpmkKode }}</td>
                                        <td class="text-center status-cell">
                                            <span class="font-weight-bold {{ $as->is_active ? 'text-success' : 'text-danger' }}">
                                                {{ $as->is_active ? 'Aktif' : 'Non-Aktif' }}
                                            </span>
                                        </td>
                                    </tr>
                                @endforeach
                            @else
                                <tr>
                                    <td colspan="4" class="text-center text-muted">Pilih mata kuliah terlebih dahulu.</td>
                                </tr>
                            @endif
                        </tbody>
                    </table>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary btn-rounded" data-dismiss="modal" data-bs-dismiss="modal">Tutup</button>
            </div>
        </div>
    </div>
</div>

{{-- MODAL 2: Set Rumus --}}
<div class="modal fade" id="modalSetRumus" tabindex="-1" role="dialog">
    <div class="modal-dialog modal-dialog-centered modal-lg" role="document">
        <div class="modal-content" style="border-radius: 12px;">
            <div class="modal-header bg-primary text-white" style="border-radius: 12px 12px 0 0;">
                <h5 class="modal-title"><i class="fas fa-calculator mr-2"></i> Form Rumus Nilai Akhir</h5>
                <button type="button" class="close text-white" data-dismiss="modal" data-bs-dismiss="modal"><span>&times;</span></button>
            </div>
            <div class="modal-body">
                <div class="alert alert-info border-0" style="border-radius: 8px;">
                    <strong>Petunjuk:</strong> Rumus kustom yang dikonfigurasi untuk mata kuliah ini:
                </div>
                <div class="form-group">
                    <label class="font-weight-bold">Rumus Nilai Akhir (NA):</label>
                    <input type="text" readonly class="form-control font-weight-bold" value="{{ $rumusKustom ?? 'Rata-rata Otomatis' }}" style="font-family: monospace; font-size: 15px;">
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary btn-rounded" data-dismiss="modal" data-bs-dismiss="modal">Tutup</button>
            </div>
        </div>
    </div>
</div>

{{-- MODAL 3: Detail Capaian CPMK Mahasiswa --}}
<div class="modal fade" id="modalCpmkDetail" tabindex="-1" role="dialog">
    <div class="modal-dialog modal-dialog-centered modal-lg" role="document">
        <div class="modal-content" style="border-radius: 12px;">
            <div class="modal-header bg-info text-white" style="border-radius: 12px 12px 0 0;">
                <h5 class="modal-title"><i class="fas fa-chart-pie mr-2"></i> Capaian CPMK Mahasiswa</h5>
                <button type="button" class="close text-white" data-dismiss="modal" data-bs-dismiss="modal"><span>&times;</span></button>
            </div>
            <div class="modal-body">
                <p id="cpmkMahasiswaNama" class="font-weight-bold text-dark mb-3"></p>
                <div id="cpmkDetailContent" class="text-center text-muted">
                    <i class="fas fa-spinner fa-spin fa-2x"></i> Memuat data...
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary btn-rounded" data-dismiss="modal" data-bs-dismiss="modal">Tutup</button>
            </div>
        </div>
    </div>
</div>

{{-- MODAL 4: Detail Ujian Mahasiswa (Rincian Nilai) --}}
<div class="modal fade" id="modalDetailNilai" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered" role="document">
        <div class="modal-content border-0 shadow-lg" style="border-radius: 12px;">
            <div class="modal-header bg-info text-white" style="border-top-left-radius: 12px; border-top-right-radius: 12px;">
                <h5 class="modal-title font-weight-bold"><i class="fas fa-user-graduate mr-2"></i> Rincian Nilai Ujian - <span id="lblStudentName"></span></h5>
                <button type="button" class="close text-white" data-dismiss="modal" data-bs-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body p-4">
                <div id="modalAlertPlaceholder"></div>
                
                {{-- View 1: List Mata Kuliah --}}
                <div id="wrapperCourseList">
                    <h6 class="font-weight-bold mb-3 text-muted">Daftar Mata Kuliah Terdaftar Nilai:</h6>
                    <div class="table-responsive" style="border: 1px solid #e9ecef; border-radius: 8px;">
                        <table class="table table-striped table-bordered mb-0 align-middle" id="tblStudentCourses">
                            <thead class="bg-light">
                                <tr>
                                    <th>Kode MK</th>
                                    <th>Nama Mata Kuliah</th>
                                    <th class="text-center" style="width: 180px;">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <!-- Dinamis -->
                            </tbody>
                        </table>
                    </div>
                </div>

                {{-- View 2: List Detail Nilai per Mata Kuliah --}}
                <div id="wrapperGradeDetails" style="display: none;">
                    <div class="d-flex align-items-center justify-content-between mb-3">
                        <button type="button" class="btn btn-sm btn-outline-secondary btn-rounded" id="btnBackToCourses">
                            <i class="fas fa-arrow-left"></i> Kembali ke Daftar Matkul
                        </button>
                        <h6 class="font-weight-bold mb-0 text-dark">Detail Nilai: <span id="lblSelectedCourse"></span></h6>
                    </div>
                    <div class="table-responsive" style="border: 1px solid #e9ecef; border-radius: 8px;">
                        <table class="table table-striped table-bordered mb-0 align-middle" id="tblCourseGrades">
                            <thead class="bg-light">
                                <tr>
                                    <th>Nama Assessment</th>
                                    <th class="text-center" style="width: 120px;">Nilai</th>
                                    <th class="text-center" style="width: 150px;">Tahun Ajaran</th>
                                    <th class="text-center" style="width: 100px;">Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <!-- Dinamis -->
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
            <div class="modal-footer bg-light" style="border-bottom-left-radius: 12px; border-bottom-right-radius: 12px;">
                <button type="button" class="btn btn-secondary btn-rounded" data-dismiss="modal" data-bs-dismiss="modal">Tutup</button>
            </div>
        </div>
    </div>
</div>

{{-- Toast Notification --}}
<div id="toastMsg" class="toast align-items-center text-white border-0" role="alert" style="display:none; opacity: 1;">
    <div class="d-flex">
        <div class="toast-body" id="toastText"></div>
    </div>
</div>

{{-- Scripts --}}
<script src="https://cdn.sheetjs.com/xlsx-latest/package/dist/xlsx.full.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script>
const MATKUL_ID       = '{{ $selectedMatkul }}';
const PROGRAM_ID      = '{{ $selectedProgram }}';
const CSRF_TOKEN      = '{{ csrf_token() }}';
const RUMUS_KUSTOM    = @json($rumusKustom ?? '');
const CPMK_MAPPING    = @json($cpmkMappingData ?? []);
const SKALA_NILAI     = @json($skalaNilaiList ?? []);
const isGradingLocked = {{ \App\Models\Setting::getByKey('status_pengisian_nilai', 'Buka') === 'Kunci' ? 'true' : 'false' }};

function showToast(msg, color='#28a745') {
    const $t = $('#toastMsg');
    $('#toastText').text(msg);
    $t.css({'background-color': color, 'display': 'flex'});
    setTimeout(() => $t.fadeOut(), 3000);
}

// Filter Dropdown Logic
$(document).ready(function() {
    $('#program_id').on('change', function() {
        const programId = $(this).val();
        const ta = $('select[name="tahun_ajaran"]').val();
        
        $('#id_matkul').html('<option value="">Memuat mata kuliah...</option>').prop('disabled', true);
        $('#kelas').html('<option value="">Pilih Mata Kuliah Terlebih Dahulu</option>').prop('disabled', true);
        
        if (programId) {
            $.ajax({
                url: '/get-matkul-by-prodi-active/' + programId + '?tahun_ajaran=' + encodeURIComponent(ta),
                type: 'GET',
                success: function(response) {
                    let opts = '<option value="">Pilih Mata Kuliah</option>';
                    response.forEach(mk => { opts += `<option value="${mk.id}">${mk.kode_mk} - ${mk.nama_mk}</option>`; });
                    $('#id_matkul').html(opts).prop('disabled', false);
                },
                error: () => { 
                    alert('Gagal memuat Mata Kuliah.');
                    $('#id_matkul').html('<option value="">Pilih Mata Kuliah</option>').prop('disabled', false);
                }
            });
        } else {
            $('#id_matkul').html('<option value="">Pilih Mata Kuliah</option>').prop('disabled', true);
        }
    });

    $('#id_matkul').on('change', function() {
        const idMatkul = $(this).val();
        const ta = $('select[name="tahun_ajaran"]').val();
        
        $('#kelas').html('<option value="">Memuat kelas...</option>').prop('disabled', true);
        
        if (idMatkul) {
            $.ajax({
                url: '/get-kelas-by-matkul-active/' + idMatkul + '?tahun_ajaran=' + encodeURIComponent(ta),
                type: 'GET',
                success: function(response) {
                    let opts = '<option value="">Semua Kelas</option>';
                    response.forEach(cls => { 
                        const id = cls.id || cls;
                        const name = cls.name || cls;
                        opts += `<option value="${id}">Kelas ${name}</option>`; 
                    });
                    $('#kelas').html(opts).prop('disabled', false);
                },
                error: () => {
                    alert('Gagal memuat Kelas.');
                    $('#kelas').html('<option value="">Semua Kelas</option>').prop('disabled', false);
                }
            });
        } else {
            $('#kelas').html('<option value="">Pilih Mata Kuliah Terlebih Dahulu</option>').prop('disabled', true);
        }
    });
});

// Export Excel
document.getElementById('btnExportExcel')?.addEventListener('click', function() {
    if (!MATKUL_ID || !PROGRAM_ID) { alert('Pilih mata kuliah dan prodi terlebih dahulu.'); return; }
    const table = document.getElementById('gradeTable');
    if (!table) return;

    const wb = XLSX.utils.book_new();
    const data = [];

    const headerCells = table.querySelectorAll('thead tr th');
    const headerRow = [];
    const colCount = headerCells.length;
    headerCells.forEach((th, i) => {
        if (i < colCount - 4) headerRow.push(th.innerText.trim().split('\n')[0]);
    });
    data.push(headerRow);

    table.querySelectorAll('tbody tr').forEach(tr => {
        const cells = tr.querySelectorAll('td');
        const row = [];
        cells.forEach((td, i) => {
            if (i < colCount - 4) {
                const inp = td.querySelector('input');
                row.push(inp ? (inp.value || '') : td.innerText.trim());
            }
        });
        data.push(row);
    });

    const ws = XLSX.utils.aoa_to_sheet(data);
    XLSX.utils.book_append_sheet(wb, ws, 'Nilai');
    XLSX.writeFile(wb, 'Ringkasan_Nilai_MK_' + MATKUL_ID + '.xlsx');
    showToast('File Excel berhasil diunduh!', '#28a745');
});

// Realtime CPMK & Calculations
function calculateStudentCpmkRealtime(row) {
    if (!CPMK_MAPPING || CPMK_MAPPING.length === 0) return null;
    const cpmkResults = [];
    CPMK_MAPPING.forEach(cpmk => {
        let totalSubCpmkScore = 0, countSubCpmkWithScore = 0;
        if (cpmk.subs && cpmk.subs.length > 0) {
            cpmk.subs.forEach(sub => {
                let totalWeightedGrade = 0, totalWeight = 0;
                if (sub.bobots && sub.bobots.length > 0) {
                    sub.bobots.forEach(b => {
                        const inp = row.find(`input[name*="[${b.id_assesment}]"]`);
                        if (inp.length > 0 && inp.attr('data-active') == '1') {
                            const rawVal = inp.val();
                            const val = parseFloat(rawVal);
                            if (!isNaN(val) && rawVal !== '') {
                                totalWeightedGrade += (val * b.bobot);
                                totalWeight += b.bobot;
                            }
                        }
                    });
                }
                if (totalWeight > 0) {
                    totalSubCpmkScore += (totalWeightedGrade / totalWeight);
                    countSubCpmkWithScore++;
                }
            });
        }
        if (countSubCpmkWithScore === 0) {
            let totalRowVal = 0, countRowVal = 0;
            row.find('input.nilai-input').each(function() {
                if ($(this).attr('data-active') == '1') {
                    const rawVal = $(this).val();
                    const val = parseFloat(rawVal);
                    if (!isNaN(val) && rawVal !== '') {
                        totalRowVal += val;
                        countRowVal++;
                    }
                }
            });
            if (countRowVal > 0) {
                totalSubCpmkScore = (totalRowVal / countRowVal);
                countSubCpmkWithScore = 1;
            }
        }
        const finalCpmkScore = countSubCpmkWithScore > 0 ? (totalSubCpmkScore / countSubCpmkWithScore) : null;
        cpmkResults.push({
            kode_cpmk: cpmk.kode_cpmk,
            deskripsi: cpmk.deskripsi,
            nilai_cpmk: finalCpmkScore !== null ? Math.round(finalCpmkScore * 100) / 100 : null
        });
    });
    return cpmkResults;
}

// Modal CPMK Radar Chart
let cpmkChartInstance = null;

function renderCpmkModal(nim, nama, cpmkScores) {
    $('#cpmkMahasiswaNama').html(`<strong>Mahasiswa:</strong> ${nama} (${nim})`);
    let tableHtml = `
        <div class="card shadow-sm border-0 mb-3" style="border-radius: 8px; overflow: hidden;">
            <div class="card-header text-white font-weight-bold" style="background-color: #0f4c81;">
                <i class="fas fa-list-alt mr-1"></i> DATA CPMK MAHASISWA
            </div>
            <div class="table-responsive">
                <table class="table table-bordered table-striped mb-0 align-middle">
                    <thead class="text-white" style="background-color: #1e3a8a;">
                        <tr>
                            <th class="text-center" style="width: 50px;">No</th>
                            <th>CPMK</th>
                            <th class="text-center" style="width: 140px;">Nilai</th>
                        </tr>
                    </thead>
                    <tbody>`;
    let chartLabels = [];
    let chartValues = [];

    if (!cpmkScores || cpmkScores.length === 0) {
        tableHtml += `<tr><td colspan="3" class="text-center text-muted py-3">Belum ada data CPMK atau pemetaan bobot assessment untuk mata kuliah ini.</td></tr>`;
    } else {
        cpmkScores.forEach((c, idx) => {
            const valStr = c.nilai_cpmk !== null && c.nilai_cpmk !== undefined ? parseFloat(c.nilai_cpmk).toFixed(2) : '-';
            const valNum = c.nilai_cpmk !== null && c.nilai_cpmk !== undefined ? parseFloat(c.nilai_cpmk) : 0;
            tableHtml += `
                <tr>
                    <td class="text-center font-weight-bold">${idx + 1}</td>
                    <td>
                        <strong class="text-dark d-block">${c.kode_cpmk}</strong>
                        <small class="text-muted">${c.deskripsi || ''}</small>
                    </td>
                    <td class="text-center font-weight-bold text-primary" style="font-size: 15px;">${valStr}</td>
                </tr>`;
            chartLabels.push(c.kode_cpmk || `CPMK-${idx+1}`);
            chartValues.push(valNum);
        });
    }

    tableHtml += `</tbody></table></div></div>`;

    if (cpmkScores && cpmkScores.length > 0) {
        tableHtml += `
            <div class="card shadow-sm border-0" style="border-radius: 8px;">
                <div class="card-header font-weight-bold text-dark bg-light">
                    <i class="fas fa-chart-area text-info mr-1"></i> CPMK Mahasiswa
                </div>
                <div class="card-body p-3">
                    <div style="position: relative; height: 320px; width: 100%;">
                        <canvas id="modalRadarChart"></canvas>
                    </div>
                </div>
            </div>`;
    }

    $('#cpmkDetailContent').html(tableHtml);
    $('#modalCpmkDetail').modal('show');

    if (cpmkScores && cpmkScores.length > 0) {
        setTimeout(() => {
            const canvas = document.getElementById('modalRadarChart');
            if (!canvas) return;
            const ctx = canvas.getContext('2d');
            if (cpmkChartInstance) cpmkChartInstance.destroy();

            const isBarChart = chartLabels.length < 3;
            const chartType  = isBarChart ? 'bar' : 'radar';

            const barColors = [
                'rgba(15, 76, 129, 0.85)',
                'rgba(40, 167, 69, 0.85)',
                'rgba(255, 193, 7, 0.85)'
            ];

            const chartData = {
                labels: chartLabels,
                datasets: [{
                    label: 'Nilai CPMK',
                    data: chartValues,
                    backgroundColor: isBarChart ? barColors.slice(0, chartLabels.length) : 'rgba(15, 76, 129, 0.25)',
                    borderColor: isBarChart ? '#0f4c81' : '#0f4c81',
                    borderWidth: 2,
                    borderRadius: isBarChart ? 8 : 0,
                    barThickness: isBarChart ? Math.min(60, Math.max(30, 120 / chartLabels.length)) : undefined,
                    pointBackgroundColor: '#0f4c81',
                    pointBorderColor: '#fff',
                    pointRadius: 5
                }]
            };

            const chartOptions = isBarChart ? {
                responsive: true,
                maintainAspectRatio: false,
                scales: {
                    y: {
                        min: 0,
                        max: 100,
                        ticks: { stepSize: 20 },
                        grid: { color: '#e9ecef' }
                    },
                    x: {
                        grid: { display: false },
                        ticks: { font: { size: 12, weight: 'bold' } }
                    }
                },
                plugins: {
                    legend: { display: false }
                }
            } : {
                responsive: true,
                maintainAspectRatio: false,
                scales: {
                    r: {
                        min: 0,
                        max: 100,
                        ticks: { stepSize: 20 },
                        pointLabels: { font: { size: 12, weight: 'bold' } }
                    }
                },
                plugins: {
                    legend: { display: false }
                }
            };

            cpmkChartInstance = new Chart(ctx, {
                type: chartType,
                data: chartData,
                options: chartOptions
            });
        }, 200);
    }
}

$(document).on('click', '.btn-cpmk', function() {
    const row    = $(this).closest('tr');
    const nim    = $(this).data('nim');
    const matkul = $(this).data('matkul');
    const nama   = $(this).data('nama');

    const localScores = calculateStudentCpmkRealtime(row);
    if (localScores && localScores.length > 0) {
        renderCpmkModal(nim, nama, localScores);
    } else {
        $('#cpmkMahasiswaNama').html(`<strong>Mahasiswa:</strong> ${nama} (${nim})`);
        $('#cpmkDetailContent').html('<div class="text-center py-4"><i class="fas fa-spinner fa-spin fa-2x text-info"></i><p class="mt-2 text-muted">Memuat data CPMK...</p></div>');
        $('#modalCpmkDetail').modal('show');

        $.ajax({
            url: '/get-cpmk-scores/' + nim + '/' + matkul,
            type: 'GET',
            success: function(res) { renderCpmkModal(nim, nama, res.cpmk_scores || []); },
            error: () => { $('#cpmkDetailContent').html('<div class="alert alert-danger">Gagal memuat data CPMK.</div>'); }
        });
    }
});

// Modal Detail Ujian Mahasiswa Logic
let activeNim = null;
let gradesGroupedByCourse = {};

$(document).on('click', '.btn-detail-nilai', function() {
    const nim = $(this).data('nim');
    const nama = $(this).data('nama');
    activeNim = nim;

    $('#lblStudentName').text(`${nim} - ${nama}`);
    $('#modalAlertPlaceholder').empty();
    $('#wrapperCourseList').show();
    $('#wrapperGradeDetails').hide();

    loadStudentGrades(nim);
    $('#modalDetailNilai').modal('show');
});

function loadStudentGrades(nim) {
    $('#tblStudentCourses tbody').html('<tr><td colspan="3" class="text-center">Memuat daftar mata kuliah...</td></tr>');
    $.get(`/get-student-grades-detail/${nim}`, function(response) {
        gradesGroupedByCourse = {};
        if (!response || response.length === 0) {
            $('#tblStudentCourses tbody').html('<tr><td colspan="3" class="text-center text-muted py-3">Mahasiswa ini belum memiliki riwayat nilai assessment.</td></tr>');
            return;
        }
        response.forEach(item => {
            if (item && item.assesment && item.assesment.matkuls) {
                const matkulId = item.assesment.id_matkul;
                if (matkulId) {
                    if (!gradesGroupedByCourse[matkulId]) {
                        gradesGroupedByCourse[matkulId] = {
                            kode_mk: item.assesment.matkuls.kode_mk || 'N/A',
                            nama_mk: item.assesment.matkuls.nama_mk || 'N/A',
                            grades: []
                        };
                    }
                    gradesGroupedByCourse[matkulId].grades.push(item);
                }
            }
        });
        renderCourseList();
    });
}

function renderCourseList() {
    let rows = '';
    const courseIds = Object.keys(gradesGroupedByCourse);
    if (courseIds.length === 0) {
        rows = '<tr><td colspan="3" class="text-center text-muted py-3">Tidak ada mata kuliah aktif yang dinilai.</td></tr>';
        $('#tblStudentCourses tbody').html(rows);
        $('#wrapperCourseList').show();
        $('#wrapperGradeDetails').hide();
        return;
    }
    courseIds.forEach(id => {
        const course = gradesGroupedByCourse[id];
        rows += `<tr>
            <td><strong class="text-dark">${course.kode_mk}</strong></td>
            <td>${course.nama_mk}</td>
            <td class="text-center">
                <button type="button" class="btn btn-sm btn-info text-white btn-view-course-grades btn-rounded" data-id="${id}">
                    <i class="fas fa-list-ul"></i> Lihat Rincian (${course.grades.length} Nilai)
                </button>
            </td>
        </tr>`;
    });
    $('#tblStudentCourses tbody').html(rows);
}

$(document).on('click', '.btn-view-course-grades', function() {
    const matkulId = $(this).data('id');
    const course = gradesGroupedByCourse[matkulId];
    if (!course) return;

    $('#lblSelectedCourse').text(`${course.kode_mk} - ${course.nama_mk}`);
    let rows = '';
    course.grades.forEach(item => {
        const assessmentName = item.assesment ? item.assesment.nama_assesment : '-';
        rows += `<tr data-id="${item.id}" data-matkul-id="${matkulId}">
            <td><strong class="text-dark">${assessmentName}</strong></td>
            <td class="text-center font-weight-bold text-dark">${item.nilai}</td>
            <td class="text-center">${item.tahun_ajaran}</td>
            <td class="text-center">
                <span class="badge badge-success text-white font-weight-bold px-2 py-1" style="background-color: #28a745 !important;">
                    <i class="fas fa-check-circle mr-1"></i> Tersimpan
                </span>
            </td>
        </tr>`;
    });
    $('#tblCourseGrades tbody').html(rows);
    $('#wrapperCourseList').hide();
    $('#wrapperGradeDetails').fadeIn(200);
});

$('#btnBackToCourses').on('click', function() {
    $('#wrapperGradeDetails').hide();
    $('#wrapperCourseList').fadeIn(200);
});

// Recalculate Single Mahasiswa
$(document).on('click', '.btn-recalculate-single', function() {
    const btn = $(this);
    const nim = btn.data('nim');
    const nama = btn.data('nama');
    const prodi = btn.data('prodi');
    const tahun = btn.data('tahun');
    const originalHtml = btn.html();

    btn.html('<i class="fas fa-spinner fa-spin"></i>').prop('disabled', true);

    $.ajax({
        url: "{{ route('nilai_assesment.recalculate') }}",
        type: "POST",
        data: {
            _token: "{{ csrf_token() }}",
            nim: nim,
            program_id: prodi,
            tahun_ajaran: tahun
        },
        success: function(res) {
            btn.html(originalHtml).prop('disabled', false);
            if(res.success) {
                if (typeof Swal !== 'undefined') {
                    Swal.fire('Berhasil!', res.message, 'success');
                } else {
                    alert(res.message);
                }
            } else {
                alert(res.message || 'Gagal menghitung ulang.');
            }
        },
        error: function(err) {
            btn.html(originalHtml).prop('disabled', false);
            alert('Terjadi kesalahan server saat recalculate.');
        }
    });
});

// Recalculate All Mahasiswa
$(document).on('click', '.btn-recalculate-all', function() {
    const btn = $(this);
    const prodi = btn.data('prodi');
    const tahun = btn.data('tahun');
    const originalHtml = btn.html();

    if(!prodi) {
        alert('Silakan pilih Program Studi terlebih dahulu.');
        return;
    }

    if(!confirm('Hitung ulang (recalculate) nilai CPL & CPMK portofolio untuk SELURUH mahasiswa di prodi ini?')) return;

    btn.html('<i class="fas fa-spinner fa-spin mr-1"></i> Memproses...').prop('disabled', true);

    $.ajax({
        url: "{{ route('nilai_assesment.recalculate') }}",
        type: "POST",
        data: {
            _token: "{{ csrf_token() }}",
            program_id: prodi,
            tahun_ajaran: tahun
        },
        success: function(res) {
            btn.html(originalHtml).prop('disabled', false);
            if(res.success) {
                if (typeof Swal !== 'undefined') {
                    Swal.fire('Berhasil!', res.message, 'success');
                } else {
                    alert(res.message);
                }
            } else {
                alert(res.message || 'Gagal menghitung ulang.');
            }
        },
        error: function(err) {
            btn.html(originalHtml).prop('disabled', false);
            alert('Terjadi kesalahan server saat recalculate.');
        }
    });
});
</script>
@endsection
