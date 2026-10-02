@extends('layout.home')
@section('inti')
<div class="page-breadcrumb">
    <div class="row">
        <div class="col-12">
            <div class="d-flex align-items-center">
                <h4 class="page-title text-dark font-weight-bold">Input Nilai Assessment</h4>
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
.grade-input:focus { border-color: #007bff !important; box-shadow: 0 0 0 2px rgba(0,123,255,0.25); }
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
                    @if($errors->any())
                        <div class="alert alert-danger alert-dismissible fade show" role="alert">
                            <strong>Terdapat Kesalahan:</strong>
                            <ul class="mb-0">@foreach($errors->all() as $err)<li>{{ $err }}</li>@endforeach</ul>
                            <button type="button" class="close" data-dismiss="alert"><span>&times;</span></button>
                        </div>
                    @endif

                    <form method="GET" action="{{ route('nilai_assesment.create') }}" id="filterForm">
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

                    {{-- ===================== SPREADSHEET ===================== --}}
                    @if(!empty($students) && !empty($assesments))
                        @php
                            $isLocked = \App\Models\Setting::getByKey('status_pengisian_nilai', 'Buka') === 'Kunci';
                        @endphp

                        @if($isLocked)
                            <div class="alert alert-danger border-0 mb-3" style="border-radius: 8px;">
                                <i class="fas fa-lock text-danger mr-2"></i>
                                <strong>Akses Dikunci:</strong> Pengisian nilai untuk periode ini telah dikunci. Mode Read-Only.
                            </div>
                        @endif

                        {{-- Bobot Status --}}
                        <div class="alert alert-info border-0 mb-3" style="border-radius: 8px;">
                            <i class="fas fa-info-circle text-info mr-2"></i>
                            <strong>Status Bobot Assessment:</strong>
                            @php
                                $assessmentIds = $assesments->pluck('id')->toArray();
                                $mappedCount = \App\Models\BobotAssesment::whereIn('id_assesment', $assessmentIds)->distinct('id_assesment')->count('id_assesment');
                                $totalCount = count($assessmentIds);
                            @endphp
                            @if($mappedCount === $totalCount && $totalCount > 0)
                                <span class="badge badge-success px-2 py-1"><i class="fas fa-check-circle"></i> Lengkap ({{ $mappedCount }}/{{ $totalCount }})</span>
                            @elseif($mappedCount > 0)
                                <span class="badge badge-warning px-2 py-1">{{ $mappedCount }}/{{ $totalCount }}</span>
                                <small class="text-warning ml-2">{{ $totalCount - $mappedCount }} assessment belum dipetakan.</small>
                            @else
                                <span class="badge badge-danger px-2 py-1">0/{{ $totalCount }}</span>
                                <small class="text-danger ml-2">Bobot belum dikonfigurasi.</small>
                            @endif
                            @if($rumusKustom)
                                <span class="badge badge-primary px-2 py-1 ml-2">Rumus Kustom Aktif</span>
                            @endif
                        </div>

                        {{-- Action Toolbar --}}
                        <div class="d-flex flex-wrap mb-3 no-print" style="gap: 8px;">
                            {{-- Unduh Template Excel --}}
                            <button type="button" id="btnExportExcel" class="btn btn-success shadow-sm btn-rounded">
                                <i class="fas fa-file-excel mr-1"></i> Unduh Template Excel
                            </button>
                            {{-- Unggah Nilai Excel --}}
                            <button type="button" class="btn btn-warning shadow-sm btn-rounded text-dark" onclick="document.getElementById('excelImportFile').click()">
                                <i class="fas fa-file-upload mr-1"></i> Unggah Nilai Excel
                            </button>
                            <input type="file" id="excelImportFile" accept=".xlsx,.xls,.csv" style="display:none">
                            {{-- Cetak PDF --}}
                            <button type="button" class="btn btn-danger shadow-sm btn-rounded" onclick="window.print()">
                                <i class="fas fa-print mr-1"></i> Cetak PDF
                            </button>
                            {{-- Nilai Berlaku --}}
                            <button type="button" class="btn btn-secondary shadow-sm btn-rounded" data-toggle="modal" data-target="#modalNilaiBerlaku">
                                <i class="fas fa-toggle-on mr-1"></i> Nilai Berlaku
                            </button>
                            {{-- Set Rumus --}}
                            @if(\App\Models\Setting::getByKey('rumus_nilai_akhir', 'obe') === 'obe')
                            <button type="button" class="btn btn-primary shadow-sm btn-rounded" data-toggle="modal" data-target="#modalSetRumus">
                                <i class="fas fa-calculator mr-1"></i> Set Rumus
                            </button>
                            @endif
                        </div>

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

                        {{-- Print Header --}}
                        <div class="print-only mb-3">
                            <h5>Daftar Nilai Mahasiswa</h5>
                            <p>Tahun Ajaran: {{ $tahunAjaran }} | Mata Kuliah: {{ optional(\App\Models\Matkul::find($selectedMatkul))->nama_mk }}</p>
                        </div>

                        {{-- Main Form --}}
                        <form method="POST" action="{{ route('nilai_assesment.store') }}" id="gradeForm">
                            @csrf
                            <input type="hidden" name="program_id" value="{{ $selectedProgram }}">
                            <input type="hidden" name="id_matkul" value="{{ $selectedMatkul }}">
                            <input type="hidden" name="tahun_ajaran" value="{{ $tahunAjaran }}">
                            @php
                                $selectedMatkulModel = \App\Models\Matkul::find($selectedMatkul);
                                $kurIdForGrade = $selectedMatkulModel->id_kurikulum ?? ($selectedMatkulModel->kurikulumMatkul->id_kurikulum ?? '');
                            @endphp
                            <input type="hidden" name="id_kurikulum" value="{{ $kurIdForGrade }}">

                            <div class="table-responsive mb-4" style="border-radius: 8px; overflow: hidden; border: 1px solid #e9ecef;">
                                <table class="table table-striped table-bordered mb-0 align-middle" id="gradeTable">
                                    <thead class="text-white" style="background: linear-gradient(135deg, #1e3a5f 0%, #2d5a87 100%);">
                                        <tr class="align-middle">
                                            <th class="text-center" style="width: 50px;">No</th>
                                            <th style="width: 130px;">NIM</th>
                                            <th>Nama Mahasiswa</th>
                                            @foreach($assesments as $as)
                                                <th class="text-center assesment-col-{{ $as->id }} {{ !$as->is_active ? 'assesment-inactive' : '' }}" style="width: 130px;" data-assesment-id="{{ $as->id }}">
                                                    <span class="d-block font-weight-bold">{{ $as->nama_assesment }}</span>
                                                    <small class="badge badge-light text-primary mt-1">{{ $as->bobot }}%</small>
                                                    @if(!$as->is_active)
                                                        <span class="badge badge-secondary d-block mt-1" style="font-size:9px;">Non-Aktif</span>
                                                    @endif
                                                </th>
                                            @endforeach
                                            <th class="text-center font-weight-bold no-print" style="width: 70px; background-color: rgba(0,0,0,0.15);">CPMK</th>
                                            <th class="text-center font-weight-bold" style="width: 100px; background-color: rgba(0,0,0,0.15);">NA</th>
                                            <th class="text-center font-weight-bold" style="width: 80px; background-color: rgba(0,0,0,0.15);">NH</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach($students as $index => $mhs)
                                            @php
                                                $mhsGrades = $existingGrades[$mhs->nim] ?? [];
                                                // Pre-calculate NA from PHP
                                                $naSum = 0; $naCnt = 0;
                                                foreach ($assesments as $asmt) {
                                                    $v = $mhsGrades[$asmt->id] ?? null;
                                                    if ($v !== null) { $naSum += $v; $naCnt++; }
                                                }
                                                $finalNa = isset($existingFinalGrades[$mhs->nim]) && $existingFinalGrades[$mhs->nim] !== null
                                                    ? $existingFinalGrades[$mhs->nim]
                                                    : ($naCnt > 0 ? ($naSum / $naCnt) : null);

                                                $savedNh = $existingNhGrades[$mhs->nim] ?? '';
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
                                                    <td class="p-1 assesment-col-{{ $as->id }} {{ !$as->is_active ? 'assesment-inactive' : '' }}">
                                                        <input type="number"
                                                               name="nilai[{{ $mhs->nim }}][{{ $as->id }}]"
                                                               step="0.01" min="0" max="100"
                                                               class="form-control form-control-sm text-center grade-input"
                                                               value="{{ $val }}"
                                                               data-weight="{{ $as->bobot }}"
                                                               data-active="{{ $as->is_active ? '1' : '0' }}"
                                                               data-var-name="{{ preg_replace('/[^A-Z0-9_]/i', '_', strtoupper($as->nama_assesment)) }}"
                                                               placeholder="-"
                                                               {{ ($isLocked || !$as->is_active) ? 'readonly' : '' }}
                                                               style="font-weight: 500; border-radius: 4px; border: 1px solid #cbd5e1;">
                                                    </td>
                                                @endforeach
                                                {{-- CPMK Button --}}
                                                <td class="text-center no-print">
                                                    <button type="button" class="btn btn-sm btn-outline-info btn-cpmk"
                                                            data-nim="{{ $mhs->nim }}"
                                                            data-matkul="{{ $selectedMatkul }}"
                                                            data-nama="{{ $mhs->nama }}"
                                                            style="border-radius: 12px; font-size: 11px; padding: 2px 10px;">
                                                        <i class="fas fa-chart-pie"></i>
                                                    </button>
                                                </td>
                                                {{-- NA --}}
                                                <td class="text-center bg-light-extra font-weight-bold text-dark na-value">
                                                    {{ $finalNa !== null ? number_format($finalNa, 2) : '-' }}
                                                </td>
                                                {{-- NH --}}
                                                <td class="text-center p-1">
                                                    <select name="nh[{{ $mhs->nim }}]" class="form-control form-control-sm text-center nh-select" {{ $isLocked ? 'disabled' : '' }} style="font-weight: 700; border-radius: 4px; min-width: 65px;">
                                                        <option value="">-</option>
                                                        @foreach(['A', 'A-', 'B+', 'B', 'B-', 'C+', 'C', 'D', 'E'] as $grade)
                                                            <option value="{{ $grade }}" {{ $savedNh == $grade ? 'selected' : '' }}>{{ $grade }}</option>
                                                        @endforeach
                                                    </select>
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>

                            <div class="form-group mb-2 no-print">
                                <button type="submit" class="btn btn-rounded btn-primary px-4 btn-lg shadow-sm" {{ $isLocked ? 'disabled' : '' }}>
                                    <i class="fas fa-save mr-1"></i> Simpan & Hitung Capaian OBE
                                </button>
                                <a href="{{ route('nilai_assesment.index', ['program_id' => $selectedProgram, 'id_matkul' => $selectedMatkul, 'kelas' => $selectedKelas, 'tahun_ajaran' => $tahunAjaran]) }}" class="btn btn-rounded btn-secondary px-4 btn-lg ml-2">
                                    Kembali
                                </a>
                            </div>
                        </form>

                    @elseif($selectedProgram && $selectedMatkul)
                        <div class="alert alert-warning text-center border-0 p-4" style="border-radius: 8px;">
                            <i class="fas fa-exclamation-triangle text-warning mb-2" style="font-size: 2rem;"></i>
                            <h5 class="font-weight-bold text-dark">Data Belum Lengkap</h5>
                            <p class="text-muted mb-0">Tidak ditemukan mahasiswa atau komponen assessment aktif.</p>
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
                @php $curMk = optional(\App\Models\Matkul::find($selectedMatkul)); @endphp
                <div class="card mb-3">
                    <div class="card-header font-weight-bold">Lingkup Akademis</div>
                    <div class="card-body py-2">
                        <table class="table table-sm table-borderless mb-0">
                            <tr><td style="width:150px;">Kode MK</td><td style="width:10px;">:</td><td class="font-weight-bold">{{ $curMk->kode_mk ?? '-' }}</td></tr>
                            <tr><td>Mata Kuliah</td><td>:</td><td class="font-weight-bold">{{ $curMk->nama_mk ?? '-' }}</td></tr>
                            <tr><td>Kelas</td><td>:</td><td class="font-weight-bold">{{ $selectedKelas ?? 'Semua Kelas' }}</td></tr>
                            <tr><td>Tahun Akademik</td><td>:</td><td class="font-weight-bold">{{ $tahunAjaran }}</td></tr>
                        </table>
                    </div>
                </div>
                <div class="table-responsive">
                    <table class="table table-bordered table-striped align-middle">
                        <thead class="bg-primary text-white text-center">
                            <tr><th>NO</th><th>ASSESSMENT</th><th style="min-width: 250px;">SUB-CPMK TERKAIT</th><th>STATUS</th><th>PILIHAN</th></tr>
                        </thead>
                        <tbody id="assesmentToggleList">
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
                                    <tr id="toggle-row-{{ $as->id }}">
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
                                        <td class="text-center status-cell">
                                            <span class="font-weight-bold {{ $as->is_active ? 'text-success' : 'text-danger' }}">
                                                {{ $as->is_active ? 'Aktif' : 'Non-Aktif' }}
                                            </span>
                                        </td>
                                        <td class="text-center">
                                            <button type="button"
                                                    class="btn btn-sm btn-toggle-active {{ $as->is_active ? 'btn-danger' : 'btn-success' }}"
                                                    data-id="{{ $as->id }}"
                                                    data-active="{{ $as->is_active ? '1' : '0' }}"
                                                    style="border-radius: 4px; min-width: 110px;">
                                                {{ $as->is_active ? 'Non-Aktifkan' : 'Aktifkan' }}
                                            </button>
                                        </td>
                                    </tr>
                                @endforeach
                            @else
                                <tr><td colspan="5" class="text-center text-muted">Pilih mata kuliah terlebih dahulu.</td></tr>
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
                <h5 class="modal-title"><i class="fas fa-calculator mr-2"></i> Form Rumus Nilai Akhir</h5>
                <button type="button" class="close text-white" data-dismiss="modal"><span>&times;</span></button>
            </div>
            <div class="modal-body">
                <div class="alert alert-info border-0" style="border-radius: 8px;">
                    <strong>Petunjuk:</strong> Gunakan nama assessment (huruf besar, spasi ganti <code>_</code>) sebagai variabel.
                    <br>Contoh: "<em>Tugas 1</em>" → <code>TUGAS_1</code>
                    <br><strong>Contoh rumus:</strong> <code>(UTS + UAS + TUGAS_1) / 3</code> | <code>0.3*UTS + 0.5*UAS + 0.2*TUGAS_1</code>
                </div>
                <div class="mb-3">
                    <label class="font-weight-bold">Variabel Assessment Tersedia:</label>
                    <div class="d-flex flex-wrap" style="gap: 6px;">
                        @if(!empty($assesments))
                            @foreach($assesments as $as)
                                @php $varName = preg_replace('/[^A-Z0-9_]/i', '_', strtoupper($as->nama_assesment)); @endphp
                                <span class="badge badge-secondary px-2 py-1" style="cursor:pointer; font-size:12px;"
                                      onclick="insertVar('{{ $varName }}')">{{ $varName }}</span>
                            @endforeach
                        @endif
                    </div>
                </div>
                <div class="form-group">
                    <label class="font-weight-bold">Rumus Nilai Akhir (NA):</label>
                    <div class="input-group">
                        <div class="input-group-prepend"><span class="input-group-text font-weight-bold">NA =</span></div>
                        <input type="text" id="inputRumus" class="form-control font-weight-bold"
                               placeholder="cth: (UTS + UAS) / 2"
                               value="{{ $rumusKustom ?? '' }}" style="font-family: monospace; font-size: 15px;">
                    </div>
                    <small class="text-muted">Kosongkan untuk kembali ke perhitungan rata-rata otomatis.</small>
                </div>
                @if($rumusKustom)
                <div class="alert alert-success border-0 mb-2" style="border-radius: 8px;">
                    <i class="fas fa-check-circle mr-1"></i> Rumus aktif: <code>{{ $rumusKustom }}</code>
                </div>
                @endif
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-danger btn-rounded mr-auto" id="btnDeleteRumus" {{ !$rumusKustom ? 'disabled' : '' }}>
                    <i class="fas fa-trash mr-1"></i> Hapus Rumus
                </button>
                <button type="button" class="btn btn-secondary btn-rounded" data-dismiss="modal">Batal</button>
                <button type="button" class="btn btn-primary btn-rounded" id="btnSaveRumus">
                    <i class="fas fa-save mr-1"></i> Simpan Rumus
                </button>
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

{{-- Toast --}}
<div id="toastMsg" class="toast align-items-center text-white border-0" role="alert" style="display:none; opacity: 1;">
    <div class="d-flex"><div class="toast-body" id="toastText"></div></div>
</div>

{{-- Scripts --}}
<script src="https://cdn.sheetjs.com/xlsx-latest/package/dist/xlsx.full.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
const MATKUL_ID    = '{{ $selectedMatkul }}';
const PROGRAM_ID   = '{{ $selectedProgram }}';
const CSRF_TOKEN   = '{{ csrf_token() }}';
const RUMUS_KUSTOM = @json($rumusKustom ?? '');
const CPMK_MAPPING = @json($cpmkMappingData ?? []);
const SKALA_NILAI  = @json($skalaNilaiList ?? []);

// ===================== Toast =====================
function showToast(msg, color) {
    color = color || '#28a745';
    var $t = $('#toastMsg');
    $('#toastText').text(msg);
    $t.css({'background-color': color, 'display': 'flex'});
    setTimeout(function() { $t.fadeOut(); }, 3000);
}

// ===================== NA Calculator =====================
function computeNaRealtime(row) {
    if (RUMUS_KUSTOM && RUMUS_KUSTOM.trim() !== '') {
        var expr = RUMUS_KUSTOM.toUpperCase();
        var hasAnyInput = false;
        row.find('.grade-input').each(function() {
            var varName = $(this).data('var-name');
            var rawVal  = $(this).val();
            var val     = parseFloat(rawVal);
            var numVal  = (!isNaN(val) && rawVal !== '') ? val : 0;
            if (!isNaN(val) && rawVal !== '') hasAnyInput = true;
            if (varName) {
                expr = expr.split(varName.toUpperCase()).join(numVal.toString());
            }
        });
        if (!hasAnyInput) return null;
        expr = expr.replace(/[^0-9+\-*\/().\s]/g, '');
        if (!expr.trim()) return null;
        try {
            var res = Function('"use strict"; return (' + expr + ')')();
            return (typeof res === 'number' && !isNaN(res)) ? res : null;
        } catch(e) { return null; }
    } else {
        var weightedSum = 0, totalWeight = 0;
        var simpleSum = 0, count = 0;
        row.find('.grade-input').each(function() {
            var rawVal = $(this).val();
            var val = parseFloat(rawVal);
            var weight = parseFloat($(this).data('weight')) || 0;
            var isActive = $(this).data('active') === '1' || $(this).data('active') === 1;

            if (!isNaN(val) && rawVal !== '' && isActive) {
                simpleSum += val;
                count++;
                if (weight > 0) {
                    weightedSum += (val * weight);
                    totalWeight += weight;
                }
            }
        });
        if (count === 0) return null;
        if (totalWeight > 0) {
            return weightedSum / totalWeight;
        }
        return simpleSum / count;
    }
}

// ===================== NH Calculator =====================
function calculateNhFromNa(naVal) {
    if (naVal === null || naVal === undefined || isNaN(naVal)) return '';
    // Try skala_nilai from database first
    if (SKALA_NILAI && SKALA_NILAI.length > 0) {
        for (var i = 0; i < SKALA_NILAI.length; i++) {
            var bb = parseFloat(SKALA_NILAI[i].batas_bawah);
            var ba = parseFloat(SKALA_NILAI[i].batas_atas);
            if (naVal >= bb && naVal <= ba) return SKALA_NILAI[i].nilai_huruf;
        }
    }
    // Fallback hardcoded ranges
    if (naVal >= 85) return 'A';
    if (naVal >= 80) return 'A-';
    if (naVal >= 75) return 'B+';
    if (naVal >= 70) return 'B';
    if (naVal >= 65) return 'B-';
    if (naVal >= 60) return 'C+';
    if (naVal >= 55) return 'C';
    if (naVal >= 40) return 'D';
    return 'E';
}

// ===================== CPMK Calculator =====================
function calculateStudentCpmkRealtime(row) {
    if (!CPMK_MAPPING || CPMK_MAPPING.length === 0) return null;
    var cpmkResults = [];
    CPMK_MAPPING.forEach(function(cpmk) {
        var totalSubCpmkScore = 0, countSubCpmkWithScore = 0;
        if (cpmk.subs && cpmk.subs.length > 0) {
            cpmk.subs.forEach(function(sub) {
                var totalWeightedGrade = 0, totalWeight = 0;
                if (sub.bobots && sub.bobots.length > 0) {
                    sub.bobots.forEach(function(b) {
                        var inp = row.find('input[name*="[' + b.id_assesment + ']"]');
                        if (inp.length > 0) {
                            var rawVal = inp.val();
                            var val = parseFloat(rawVal);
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
        var finalCpmkScore = countSubCpmkWithScore > 0 ? (totalSubCpmkScore / countSubCpmkWithScore) : null;
        cpmkResults.push({
            kode_cpmk: cpmk.kode_cpmk,
            deskripsi: cpmk.deskripsi,
            nilai_cpmk: finalCpmkScore !== null ? Math.round(finalCpmkScore * 100) / 100 : null
        });
    });
    return cpmkResults;
}

// ===================== Recalculate Row (NA + NH) =====================
function recalculateRow(row) {
    var naVal = computeNaRealtime(row);
    var naCell = row.find('.na-value');
    naCell.text(naVal !== null ? naVal.toFixed(2) : '-');

    var nhSelect = row.find('.nh-select');
    var autoNh = calculateNhFromNa(naVal);
    nhSelect.val(autoNh || '');
}

// ===================== Live Input Event =====================
$(document).on('input change', '.grade-input', function() {
    recalculateRow($(this).closest('tr'));
});

// ===================== Filter Form Logic =====================
$(document).ready(function() {
    $('#program_id').on('change', function() {
        var programId = $(this).val();
        var ta = $('select[name="tahun_ajaran"]').val();
        var sem = $('select[name="semester"]').val();
        $('#id_matkul').html('<option value="">Memuat...</option>').prop('disabled', true);
        $('#kelas').html('<option value="">Pilih MK Dulu</option>').prop('disabled', true);
        if (programId) {
            $.ajax({
                url: '/get-matkul-by-prodi-active/' + programId + '?tahun_ajaran=' + encodeURIComponent(ta) + '&semester=' + encodeURIComponent(sem),
                type: 'GET',
                success: function(r) {
                    var o = '<option value="">Pilih Mata Kuliah</option>';
                    r.forEach(function(mk) { 
                        var semStr = mk.semester ? ' (Semester ' + mk.semester + ')' : '';
                        o += '<option value="'+mk.id+'">'+mk.kode_mk+' - '+mk.nama_mk+semStr+'</option>'; 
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

    $('#id_matkul').on('change', function() {
        var idMatkul = $(this).val();
        var ta = $('select[name="tahun_ajaran"]').val();
        var sem = $('select[name="semester"]').val();
        $('#kelas').html('<option value="">Memuat...</option>').prop('disabled', true);
        if (idMatkul) {
            $.ajax({
                url: '/get-kelas-by-matkul-active/' + idMatkul + '?tahun_ajaran=' + encodeURIComponent(ta) + '&semester=' + encodeURIComponent(sem),
                type: 'GET',
                success: function(r) {
                    var o = '<option value="">Semua Kelas</option>';
                    r.forEach(function(cls) { 
                        var val = cls.id || cls;
                        var rawName = (cls.name || cls).toString();
                        var label = rawName.toLowerCase().startsWith('kelas') ? rawName : 'Kelas ' + rawName;
                        o += '<option value="' + val + '">' + label + '</option>'; 
                    });
                    $('#kelas').html(o).prop('disabled', false);
                },
                error: function() { $('#kelas').html('<option value="">Semua Kelas</option>').prop('disabled', false); }
            });
        } else {
            $('#kelas').html('<option value="">Pilih MK Dulu</option>').prop('disabled', true);
        }
    });

    // Auto-recalculate all rows on page load
    $('#gradeTable tbody tr').each(function() {
        recalculateRow($(this));
    });
});

// ===================== Export Excel =====================
document.getElementById('btnExportExcel') && document.getElementById('btnExportExcel').addEventListener('click', function() {
    if (!MATKUL_ID || !PROGRAM_ID) { alert('Pilih mata kuliah dan prodi terlebih dahulu.'); return; }
    var table = document.getElementById('gradeTable');
    if (!table) return;

    var wb = XLSX.utils.book_new();
    var data = [];
    var headerCells = table.querySelectorAll('thead tr th');
    var headerRow = [];
    var colCount = headerCells.length;
    // Skip CPMK, NA, NH (last 3 cols)
    headerCells.forEach(function(th, i) {
        if (i < colCount - 3) headerRow.push(th.innerText.trim().split('\n')[0]);
    });
    data.push(headerRow);

    table.querySelectorAll('tbody tr').forEach(function(tr) {
        var cells = tr.querySelectorAll('td');
        var row = [];
        cells.forEach(function(td, i) {
            if (i < colCount - 3) {
                var inp = td.querySelector('input');
                row.push(inp ? (inp.value || '') : td.innerText.trim());
            }
        });
        data.push(row);
    });

    var ws = XLSX.utils.aoa_to_sheet(data);
    XLSX.utils.book_append_sheet(wb, ws, 'Nilai');
    XLSX.writeFile(wb, 'Template_Nilai_MK_' + MATKUL_ID + '.xlsx');
    showToast('File Excel berhasil diunduh!', '#28a745');
});

// ===================== Import Excel =====================
document.getElementById('excelImportFile') && document.getElementById('excelImportFile').addEventListener('change', function(e) {
    var file = e.target.files[0];
    if (!file) return;
    var reader = new FileReader();
    reader.onload = function(ev) {
        try {
            var rawData = new Uint8Array(ev.target.result);
            var wb = XLSX.read(rawData, { type: 'array' });
            var ws = wb.Sheets[wb.SheetNames[0]];
            var rows = XLSX.utils.sheet_to_json(ws, { header: 1, defval: '' });
            if (rows.length < 2) { showToast('File Excel kosong atau tidak valid.', '#dc3545'); return; }
            var headerRow = rows[0];
            var nimIndex = headerRow.indexOf('NIM');
            if (nimIndex < 0) { showToast('Kolom "NIM" tidak ditemukan di file Excel.', '#dc3545'); return; }

            var excelData = {};
            for (var r = 1; r < rows.length; r++) {
                var nim = String(rows[r][nimIndex]).trim();
                excelData[nim] = rows[r];
            }

            var filled = 0;
            var table = document.getElementById('gradeTable');
            table.querySelectorAll('tbody tr').forEach(function(tr) {
                var nimCell = tr.querySelectorAll('td')[1];
                if (!nimCell) return;
                var nim = nimCell.innerText.trim();
                if (!excelData[nim]) return;
                var exRow = excelData[nim];
                var inputs = tr.querySelectorAll('input.grade-input');
                inputs.forEach(function(inp, idx) {
                    var colVal = exRow[idx + 3];
                    if (colVal !== undefined && colVal !== '') {
                        inp.value = colVal;
                        inp.dispatchEvent(new Event('input', { bubbles: true }));
                        filled++;
                    }
                });
            });
            showToast('Import selesai! ' + filled + ' sel terisi dari Excel.', '#17a2b8');
        } catch (err) {
            showToast('Gagal membaca file Excel: ' + err.message, '#dc3545');
        }
    };
    reader.readAsArrayBuffer(file);
    e.target.value = '';
});

// ===================== Toggle Nilai Berlaku =====================
$(document).on('click', '.btn-toggle-active', function() {
    var id = $(this).data('id');
    var $btn = $(this);
    $.ajax({
        url: '/assesment/' + id + '/toggle-active',
        type: 'POST',
        headers: { 'X-CSRF-TOKEN': CSRF_TOKEN },
        success: function(res) {
            var nowActive = res.is_active;
            $btn.data('active', nowActive ? '1' : '0');
            $btn.text(nowActive ? 'Non-Aktifkan' : 'Aktifkan');
            $btn.removeClass('btn-success btn-danger').addClass(nowActive ? 'btn-danger' : 'btn-success');
            $btn.closest('tr').find('.status-cell').html('<span class="font-weight-bold ' + (nowActive ? 'text-success' : 'text-danger') + '">' + (nowActive ? 'Aktif' : 'Non-Aktif') + '</span>');

            // Update table column styling & input readonly
            $('.assesment-col-' + id).toggleClass('assesment-inactive', !nowActive);
            $('input[name*="[' + id + ']"]').each(function() {
                $(this).attr('readonly', !nowActive);
                $(this).attr('data-active', nowActive ? '1' : '0');
            });

            // Recalculate all rows
            $('#gradeTable tbody tr').each(function() { recalculateRow($(this)); });
            showToast(res.message, nowActive ? '#28a745' : '#6c757d');
        },
        error: function() { showToast('Gagal mengubah status assessment.', '#dc3545'); }
    });
});

// ===================== Save / Delete Rumus =====================
function insertVar(varName) {
    var inp = document.getElementById('inputRumus');
    inp.value = inp.value + varName;
    inp.focus();
}

$('#btnSaveRumus').on('click', function() {
    var rumus = $('#inputRumus').val().trim();
    if (!MATKUL_ID) { showToast('Pilih mata kuliah dulu.', '#dc3545'); return; }
    $.ajax({
        url: '/nilai-rumus/' + MATKUL_ID,
        type: 'POST',
        data: { rumus: rumus || ' ', _token: CSRF_TOKEN },
        success: function(res) {
            showToast(res.message, '#007bff');
            $('#modalSetRumus').modal('hide');
            setTimeout(function() { location.reload(); }, 1200);
        },
        error: function(xhr) { showToast((xhr.responseJSON && xhr.responseJSON.message) || 'Gagal menyimpan rumus.', '#dc3545'); }
    });
});

$('#btnDeleteRumus').on('click', function() {
    if (!confirm('Hapus rumus kustom? Nilai akhir akan kembali ke rata-rata otomatis.')) return;
    $.ajax({
        url: '/nilai-rumus/' + MATKUL_ID,
        type: 'POST',
        data: { _token: CSRF_TOKEN, _method: 'DELETE' },
        success: function(res) {
            showToast(res.message, '#6c757d');
            $('#inputRumus').val('');
            $('#modalSetRumus').modal('hide');
            setTimeout(function() { location.reload(); }, 1200);
        },
        error: function() { showToast('Gagal menghapus rumus.', '#dc3545'); }
    });
});

// ===================== CPMK Modal =====================
var cpmkChartInstance = null;

function renderCpmkContent(cpmkScores) {
    var html = '<div class="table-responsive mb-3"><table class="table table-bordered table-striped mb-0"><thead class="text-white" style="background-color:#1e3a8a;"><tr><th class="text-center" style="width:50px;">No</th><th>CPMK</th><th class="text-center" style="width:140px;">Nilai</th></tr></thead><tbody>';
    var labels = [], values = [];

    if (!cpmkScores || cpmkScores.length === 0) {
        html += '<tr><td colspan="3" class="text-center text-muted py-3">Belum ada data CPMK.</td></tr>';
    } else {
        cpmkScores.forEach(function(c, i) {
            var v = (c.nilai_cpmk !== null && c.nilai_cpmk !== undefined) ? parseFloat(c.nilai_cpmk).toFixed(2) : '-';
            html += '<tr><td class="text-center font-weight-bold">' + (i+1) + '</td><td><strong>' + c.kode_cpmk + '</strong><br><small class="text-muted">' + (c.deskripsi||'') + '</small></td><td class="text-center font-weight-bold text-primary">' + v + '</td></tr>';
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
        setTimeout(function() {
            var canvas = document.getElementById('modalRadarChart');
            if (!canvas) return;
            if (cpmkChartInstance) cpmkChartInstance.destroy();
            var isBar = labels.length < 3;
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
        }, 250);
    }
}

$(document).on('click', '.btn-cpmk', function(e) {
    e.preventDefault();
    var row    = $(this).closest('tr');
    var nim    = $(this).data('nim');
    var matkul = $(this).data('matkul');
    var nama   = $(this).data('nama');

    $('#cpmkMahasiswaNama').html('<strong>Mahasiswa:</strong> ' + nama + ' (' + nim + ')');

    // Try realtime calculation from current inputs first
    var localScores = calculateStudentCpmkRealtime(row);

    if (localScores && localScores.length > 0) {
        renderCpmkContent(localScores);
        $('#modalCpmkDetail').modal('show');
    } else {
        // Fallback to AJAX
        $('#cpmkDetailContent').html('<div class="text-center py-4"><i class="fas fa-spinner fa-spin fa-2x text-info"></i><p class="mt-2 text-muted">Memuat data CPMK...</p></div>');
        $('#modalCpmkDetail').modal('show');
        $.ajax({
            url: '/get-cpmk-scores/' + nim + '/' + matkul,
            type: 'GET',
            success: function(res) { renderCpmkContent(res.cpmk_scores || []); },
            error: function() { $('#cpmkDetailContent').html('<div class="alert alert-danger">Gagal memuat data CPMK.</div>'); }
        });
    }
});
</script>
@endsection
