@extends('layout.home')
@section('inti')
<div class="page-breadcrumb">
    <div class="row">
        <div class="col-12">
            <div class="d-flex align-items-center justify-content-between">
                <div>
                    <h4 class="page-title text-dark font-weight-bold mb-1">Matriks Pemetaan Profil Lulusan (PL) ke CPL</h4>
                    <p class="text-muted small mb-0">Format Matriks Standar OBE: Setiap baris Profil Lulusan (PL) dibobotkan ke CPL penyusunnya (Akumulasi per PL wajib 100%).</p>
                </div>
                <div class="d-flex" style="gap: 8px;">
                    <a href="{{ route('cpl.index', ['program_id' => $selectedProdi, 'id_kurikulum' => $selectedKurikulum]) }}" class="btn btn-outline-secondary btn-rounded px-3 py-2 font-weight-bold shadow-sm" style="font-size: 13px;">
                        <i class="fas fa-list mr-1"></i> Master CPL
                    </a>
                    <a href="{{ route('pl.index') }}" class="btn btn-outline-secondary btn-rounded px-3 py-2 font-weight-bold shadow-sm" style="font-size: 13px;">
                        <i class="fas fa-graduation-cap mr-1"></i> Master PL
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="container-fluid">
    <div class="card shadow-sm border-0 mb-4" style="border-radius: 12px;">
        <div class="card-body">
            {{-- Header Toolbar & Filter --}}
            <div class="d-flex flex-wrap align-items-center justify-content-between mb-4 pb-2 border-bottom" style="gap: 10px;">
                <div class="d-flex align-items-center" style="gap: 8px;">
                    @if(session('siakad_user_role') != 5 && !$cpls->isEmpty() && !$pls->isEmpty())
                        <button type="button" onclick="toggleEditMode()" class="btn btn-warning btn-rounded px-4 py-2 font-weight-bold shadow-sm view-mode-btn" style="font-size: 13px;">
                            <i class="fas fa-edit mr-1"></i> Edit Matriks CPL - PL
                        </button>
                        <div class="d-none edit-mode-action" style="gap: 8px;">
                            <button type="submit" form="formCplPlMatrix" class="btn btn-primary btn-rounded px-4 py-2 font-weight-bold shadow-sm" style="font-size: 13px;">
                                <i class="fas fa-save mr-1"></i> Simpan Matriks CPL - PL
                            </button>
                            <button type="button" onclick="toggleEditMode()" class="btn btn-secondary btn-rounded px-3 py-2 font-weight-bold shadow-sm" style="font-size: 13px;">
                                <i class="fas fa-times mr-1"></i> Batal Edit
                            </button>
                        </div>
                    @endif
                </div>
                <form method="GET" action="{{ route('cplpl.index') }}" class="form-inline">
                    <div class="input-group">
                        <select name="program_id" class="form-control form-control-sm bg-light text-dark font-weight-bold border-0 mr-2" style="border-radius: 8px; min-width: 220px;" onchange="this.form.submit()" {{ isset($programs) && count($programs) == 1 ? 'disabled' : '' }}>
                            @if(!isset($programs) || count($programs) > 1)
                                <option value="">- Pilih Prodi -</option>
                            @endif
                            @if(isset($programs))
                                @foreach($programs as $prog)
                                    <option value="{{ $prog->ID_PRODI }}" {{ (request('program_id') == $prog->ID_PRODI || $selectedProdi == $prog->ID_PRODI) ? 'selected' : '' }}>
                                        {{ $prog->NAMA_PRODI }}
                                    </option>
                                @endforeach
                            @endif
                        </select>
                        <select name="id_kurikulum" class="form-control form-control-sm bg-light text-dark font-weight-bold border-0 mr-2" style="border-radius: 8px; min-width: 180px;" onchange="this.form.submit()">
                            <option value="">-- Semua Kurikulum --</option>
                            @if(isset($kurikulums))
                                @foreach($kurikulums as $kur)
                                    <option value="{{ $kur->id }}" {{ (isset($selectedKurikulum) && ($selectedKurikulum == $kur->id || $selectedKurikulum == $kur->ID_KURIKULUM)) ? 'selected' : '' }}>
                                        {{ $kur->NAMA_KURIKULUM }}
                                    </option>
                                @endforeach
                            @endif
                        </select>
                        <div class="input-group-append mr-2">
                            <button class="btn btn-primary btn-sm btn-rounded font-weight-bold px-3" type="submit">
                                <i class="fas fa-search mr-1"></i> Filter
                            </button>
                        </div>
                        <span class="badge badge-secondary px-3 py-2 font-weight-bold text-dark bg-light border" style="border-radius: 8px; font-size: 12px;" title="Tahun Akademik & Semester Aktif">
                            <i class="fas fa-calendar-check mr-1 text-info"></i> TA Aktif: {{ $aktifTahunAjaranGlobal ?? '2025/2026' }} ({{ $aktifSemesterGlobal ?? 'Ganjil' }})
                        </span>
                    </div>
                </form>
            </div>

            @if(session('success'))
                <div class="alert alert-success alert-dismissible fade show font-weight-bold" role="alert" style="border-radius: 8px;">
                    <i class="fas fa-check-circle mr-1"></i> {{ session('success') }}
                    <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
            @endif

            @if(session('warning'))
                <div class="alert alert-warning alert-dismissible fade show font-weight-bold" role="alert" style="border-radius: 8px;">
                    <i class="fas fa-exclamation-circle mr-1"></i> {{ session('warning') }}
                    <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
            @endif

            @if(session('error'))
                <div class="alert alert-danger alert-dismissible fade show font-weight-bold" role="alert" style="border-radius: 8px;">
                    <i class="fas fa-exclamation-triangle mr-1"></i> {{ session('error') }}
                    <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
            @endif

            {{-- Ringkasan Status PL --}}
            @if(!$pls->isEmpty() && !$cpls->isEmpty())
                @php
                    $plLengkap = collect($plTotals)->filter(fn($t) => abs($t - 1.0) < 0.001)->count();
                    $plBelum   = $pls->count() - $plLengkap;
                    $plKosong  = collect($pls)->filter(fn($pl) => !isset($plTotals[$pl->id]) || $plTotals[$pl->id] == 0)->count();
                @endphp
                <div class="d-flex align-items-center mb-3" style="gap:10px; flex-wrap:wrap;">
                    <span class="badge badge-pill px-3 py-2"
                          style="background:#e9f5e9; color:#155724; font-size:12.5px; border:1px solid #c3e6cb;">
                        <i class="fas fa-check-circle mr-1"></i> {{ $plLengkap }} PL sudah 100%
                    </span>
                    @if($plBelum > 0)
                    <span class="badge badge-pill px-3 py-2"
                          style="background:#fff3cd; color:#856404; font-size:12.5px; border:1px solid #ffeeba;">
                        <i class="fas fa-exclamation-circle mr-1"></i> {{ $plBelum }} PL belum lengkap (belum 100%)
                    </span>
                    @endif
                    @if($plKosong > 0)
                    <span class="badge badge-pill px-3 py-2"
                          style="background:#f8d7da; color:#721c24; font-size:12.5px; border:1px solid #f5c6cb;">
                        <i class="fas fa-times-circle mr-1"></i> {{ $plKosong }} PL belum diisi sama sekali
                    </span>
                    @endif
                    <span class="badge badge-pill px-3 py-2"
                          style="background:#d1ecf1; color:#0c5460; font-size:12.5px; border:1px solid #bee5eb;">
                        <i class="fas fa-info-circle mr-1"></i>
                        {{ $pls->count() }} Profil Lulusan & {{ $cpls->count() }} Capaian Pembelajaran (CPL)
                    </span>
                    <small class="text-muted ml-auto">
                        <i class="fas fa-keyboard mr-1 text-primary"></i>
                        Input dapat berupa persentase (contoh: <code>15</code>) atau desimal (<code>0.15</code>).
                    </small>
                </div>
            @endif

            @if($cpls->isEmpty() || $pls->isEmpty())
                <div class="text-center py-5 text-muted">
                    <i class="fas fa-table fa-3x mb-3 text-secondary"></i>
                    <p class="font-weight-bold mb-0">Belum ada data CPL atau PL yang dikonfigurasi pada program studi ini.</p>
                    <div class="mt-3">
                        @if($pls->isEmpty())
                            <a href="{{ route('pl.create') }}" class="btn btn-sm btn-primary btn-rounded mr-2">
                                <i class="fas fa-plus mr-1"></i> Tambah PL Dahulu
                            </a>
                        @endif
                        @if($cpls->isEmpty())
                            <a href="{{ route('cpl.create') }}" class="btn btn-sm btn-info btn-rounded">
                                <i class="fas fa-plus mr-1"></i> Tambah CPL Dahulu
                            </a>
                        @endif
                    </div>
                </div>
            @else
                {{-- TABEL MATRIKS PEMETAAN PL KE CPL (EXCEL MODE: BARIS = PL, KOLOM = CPL) --}}
                <form method="POST" action="{{ route('cplpl.store_matrix') }}" id="formCplPlMatrix">
                    @csrf
                    <input type="hidden" name="program_id" value="{{ $selectedProdi }}">
                    <input type="hidden" name="id_kurikulum" value="{{ $selectedKurikulum }}">

                    <div class="table-responsive shadow-sm" style="border: 1px solid #ced4da; border-radius: 8px; overflow-x: auto; max-height: 75vh;">
                        <table class="table table-bordered text-center align-middle mb-0" id="tblCplPlMatrix" style="font-size: 13px; color: #000;">
                            <thead style="position: sticky; top: 0; z-index: 10;">
                                {{-- Baris 1: Header Matriks --}}
                                <tr style="background-color: #f1f3f5; color: #000000;" class="font-weight-bold">
                                    <th rowspan="2" style="width: 45px; vertical-align: middle; background-color: #e9ecef; color: #000000 !important; border: 1px solid #ced4da;">No</th>
                                    <th rowspan="2" style="width: 100px; vertical-align: middle; background-color: #e9ecef; color: #000000 !important; border: 1px solid #ced4da;">Kode PL</th>
                                    <th rowspan="2" style="min-width: 260px; vertical-align: middle; background-color: #e9ecef; color: #000000 !important; border: 1px solid #ced4da;" class="text-left">
                                        <i class="fas fa-graduation-cap mr-1 text-primary"></i> Profil Lulusan (PL)
                                    </th>
                                    <th colspan="{{ max(1, $cpls->count()) }}" class="text-center py-2 font-weight-bold" style="background-color: #e2e6ea; color: #000000 !important; border: 1px solid #ced4da; font-size: 13.5px;">
                                        Capaian Pembelajaran Lulusan (CPL)
                                    </th>
                                    <th rowspan="2" style="width: 140px; vertical-align: middle; background-color: #e9ecef; color: #000000 !important; border: 1px solid #ced4da;">
                                        Total Bobot (%)<br/>
                                        <small style="font-size: 11px; font-weight: normal; color: #495057;">(Wajib 100%)</small>
                                    </th>
                                </tr>
                                {{-- Baris 2: Kolom Masing-Masing CPL --}}
                                <tr style="background-color: #f8f9fa; color: #000000;" class="font-weight-bold border-bottom">
                                    @foreach($cpls as $cplIndex => $cpl)
                                        <th class="text-center py-2 cpl-header-col" data-cpl-id="{{ $cpl->id }}" data-cpl-idx="{{ $cplIndex }}" style="min-width: 85px; color: #000000 !important; background-color: #f8f9fa; border: 1px solid #ced4da;" title="{{ $cpl->kode_cpl }}: {{ $cpl->deskripsi_cpl }}">
                                            <span class="d-block font-weight-bold" style="font-size: 13px; color: #000000 !important;">{{ $cpl->kode_cpl }}</span>
                                        </th>
                                    @endforeach
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($pls as $plIndex => $pl)
                                    @php
                                        $totalPl = (float)($plTotals[$pl->id] ?? 0);
                                        $totalPlPct = round($totalPl * 100, 1);
                                    @endphp
                                    <tr class="pl-row" data-pl-id="{{ $pl->id }}" data-pl-idx="{{ $plIndex }}">
                                        {{-- No --}}
                                        <td class="text-center align-middle font-weight-bold text-dark bg-light" style="border: 1px solid #ced4da;">{{ $loop->iteration }}</td>
                                        
                                        {{-- Kode PL --}}
                                        <td class="text-center align-middle" style="border: 1px solid #ced4da;">
                                            <span class="badge badge-dark px-2 py-1 font-weight-bold" style="font-size: 12.5px;">
                                                {{ $pl->kode_pl ?? ('PL-' . $pl->id) }}
                                            </span>
                                        </td>
                                        
                                        {{-- Profil Lulusan (Deskripsi) --}}
                                        <td class="text-left align-middle font-weight-bold text-dark" style="border: 1px solid #ced4da; font-size: 13px;">
                                            {{ $pl->deskripsi_pl }}
                                        </td>

                                        {{-- Kolom Input Bobot per CPL (Horizontal) --}}
                                        @foreach($cpls as $cplIndex => $cpl)
                                            @php
                                                $bobot = $matrix[$cpl->id][$pl->id] ?? null;
                                                $valStr = ($bobot !== null && $bobot > 0) ? (float)round($bobot * 100, 2) : '';
                                                $dispStr = ($bobot !== null && $bobot > 0) ? (round($bobot * 100, 1) . '%') : '-';
                                            @endphp
                                            <td class="align-middle p-1 cell-bobot" data-cpl-id="{{ $cpl->id }}" data-pl-id="{{ $pl->id }}" style="border: 1px solid #ced4da; background-color: {{ $bobot > 0 ? '#f0f7ff' : '#ffffff' }};">
                                                <span class="view-mode font-weight-bold {{ $bobot > 0 ? 'text-primary' : 'text-muted' }}" style="font-size: 13px;">
                                                    {{ $dispStr }}
                                                </span>
                                                @if(session('siakad_user_role') != 5)
                                                    <div class="edit-mode-input d-none">
                                                        <input type="number"
                                                               name="matrix[{{ $cpl->id }}][{{ $pl->id }}]"
                                                               class="form-control form-control-sm text-center input-matrix-bobot font-weight-bold"
                                                               min="0" max="100" step="any"
                                                               value="{{ $valStr }}"
                                                               placeholder="0"
                                                               style="height: 32px; font-size: 12.5px; border-radius: 6px;"
                                                               data-pl-id="{{ $pl->id }}"
                                                               data-cpl-id="{{ $cpl->id }}">
                                                    </div>
                                                @endif
                                            </td>
                                        @endforeach

                                        {{-- Kolom Total Bobot per Baris PL --}}
                                        @php
                                            if ($totalPl == 0) {
                                                $rowBadgeBg    = '#6c757d';
                                                $rowBadgeTitle = 'Belum ada bobot (0%)';
                                                $rowBadgeText  = '0.0%';
                                            } elseif (abs($totalPl - 1.0) < 0.001) {
                                                $rowBadgeBg    = '#28a745';
                                                $rowBadgeTitle = 'Sesuai Standar OBE (100%)';
                                                $rowBadgeText  = '100.0%';
                                            } elseif ($totalPl > 1.0001) {
                                                $rowBadgeBg    = '#dc3545';
                                                $rowBadgeTitle = 'Melebihi batas maksimal 100%!';
                                                $rowBadgeText  = $totalPlPct . '%';
                                            } else {
                                                $rowBadgeBg    = '#fd7e14';
                                                $rowBadgeTitle = "Belum mencapai 100% (baru {$totalPlPct}%)";
                                                $rowBadgeText  = $totalPlPct . '%';
                                            }
                                        @endphp
                                        <td class="text-center align-middle py-2 row-total-pl" data-pl-id="{{ $pl->id }}" style="border: 1px solid #ced4da; background:#fdfdfe;">
                                            <span class="badge row-total-badge px-3 py-2 font-weight-bold"
                                                  style="background-color: {{ $rowBadgeBg }} !important; color: #ffffff !important; font-size: 13px; border-radius: 6px;"
                                                  title="{{ $rowBadgeTitle }}">
                                                {{ $rowBadgeText }}
                                            </span>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </form>

                {{-- ════ TABEL REFERENSI CPL (MIRRORING EXCEL SHEET PL-CPL BAGIAN BAWAH) ════ --}}
                <div class="card mt-4 border shadow-sm" style="border-radius: 12px;">
                    <div class="card-header bg-light border-bottom py-3 d-flex align-items-center justify-content-between">
                        <h6 class="font-weight-bold text-dark mb-0">
                            <i class="fas fa-book-open text-info mr-2"></i> Keterangan Rumusan Capaian Pembelajaran Lulusan (CPL)
                        </h6>
                        <span class="badge badge-secondary px-3 py-1 font-weight-bold" style="font-size: 12px;">
                            {{ $cpls->count() }} CPL Terdaftar
                        </span>
                    </div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-striped table-hover mb-0 align-middle">
                                <thead class="bg-white font-weight-bold text-dark border-bottom">
                                    <tr>
                                        <th style="width: 50px;" class="text-center">No</th>
                                        <th style="width: 120px;" class="text-center">Kode CPL</th>
                                        <th>Rumusan Capaian Pembelajaran Lulusan</th>
                                        <th style="width: 180px;">Kurikulum</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($cpls as $cplIndex => $cpl)
                                    <tr>
                                        <td class="text-center font-weight-bold text-muted">{{ $loop->iteration }}</td>
                                        <td class="text-center">
                                            <strong class="font-weight-bold text-dark" style="font-size: 13.5px; color: #000000 !important;">
                                                {{ $cpl->kode_cpl }}
                                            </strong>
                                        </td>
                                        <td class="font-weight-medium text-dark" style="font-size: 13px; line-height: 1.5;">
                                            {{ $cpl->deskripsi_cpl }}
                                        </td>
                                        <td class="text-secondary font-weight-bold" style="font-size: 12.5px;">
                                            {{ $cpl->nama_kurikulum }}
                                        </td>
                                    </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

            @endif
        </div>
    </div>
</div>

<script>
let editMode = false;

function toggleEditMode() {
    editMode = !editMode;
    if (editMode) {
        $('.view-mode').addClass('d-none');
        $('.view-mode-btn').addClass('d-none');
        $('.edit-mode-input').removeClass('d-none');
        $('.edit-mode-action').removeClass('d-none').addClass('d-flex');
    } else {
        $('.view-mode').removeClass('d-none');
        $('.view-mode-btn').removeClass('d-none');
        $('.edit-mode-input').addClass('d-none');
        $('.edit-mode-action').addClass('d-none').removeClass('d-flex');
    }
}

document.addEventListener('DOMContentLoaded', function() {

    /**
     * Hitung total bobot horizontal per baris PL
     * Mendukung input persen (15) maupun desimal (0.15)
     */
    function calculateRowPlTotals() {
        $('#tblCplPlMatrix tbody tr.pl-row').each(function() {
            const $row = $(this);
            const plId = $row.data('pl-id');
            let rowTotalDecimal = 0;
            let hasValue = false;

            $row.find('td.cell-bobot').each(function() {
                const $cell = $(this);
                const $input = $cell.find('.input-matrix-bobot');
                let valStr = '';

                if (editMode && $input.length) {
                    valStr = $input.val();
                } else {
                    valStr = $.trim($cell.find('.view-mode').text()).replace('%', '').replace(',', '.');
                    if (valStr === '' || valStr === '-') {
                        valStr = $input.length ? $input.val() : '';
                    }
                }

                if (valStr !== '' && valStr !== '-') {
                    let val = parseFloat(valStr.replace(',', '.')) || 0;
                    // Jika pengguna mengetik persen (> 1 dan <= 100), bagi 100 untuk total desimal
                    if (val > 1 && val <= 100) {
                        val = val / 100;
                    }
                    rowTotalDecimal += val;
                    hasValue = true;
                }
            });

            rowTotalDecimal = Math.round(rowTotalDecimal * 10000) / 10000;
            const rowTotalPct = Math.round(rowTotalDecimal * 1000) / 10; // persen dengan 1 desimal

            const $totalCell = $row.find('td.row-total-pl');
            const $badge     = $totalCell.find('.row-total-badge');

            if ($badge.length) {
                $badge.text(rowTotalPct.toFixed(1).replace('.', ',') + '%');

                let badgeBg = '#6c757d', badgeTitle = 'Belum ada bobot (0%)';

                if (!hasValue || rowTotalDecimal === 0) {
                    badgeBg = '#6c757d'; badgeTitle = 'Belum ada bobot (0%)';
                } else if (Math.abs(rowTotalDecimal - 1.0) < 0.001) {
                    badgeBg = '#28a745'; badgeTitle = 'Sesuai Standar OBE (100%)';
                } else if (rowTotalDecimal > 1.0001) {
                    badgeBg = '#dc3545'; badgeTitle = 'Melebihi batas maksimal 100%!';
                } else {
                    badgeBg = '#fd7e14'; badgeTitle = `Belum mencapai 100% (baru ${rowTotalPct.toFixed(1)}%)`;
                }

                $badge.attr('style', `background-color:${badgeBg}!important; color:#ffffff!important; font-size:13px; border-radius:6px; padding:4px 10px;`);
                $badge.attr('title', badgeTitle);
            }
        });
    }

    $(document).on('input', '.input-matrix-bobot', function() {
        calculateRowPlTotals();
    });

    // Validasi form submit agar tidak ada baris PL yang melebihi 100%
    $('#formCplPlMatrix').on('submit', function(e) {
        let hasError = false;
        let errorMessage = '';

        $('#tblCplPlMatrix tbody tr.pl-row').each(function() {
            const $row = $(this);
            const plKode = $row.find('span.badge-dark').text().trim() || 'PL';
            let rowTotalDecimal = 0;

            $row.find('td.cell-bobot').each(function() {
                const $cell = $(this);
                const $input = $cell.find('.input-matrix-bobot');
                let valStr = $input.length ? $input.val() : $.trim($cell.find('.view-mode').text()).replace('%', '').replace(',', '.');
                if (valStr !== '' && valStr !== '-') {
                    let val = parseFloat(valStr.replace(',', '.')) || 0;
                    if (val > 1 && val <= 100) val = val / 100;
                    rowTotalDecimal += val;
                }
            });

            rowTotalDecimal = Math.round(rowTotalDecimal * 10000) / 10000;

            if (rowTotalDecimal > 1.0001) {
                hasError = true;
                errorMessage = `Total bobot untuk Profil Lulusan '${plKode}' adalah ${(rowTotalDecimal * 100).toFixed(1)}%. Total bobot per PL TIDAK BOLEH melebihi 100%!`;
                return false; // break loop
            }
        });

        if (hasError) {
            e.preventDefault();
            alert(errorMessage);
            return false;
        }
    });
});
</script>
@endsection