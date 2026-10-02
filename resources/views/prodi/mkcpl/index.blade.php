@extends('layout.home')

@push('styles')
<style>
    /* Pelebaran container dan tabel matriks MK–CPL agar selebar menu PL & CPL */
    .page-wrapper > .page-breadcrumb {
        padding-left: 24px !important;
        padding-right: 24px !important;
    }
    #tblMkCpl, .table-cpl-studi {
        width: 100% !important;
        min-width: 100%;
    }
    #tblMkCpl th, #tblMkCpl td,
    .table-cpl-studi th, .table-cpl-studi td {
        vertical-align: middle !important;
    }
    .cpl-header-col {
        min-width: 80px;
    }
</style>
@endpush

@section('inti')

<div class="page-breadcrumb">
    <div class="row">
        <div class="col-12 d-flex align-items-center justify-content-between">
            <h4 class="page-title text-dark font-weight-bold">
                <i class="fas fa-project-diagram mr-2 text-primary"></i>
                Matriks Pemetaan Mata Kuliah ke CPL (MK–CPL)
            </h4>
            <small class="text-muted">
                Sesuai Sheet <strong>MK-CPL</strong> — Excel Pembobotan OBE USH
            </small>
        </div>
    </div>
</div>

<div class="px-3 px-md-4 mt-3">
    <div class="card shadow-sm border-0" style="border-radius: 12px; width: 100%;">
        <div class="card-body">

            {{-- ── TOOLBAR & FILTER ─────────────────────────────────────────── --}}
            <div class="d-flex flex-wrap align-items-center justify-content-between mb-4 pb-2 border-bottom" style="gap:10px;">

                {{-- Tombol Edit / Simpan --}}
                <div class="d-flex align-items-center" style="gap:8px;">
                    @if($selectedProdi && session('siakad_user_role') != 5 && !$cpls->isEmpty() && !$matkuls->isEmpty())
                        <button type="button" onclick="toggleEditMode()" id="btnToggleEdit"
                                class="btn btn-warning btn-rounded px-4 py-2 font-weight-bold shadow-sm view-mode-btn"
                                style="font-size:13px;">
                            <i class="fas fa-edit mr-1"></i> Edit Matriks MK–CPL
                        </button>
                        <div class="d-none edit-mode-action" style="gap:8px; display:flex!important;">
                            <button type="submit" form="formMkCplMatrix"
                                    class="btn btn-primary btn-rounded px-4 py-2 font-weight-bold shadow-sm"
                                    style="font-size:13px;">
                                <i class="fas fa-save mr-1"></i> Simpan Matriks
                            </button>
                            <button type="button" onclick="toggleEditMode()"
                                    class="btn btn-secondary btn-rounded px-3 py-2 font-weight-bold shadow-sm"
                                    style="font-size:13px;">
                                <i class="fas fa-times mr-1"></i> Batal
                            </button>
                        </div>
                    @endif

                    {{-- Tombol Copy Kurikulum --}}
                    @if($selectedProdi && session('siakad_user_role') != 5 && $kurikulums->count() > 1)
                        <button type="button" class="btn btn-outline-info btn-rounded px-3 py-2 font-weight-bold shadow-sm"
                                style="font-size:13px;" data-toggle="modal" data-target="#modalCopyMatrix">
                            <i class="fas fa-copy mr-1"></i> Salin dari Kurikulum Lain
                        </button>
                    @endif
                </div>

                {{-- Filter Prodi & Kurikulum --}}
                <form method="GET" action="{{ route('mkcpl.index') }}" class="form-inline">
                    <div class="input-group" style="gap:8px; flex-wrap:wrap;">
                        @if(isset($programs) && count($programs) == 1)
                            <input type="hidden" name="program_id" value="{{ $selectedProdi }}">
                        @endif
                        @if(isset($programs) && count($programs) > 1)
                            <select name="program_id" class="form-control form-control-sm border-0 bg-light font-weight-bold"
                                    style="border-radius:8px; min-width:200px;" onchange="this.form['id_kurikulum'].value=''; this.form.submit()">
                                <option value="">– Pilih Program Studi –</option>
                                @foreach($programs as $prog)
                                    <option value="{{ $prog->ID_PRODI }}"
                                        {{ $selectedProdi == $prog->ID_PRODI ? 'selected' : '' }}>
                                        {{ $prog->NAMA_PRODI }}
                                    </option>
                                @endforeach
                            </select>
                        @endif

                        <select name="id_kurikulum" class="form-control form-control-sm border-0 bg-light font-weight-bold"
                                style="border-radius:8px; min-width:175px;" onchange="this.form.submit()">
                            <option value="">– Semua Kurikulum –</option>
                            @foreach($kurikulums as $kur)
                                <option value="{{ $kur->id }}"
                                    {{ (isset($selectedKurikulum) && ($selectedKurikulum == $kur->id || $selectedKurikulum == $kur->ID_KURIKULUM)) ? 'selected' : '' }}>
                                    {{ $kur->NAMA_KURIKULUM }}
                                </option>
                            @endforeach
                        </select>

                        <button class="btn btn-primary btn-sm btn-rounded font-weight-bold px-3" type="submit">
                            <i class="fas fa-search mr-1"></i> Filter
                        </button>
                    </div>
                </form>
            </div>

            {{-- ── ALERT ───────────────────────────────────────────────────────── --}}
            @if(session('success'))
                <div class="alert alert-success alert-dismissible fade show font-weight-bold" role="alert" style="border-radius:8px;">
                    <i class="fas fa-check-circle mr-1"></i> {{ session('success') }}
                    <button type="button" class="close" data-dismiss="alert"><span>&times;</span></button>
                </div>
            @endif
            @if(session('error'))
                <div class="alert alert-danger alert-dismissible fade show font-weight-bold" role="alert" style="border-radius:8px;">
                    <i class="fas fa-exclamation-triangle mr-1"></i> {{ session('error') }}
                    <button type="button" class="close" data-dismiss="alert"><span>&times;</span></button>
                </div>
            @endif

            {{-- ── NAV PILLS (TABS) ────────────────────────────────────────── --}}
            <ul class="nav nav-pills mb-4" id="mkCplTabs" role="tablist" style="gap:8px;">
                <li class="nav-item" role="presentation">
                    <a class="nav-link active font-weight-bold px-4 py-2" id="tab-mkcpl-link" data-toggle="pill" href="#tab-mkcpl" role="tab" style="border-radius:20px; font-size:13px;">
                        <i class="fas fa-th mr-1"></i> 1. Matriks MK–CPL (Layer 2)
                    </a>
                </li>
                <li class="nav-item" role="presentation">
                    <a class="nav-link font-weight-bold px-4 py-2" id="tab-cplstudi-link" data-toggle="pill" href="#tab-cplstudi" role="tab" style="border-radius:20px; font-size:13px;">
                        <i class="fas fa-calculator mr-1"></i> 2. CPL Studi 100% (Layer 3 – Normalisasi SKS)
                    </a>
                </li>
            </ul>

            <div class="tab-content" id="mkCplTabsContent">

                {{-- ════════════════════════════════════════════════════════════════ --}}
                {{-- TAB 1: MATRIKS MK–CPL                                           --}}
                {{-- ════════════════════════════════════════════════════════════════ --}}
                <div class="tab-pane fade show active" id="tab-mkcpl" role="tabpanel">

                    {{-- ── INFO BOX ── --}}
                    <div class="alert alert-info border-0 mb-3 py-2 px-3" style="border-radius:8px; font-size:13px;">
                        <i class="fas fa-info-circle mr-1"></i>
                        <strong>Cara Baca:</strong> Setiap <strong>baris = 1 Mata Kuliah</strong>.
                        Bobot pada tiap kolom CPL menunjukkan kontribusi MK tersebut ke CPL.
                        <strong>Total per baris (MK) harus = 100%</strong>. Kosong / 0 = tidak berkontribusi.
                        Format input: desimal <code>0.25</code> atau persen <code>25</code> (auto-konversi).
                    </div>

                    {{-- ── TABEL MATRIKS ── --}}
                    @if(!$selectedProdi)
                        <div class="text-center py-5 text-muted">
                            <i class="fas fa-graduation-cap fa-3x mb-3 text-secondary"></i>
                            <h5 class="font-weight-bold mb-1">Silakan Pilih Program Studi Terlebih Dahulu</h5>
                            <p class="small text-muted mb-0">Pilih program studi pada bilah filter di atas untuk menampilkan matriks MK–CPL.</p>
                        </div>
                    @elseif($cpls->isEmpty() || $matkuls->isEmpty())
                        <div class="text-center py-5 text-muted">
                            <i class="fas fa-table fa-3x mb-3 text-secondary"></i>
                            <p class="font-weight-bold mb-1">Belum ada data CPL atau Mata Kuliah yang dikonfigurasi.</p>
                            <small>Pastikan CPL dan Mata Kuliah sudah ditambahkan untuk prodi ini.</small>
                        </div>
                    @else
                        <form method="POST" action="{{ route('mkcpl.store_matrix') }}" id="formMkCplMatrix">
                            @csrf
                            <input type="hidden" name="program_id"   value="{{ $selectedProdi }}">
                            <input type="hidden" name="id_kurikulum" value="{{ $selectedKurikulum }}">

                            <div class="table-responsive"
                                 style="border:1px solid #ced4da; border-radius:8px; overflow-x:auto; max-height:72vh; width: 100%;">
                                <table class="table table-bordered table-sm text-center align-middle mb-0"
                                       id="tblMkCpl" style="font-size:12.5px; color:#000; width: 100% !important; min-width: 100%;">

                                    {{-- ── HEADER ── --}}
                                    <thead style="position:sticky; top:0; z-index:10;">
                                        <tr style="background:#e2e6ea;" class="font-weight-bold">
                                            <th rowspan="2" style="width:40px; vertical-align:middle; background:#e2e6ea; border:1px solid #b1b7ba;">No</th>
                                            <th rowspan="2" style="width:90px; vertical-align:middle; background:#e2e6ea; border:1px solid #b1b7ba;">Sem</th>
                                            <th rowspan="2" style="width:90px; vertical-align:middle; background:#e2e6ea; border:1px solid #b1b7ba;">Kode MK</th>
                                            <th rowspan="2" style="min-width:280px; text-align:left; vertical-align:middle; background:#e2e6ea; border:1px solid #b1b7ba;">Nama Mata Kuliah</th>
                                            <th rowspan="2" style="width:55px; vertical-align:middle; background:#e2e6ea; border:1px solid #b1b7ba;">SKS</th>
                                            <th colspan="{{ $cpls->count() }}" class="text-center py-2"
                                                style="background:#d0e4ff; border:1px solid #b1b7ba;">
                                                <i class="fas fa-bullseye mr-1"></i> Capaian Pembelajaran Lulusan (CPL)
                                            </th>
                                            <th rowspan="2" style="width:80px; vertical-align:middle; background:#e2e6ea; border:1px solid #b1b7ba;">
                                                Total<br><small style="font-weight:normal;">(= 100%)</small>
                                            </th>
                                        </tr>
                                        <tr style="background:#f0f4ff;" class="font-weight-bold">
                                            @foreach($cpls as $cpl)
                                                <th class="text-center py-1 cpl-header-col" data-cpl-id="{{ $cpl->id }}"
                                                    style="min-width:75px; font-size:12px; background:#f0f4ff; border:1px solid #b1b7ba;"
                                                    title="{{ $cpl->deskripsi_cpl }}">
                                                    {{ $cpl->kode_cpl }}
                                                </th>
                                            @endforeach
                                        </tr>
                                    </thead>

                                    {{-- ── BODY ── --}}
                                    <tbody>
                                        @php $prevSem = null; $no = 0; @endphp
                                        @foreach($matkuls as $mk)
                                            @php
                                                if ($mk->semester !== null && $mk->semester !== $prevSem) {
                                                    $prevSem = $mk->semester;
                                                }
                                                $no++;
                                                $mkTotal = (float)($mkTotals[$mk->id] ?? 0);
                                                $mkTotalPct = ($mkTotal <= 1.0) ? $mkTotal * 100 : $mkTotal;
                                            @endphp
                                            <tr class="mk-row" data-mk-id="{{ $mk->id }}">
                                                <td class="text-center align-middle font-weight-bold text-dark bg-light">{{ $no }}</td>
                                                <td class="text-center align-middle text-muted">{{ $mk->semester ?? '-' }}</td>
                                                <td class="text-center align-middle font-weight-bold" style="font-size:12px;">
                                                    {{ $mk->kode_mk }}
                                                </td>
                                                <td class="text-left align-middle" style="font-size:12.5px;">
                                                    {{ $mk->nama_mk }}
                                                </td>
                                                <td class="text-center align-middle font-weight-bold">{{ $mk->sks }}</td>

                                                @foreach($cpls as $cpl)
                                                    @php
                                                        $bobot = $matrix[$mk->id][$cpl->id] ?? null;
                                                        $displayVal = $bobot !== null
                                                            ? ($bobot <= 1.0 ? number_format($bobot * 100, 0) : number_format($bobot, 0))
                                                            : '';
                                                        $inputVal = $bobot !== null
                                                            ? ($bobot <= 1.0 ? number_format($bobot * 100, 2, '.', '') : number_format($bobot, 2, '.', ''))
                                                            : '';
                                                    @endphp
                                                    <td class="align-middle p-1 cell-bobot"
                                                        data-mk-id="{{ $mk->id }}"
                                                        data-cpl-id="{{ $cpl->id }}">
                                                        <span class="view-mode font-weight-bold {{ $bobot ? 'text-primary' : 'text-muted' }}"
                                                              style="font-size:12px;">
                                                            {{ $displayVal ? $displayVal.'%' : '–' }}
                                                        </span>
                                                        @if(session('siakad_user_role') != 5)
                                                            <div class="edit-mode-input d-none">
                                                                <input type="number"
                                                                       name="matrix[{{ $mk->id }}][{{ $cpl->id }}]"
                                                                       class="form-control form-control-sm text-center input-matrix-bobot font-weight-bold"
                                                                       min="0" max="100" step="1"
                                                                       value="{{ $inputVal }}"
                                                                       placeholder="0"
                                                                       style="height:30px; font-size:12px; border-radius:5px; padding:2px 4px;"
                                                                       data-mk-id="{{ $mk->id }}">
                                                            </div>
                                                        @endif
                                                    </td>
                                                @endforeach

                                                {{-- Kolom Total per MK --}}
                                                <td class="text-center align-middle font-weight-bold col-total-mk" data-mk-id="{{ $mk->id }}">
                                                    @php
                                                        if ($mkTotalPct == 0) {
                                                            $bgT = '#6c757d'; $fgT = '#fff'; $ttT = 'Belum diisi';
                                                        } elseif (abs($mkTotalPct - 100) < 0.1) {
                                                            $bgT = '#28a745'; $fgT = '#fff'; $ttT = 'Sesuai (100%)';
                                                        } elseif ($mkTotalPct > 100.1) {
                                                            $bgT = '#dc3545'; $fgT = '#fff'; $ttT = 'Melebihi 100%';
                                                        } else {
                                                            $bgT = '#ffc107'; $fgT = '#111'; $ttT = 'Belum lengkap ('.$mkTotalPct.'%)';
                                                        }
                                                    @endphp
                                                    <span class="badge mk-total-badge px-2 py-1"
                                                          style="background:{{ $bgT }}!important; color:{{ $fgT }}!important; border-radius:5px; font-size:11.5px;"
                                                          title="{{ $ttT }}">
                                                        {{ number_format($mkTotalPct, 0) }}%
                                                    </span>
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>

                                    {{-- ── FOOTER: Total Per Kolom CPL ── --}}
                                    <tfoot style="position:sticky; bottom:0; z-index:10;">
                                        <tr class="bg-dark text-white font-weight-bold">
                                            <td colspan="5" class="text-right align-middle py-2 bg-dark" style="font-size:12.5px;">
                                                Jumlah MK berkontribusi:
                                            </td>
                                            @foreach($cpls as $cpl)
                                                @php
                                                    $cplCount = collect($matrix)->filter(fn($cplMap) =>
                                                        isset($cplMap[$cpl->id]) && $cplMap[$cpl->id] > 0
                                                    )->count();
                                                @endphp
                                                <td class="text-center align-middle py-2 bg-dark col-count-cpl"
                                                    data-cpl-id="{{ $cpl->id }}">
                                                    <span class="badge px-2 py-1"
                                                          style="background:{{ $cplCount > 0 ? '#0d6efd' : '#6c757d' }}!important;
                                                                 color:#fff!important; font-size:11.5px; border-radius:5px;">
                                                        {{ $cplCount }} MK
                                                    </span>
                                                </td>
                                            @endforeach
                                            <td class="bg-dark"></td>
                                        </tr>
                                    </tfoot>
                                </table>
                            </div>

                            {{-- Ringkasan Status --}}
                            @php
                                $totalMk   = $matkuls->count();
                                $mkLengkap = collect($mkTotals)->filter(fn($t) => abs(($t <= 1 ? $t*100 : $t) - 100) < 0.1)->count();
                                $mkBelum   = $totalMk - $mkLengkap;
                            @endphp
                            <div class="d-flex align-items-center mt-3" style="gap:12px; flex-wrap:wrap;">
                                <span class="badge badge-pill px-3 py-2"
                                      style="background:#e9f5e9; color:#155724; font-size:13px; border:1px solid #c3e6cb;">
                                    <i class="fas fa-check-circle mr-1"></i>
                                    {{ $mkLengkap }} MK sudah 100%
                                </span>
                                <span class="badge badge-pill px-3 py-2"
                                      style="background:#fff3cd; color:#856404; font-size:13px; border:1px solid #ffeeba;">
                                    <i class="fas fa-exclamation-circle mr-1"></i>
                                    {{ $mkBelum }} MK belum lengkap
                                </span>
                                <span class="badge badge-pill px-3 py-2"
                                      style="background:#d1ecf1; color:#0c5460; font-size:13px; border:1px solid #bee5eb;">
                                    <i class="fas fa-list mr-1"></i>
                                    Total: {{ $totalMk }} MK, {{ $cpls->count() }} CPL
                                </span>
                            </div>
                        </form>
                    @endif
                </div>

                {{-- ════════════════════════════════════════════════════════════════ --}}
                {{-- TAB 2: CPL STUDI 100% (NORMALISASI BERBASIS SKS)                 --}}
                {{-- ════════════════════════════════════════════════════════════════ --}}
                <div class="tab-pane fade" id="tab-cplstudi" role="tabpanel">

                    {{-- ── INFO BOX CPL STUDI ── --}}
                    <div class="alert alert-success border-0 mb-3 py-2 px-3" style="border-radius:8px; font-size:13px;">
                        <i class="fas fa-calculator mr-1"></i>
                        <strong>Penjelasan Sheet "CPL Studi 100%":</strong>
                        Menghitung kontribusi kumulatif seluruh MK terhadap masing-masing CPL <strong>sepanjang masa studi</strong> berbasis SKS.
                        <br>
                        <code>Skor Raw CPL = SKS MK × Bobot CPL di MK</code> &nbsp;|&nbsp;
                        <code>% CPL Studi = Skor Raw / Total Skor Raw CPL Seluruh MK</code>.
                        <strong>Total per kolom CPL = 100%</strong>.
                    </div>

                    @if(!$selectedProdi)
                        <div class="text-center py-5 text-muted">
                            <i class="fas fa-graduation-cap fa-3x mb-3 text-secondary"></i>
                            <h5 class="font-weight-bold mb-1">Silakan Pilih Program Studi Terlebih Dahulu</h5>
                            <p class="small text-muted mb-0">Pilih program studi pada bilah filter di atas untuk menampilkan CPL Studi 100%.</p>
                        </div>
                    @elseif($cpls->isEmpty() || $matkuls->isEmpty())
                        <div class="text-center py-5 text-muted">
                            <i class="fas fa-table fa-3x mb-3 text-secondary"></i>
                            <p class="font-weight-bold mb-1">Belum ada data CPL atau Mata Kuliah yang dikonfigurasi.</p>
                        </div>
                    @else
                        <div class="table-responsive"
                             style="border:1px solid #ced4da; border-radius:8px; overflow-x:auto; max-height:72vh; width: 100%;">
                            <table class="table table-bordered table-sm text-center align-middle mb-0 table-cpl-studi"
                                   style="font-size:12.5px; color:#000; width: 100% !important; min-width: 100%;">
                                <thead style="position:sticky; top:0; z-index:10;">
                                    <tr style="background:#e2e6ea;" class="font-weight-bold">
                                        <th rowspan="2" style="width:40px; vertical-align:middle; background:#e2e6ea; border:1px solid #b1b7ba;">No</th>
                                        <th rowspan="2" style="width:90px; vertical-align:middle; background:#e2e6ea; border:1px solid #b1b7ba;">Sem</th>
                                        <th rowspan="2" style="width:90px; vertical-align:middle; background:#e2e6ea; border:1px solid #b1b7ba;">Kode MK</th>
                                        <th rowspan="2" style="min-width:280px; text-align:left; vertical-align:middle; background:#e2e6ea; border:1px solid #b1b7ba;">Nama Mata Kuliah</th>
                                        <th rowspan="2" style="width:55px; vertical-align:middle; background:#e2e6ea; border:1px solid #b1b7ba;">SKS</th>
                                        <th colspan="{{ $cpls->count() }}" class="text-center py-2"
                                            style="background:#d1e7dd; border:1px solid #b1b7ba;">
                                            <i class="fas fa-chart-bar mr-1"></i> Persentase Kontribusi CPL Studi (% per Kolom)
                                        </th>
                                    </tr>
                                    <tr style="background:#e8f5e9;" class="font-weight-bold">
                                        @foreach($cpls as $cpl)
                                            <th class="text-center py-1"
                                                style="min-width:85px; font-size:12px; background:#e8f5e9; border:1px solid #b1b7ba;"
                                                title="{{ $cpl->deskripsi_cpl }}">
                                                {{ $cpl->kode_cpl }}
                                            </th>
                                        @endforeach
                                    </tr>
                                </thead>
                                <tbody>
                                    @php $no2 = 0; @endphp
                                    @foreach($matkuls as $mk)
                                        @php $no2++; @endphp
                                        <tr>
                                            <td class="text-center align-middle font-weight-bold text-dark bg-light">{{ $no2 }}</td>
                                            <td class="text-center align-middle text-muted">{{ $mk->semester ?? '-' }}</td>
                                            <td class="text-center align-middle font-weight-bold" style="font-size:12px;">{{ $mk->kode_mk }}</td>
                                            <td class="text-left align-middle" style="font-size:12.5px;">{{ $mk->nama_mk }}</td>
                                            <td class="text-center align-middle font-weight-bold">{{ $mk->sks }}</td>

                                            @foreach($cpls as $cpl)
                                                @php
                                                    $pctVal = $cplStudiMatrix[$mk->id][$cpl->id] ?? 0;
                                                    $rawVal = $rawScoreMatrix[$mk->id][$cpl->id] ?? 0;
                                                @endphp
                                                <td class="align-middle p-1 text-center"
                                                    title="Skor Raw: {{ number_format($rawVal, 2) }} (SKS {{ $mk->sks }} × {{ number_format(($matrix[$mk->id][$cpl->id] ?? 0) > 1 ? ($matrix[$mk->id][$cpl->id] ?? 0)/100 : ($matrix[$mk->id][$cpl->id] ?? 0), 2) }})">
                                                    @if($pctVal > 0)
                                                        <span class="font-weight-bold text-success" style="font-size:12px;">
                                                            {{ number_format($pctVal, 2) }}%
                                                        </span>
                                                    @else
                                                        <span class="text-muted" style="font-size:12px;">–</span>
                                                    @endif
                                                </td>
                                            @endforeach
                                        </tr>
                                    @endforeach
                                </tbody>
                                <tfoot style="position:sticky; bottom:0; z-index:10;">
                                    <tr class="bg-dark text-white font-weight-bold">
                                        <td colspan="5" class="text-right align-middle py-2 bg-dark" style="font-size:12px;">
                                            Total Skor Raw (SKS × Bobot):
                                        </td>
                                        @foreach($cpls as $cpl)
                                            <td class="text-center align-middle py-2 bg-dark" style="font-size:11.5px; color:#ffc107;">
                                                {{ number_format($totalCplScores[$cpl->id] ?? 0, 2) }}
                                            </td>
                                        @endforeach
                                    </tr>
                                    <tr class="bg-success text-white font-weight-bold">
                                        <td colspan="5" class="text-right align-middle py-2 bg-success" style="font-size:12.5px;">
                                            Total Persentase CPL Studi:
                                        </td>
                                        @foreach($cpls as $cpl)
                                            @php $totPct = ($totalCplScores[$cpl->id] ?? 0) > 0 ? 100.0 : 0.0; @endphp
                                            <td class="text-center align-middle py-2 bg-success text-white">
                                                <span class="badge badge-light text-dark font-weight-bold px-2 py-1" style="font-size:11.5px;">
                                                    {{ number_format($totPct, 0) }}%
                                                </span>
                                            </td>
                                        @endforeach
                                    </tr>
                                </tfoot>
                            </table>
                        </div>
                    @endif
                </div>

            </div>

        </div>
    </div>
</div>

{{-- ── MODAL: Copy dari Kurikulum Lain ──────────────────────────────────────── --}}
@if($kurikulums->count() > 1)
<div class="modal fade" id="modalCopyMatrix" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content shadow" style="border-radius:12px; border:none;">
            <div class="modal-header bg-info text-white" style="border-radius:12px 12px 0 0;">
                <h5 class="modal-title font-weight-bold">
                    <i class="fas fa-copy mr-2"></i> Salin Matriks MK–CPL
                </h5>
                <button type="button" class="close text-white" data-dismiss="modal"><span>&times;</span></button>
            </div>
            <form method="POST" action="{{ route('mkcpl.copy_matrix') }}">
                @csrf
                <input type="hidden" name="program_id" value="{{ $selectedProdi }}">
                <div class="modal-body p-4">
                    <p class="text-muted small mb-3">
                        Salin semua data matriks MK–CPL dari kurikulum sumber ke kurikulum tujuan.
                        Data yang sudah ada di kurikulum tujuan akan <strong>ditimpa</strong>.
                    </p>
                    <div class="form-group">
                        <label class="font-weight-bold text-dark">Kurikulum Sumber <span class="text-danger">*</span></label>
                        <select name="id_kurikulum_sumber" class="form-control" required>
                            <option value="">– Pilih Kurikulum Sumber –</option>
                            @foreach($kurikulums as $kur)
                                <option value="{{ $kur->id }}">{{ $kur->NAMA_KURIKULUM }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="form-group mb-0">
                        <label class="font-weight-bold text-dark">Kurikulum Tujuan <span class="text-danger">*</span></label>
                        <select name="id_kurikulum_tujuan" class="form-control" required>
                            <option value="">– Pilih Kurikulum Tujuan –</option>
                            @foreach($kurikulums as $kur)
                                <option value="{{ $kur->id }}"
                                    {{ (isset($selectedKurikulum) && ($selectedKurikulum == $kur->id || $selectedKurikulum == $kur->ID_KURIKULUM)) ? 'selected' : '' }}>
                                    {{ $kur->NAMA_KURIKULUM }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div class="modal-footer" style="border-radius:0 0 12px 12px;">
                    <button type="button" class="btn btn-secondary btn-rounded" data-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-info btn-rounded font-weight-bold"
                            onclick="return confirm('Yakin ingin menimpa data kurikulum tujuan?')">
                        <i class="fas fa-copy mr-1"></i> Salin Sekarang
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endif

{{-- ── SCRIPT ────────────────────────────────────────────────────────────────── --}}
<script>
let editMode = false;

function toggleEditMode() {
    editMode = !editMode;
    if (editMode) {
        $('.view-mode').addClass('d-none');
        $('.view-mode-btn').addClass('d-none');
        $('.edit-mode-input').removeClass('d-none');
        $('.edit-mode-action').removeClass('d-none').css('display', 'flex');
    } else {
        $('.view-mode').removeClass('d-none');
        $('.view-mode-btn').removeClass('d-none');
        $('.edit-mode-input').addClass('d-none');
        $('.edit-mode-action').addClass('d-none');
    }
}

document.addEventListener('DOMContentLoaded', function () {

    // ── Hitung total per baris MK ──────────────────────────────────────────
    function recalcMkTotal(mkId) {
        let total = 0;
        $('#tblMkCpl tbody tr[data-mk-id="' + mkId + '"] .input-matrix-bobot').each(function () {
            const v = parseFloat($(this).val()) || 0;
            total += v;
        });

        // Jika semua input kosong, coba dari view-mode spans
        if (total === 0) {
            $('#tblMkCpl tbody tr[data-mk-id="' + mkId + '"] .view-mode').each(function () {
                const txt = $(this).text().replace('%','').replace(',','.').trim();
                if (txt && txt !== '–') total += parseFloat(txt) || 0;
            });
        }

        total = Math.round(total * 1000) / 1000;

        const $badge = $('#tblMkCpl tbody tr[data-mk-id="' + mkId + '"] .mk-total-badge');
        $badge.text(total.toFixed(0) + '%');

        let bg, fg, title;
        if (total === 0) {
            bg = '#6c757d'; fg = '#fff'; title = 'Belum diisi';
        } else if (Math.abs(total - 100) < 0.5) {
            bg = '#28a745'; fg = '#fff'; title = 'Sesuai (100%)';
        } else if (total > 100.5) {
            bg = '#dc3545'; fg = '#fff'; title = 'Melebihi 100%';
        } else {
            bg = '#ffc107'; fg = '#111'; title = 'Belum lengkap (' + total + '%)';
        }
        $badge.attr('style', `background:${bg}!important; color:${fg}!important; border-radius:5px; font-size:11.5px; padding:3px 8px;`);
        $badge.attr('title', title);
    }

    // ── Hitung jumlah MK berkontribusi per kolom CPL ──────────────────────
    function recalcCplCount(cplId) {
        let count = 0;
        $('#tblMkCpl tbody .cell-bobot[data-cpl-id="' + cplId + '"]').each(function () {
            const $input = $(this).find('.input-matrix-bobot');
            const $view  = $(this).find('.view-mode');
            let v = 0;
            if (editMode && $input.length) {
                v = parseFloat($input.val()) || 0;
            } else {
                const txt = $view.text().replace('%','').replace(',','.').trim();
                v = (txt && txt !== '–') ? parseFloat(txt) || 0 : 0;
            }
            if (v > 0) count++;
        });

        const $badge = $('#tblMkCpl tfoot .col-count-cpl[data-cpl-id="' + cplId + '"] .badge');
        $badge.text(count + ' MK');
        $badge.attr('style', `background:${count > 0 ? '#0d6efd' : '#6c757d'}!important; color:#fff!important; font-size:11.5px; border-radius:5px;`);
    }

    // ── Event: input berubah ───────────────────────────────────────────────
    $(document).on('input', '.input-matrix-bobot', function () {
        const mkId  = $(this).data('mk-id');
        const $cell = $(this).closest('.cell-bobot');
        const cplId = $cell.data('cpl-id');
        recalcMkTotal(mkId);
        recalcCplCount(cplId);
    });

    // ── Validasi saat submit ───────────────────────────────────────────────
    $('#formMkCplMatrix').on('submit', function (e) {
        let hasError = false;
        let errMsg   = '';

        $('#tblMkCpl tbody tr.mk-row').each(function () {
            const mkId   = $(this).data('mk-id');
            const namaMk = $(this).find('td:nth-child(4)').text().trim();
            let total = 0;

            $(this).find('.input-matrix-bobot').each(function () {
                total += parseFloat($(this).val()) || 0;
            });

            total = Math.round(total * 1000) / 1000;

            if (total > 100.5) {
                hasError = true;
                errMsg   = `Total bobot CPL untuk "${namaMk}" adalah ${total}%, melebihi batas 100%!`;
                return false; // break
            }
        });

        if (hasError) {
            e.preventDefault();
            alert(errMsg);
            return false;
        }
    });

    // ── Init: hitung semua saat halaman load ──────────────────────────────
    $('#tblMkCpl tbody tr.mk-row').each(function () {
        recalcMkTotal($(this).data('mk-id'));
    });
    $('.cpl-header-col').each(function () {
        recalcCplCount($(this).data('cpl-id'));
    });
});
</script>
@endsection
