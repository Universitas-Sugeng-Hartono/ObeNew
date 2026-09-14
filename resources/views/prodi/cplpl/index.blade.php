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
                                    <option value="{{ $kur->ID_KURIKULUM }}" {{ (isset($selectedKurikulum) && $selectedKurikulum == $kur->ID_KURIKULUM) ? 'selected' : '' }}>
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

            @if(session('error'))
                <div class="alert alert-danger alert-dismissible fade show font-weight-bold" role="alert" style="border-radius: 8px;">
                    <i class="fas fa-exclamation-triangle mr-1"></i> {{ session('error') }}
                    <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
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
                                            $total = (float)($plTotals[$pl->id] ?? 0);
                                            $formattedTotal = number_format($total, 2, ',', '.');

                                            if ($total == 0) {
                                                $badgeBg = '#6c757d'; // Grey
                                                $badgeColor = '#ffffff';
                                                $badgeTitle = 'Belum ada bobot (0,00)';
                                            } elseif (abs($total - 1.0) < 0.001 || abs($total - 100) < 0.1) {
                                                $badgeBg = '#28a745'; // Green
                                                $badgeColor = '#ffffff';
                                                $badgeTitle = 'Sesuai / Ideal (1,00 / 100%)';
                                            } elseif ($total > 1.0001 && $total < 99.9) {
                                                $badgeBg = '#dc3545'; // Red
                                                $badgeColor = '#ffffff';
                                                $badgeTitle = 'Melebihi batas (Maksimal 1,00)';
                                            } elseif ($total > 100.001) {
                                                $badgeBg = '#dc3545'; // Red
                                                $badgeColor = '#ffffff';
                                                $badgeTitle = 'Melebihi batas (Maksimal 100%)';
                                            } else {
                                                $badgeBg = '#ffc107'; // Yellow
                                                $badgeColor = '#111111';
                                                $badgeTitle = 'Belum mencapai 1,00 / 100%';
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
    function calculatePlTotals() {
        const numPlCols = $('#tblCplPlMatrix thead tr:last th.pl-header-col').length;
        if (!numPlCols) return;

        for (let colIdx = 0; colIdx < numPlCols; colIdx++) {
            let colTotal = 0;
            let isDecimalMode = false;
            let hasValue = false;

            $('#tblCplPlMatrix tbody tr').each(function() {
                const $cell = $(this).find('td.cell-bobot').eq(colIdx);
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
                    const val = parseFloat(valStr.replace(',', '.')) || 0;
                    if (val > 0 && val <= 1) isDecimalMode = true;
                    colTotal += val;
                    hasValue = true;
                }
            });

            colTotal = Math.round(colTotal * 10000) / 10000;

            const $totalCell = $('#tblCplPlMatrix tfoot td.col-total-pl').eq(colIdx);
            const $badge = $totalCell.find('.col-total-badge');

            if ($badge.length) {
                const formatted = colTotal.toFixed(2).replace('.', ',');
                $badge.text(formatted);

                let badgeBg = '#6c757d';
                let badgeColor = '#ffffff';
                let badgeTitle = 'Belum ada bobot (0,00)';

                const isIdeal = Math.abs(colTotal - 1.0) < 0.001 || Math.abs(colTotal - 100) < 0.1;
                const targetVal = isDecimalMode ? 1.0 : 100;

                if (!hasValue || colTotal === 0) {
                    badgeBg = '#6c757d';
                    badgeColor = '#ffffff';
                    badgeTitle = 'Belum ada bobot (0,00)';
                } else if (isIdeal) {
                    badgeBg = '#28a745'; // Green
                    badgeColor = '#ffffff';
                    badgeTitle = 'Sesuai / Ideal (1,00 / 100%)';
                } else if (colTotal > targetVal) {
                    badgeBg = '#dc3545'; // Red
                    badgeColor = '#ffffff';
                    badgeTitle = 'Melebihi batas maksimal (Maksimal 1,00 / 100%)';
                } else {
                    badgeBg = '#ffc107'; // Yellow
                    badgeColor = '#111111';
                    badgeTitle = 'Belum mencapai 1,00 / 100%';
                }

                $badge.attr('style', `background-color: ${badgeBg} !important; color: ${badgeColor} !important; font-size: 13px; border-radius: 6px; padding: 4px 10px;`);
                $badge.attr('title', badgeTitle);
            }
        }
    }

    $(document).on('input', '.input-matrix-bobot', function() {
        calculatePlTotals();
    });

    $('#formCplPlMatrix').on('submit', function(e) {
        const numPlCols = $('#tblCplPlMatrix thead tr:last th.pl-header-col').length;
        let hasError = false;
        let errorMessage = '';

        for (let colIdx = 0; colIdx < numPlCols; colIdx++) {
            let colTotal = 0;
            const $plHeader = $('#tblCplPlMatrix thead tr:last th.pl-header-col').eq(colIdx);
            const plKode = $plHeader.find('span').text().trim() || `PL Kolom ${colIdx + 1}`;

            $('#tblCplPlMatrix tbody tr').each(function() {
                const $cell = $(this).find('td.cell-bobot').eq(colIdx);
                const $input = $cell.find('.input-matrix-bobot');
                let valStr = $input.length ? $input.val() : $.trim($cell.find('.view-mode').text()).replace(',', '.');

                if (valStr !== '' && valStr !== '-') {
                    const val = parseFloat(valStr.replace(',', '.')) || 0;
                    colTotal += val;
                }
            });

            colTotal = Math.round(colTotal * 10000) / 10000;

            if (colTotal > 1.0001 && colTotal <= 100.001) {
                hasError = true;
                errorMessage = `Total akumulasi bobot untuk Profil Lulusan '${plKode}' adalah ${colTotal.toFixed(2).replace('.', ',')}. Total bobot per PL TIDAK BOLEH melebihi 1,00. Silakan periksa kembali!`;
                break;
            } else if (colTotal > 100.001) {
                hasError = true;
                errorMessage = `Total akumulasi bobot untuk Profil Lulusan '${plKode}' adalah ${colTotal.toFixed(2).replace('.', ',')}%. Total bobot per PL TIDAK BOLEH melebihi 100%. Silakan periksa kembali!`;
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