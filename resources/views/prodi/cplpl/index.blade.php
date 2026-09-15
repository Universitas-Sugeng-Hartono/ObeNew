@extends('layout.home')
@section('inti')
<div class="page-breadcrumb">
    <div class="row">
        <div class="col-12">
            <div class="d-flex align-items-center justify-content-between">
                <h4 class="page-title text-dark font-weight-bold">Matriks Pemetaan CPL ke Profil Lulusan (PL)</h4>
            </div>
        </div>
    </div>
</div>

<div class="container-fluid">
    <div class="card shadow-sm border-0" style="border-radius: 12px;">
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
                        @if(isset($programs) && count($programs) == 1)
                            <input type="hidden" name="program_id" value="{{ $selectedProdi }}">
                        @endif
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

            {{-- ── FIX: Ringkasan Status PL ────────────────────────────────────── --}}
            @if(!$pls->isEmpty() && !$cpls->isEmpty())
                @php
                    $plLengkap  = collect($plTotals)->filter(fn($t) => abs($t - 1.0) < 0.001)->count();
                    $plBelum    = $pls->count() - $plLengkap;
                    $plKosong   = collect($pls)->filter(fn($pl) => !isset($plTotals[$pl->id]) || $plTotals[$pl->id] == 0)->count();
                @endphp
                <div class="d-flex align-items-center mb-3" style="gap:10px; flex-wrap:wrap;">
                    <span class="badge badge-pill px-3 py-2"
                          style="background:#e9f5e9; color:#155724; font-size:12.5px; border:1px solid #c3e6cb;">
                        <i class="fas fa-check-circle mr-1"></i> {{ $plLengkap }} PL sudah 100%
                    </span>
                    @if($plBelum > 0)
                    <span class="badge badge-pill px-3 py-2"
                          style="background:#fff3cd; color:#856404; font-size:12.5px; border:1px solid #ffeeba;">
                        <i class="fas fa-exclamation-circle mr-1"></i> {{ $plBelum }} PL belum lengkap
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
                        Total: {{ $pls->count() }} PL, {{ $cpls->count() }} CPL
                    </span>
                    <small class="text-muted ml-1">
                        <i class="fas fa-lightbulb text-warning"></i>
                        Input format: desimal <code>0.25</code> atau persen <code>25</code> (auto-konversi)
                    </small>
                </div>
            @endif

            @if($cpls->isEmpty() || $pls->isEmpty())
                <div class="text-center py-5 text-muted">
                    <i class="fas fa-table fa-3x mb-3 text-secondary"></i>
                    <p class="font-weight-bold mb-0">Belum ada data CPL / PL yang dikonfigurasi pada program studi ini.</p>
                </div>
            @else
                {{-- TABEL MATRIKS PEMETAAN CPL VS PL (SPREADSHEET MODE) --}}
                <form method="POST" action="{{ route('cplpl.store_matrix') }}" id="formCplPlMatrix">
                    @csrf
                    <input type="hidden" name="program_id" value="{{ $selectedProdi }}">
                    <input type="hidden" name="id_kurikulum" value="{{ $selectedKurikulum }}">

                    <div class="table-responsive" style="border: 1px solid #ced4da; border-radius: 8px; overflow-x: auto; max-height: 70vh;">
                        <table class="table table-bordered text-center align-middle mb-0" id="tblCplPlMatrix" style="font-size: 13px; color: #000;">
                            <thead style="position: sticky; top: 0; z-index: 10;">
                                {{-- Baris 1 Header Matriks --}}
                                <tr style="background-color: #e2e6ea; color: #000;" class="font-weight-bold">
                                    <th rowspan="2" style="width: 45px; vertical-align: middle; color: #000; background-color: #e2e6ea; border: 1px solid #b1b7ba;">No</th>
                                    <th rowspan="2" style="width: 120px; vertical-align: middle; color: #000; background-color: #e2e6ea; border: 1px solid #b1b7ba;">Kode CPL</th>
                                    <th rowspan="2" style="min-width: 280px; vertical-align: middle; color: #000; background-color: #e2e6ea; border: 1px solid #b1b7ba;" class="text-left">Deskripsi CPL</th>
                                    <th colspan="{{ max(1, $pls->count()) }}" class="text-center py-2 font-weight-bold" style="font-size: 14px; color: #000; background-color: #e2e6ea; border: 1px solid #b1b7ba;">
                                        <i class="fas fa-graduation-cap mr-1 text-dark"></i> Profil Lulusan (PL)
                                    </th>
                                </tr>
                                {{-- Baris 2 Header Kolom Masing-Masing PL --}}
                                <tr style="background-color: #f8f9fa; color: #000;" class="font-weight-bold border-bottom">
                                    @foreach($pls as $plIndex => $pl)
                                        <th class="text-center py-2 pl-header-col" data-pl-id="{{ $pl->id }}" data-pl-idx="{{ $plIndex }}" style="min-width: 100px; color: #000; background-color: #f8f9fa; border: 1px solid #b1b7ba;" title="{{ $pl->deskripsi_pl }}">
                                            <span class="d-block font-weight-bold" style="font-size: 13px; color: #000;">{{ $pl->kode_pl ?? 'PL' }}</span>
                                        </th>
                                    @endforeach
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($cpls as $index => $cpl)
                                    <tr>
                                        <td class="text-center align-middle font-weight-bold text-dark bg-light">{{ $index + 1 }}</td>
                                        <td class="text-center align-middle">
                                            <strong class="text-dark" style="font-size: 13px;">
                                                {{ $cpl->kode_cpl }}
                                            </strong>
                                        </td>
                                        <td class="text-left align-middle font-weight-medium text-dark">
                                            {{ $cpl->deskripsi_cpl }}
                                        </td>

                                        {{-- Kolom Input Bobot per PL --}}
                                        @foreach($pls as $plIndex => $pl)
                                            @php
                                                $bobot = $matrix[$cpl->id][$pl->id] ?? null;
                                                $valStr = $bobot !== null ? (float)$bobot : '';
                                            @endphp
                                            <td class="align-middle p-1 cell-bobot" data-cpl-id="{{ $cpl->id }}" data-pl-id="{{ $pl->id }}" data-pl-idx="{{ $plIndex }}">
                                                <span class="view-mode font-weight-bold {{ $bobot !== null ? 'text-primary' : 'text-muted' }}" style="font-size: 13px;">
                                                    {{ $bobot !== null ? number_format($bobot, 2, ',', '.') : '-' }}
                                                </span>
                                                @if(session('siakad_user_role') != 5)
                                                    <div class="edit-mode-input d-none">
                                                        <input type="number"
                                                               name="matrix[{{ $cpl->id }}][{{ $pl->id }}]"
                                                               class="form-control form-control-sm text-center input-matrix-bobot font-weight-bold"
                                                               min="0" max="1" step="0.01"
                                                               value="{{ $valStr }}"
                                                               placeholder="0"
                                                               style="height: 32px; font-size: 13px; border-radius: 6px;"
                                                               data-pl-idx="{{ $plIndex }}">
                                                    </div>
                                                @endif
                                            </td>
                                        @endforeach
                                    </tr>
                                @endforeach
                            </tbody>
                            {{-- Baris Total Bobot per PL --}}
                            <tfoot style="position: sticky; bottom: 0; z-index: 10;">
                                <tr class="bg-dark text-white font-weight-bold">
                                    <td colspan="3" class="text-right align-middle font-weight-bold py-2 bg-dark" style="font-size: 13px;">
                                        Total Akumulasi Bobot per PL:
                                    </td>
                                    @foreach($pls as $plIndex => $pl)
                                        @php
                                            // FIX: Selalu gunakan skala desimal (0–1) untuk konsistensi
                                            $total = (float)($plTotals[$pl->id] ?? 0);
                                            // Nilai sudah dinormalisasi ke desimal di controller
                                            $totalPct = round($total * 100, 1); // tampilkan sebagai %
                                            $formattedTotal = number_format($totalPct, 1, ',', '.') . '%';

                                            if ($total == 0) {
                                                $badgeBg    = '#6c757d'; // Abu-abu: belum diisi
                                                $badgeColor = '#ffffff';
                                                $badgeTitle = 'Belum ada bobot (0%)';
                                            } elseif (abs($total - 1.0) < 0.001) {
                                                $badgeBg    = '#28a745'; // Hijau: tepat 100%
                                                $badgeColor = '#ffffff';
                                                $badgeTitle = 'Sesuai standar OBE (100%)';
                                            } elseif ($total > 1.0001) {
                                                $badgeBg    = '#dc3545'; // Merah: melebihi 100%
                                                $badgeColor = '#ffffff';
                                                $badgeTitle = 'Melebihi batas maksimal 100%!';
                                            } else {
                                                $badgeBg    = '#fd7e14'; // Oranye: belum lengkap
                                                $badgeColor = '#ffffff';
                                                $badgeTitle = "Belum mencapai 100% (baru {$totalPct}%)";
                                            }
                                        @endphp
                                        <td class="text-center align-middle py-2 bg-dark col-total-pl" data-pl-id="{{ $pl->id }}" data-pl-idx="{{ $plIndex }}">
                                            <span class="badge px-3 py-1 font-weight-bold col-total-badge"
                                                  style="background-color: {{ $badgeBg }} !important; color: {{ $badgeColor }} !important; font-size: 13px; border-radius: 6px;"
                                                  title="{{ $badgeTitle }}">
                                                {{ $formattedTotal }}
                                            </span>
                                        </td>
                                    @endforeach
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                </form>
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
     * FIX: Hitung total bobot per kolom PL
     * Mendukung input desimal (0.25) DAN persen (25) secara otomatis.
     * Tampilkan selalu dalam format persen untuk konsistensi UX.
     */
    function calculatePlTotals() {
        const numPlCols = $('#tblCplPlMatrix thead tr:last th.pl-header-col').length;
        if (!numPlCols) return;

        for (let colIdx = 0; colIdx < numPlCols; colIdx++) {
            let colTotalDecimal = 0; // selalu simpan dalam desimal (0–1)
            let hasValue = false;

            $('#tblCplPlMatrix tbody tr').each(function() {
                const $cell  = $(this).find('td.cell-bobot').eq(colIdx);
                const $input = $cell.find('.input-matrix-bobot');
                let valStr = '';

                if (editMode && $input.length) {
                    valStr = $input.val();
                } else {
                    valStr = $.trim($cell.find('.view-mode').text()).replace(',', '.');
                    if (valStr === '' || valStr === '-') {
                        valStr = $input.length ? $input.val() : '';
                    }
                }

                if (valStr !== '' && valStr !== '-') {
                    let val = parseFloat(valStr.replace(',', '.')) || 0;
                    // Auto-normalize: jika input persen (> 1 dan <= 100), bagi 100
                    if (val > 1 && val <= 100) val = val / 100;
                    colTotalDecimal += val;
                    hasValue = true;
                }
            });

            colTotalDecimal = Math.round(colTotalDecimal * 10000) / 10000;
            const colTotalPct = Math.round(colTotalDecimal * 1000) / 10; // persen dengan 1 desimal

            const $totalCell = $('#tblCplPlMatrix tfoot td.col-total-pl').eq(colIdx);
            const $badge     = $totalCell.find('.col-total-badge');

            if ($badge.length) {
                $badge.text(colTotalPct.toFixed(1).replace('.', ',') + '%');

                let badgeBg = '#6c757d', badgeColor = '#ffffff', badgeTitle = 'Belum ada bobot (0%)';

                if (!hasValue || colTotalDecimal === 0) {
                    badgeBg = '#6c757d'; badgeColor = '#ffffff'; badgeTitle = 'Belum ada bobot (0%)';
                } else if (Math.abs(colTotalDecimal - 1.0) < 0.001) {
                    badgeBg = '#28a745'; badgeColor = '#ffffff'; badgeTitle = 'Sesuai standar OBE (100%)';
                } else if (colTotalDecimal > 1.0001) {
                    badgeBg = '#dc3545'; badgeColor = '#ffffff'; badgeTitle = 'Melebihi batas maksimal 100%!';
                } else {
                    badgeBg = '#fd7e14'; badgeColor = '#ffffff'; badgeTitle = `Belum mencapai 100% (baru ${colTotalPct.toFixed(1)}%)`;
                }

                $badge.attr('style', `background-color:${badgeBg}!important; color:${badgeColor}!important; font-size:13px; border-radius:6px; padding:4px 10px;`);
                $badge.attr('title', badgeTitle);
            }
        }
    }

    $(document).on('input', '.input-matrix-bobot', function() {
        calculatePlTotals();
    });

    // FIX: Validasi submit — auto-normalize sebelum cek
    $('#formCplPlMatrix').on('submit', function(e) {
        const numPlCols = $('#tblCplPlMatrix thead tr:last th.pl-header-col').length;
        let hasError = false, errorMessage = '';

        for (let colIdx = 0; colIdx < numPlCols; colIdx++) {
            let colTotalDecimal = 0;
            const $plHeader = $('#tblCplPlMatrix thead tr:last th.pl-header-col').eq(colIdx);
            const plKode = $plHeader.find('span').text().trim() || `PL Kolom ${colIdx + 1}`;

            $('#tblCplPlMatrix tbody tr').each(function() {
                const $cell  = $(this).find('td.cell-bobot').eq(colIdx);
                const $input = $cell.find('.input-matrix-bobot');
                let valStr = $input.length ? $input.val() : $.trim($cell.find('.view-mode').text()).replace(',', '.');
                if (valStr !== '' && valStr !== '-') {
                    let val = parseFloat(valStr.replace(',', '.')) || 0;
                    if (val > 1 && val <= 100) val = val / 100; // normalize
                    colTotalDecimal += val;
                }
            });

            colTotalDecimal = Math.round(colTotalDecimal * 10000) / 10000;

            if (colTotalDecimal > 1.0001) {
                hasError = true;
                errorMessage = `Total bobot untuk Profil Lulusan '${plKode}' adalah ${(colTotalDecimal * 100).toFixed(1)}%. Total per PL TIDAK BOLEH melebihi 100%!`;
                break;
            }
        }

        if (hasError) {
            e.preventDefault();
            alert(errorMessage);
            return false;
        }
    });

    calculatePlTotals();
});
</script>
@endsection