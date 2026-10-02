@extends('layout.home')

@push('styles')
<style>
    /* Pelebaran container dan tabel matriks CPL - PL agar selebar menu PL & CPL */
    .page-wrapper > .page-breadcrumb {
        padding-left: 24px !important;
        padding-right: 24px !important;
    }
    #tblCplPlMatrix {
        width: 100% !important;
        min-width: 100%;
    }
    #tblCplPlMatrix th, #tblCplPlMatrix td {
        vertical-align: middle !important;
    }
    .cpl-header-col {
        min-width: 90px;
    }
</style>
@endpush

@section('inti')
<div class="page-breadcrumb">
    <div class="row">
        <div class="col-12">
            <div class="d-flex align-items-center justify-content-between flex-wrap" style="gap: 12px;">
                <div>
                    <h4 class="page-title text-dark font-weight-bold mb-1">
                        <i class="fas fa-th text-primary mr-2"></i> Matriks Pemetaan Profil Lulusan (PL) ke CPL
                    </h4>
                    <p class="text-muted small mb-0">
                        Format Matriks Standar OBE: Setiap baris Profil Lulusan (PL) dibobotkan ke CPL penyusunnya (Akumulasi bobot per PL wajib 100%).
                    </p>
                </div>
                <div class="d-flex align-items-center" style="gap: 8px;">
                    <a href="{{ route('cpl.index', ['program_id' => $selectedProdi, 'id_kurikulum' => $selectedKurikulum]) }}" class="btn btn-outline-primary btn-rounded px-3 py-2 font-weight-bold shadow-sm" style="font-size: 13px;">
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

<div class="px-3 px-md-4 mt-3">



    {{-- ════ TOOLBAR & FILTER CARD ════ --}}
    <div class="card shadow-sm border-0 mb-4" style="border-radius: 12px;">
        <div class="card-body py-3">
            <div class="d-flex flex-wrap align-items-center justify-content-between" style="gap: 12px;">
                {{-- Left: Edit / Save Actions --}}
                <div class="d-flex align-items-center" style="gap: 8px;">
                    @if($selectedProdi && session('siakad_user_role') != 5 && !$cpls->isEmpty() && !$pls->isEmpty())
                        <button type="button" onclick="toggleEditMode()" class="btn btn-primary btn-rounded px-4 py-2 font-weight-bold shadow-sm view-mode-btn" style="font-size: 13px;">
                            <i class="fas fa-edit mr-1"></i> Edit Matriks CPL - PL
                        </button>
                        <div class="d-none edit-mode-action" style="gap: 8px;">
                            <button type="submit" form="formCplPlMatrix" class="btn btn-success btn-rounded px-4 py-2 font-weight-bold shadow-sm" style="font-size: 13px; background-color: #10b981; border-color: #10b981;">
                                <i class="fas fa-save mr-1"></i> Simpan Matriks CPL - PL
                            </button>
                            <button type="button" onclick="toggleEditMode()" class="btn btn-outline-secondary btn-rounded px-3 py-2 font-weight-bold shadow-sm" style="font-size: 13px;">
                                <i class="fas fa-times mr-1"></i> Batal Edit
                            </button>
                        </div>
                    @endif
                </div>

                {{-- Right: Filter Form --}}
                <form method="GET" action="{{ route('cplpl.index') }}" class="d-flex align-items-center" style="gap: 8px;">
                    {{-- Dropdown Prodi --}}
                    @if(isset($programs) && count($programs) > 1)
                        <select name="program_id" class="form-control form-control-sm" style="min-width: 180px; max-width: 220px; height: 34px; border-radius: 6px;" onchange="this.form['id_kurikulum'].value=''; this.form.submit()">
                            <option value="">– Pilih Program Studi –</option>
                            @if(isset($programs))
                                @foreach($programs as $prog)
                                    <option value="{{ $prog->ID_PRODI }}" {{ ($selectedProdi == $prog->ID_PRODI) ? 'selected' : '' }}>
                                        {{ $prog->NAMA_PRODI }}
                                    </option>
                                @endforeach
                            @endif
                        </select>
                    @else
                        <input type="hidden" name="program_id" value="{{ $selectedProdi }}">
                    @endif

                    {{-- Dropdown Kurikulum --}}
                    <select name="id_kurikulum" class="form-control form-control-sm" style="min-width: 160px; max-width: 200px; height: 34px; border-radius: 6px;" onchange="this.form.submit()">
                        <option value="">-- Semua Kurikulum --</option>
                        @if(isset($kurikulums))
                            @foreach($kurikulums as $kur)
                                <option value="{{ $kur->id }}" {{ (isset($selectedKurikulum) && ($selectedKurikulum == $kur->id || $selectedKurikulum == $kur->ID_KURIKULUM)) ? 'selected' : '' }}>
                                    {{ $kur->NAMA_KURIKULUM }}
                                </option>
                            @endforeach
                        @endif
                    </select>

                    <button class="btn btn-primary btn-sm btn-rounded font-weight-bold px-3 shadow-sm" type="submit" style="height: 34px; white-space: nowrap;">
                        <i class="fas fa-filter mr-1"></i> Filter
                    </button>
                </form>
            </div>

            {{-- Info Baris Format Input --}}
            <div class="d-flex align-items-center flex-wrap mt-3 pt-2 border-top" style="gap: 8px; font-size: 12px;">
                <span class="font-weight-bold text-secondary mr-1"><i class="fas fa-info-circle text-primary mr-1"></i> Petunjuk:</span>
                <span class="text-muted">
                    Setiap baris Profil Lulusan dibagikan bobotnya ke CPL pendukung. Akumulasi bobot per baris PL <strong>wajib tepat 100%</strong>.
                </span>
                <span class="badge badge-light border text-dark ml-auto py-1 px-2">
                    <i class="fas fa-keyboard text-primary mr-1"></i> Input: Persentase (misal: <code>25</code>) atau Desimal (misal: <code>0.25</code>)
                </span>
            </div>
        </div>
    </div>

    {{-- ════ ALERT NOTIFICATIONS ════ --}}
    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show font-weight-bold shadow-sm" role="alert" style="border-radius: 10px; background-color: #ecfdf5; border-color: #a7f3d0; color: #065f46;">
            <i class="fas fa-check-circle mr-2 text-success" style="font-size: 16px;"></i> {{ session('success') }}
            <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                <span aria-hidden="true">&times;</span>
            </button>
        </div>
    @endif

    @if(session('warning'))
        <div class="alert alert-warning alert-dismissible fade show font-weight-bold shadow-sm" role="alert" style="border-radius: 10px; background-color: #fffbeb; border-color: #fde68a; color: #92400e;">
            <i class="fas fa-exclamation-triangle mr-2 text-warning" style="font-size: 16px;"></i> {{ session('warning') }}
            <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                <span aria-hidden="true">&times;</span>
            </button>
        </div>
    @endif

    @if(session('error'))
        <div class="alert alert-danger alert-dismissible fade show font-weight-bold shadow-sm" role="alert" style="border-radius: 10px; background-color: #fef2f2; border-color: #fecaca; color: #991b1b;">
            <i class="fas fa-times-circle mr-2 text-danger" style="font-size: 16px;"></i> {{ session('error') }}
            <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                <span aria-hidden="true">&times;</span>
            </button>
        </div>
    @endif

    {{-- ════ MAIN MATRIX TABLE ════ --}}
    @if(!$selectedProdi)
        <div class="card border-0 shadow-sm" style="border-radius: 12px;">
            <div class="card-body text-center py-5 text-muted">
                <i class="fas fa-graduation-cap fa-3x mb-3 text-secondary"></i>
                <h5 class="font-weight-bold mb-1 text-dark">Silakan Pilih Program Studi Terlebih Dahulu</h5>
                <p class="small text-muted mb-0">Pilih program studi pada bilah filter di atas untuk menampilkan matriks CPL - PL.</p>
            </div>
        </div>
    @elseif($cpls->isEmpty() || $pls->isEmpty())
        <div class="card border-0 shadow-sm" style="border-radius: 12px;">
            <div class="card-body text-center py-5 text-muted">
                <i class="fas fa-table fa-3x mb-3 text-secondary" style="opacity: 0.5;"></i>
                <h5 class="font-weight-bold mb-1 text-dark">Belum Ada Data Pemetaan PL atau CPL</h5>
                <p class="small text-muted mb-3">Pastikan data Profil Lulusan (PL) dan Capaian Pembelajaran Lulusan (CPL) sudah dikonfigurasi untuk kurikulum ini.</p>
                <div>
                    @if($pls->isEmpty())
                        <a href="{{ route('pl.create') }}" class="btn btn-sm btn-primary btn-rounded mr-2 px-3 shadow-sm font-weight-bold">
                            <i class="fas fa-plus mr-1"></i> Tambah PL
                        </a>
                    @endif
                    @if($cpls->isEmpty())
                        <a href="{{ route('cpl.create') }}" class="btn btn-sm btn-info btn-rounded px-3 shadow-sm font-weight-bold">
                            <i class="fas fa-plus mr-1"></i> Tambah CPL
                        </a>
                    @endif
                </div>
            </div>
        </div>
    @else
        <form method="POST" action="{{ route('cplpl.store_matrix') }}" id="formCplPlMatrix">
            @csrf
            <input type="hidden" name="program_id" value="{{ $selectedProdi }}">
            <input type="hidden" name="id_kurikulum" value="{{ $selectedKurikulum }}">

            <div class="card border-0 shadow-sm mb-4" style="border-radius: 12px; overflow: hidden; width: 100%;">
                <div class="table-responsive" style="max-height: 75vh; overflow-x: auto; width: 100%;">
                    <table class="table table-bordered text-center align-middle mb-0" id="tblCplPlMatrix" style="width: 100% !important; min-width: 100%; font-size: 13px; color: #0f172a; border-collapse: separate; border-spacing: 0;">
                        <thead style="position: sticky; top: 0; z-index: 10;">
                            {{-- Baris 1: Header Matriks Utama --}}
                            <tr>
                                <th rowspan="2" style="width: 50px; vertical-align: middle; background-color: #1e293b !important; color: #ffffff !important; border: 1px solid #334155;">No</th>
                                <th rowspan="2" style="width: 110px; vertical-align: middle; background-color: #1e293b !important; color: #ffffff !important; border: 1px solid #334155;">Kode PL</th>
                                <th rowspan="2" style="min-width: 320px; vertical-align: middle; background-color: #1e293b !important; color: #ffffff !important; border: 1px solid #334155;" class="text-left">
                                    <i class="fas fa-graduation-cap mr-1 text-info"></i> Profil Lulusan (PL)
                                </th>
                                <th colspan="{{ max(1, $cpls->count()) }}" class="text-center py-2 font-weight-bold" style="background-color: #0f172a !important; color: #ffffff !important; border: 1px solid #334155; font-size: 13.5px; letter-spacing: 0.5px;">
                                    Capaian Pembelajaran Lulusan (CPL)
                                </th>
                                <th rowspan="2" style="width: 150px; vertical-align: middle; background-color: #1e293b !important; color: #ffffff !important; border: 1px solid #334155;">
                                    Total Bobot (%)<br/>
                                    <small style="font-size: 11px; font-weight: normal; color: #94a3b8;">(Wajib Tepat 100%)</small>
                                </th>
                            </tr>
                            {{-- Baris 2: Kolom Masing-Masing CPL --}}
                            <tr style="background-color: #334155; color: #ffffff;" class="font-weight-bold">
                                @foreach($cpls as $cplIndex => $cpl)
                                    <th class="text-center py-2 cpl-header-col" data-cpl-id="{{ $cpl->id }}" data-cpl-idx="{{ $cplIndex }}" style="min-width: 90px; color: #ffffff !important; background-color: #334155 !important; border: 1px solid #475569;" title="{{ $cpl->kode_cpl }}: {{ $cpl->deskripsi_cpl }}">
                                        <span class="d-block font-weight-bold" style="font-size: 13px;">{{ $cpl->kode_cpl }}</span>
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
                                <tr class="pl-row" data-pl-id="{{ $pl->id }}" data-pl-idx="{{ $plIndex }}" style="transition: background-color 0.15s ease;">
                                    {{-- No --}}
                                    <td class="text-center align-middle font-weight-bold text-secondary bg-light" style="border: 1px solid #e2e8f0;">
                                        {{ $loop->iteration }}
                                    </td>
                                    
                                    {{-- Kode PL (FIXED: High Contrast Dark Badge with Explicit Inline Styles) --}}
                                    <td class="text-center align-middle" style="border: 1px solid #e2e8f0;">
                                        <span class="badge px-3 py-1 font-weight-bold pl-code-badge shadow-sm" 
                                              style="background-color: #1e293b !important; color: #ffffff !important; font-size: 12.5px; border-radius: 6px; display: inline-block; letter-spacing: 0.5px;">
                                            {{ $pl->kode_pl ?: ('PL-' . $pl->id) }}
                                        </span>
                                    </td>
                                    
                                    {{-- Profil Lulusan (Deskripsi) --}}
                                    <td class="text-left align-middle font-weight-medium text-dark" style="border: 1px solid #e2e8f0; font-size: 13px; line-height: 1.5;">
                                        {{ $pl->deskripsi_pl }}
                                    </td>

                                    {{-- Kolom Bobot per CPL (Horizontal) --}}
                                    @foreach($cpls as $cplIndex => $cpl)
                                        @php
                                            $bobot = $matrix[$cpl->id][$pl->id] ?? null;
                                            $valStr = ($bobot !== null && $bobot > 0) ? (float)round($bobot * 100, 2) : '';
                                            $dispStr = ($bobot !== null && $bobot > 0) ? (round($bobot * 100, 1) . '%') : '-';
                                        @endphp
                                        <td class="align-middle p-1 cell-bobot" data-cpl-id="{{ $cpl->id }}" data-pl-id="{{ $pl->id }}" style="border: 1px solid #e2e8f0; background-color: {{ $bobot > 0 ? '#f0f7ff' : '#ffffff' }};">
                                            {{-- View Mode --}}
                                            <span class="view-mode font-weight-bold {{ $bobot > 0 ? 'text-primary' : 'text-muted' }}" style="font-size: 13px;">
                                                @if($bobot > 0)
                                                    <span class="badge px-2 py-1 text-primary font-weight-bold shadow-2xs" style="background:#eff6ff; font-size:12.5px; border-radius:4px;">
                                                        {{ $dispStr }}
                                                    </span>
                                                @else
                                                    <span class="text-muted font-italic">-</span>
                                                @endif
                                            </span>

                                            {{-- Edit Mode Input --}}
                                            @if(session('siakad_user_role') != 5)
                                                <div class="edit-mode-input d-none">
                                                    <div class="input-group input-group-sm">
                                                        <input type="number"
                                                               name="matrix[{{ $cpl->id }}][{{ $pl->id }}]"
                                                               class="form-control form-control-sm text-center input-matrix-bobot font-weight-bold"
                                                               min="0" max="100" step="any"
                                                               value="{{ $valStr }}"
                                                               placeholder="0"
                                                               style="height: 34px; font-size: 13px; border-radius: 6px 0 0 6px; border: 1.5px solid #cbd5e1;"
                                                               data-pl-id="{{ $pl->id }}"
                                                               data-cpl-id="{{ $cpl->id }}">
                                                        <div class="input-group-append">
                                                            <span class="input-group-text bg-light text-muted font-weight-bold" style="border: 1.5px solid #cbd5e1; border-left: 0; border-radius: 0 6px 6px 0; font-size: 11px;">%</span>
                                                        </div>
                                                    </div>
                                                </div>
                                            @endif
                                        </td>
                                    @endforeach

                                    {{-- Kolom Total Bobot per Baris PL --}}
                                    @php
                                        if ($totalPl == 0) {
                                            $rowBadgeBg    = '#64748b';
                                            $rowBadgeTitle = 'Belum ada bobot (0%)';
                                            $rowBadgeText  = '0.0%';
                                            $rowBadgeIcon  = '';
                                        } elseif (abs($totalPl - 1.0) < 0.001) {
                                            $rowBadgeBg    = '#10b981';
                                            $rowBadgeTitle = 'Sesuai Standar OBE (100%)';
                                            $rowBadgeText  = '100.0%';
                                            $rowBadgeIcon  = '<i class="fas fa-check-circle mr-1"></i> ';
                                        } elseif ($totalPl > 1.0001) {
                                            $rowBadgeBg    = '#ef4444';
                                            $rowBadgeTitle = 'Melebihi batas maksimal 100%!';
                                            $rowBadgeText  = $totalPlPct . '%';
                                            $rowBadgeIcon  = '<i class="fas fa-exclamation-triangle mr-1"></i> ';
                                        } else {
                                            $rowBadgeBg    = '#f59e0b';
                                            $rowBadgeTitle = "Belum mencapai 100% (baru {$totalPlPct}%)";
                                            $rowBadgeText  = $totalPlPct . '%';
                                            $rowBadgeIcon  = '<i class="fas fa-clock mr-1"></i> ';
                                        }
                                    @endphp
                                    <td class="text-center align-middle py-2 row-total-pl" data-pl-id="{{ $pl->id }}" style="border: 1px solid #e2e8f0; background:#f8fafc;">
                                        <span class="badge row-total-badge px-3 py-2 font-weight-bold shadow-sm"
                                              style="background-color: {{ $rowBadgeBg }} !important; color: #ffffff !important; font-size: 13px; border-radius: 6px;"
                                              title="{{ $rowBadgeTitle }}">
                                            {!! $rowBadgeIcon !!}{{ $rowBadgeText }}
                                        </span>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </form>

        {{-- ════ TABEL REFERENSI CPL (MIRRORING EXCEL SHEET BAGIAN BAWAH) ════ --}}
        <div class="card border-0 shadow-sm" style="border-radius: 12px; overflow: hidden; width: 100%;">
            <div class="card-header border-bottom py-3 d-flex align-items-center justify-content-between text-white" style="background-color: #1e293b;">
                <h6 class="font-weight-bold text-white mb-0">
                    <i class="fas fa-book-open text-info mr-2"></i> Keterangan Rumusan Capaian Pembelajaran Lulusan (CPL)
                </h6>
                <span class="badge badge-light px-3 py-1 font-weight-bold text-dark" style="font-size: 12px;">
                    {{ $cpls->count() }} CPL Terdaftar
                </span>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive" style="width: 100%;">
                    <table class="table table-hover mb-0 align-middle" style="width: 100% !important;">
                        <thead class="bg-light font-weight-bold text-dark border-bottom">
                            <tr>
                                <th style="width: 50px;" class="text-center">No</th>
                                <th style="width: 130px;" class="text-center">Kode CPL</th>
                                <th style="min-width: 320px;">Rumusan Capaian Pembelajaran Lulusan</th>
                                <th style="width: 200px;">Kurikulum</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($cpls as $cplIndex => $cpl)
                            <tr>
                                <td class="text-center font-weight-bold text-muted">{{ $loop->iteration }}</td>
                                <td class="text-center">
                                    <span class="badge px-3 py-1 font-weight-bold text-white shadow-2xs" style="background-color: #0f172a; font-size: 12.5px; border-radius: 5px;">
                                        {{ $cpl->kode_cpl }}
                                    </span>
                                </td>
                                <td class="font-weight-medium text-dark" style="font-size: 13px; line-height: 1.5;">
                                    {{ $cpl->deskripsi_cpl }}
                                </td>
                                <td>
                                    <span class="badge badge-info px-2 py-1 font-weight-bold" style="font-size: 12px; color: black;">
                                        {{ $cpl->nama_kurikulum ?? ($kurikulumObj->NAMA_KURIKULUM ?? 'Kurikulum') }}
                                    </span>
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
                    if (val > 1 && val <= 100) {
                        val = val / 100;
                    }
                    rowTotalDecimal += val;
                    hasValue = true;
                }
            });

            rowTotalDecimal = Math.round(rowTotalDecimal * 10000) / 10000;
            const rowTotalPct = Math.round(rowTotalDecimal * 1000) / 10;

            const $totalCell = $row.find('td.row-total-pl');
            const $badge     = $totalCell.find('.row-total-badge');

            if ($badge.length) {
                let badgeBg = '#64748b', badgeTitle = 'Belum ada bobot (0%)', badgeIcon = '';

                if (!hasValue || rowTotalDecimal === 0) {
                    badgeBg = '#64748b'; 
                    badgeTitle = 'Belum ada bobot (0%)';
                    badgeIcon = '';
                } else if (Math.abs(rowTotalDecimal - 1.0) < 0.001) {
                    badgeBg = '#10b981'; 
                    badgeTitle = 'Sesuai Standar OBE (100%)';
                    badgeIcon = '<i class="fas fa-check-circle mr-1"></i> ';
                } else if (rowTotalDecimal > 1.0001) {
                    badgeBg = '#ef4444'; 
                    badgeTitle = 'Melebihi batas maksimal 100%!';
                    badgeIcon = '<i class="fas fa-exclamation-triangle mr-1"></i> ';
                } else {
                    badgeBg = '#f59e0b'; 
                    badgeTitle = `Belum mencapai 100% (baru ${rowTotalPct.toFixed(1)}%)`;
                    badgeIcon = '<i class="fas fa-clock mr-1"></i> ';
                }

                $badge.html(badgeIcon + rowTotalPct.toFixed(1).replace('.', ',') + '%');
                $badge.attr('style', `background-color:${badgeBg}!important; color:#ffffff!important; font-size:13px; border-radius:6px; padding:4px 12px;`);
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
            const plKode = $row.find('.pl-code-badge').text().trim() || 'PL';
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