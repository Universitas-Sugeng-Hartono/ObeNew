@extends('layout.home')
@section('inti')
<div class="page-breadcrumb">
    <div class="row">
        <div class="col-12">
            <div class="d-flex align-items-center">
                <h4 class="page-title text-dark font-weight-bold">Nilai & Portofolio Mahasiswa</h4>
            </div>
        </div>
    </div>
</div>

<style>
@media print {
    .page-breadcrumb, .navbar, .sidebar, .page-wrapper > .page-sidebar,
    #filterForm, .alert, .btn, .no-print { display: none !important; }
    .print-only { display: block !important; }
    body, .page-wrapper, .page-content, .container-fluid, .card, .card-body {
        padding: 0 !important; margin: 0 !important; border: none !important; box-shadow: none !important;
    }
    table { font-size: 10px; }
    th, td { padding: 4px 6px !important; }
}
.print-only { display: none; }
.bg-light-extra { background-color: #f8fafc !important; }
.align-middle { vertical-align: middle !important; }
.assesment-inactive input { background-color: #f0f0f0 !important; color: #aaa !important; pointer-events: none; }
.assesment-inactive th { opacity: 0.5; text-decoration: line-through; }
#toastMsg { position: fixed; bottom: 30px; right: 30px; z-index: 9999; min-width: 260px; border-radius: 8px; }
</style>

<div class="px-3 px-md-4 mt-3">
    <div class="row">
        <div class="col-12">
            <div class="card shadow-sm border-0" style="border-radius: 12px;">
                <div class="card-body p-4">

                    {{-- ===================== FILTER FORM ===================== --}}
                    <h5 class="text-dark font-weight-bold mb-3"><i class="fas fa-filter text-info mr-1"></i> Pilih Kelas & Mata Kuliah</h5>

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

                    <form method="GET" action="{{ route('nilai_assesment.index') }}" id="filterForm">
                        <div class="row mb-3">
                            <div class="col-md-2">
                                <label class="small font-weight-bold text-muted text-uppercase">Tahun Ajaran</label>
                                <select name="tahun_ajaran" class="form-control" required style="border-radius: 6px;" onchange="this.form.submit()">
                                    @foreach ($academicYears as $year)
                                        @php $yearName = is_array($year) ? $year['name'] : $year->name; @endphp
                                        <option value="{{ $yearName }}" {{ $tahunAjaran == $yearName ? 'selected' : '' }}>{{ $yearName }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-2">
                                <label class="small font-weight-bold text-muted text-uppercase">Semester</label>
                                <select name="semester" class="form-control" style="border-radius: 6px;" onchange="this.form.submit()">
                                    <option value="">Semua Sem.</option>
                                    @for($i = 1; $i <= 10; $i++)
                                        <option value="{{ $i }}" {{ request('semester') == $i ? 'selected' : '' }}>Semester {{ $i }}</option>
                                    @endfor
                                </select>
                            </div>
                            <div class="col-md-2">
                                <label class="small font-weight-bold text-muted text-uppercase">Program Studi</label>
                                <select id="program_id" name="program_id" class="form-control" required style="border-radius: 6px;">
                                    <option value="">Pilih Prodi</option>
                                    @foreach ($programs as $prog)
                                        <option value="{{ $prog->ID_PRODI }}" {{ $selectedProgram == $prog->ID_PRODI ? 'selected' : '' }}>
                                            {{ $prog->NAMA_PRODI }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label class="small font-weight-bold text-muted text-uppercase">Mata Kuliah</label>
                                <select id="id_matkul" name="id_matkul" class="form-control" required style="border-radius: 6px;" {{ empty($selectedProgram) ? 'disabled' : '' }}>
                                    <option value="">Pilih Mata Kuliah</option>
                                    @foreach ($matkuls as $mk)
                                        <option value="{{ $mk->id }}" {{ $selectedMatkul == $mk->id ? 'selected' : '' }}>
                                            {{ $mk->kode_mk }} - {{ $mk->nama_mk }}{{ !empty($mk->semester) ? ' (Semester ' . $mk->semester . ')' : '' }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-2">
                                <label class="small font-weight-bold text-muted text-uppercase">Kelas</label>
                                <select id="kelas" name="kelas" class="form-control" style="border-radius: 6px;" {{ empty($selectedMatkul) ? 'disabled' : '' }}>
                                    @if(empty($selectedMatkul))
                                        <option value="">Pilih MK Dahulu</option>
                                    @else
                                        <option value="">Semua Kelas</option>
                                        @foreach ($classes as $cls)
                                            @php
                                                $clsId = is_array($cls) ? ($cls['id'] ?? $cls) : $cls;
                                                $clsRawName = is_array($cls) ? ($cls['name'] ?? $cls) : $cls;
                                                $clsLabel = \Illuminate\Support\Str::startsWith(strtolower($clsRawName), 'kelas') ? $clsRawName : 'Kelas ' . $clsRawName;
                                            @endphp
                                            <option value="{{ $clsId }}" {{ $selectedKelas == $clsId ? 'selected' : '' }}>
                                                {{ $clsLabel }}
                                            </option>
                                        @endforeach
                                    @endif
                                </select>
                            </div>
                        </div>
                        <button type="submit" class="btn btn-info btn-rounded px-4 mb-2">
                            <i class="fas fa-search mr-1"></i> Tampilkan Data
                        </button>
                    </form>

                    <hr class="my-4">

                    {{-- ===================== DATA TABLE ===================== --}}
                    @if(!empty($students))
                        @php
                            $isLocked = \App\Models\Setting::getByKey('status_pengisian_nilai', 'Buka') === 'Kunci';
                        @endphp

                        @if($isLocked)
                            <div class="alert alert-danger border-0 mb-3" style="border-radius: 8px;">
                                <i class="fas fa-lock text-danger mr-2"></i>
                                <strong>Akses Dikunci:</strong> Perubahan nilai assessment untuk periode ini telah dikunci.
                            </div>
                        @endif

                        @if($selectedMatkul)
                            @php
                                $mObj = \App\Models\Matkul::find($selectedMatkul);
                                $kName = $mObj->kurikulums->NAMA_KURIKULUM ?? ($mObj->kurikulumMatkul->kurikulum->NAMA_KURIKULUM ?? null);
                            @endphp
                            @if($kName)
                                <div class="mb-3">
                                    <span class="badge px-3 py-2 text-white font-weight-bold" style="background-color: #0284c7; border: 1px solid #0369a1; border-radius: 6px; font-size: 13px;">
                                        <i class="fas fa-bookmark mr-1"></i> Kurikulum Aktif: {{ $kName }}
                                    </span>
                                </div>
                            @endif
                        @endif

                        {{-- Action Toolbar --}}
                        <div class="d-flex flex-wrap mb-3 no-print" style="gap: 8px;">
                            <a href="{{ route('nilai_assesment.create', ['program_id' => $selectedProgram, 'id_matkul' => $selectedMatkul, 'kelas' => $selectedKelas, 'tahun_ajaran' => $tahunAjaran]) }}"
                               class="btn btn-primary shadow-sm btn-rounded font-weight-bold">
                                <i class="fas fa-edit mr-1"></i> Input / Edit Nilai
                            </a>
                            <button type="button" class="btn btn-danger shadow-sm btn-rounded" onclick="window.print()">
                                <i class="fas fa-print mr-1"></i> Cetak PDF
                            </button>
                            <button type="button" class="btn btn-secondary shadow-sm btn-rounded" data-toggle="modal" data-target="#modalNilaiBerlaku">
                                <i class="fas fa-toggle-on mr-1"></i> Nilai Berlaku
                            </button>
                            @if(\App\Models\Setting::getByKey('rumus_nilai_akhir', 'obe') === 'obe')
                            <button type="button" class="btn btn-info shadow-sm btn-rounded" data-toggle="modal" data-target="#modalSetRumus">
                                <i class="fas fa-calculator mr-1"></i> Set Rumus
                            </button>
                            @endif
                            <button type="button" class="btn btn-warning shadow-sm btn-rounded btn-recalculate-all text-dark font-weight-bold"
                                    data-prodi="{{ $selectedProgram }}" data-tahun="{{ $tahunAjaran }}">
                                <i class="fas fa-sync-alt mr-1"></i> Recalculate Portofolio
                            </button>
                        </div>

                        {{-- Print Header --}}
                        <div class="print-only mb-3">
                            <h5>Daftar Nilai Mahasiswa</h5>
                            <p>Tahun Ajaran: {{ $tahunAjaran }} | Mata Kuliah: {{ optional(\App\Models\Matkul::find($selectedMatkul))->nama_mk }}</p>
                        </div>

                        {{-- Grade Table (Read-Only) --}}
                        <div class="table-responsive mb-4" style="border-radius: 8px; overflow: hidden; border: 1px solid #e9ecef;">
                            <table class="table table-striped table-bordered mb-0 align-middle" id="gradeTable">
                                <thead class="text-white" style="background: linear-gradient(135deg, #1e3a5f 0%, #2d5a87 100%);">
                                    <tr class="align-middle">
                                        <th class="text-center" style="width: 50px;">No</th>
                                        <th style="width: 130px;">NIM</th>
                                        <th>Nama Mahasiswa</th>
                                        @foreach($assesments as $as)
                                            <th class="text-center assesment-col-{{ $as->id }} {{ !$as->is_active ? 'assesment-inactive' : '' }}" style="width: 120px;">
                                                <span class="d-block font-weight-bold">{{ $as->nama_assesment }}</span>
                                                @if(!$as->is_active)
                                                    <span class="badge badge-secondary d-block mt-1" style="font-size:9px;">Non-Aktif</span>
                                                @endif
                                            </th>
                                        @endforeach
                                        <th class="text-center font-weight-bold no-print" style="width: 70px; background-color: rgba(0,0,0,0.15);">CPMK</th>
                                        <th class="text-center font-weight-bold" style="width: 100px; background-color: rgba(0,0,0,0.15);">NA</th>
                                        <th class="text-center font-weight-bold" style="width: 70px; background-color: rgba(0,0,0,0.15);">NH</th>
                                        <th class="text-center font-weight-bold no-print" style="width: 200px; background-color: rgba(0,0,0,0.15);">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($students as $index => $mhs)
                                        @php
                                            $mhsGrades = $existingGrades[$mhs->nim] ?? [];
                                            // Hitung NA dari semua assessment yang ada nilai
                                            $naSum = 0; $naCnt = 0;
                                            foreach ($assesments as $asmt) {
                                                $v = $mhsGrades[$asmt->id] ?? null;
                                                if ($v !== null) { $naSum += $v; $naCnt++; }
                                            }
                                            $finalNa = isset($existingFinalGrades[$mhs->nim]) && $existingFinalGrades[$mhs->nim] !== null
                                                ? $existingFinalGrades[$mhs->nim]
                                                : ($naCnt > 0 ? ($naSum / $naCnt) : null);

                                            $savedNh = $existingNhGrades[$mhs->nim] ?? '';
                                            // Auto-set NH dari NA jika belum ada
                                            if ($finalNa !== null && empty($savedNh)) {
                                                if ($finalNa >= 85)     $savedNh = 'A';
                                                elseif ($finalNa >= 80) $savedNh = 'A-';
                                                elseif ($finalNa >= 75) $savedNh = 'B+';
                                                elseif ($finalNa >= 65) $savedNh = 'B';
                                                elseif ($finalNa >= 60) $savedNh = 'C';
                                                elseif ($finalNa >= 45) $savedNh = 'D';
                                                else                    $savedNh = 'E';
                                            }
                                        @endphp
                                        <tr>
                                            <td class="text-center">{{ $index + 1 }}</td>
                                            <td><strong class="text-dark">{{ $mhs->nim }}</strong></td>
                                            <td class="text-dark">{{ $mhs->nama }}</td>
                                            @foreach($assesments as $as)
                                                @php $val = $mhsGrades[$as->id] ?? null; @endphp
                                                <td class="text-center assesment-col-{{ $as->id }} {{ !$as->is_active ? 'assesment-inactive' : '' }}">
                                                    <span class="font-weight-bold {{ $val !== null ? 'text-dark' : 'text-muted' }}">{{ $val !== null ? number_format($val, 2) : '-' }}</span>
                                                </td>
                                            @endforeach
                                            <td class="text-center no-print">
                                                <button type="button" class="btn btn-sm btn-outline-info btn-cpmk"
                                                        data-nim="{{ $mhs->nim }}"
                                                        data-matkul="{{ $selectedMatkul }}"
                                                        data-nama="{{ $mhs->nama }}"
                                                        style="border-radius: 12px; font-size: 11px; padding: 2px 10px;">
                                                    <i class="fas fa-chart-pie"></i>
                                                </button>
                                            </td>
                                            <td class="text-center bg-light-extra font-weight-bold text-dark">
                                                {{ $finalNa !== null ? number_format($finalNa, 2) : '-' }}
                                            </td>
                                            <td class="text-center font-weight-bold {{ $savedNh ? 'text-primary' : 'text-muted' }}">
                                                {{ $savedNh ?: '-' }}
                                            </td>
                                            <td class="text-center p-1 no-print">
                                                <button type="button" class="btn btn-sm btn-info text-white btn-detail-nilai btn-rounded shadow-sm px-2 py-1 mr-1"
                                                        data-nim="{{ $mhs->nim }}" data-nama="{{ $mhs->nama }}" style="font-size: 11px;">
                                                    <i class="fas fa-eye"></i> Detail
                                                </button>
                                                <button type="button" class="btn btn-sm btn-warning text-dark btn-recalculate-single btn-rounded shadow-sm px-2 py-1 mr-1"
                                                        data-nim="{{ $mhs->nim }}" data-nama="{{ $mhs->nama }}" data-prodi="{{ $selectedProgram }}" data-tahun="{{ $tahunAjaran }}" style="font-size: 11px;">
                                                    <i class="fas fa-sync-alt"></i> Reload
                                                </button>
                                                <a href="{{ route('hasil.show', [$mhs->nim, 'from' => 'nilai_assesment']) }}"
                                                   class="btn btn-sm btn-success text-white btn-rounded shadow-sm px-2 py-1" style="font-size: 11px;">
                                                    <i class="fas fa-chart-pie"></i> CPL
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
                            <p class="text-muted mb-0">Tidak ada mahasiswa yang terdaftar pada mata kuliah ini.</p>
                        </div>
                    @else
                        <div class="alert alert-info text-center border-0 p-4 mb-0" style="border-radius: 8px;">
                            <i class="fas fa-info-circle text-info mb-2" style="font-size: 2rem;"></i>
                            <h5 class="font-weight-bold text-dark">Pilih Kelas & Mata Kuliah</h5>
                            <p class="text-muted mb-0">Silakan pilih Program Studi dan Mata Kuliah terlebih dahulu, lalu klik <strong>Tampilkan Data</strong>.</p>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>

{{-- ===================== MODAL: Nilai Berlaku ===================== --}}
<div class="modal fade" id="modalNilaiBerlaku" tabindex="-1" role="dialog">
    <div class="modal-dialog modal-dialog-centered modal-lg" role="document">
        <div class="modal-content" style="border-radius: 12px;">
            <div class="modal-header bg-secondary text-white" style="border-radius: 12px 12px 0 0;">
                <h5 class="modal-title"><i class="fas fa-toggle-on mr-2"></i> FORM NILAI BERLAKU</h5>
                <button type="button" class="close text-white" data-dismiss="modal"><span>&times;</span></button>
            </div>
            <div class="modal-body">
                <div class="table-responsive">
                    <table class="table table-bordered table-striped align-middle">
                        <thead class="bg-primary text-white text-center">
                            <tr><th>NO</th><th>ASSESSMENT</th><th style="min-width: 250px;">SUB-CPMK TERKAIT</th><th>STATUS</th></tr>
                        </thead>
                        <tbody>
                            @if(!empty($assesments))
                                @foreach($assesments as $i => $as)
                                    @php
                                        $bobotMappings = \App\Models\BobotAssesment::with('subcpmks.cpmks')
                                            ->where('id_assesment', $as->id)
                                            ->where('bobot', '>', 0)
                                            ->get();

                                        $subCpmkBadges = $bobotMappings->map(function($b) {
                                            $cpmk = $b->subcpmks && $b->subcpmks->cpmks ? strtolower(trim($b->subcpmks->cpmks->kode_cpmk)) : '';
                                            $cpmkLabel = $b->subcpmks && $b->subcpmks->cpmks ? $b->subcpmks->cpmks->kode_cpmk : '';
                                            $sub = $b->subcpmks ? $b->subcpmks->kode_sub_cpmk : '';
                                            return [
                                                'cpmk'       => $cpmk,
                                                'cpmk_label' => $cpmkLabel,
                                                'sub'        => $sub,
                                                'label'      => $cpmkLabel ? "{$cpmkLabel} - {$sub}" : $sub,
                                                'bobot'      => $b->bobot,
                                            ];
                                        })->filter(function($item) { return !empty($item['sub']); })->unique('label')->values();

                                        $colorPalette = [
                                            'cpmk-1' => '#1d4ed8', // Biru
                                            'cpmk-2' => '#047857', // Hijau
                                            'cpmk-3' => '#b45309', // Oranye/Coklat
                                            'cpmk-4' => '#6d28d9', // Ungu
                                            'cpmk-5' => '#0e7490', // Teal
                                        ];
                                    @endphp
                                    <tr>
                                        <td class="text-center align-middle">{{ $i + 1 }}</td>
                                        <td class="text-center align-middle font-weight-bold">{{ $as->nama_assesment }}</td>
                                        <td class="text-center align-middle">
                                            @if($subCpmkBadges->isNotEmpty())
                                                <div class="d-flex flex-wrap justify-content-center" style="gap: 5px;">
                                                    @foreach($subCpmkBadges as $badge)
                                                        @php
                                                            $bgColor = $colorPalette[$badge['cpmk']] ?? '#2563eb';
                                                        @endphp
                                                        <span class="badge shadow-sm"
                                                              style="background-color: {{ $bgColor }} !important; color: #ffffff !important; font-size: 11px; padding: 4px 8px; border-radius: 5px; font-weight: 600;"
                                                              title="Bobot: {{ $badge['bobot'] }}">
                                                            {{ $badge['label'] }}
                                                        </span>
                                                    @endforeach
                                                </div>
                                            @else
                                                <span class="text-muted font-italic">-</span>
                                            @endif
                                        </td>
                                        <td class="text-center">
                                            <span class="font-weight-bold {{ $as->is_active ? 'text-success' : 'text-danger' }}">
                                                {{ $as->is_active ? 'Aktif' : 'Non-Aktif' }}
                                            </span>
                                        </td>
                                    </tr>
                                @endforeach
                            @else
                                <tr><td colspan="4" class="text-center text-muted">Pilih mata kuliah terlebih dahulu.</td></tr>
                            @endif
                        </tbody>
                    </table>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary btn-rounded" data-dismiss="modal">Tutup</button>
            </div>
        </div>
    </div>
</div>

{{-- ===================== MODAL: Set Rumus ===================== --}}
<div class="modal fade" id="modalSetRumus" tabindex="-1" role="dialog">
    <div class="modal-dialog modal-dialog-centered modal-lg" role="document">
        <div class="modal-content" style="border-radius: 12px;">
            <div class="modal-header bg-primary text-white" style="border-radius: 12px 12px 0 0;">
                <h5 class="modal-title"><i class="fas fa-calculator mr-2"></i> Rumus Nilai Akhir</h5>
                <button type="button" class="close text-white" data-dismiss="modal"><span>&times;</span></button>
            </div>
            <div class="modal-body">
                <div class="form-group">
                    <label class="font-weight-bold">Rumus Nilai Akhir (NA):</label>
                    <input type="text" readonly class="form-control font-weight-bold" value="{{ $rumusKustom ?? 'Rata-rata Otomatis' }}" style="font-family: monospace;">
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary btn-rounded" data-dismiss="modal">Tutup</button>
            </div>
        </div>
    </div>
</div>

{{-- ===================== MODAL: Detail CPMK ===================== --}}
<div class="modal fade" id="modalCpmkDetail" tabindex="-1" role="dialog">
    <div class="modal-dialog modal-dialog-centered modal-lg" role="document">
        <div class="modal-content" style="border-radius: 12px;">
            <div class="modal-header bg-info text-white" style="border-radius: 12px 12px 0 0;">
                <h5 class="modal-title"><i class="fas fa-chart-pie mr-2"></i> Capaian CPMK Mahasiswa</h5>
                <button type="button" class="close text-white" data-dismiss="modal"><span>&times;</span></button>
            </div>
            <div class="modal-body">
                <p id="cpmkMahasiswaNama" class="font-weight-bold text-dark mb-3"></p>
                <div id="cpmkDetailContent" class="text-center text-muted">
                    <i class="fas fa-spinner fa-spin fa-2x"></i> Memuat data...
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary btn-rounded" data-dismiss="modal">Tutup</button>
            </div>
        </div>
    </div>
</div>

{{-- ===================== MODAL: Detail Ujian ===================== --}}
<div class="modal fade" id="modalDetailNilai" tabindex="-1" role="dialog">
    <div class="modal-dialog modal-lg modal-dialog-centered" role="document">
        <div class="modal-content border-0 shadow-lg" style="border-radius: 12px;">
            <div class="modal-header bg-info text-white" style="border-radius: 12px 12px 0 0;">
                <h5 class="modal-title font-weight-bold"><i class="fas fa-user-graduate mr-2"></i> Rincian Nilai - <span id="lblStudentName"></span></h5>
                <button type="button" class="close text-white" data-dismiss="modal"><span>&times;</span></button>
            </div>
            <div class="modal-body p-4">
                <div id="wrapperCourseList">
                    <h6 class="font-weight-bold mb-3 text-muted">Daftar Mata Kuliah:</h6>
                    <div class="table-responsive" style="border: 1px solid #e9ecef; border-radius: 8px;">
                        <table class="table table-striped table-bordered mb-0" id="tblStudentCourses">
                            <thead class="bg-light"><tr><th>Kode MK</th><th>Nama Mata Kuliah</th><th class="text-center" style="width:180px;">Aksi</th></tr></thead>
                            <tbody></tbody>
                        </table>
                    </div>
                </div>
                <div id="wrapperGradeDetails" style="display: none;">
                    <div class="d-flex align-items-center justify-content-between mb-3">
                        <button type="button" class="btn btn-sm btn-outline-secondary btn-rounded" id="btnBackToCourses">
                            <i class="fas fa-arrow-left"></i> Kembali
                        </button>
                        <h6 class="font-weight-bold mb-0 text-dark">Detail: <span id="lblSelectedCourse"></span></h6>
                    </div>
                    <div class="table-responsive" style="border: 1px solid #e9ecef; border-radius: 8px;">
                        <table class="table table-striped table-bordered mb-0" id="tblCourseGrades">
                            <thead class="bg-light"><tr><th>Assessment</th><th class="text-center" style="width:120px;">Nilai</th><th class="text-center" style="width:150px;">Tahun Ajaran</th><th class="text-center" style="width:100px;">Status</th></tr></thead>
                            <tbody></tbody>
                        </table>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary btn-rounded" data-dismiss="modal">Tutup</button>
            </div>
        </div>
    </div>
</div>

{{-- Toast --}}
<div id="toastMsg" class="toast align-items-center text-white border-0" role="alert" style="display:none; opacity: 1;">
    <div class="d-flex"><div class="toast-body" id="toastText"></div></div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
const MATKUL_ID  = '{{ $selectedMatkul }}';
const PROGRAM_ID = '{{ $selectedProgram }}';
const CSRF_TOKEN = '{{ csrf_token() }}';

function showToast(msg, color='#28a745') {
    const $t = $('#toastMsg');
    $('#toastText').text(msg);
    $t.css({'background-color': color, 'display': 'flex'});
    setTimeout(() => $t.fadeOut(), 3000);
}

// ===================== Filter Dropdown Logic =====================
$(document).ready(function() {
    $('#program_id').on('change', function() {
        const programId = $(this).val();
        const ta = $('select[name="tahun_ajaran"]').val();
        const sem = $('select[name="semester"]').val();
        $('#id_matkul').html('<option value="">Memuat...</option>').prop('disabled', true);
        $('#kelas').html('<option value="">Pilih MK Dulu</option>').prop('disabled', true);
        if (programId) {
            $.ajax({
                url: '/get-matkul-by-prodi-active/' + programId + '?tahun_ajaran=' + encodeURIComponent(ta) + '&semester=' + encodeURIComponent(sem),
                type: 'GET',
                success: function(r) {
                    let o = '<option value="">Pilih Mata Kuliah</option>';
                    r.forEach(mk => { 
                        let semStr = mk.semester ? ` (Semester ${mk.semester})` : '';
                        o += `<option value="${mk.id}">${mk.kode_mk} - ${mk.nama_mk}${semStr}</option>`; 
                    });
                    $('#id_matkul').html(o).prop('disabled', false);
                },
                error: function(xhr) {
                    console.error(xhr.responseText);
                    $('#id_matkul').html('<option value="">Gagal memuat mata kuliah</option>');
                }
            });
        }
    });

    // LOAD KELAS BY MATKUL
    $('#id_matkul').change(function() {
        const idMatkul = $(this).val();
        const ta = $('select[name="tahun_ajaran"]').val();
        const sem = $('select[name="semester"]').val();
        $('#kelas').html('<option value="">Memuat...</option>').prop('disabled', true);
        if (idMatkul) {
            $.ajax({
                url: '/get-kelas-by-matkul-active/' + idMatkul + '?tahun_ajaran=' + encodeURIComponent(ta) + '&semester=' + encodeURIComponent(sem),
                type: 'GET',
                success: function(r) {
                    let o = '<option value="">Semua Kelas</option>';
                    r.forEach(cls => { 
                        let val = cls.id || cls;
                        let rawName = (cls.name || cls).toString();
                        let label = rawName.toLowerCase().startsWith('kelas') ? rawName : 'Kelas ' + rawName;
                        o += `<option value="${val}">${label}</option>`; 
                    });
                    $('#kelas').html(o).prop('disabled', false);
                },
                error: () => { $('#kelas').html('<option value="">Semua Kelas</option>').prop('disabled', false); }
            });
        } else {
            $('#kelas').html('<option value="">Pilih MK Dulu</option>').prop('disabled', true);
        }
    });
});

// ===================== CPMK Modal =====================
let cpmkChartInstance = null;

$(document).on('click', '.btn-cpmk', function() {
    const nim    = $(this).data('nim');
    const matkul = $(this).data('matkul');
    const nama   = $(this).data('nama');

    $('#cpmkMahasiswaNama').html(`<strong>Mahasiswa:</strong> ${nama} (${nim})`);
    $('#cpmkDetailContent').html('<div class="text-center py-4"><i class="fas fa-spinner fa-spin fa-2x text-info"></i><p class="mt-2 text-muted">Memuat data CPMK...</p></div>');
    $('#modalCpmkDetail').modal('show');

    $.ajax({
        url: '/get-cpmk-scores/' + nim + '/' + matkul,
        type: 'GET',
        success: function(res) {
            renderCpmkContent(res.cpmk_scores || []);
        },
        error: () => {
            $('#cpmkDetailContent').html('<div class="alert alert-danger">Gagal memuat data CPMK.</div>');
        }
    });
});

function renderCpmkContent(cpmkScores) {
    let html = '<div class="table-responsive mb-3"><table class="table table-bordered table-striped mb-0"><thead class="text-white" style="background-color:#1e3a8a;"><tr><th class="text-center" style="width:50px;">No</th><th>CPMK</th><th class="text-center" style="width:140px;">Nilai</th></tr></thead><tbody>';
    let labels = [], values = [];

    if (!cpmkScores || cpmkScores.length === 0) {
        html += '<tr><td colspan="3" class="text-center text-muted py-3">Belum ada data CPMK.</td></tr>';
    } else {
        cpmkScores.forEach((c, i) => {
            const v = c.nilai_cpmk !== null && c.nilai_cpmk !== undefined ? parseFloat(c.nilai_cpmk).toFixed(2) : '-';
            html += `<tr><td class="text-center font-weight-bold">${i+1}</td><td><strong>${c.kode_cpmk}</strong><br><small class="text-muted">${c.deskripsi||''}</small></td><td class="text-center font-weight-bold text-primary">${v}</td></tr>`;
            labels.push(c.kode_cpmk);
            values.push(c.nilai_cpmk !== null ? parseFloat(c.nilai_cpmk) : 0);
        });
    }
    html += '</tbody></table></div>';

    if (cpmkScores && cpmkScores.length > 0) {
        html += '<div style="position:relative;height:300px;"><canvas id="modalRadarChart"></canvas></div>';
    }

    $('#cpmkDetailContent').html(html);

    if (cpmkScores && cpmkScores.length > 0) {
        setTimeout(() => {
            const canvas = document.getElementById('modalRadarChart');
            if (!canvas) return;
            if (cpmkChartInstance) cpmkChartInstance.destroy();
            const isBar = labels.length < 3;
            cpmkChartInstance = new Chart(canvas.getContext('2d'), {
                type: isBar ? 'bar' : 'radar',
                data: {
                    labels: labels,
                    datasets: [{ label: 'Nilai CPMK', data: values, backgroundColor: isBar ? 'rgba(15,76,129,0.85)' : 'rgba(15,76,129,0.25)', borderColor: '#0f4c81', borderWidth: 2, pointBackgroundColor: '#0f4c81', borderRadius: isBar ? 8 : 0 }]
                },
                options: {
                    responsive: true, maintainAspectRatio: false,
                    scales: isBar ? { y: { min: 0, max: 100, ticks: { stepSize: 20 } } } : { r: { min: 0, max: 100, ticks: { stepSize: 20 } } },
                    plugins: { legend: { display: false } }
                }
            });
        }, 200);
    }
}

// ===================== Detail Ujian Modal =====================
let gradesGroupedByCourse = {};

$(document).on('click', '.btn-detail-nilai', function() {
    const nim = $(this).data('nim'), nama = $(this).data('nama');
    $('#lblStudentName').text(`${nim} - ${nama}`);
    $('#wrapperCourseList').show();
    $('#wrapperGradeDetails').hide();

    $('#tblStudentCourses tbody').html('<tr><td colspan="3" class="text-center">Memuat...</td></tr>');
    $('#modalDetailNilai').modal('show');

    $.get(`/get-student-grades-detail/${nim}`, function(response) {
        gradesGroupedByCourse = {};
        if (!response || response.length === 0) {
            $('#tblStudentCourses tbody').html('<tr><td colspan="3" class="text-center text-muted py-3">Belum ada riwayat nilai.</td></tr>');
            return;
        }
        response.forEach(item => {
            if (item && item.assesment && item.assesment.matkuls) {
                const mid = item.assesment.id_matkul;
                if (mid) {
                    if (!gradesGroupedByCourse[mid]) {
                        gradesGroupedByCourse[mid] = { kode_mk: item.assesment.matkuls.kode_mk || 'N/A', nama_mk: item.assesment.matkuls.nama_mk || 'N/A', grades: [] };
                    }
                    gradesGroupedByCourse[mid].grades.push(item);
                }
            }
        });
        let rows = '';
        Object.keys(gradesGroupedByCourse).forEach(id => {
            const c = gradesGroupedByCourse[id];
            rows += `<tr><td><strong>${c.kode_mk}</strong></td><td>${c.nama_mk}</td><td class="text-center"><button type="button" class="btn btn-sm btn-info text-white btn-view-course-grades btn-rounded" data-id="${id}"><i class="fas fa-list-ul"></i> Rincian (${c.grades.length})</button></td></tr>`;
        });
        $('#tblStudentCourses tbody').html(rows || '<tr><td colspan="3" class="text-center text-muted">Tidak ada data.</td></tr>');
    });
});

$(document).on('click', '.btn-view-course-grades', function() {
    const c = gradesGroupedByCourse[$(this).data('id')];
    if (!c) return;
    $('#lblSelectedCourse').text(`${c.kode_mk} - ${c.nama_mk}`);
    let rows = '';
    c.grades.forEach(item => {
        rows += `<tr><td><strong>${item.assesment ? item.assesment.nama_assesment : '-'}</strong></td><td class="text-center font-weight-bold">${item.nilai}</td><td class="text-center">${item.tahun_ajaran}</td><td class="text-center"><span class="badge badge-success px-2 py-1"><i class="fas fa-check-circle mr-1"></i>Tersimpan</span></td></tr>`;
    });
    $('#tblCourseGrades tbody').html(rows);
    $('#wrapperCourseList').hide();
    $('#wrapperGradeDetails').fadeIn(200);
});

$('#btnBackToCourses').on('click', function() {
    $('#wrapperGradeDetails').hide();
    $('#wrapperCourseList').fadeIn(200);
});

// ===================== Recalculate =====================
$(document).on('click', '.btn-recalculate-single', function() {
    const btn = $(this), orig = btn.html();
    btn.html('<i class="fas fa-spinner fa-spin"></i>').prop('disabled', true);
    $.ajax({
        url: "{{ route('nilai_assesment.recalculate') }}", type: "POST",
        data: { _token: CSRF_TOKEN, nim: btn.data('nim'), program_id: btn.data('prodi'), tahun_ajaran: btn.data('tahun') },
        success: r => { btn.html(orig).prop('disabled', false); alert(r.message || 'Selesai'); },
        error: () => { btn.html(orig).prop('disabled', false); alert('Gagal recalculate.'); }
    });
});

$(document).on('click', '.btn-recalculate-all', function() {
    const btn = $(this), orig = btn.html(), prodi = btn.data('prodi');
    if (!prodi) { alert('Pilih Program Studi dulu.'); return; }
    if (!confirm('Hitung ulang CPL & CPMK untuk SELURUH mahasiswa?')) return;
    btn.html('<i class="fas fa-spinner fa-spin mr-1"></i> Memproses...').prop('disabled', true);
    $.ajax({
        url: "{{ route('nilai_assesment.recalculate') }}", type: "POST",
        data: { _token: CSRF_TOKEN, program_id: prodi, tahun_ajaran: btn.data('tahun') },
        success: r => { btn.html(orig).prop('disabled', false); alert(r.message || 'Selesai'); },
        error: () => { btn.html(orig).prop('disabled', false); alert('Gagal recalculate.'); }
    });
});
</script>
@endsection
