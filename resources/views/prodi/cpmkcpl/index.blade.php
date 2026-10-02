@extends('layout.home')

@push('scripts')
<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/xlsx-js-style@1.2.0/dist/xlsx.bundle.js"></script>
<style>
    .select2-container--default .select2-selection--single {
        height: 38px !important;
        border-radius: 8px !important;
        border: 1px solid #ced4da !important;
        background-color: #ffffff !important;
        padding: 4px 10px;
        display: flex !important;
        align-items: center !important;
    }
    .select2-container--default .select2-selection--single .select2-selection__arrow {
        height: 36px !important;
        top: 1px !important;
    }
    .select2-container--default .select2-selection--single .select2-selection__rendered {
        line-height: 28px !important;
        font-weight: 600;
        color: #333;
        padding-left: 4px !important;
    }
    .select2-dropdown {
        border-radius: 8px !important;
        border: 1px solid #ced4da !important;
        box-shadow: 0 4px 16px rgba(0,0,0,0.15) !important;
        z-index: 99999 !important;
    }
    .select2-search__field {
        border-radius: 6px !important;
        border: 1px solid #007bff !important;
        padding: 6px 10px !important;
        outline: none !important;
    }
    .select2-container {
        min-width: 280px !important;
    }
    .select2-results__option--highlighted[aria-selected] {
        background-color: #007bff !important;
    }
</style>
<script>
let editMode = false;

function toggleEditMode() {
    editMode = !editMode;
    if (editMode) {
        $('.view-mode').addClass('d-none');
        $('.edit-mode-input').removeClass('d-none');
        $('.edit-action-bar').removeClass('d-none');
    } else {
        $('.view-mode').removeClass('d-none');
        $('.edit-mode-input').addClass('d-none');
        $('.edit-action-bar').addClass('d-none');
    }
}

$(document).ready(function() {
    $.ajaxSetup({
        headers: {
            'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content'),
            'Accept': 'application/json'
        }
    });

    function calculateCplTotals() {
        $('.cpl-header-col').each(function() {
            const cplId = $(this).data('cpl-id');
            let colSum = 0;
            
            $(`.input-matrix-bobot-cpl[data-cpl-id="${cplId}"]`).each(function() {
                const valStr = $(this).val().replace(',', '.');
                const val = parseFloat(valStr) || 0;
                colSum += val;
            });

            const $totalCell = $(`.cpl-total-cell[data-cpl-id="${cplId}"]`);
            if (colSum > 0) {
                $totalCell.text(colSum.toFixed(2));
                if (Math.abs(colSum - 1.0) < 0.001 || Math.abs(colSum - 100.0) < 0.1) {
                    $totalCell.removeClass('text-danger').addClass('text-success');
                } else {
                    $totalCell.removeClass('text-success').addClass('text-danger');
                }
            } else {
                $totalCell.text('0%').removeClass('text-success text-danger');
            }
        });
    }

    function calculateRowTotals() {
        $('tr[data-cpmk-id]').each(function() {
            let rowSum = 0;
            $(this).find('.input-matrix-bobot-cpl').each(function() {
                const valStr = $(this).val().replace(',', '.');
                const val = parseFloat(valStr) || 0;
                rowSum += val;
            });

            let displaySum = rowSum > 1 ? rowSum : rowSum * 100;
            displaySum = Math.round(displaySum * 10) / 10;

            const $totalCell = $(this).find('.row-total-cell');
            const $totalVal = $totalCell.find('.row-total-val');

            if (displaySum > 0) {
                const formatted = (displaySum % 1 === 0 ? displaySum : displaySum.toFixed(1)).toString().replace('.', ',');
                $totalVal.text(formatted + '%');
                $totalCell.removeClass('text-danger text-success text-warning text-secondary').addClass('text-dark');
            } else {
                $totalVal.text('-');
                $totalCell.removeClass('text-danger text-success text-warning text-dark').addClass('text-secondary');
            }
        });
    }

    calculateCplTotals();
    calculateRowTotals();

    $(document).on('input', '.input-matrix-bobot-cpl', function() {
        calculateCplTotals();
        calculateRowTotals();
    });

    // Excel Export Template (1 Single Global Sheet matching Official Yellow Header)
    $('.download-template-bobot-cpl').on('click', function() {
        const cplHeaders = [];
        const cplIds = [];
        $('.cpl-header-col').each(function() {
            cplHeaders.push($(this).text().trim());
            cplIds.push($(this).data('cpl-id'));
        });

        if (cplHeaders.length === 0) {
            alert('Tidak dapat mengunduh template: Data CPL prodi kosong.');
            return;
        }

        const allCpmks = @json($allProdiCpmks ?? []);
        const prodiMatrixData = @json($prodiMatrix ?? []);

        if (allCpmks.length === 0) {
            alert('Tidak dapat mengunduh template: Belum ada data CPMK di prodi ini.');
            return;
        }

        const wb = XLSX.utils.book_new();

        const yellowHeaderStyle = {
            fill: { fgColor: { rgb: "FFC000" } }, // Official Yellow Header (#FFC000)
            font: { name: "Calibri", sz: 11, bold: true, color: { rgb: "000000" } },
            alignment: { vertical: "middle", horizontal: "center" },
            border: {
                top: { style: "thin", color: { rgb: "000000" } },
                left: { style: "thin", color: { rgb: "000000" } },
                bottom: { style: "thin", color: { rgb: "000000" } },
                right: { style: "thin", color: { rgb: "000000" } }
            }
        };

        const dataStyleCenter = {
            font: { name: "Calibri", sz: 11, color: { rgb: "000000" } },
            alignment: { vertical: "middle", horizontal: "center" },
            border: {
                top: { style: "thin", color: { rgb: "000000" } },
                left: { style: "thin", color: { rgb: "000000" } },
                bottom: { style: "thin", color: { rgb: "000000" } },
                right: { style: "thin", color: { rgb: "000000" } }
            }
        };

        const totalStyle = {
            font: { name: "Calibri", sz: 11, bold: true, color: { rgb: "000000" } },
            alignment: { vertical: "middle", horizontal: "center" },
            border: {
                top: { style: "thin", color: { rgb: "000000" } },
                left: { style: "thin", color: { rgb: "000000" } },
                bottom: { style: "medium", color: { rgb: "000000" } },
                right: { style: "thin", color: { rgb: "000000" } }
            }
        };

        // Row 1: Top Header Banner
        const row1 = ["No", "Kode CPMK", "Capaian Pembelajaran Lulusan (CPL)"];
        for (let i = 1; i < cplHeaders.length; i++) {
            row1.push("");
        }

        // Row 2: Sub Header with CPL Codes
        const row2 = ["", "", ...cplHeaders];
        const rows = [row1, row2];

        const colSums = new Array(cplHeaders.length).fill(0);

        // Global List of ALL CPMKs
        allCpmks.forEach(function(cpmk, index) {
            const no = index + 1;
            const kodeCpmk = cpmk.kode_cpmk || `CPMK ${no < 10 ? '0' + no : no}`;

            const cplValues = cplIds.map(function(cplId, cplIdx) {
                const val = (prodiMatrixData[cpmk.id] && prodiMatrixData[cpmk.id][cplId]) ? parseFloat(prodiMatrixData[cpmk.id][cplId]) : 0;
                if (val > 0) {
                    colSums[cplIdx] += val;
                    return val;
                }
                return "";
            });

            rows.push([no, kodeCpmk, ...cplValues]);
        });

        // Total Row at the bottom
        const formattedSums = colSums.map(s => s > 0 ? (Math.abs(s - Math.round(s)) < 0.001 ? Math.round(s) : parseFloat(s.toFixed(2))) : 0);
        rows.push(["TOTAL", "", ...formattedSums]);

        const ws = XLSX.utils.aoa_to_sheet(rows);

        // Header Merges
        ws['!merges'] = [
            { s: { r: 0, c: 0 }, e: { r: 1, c: 0 } }, // No (Rowspan 2)
            { s: { r: 0, c: 1 }, e: { r: 1, c: 1 } }, // Kode CPMK (Rowspan 2)
            { s: { r: 0, c: 2 }, e: { r: 0, c: 1 + cplHeaders.length } }, // CPL Banner (Colspan CPL01..CPL08)
            { s: { r: rows.length - 1, c: 0 }, e: { r: rows.length - 1, c: 1 } } // TOTAL (Colspan A-B)
        ];

        // Column Widths
        ws['!cols'] = [
            { wch: 6 },  // No
            { wch: 16 }, // Kode CPMK
            ...cplHeaders.map(() => ({ wch: 10 }))
        ];

        // Apply Styles
        for (let key in ws) {
            if (key[0] === '!') continue;
            const rowNum = parseInt(key.replace(/[^0-9]/g, ''));
            if (rowNum === 1 || rowNum === 2) {
                ws[key].s = yellowHeaderStyle;
            } else if (rowNum === rows.length) {
                ws[key].s = totalStyle;
            } else if (rowNum >= 3) {
                ws[key].s = dataStyleCenter;
            }
        }

        XLSX.utils.book_append_sheet(wb, ws, "Matrix CPMK-CPL");

        const prodiName = ("{{ $programs->where('ID_PRODI', $selectedProdi)->first()->NAMA_PRODI ?? 'Prodi' }}").replace(/[^a-zA-Z0-9]/g, '_');
        XLSX.writeFile(wb, `Template_Bobot_CPMK_CPL_${prodiName}.xlsx`);
    });

    // Excel Import (Supports Official Yellow Format & Decimal Commas)
    $('#file_import_bobot_cpl').on('change', function(e) {
        const file = e.target.files[0];
        if (!file) return;

        const reader = new FileReader();
        reader.onload = function(evt) {
            try {
                const data = new Uint8Array(evt.target.result);
                const workbook = XLSX.read(data, { type: 'array' });

                if (!workbook.SheetNames || workbook.SheetNames.length === 0) {
                    alert('File Excel tidak memiliki sheet yang valid.');
                    return;
                }

                const sheetName = workbook.SheetNames[0];
                const worksheet = workbook.Sheets[sheetName];
                const json = XLSX.utils.sheet_to_json(worksheet, { header: 1 });

                if (!json || json.length < 2) {
                    alert('File Excel kosong atau tidak valid.');
                    return;
                }

                if (!editMode) {
                    toggleEditMode();
                }

                let cpmkColIdx = -1;
                let headerRowIdx = -1;

                for (let i = 0; i < json.length; i++) {
                    if (json[i] && json[i].length > 0) {
                        const idx = json[i].findIndex(cell => cell && cell.toString().toLowerCase().includes('cpmk'));
                        if (idx !== -1) {
                            headerRowIdx = i;
                            cpmkColIdx = idx;
                            break;
                        }
                    }
                }

                if (headerRowIdx === -1 || cpmkColIdx === -1) {
                    alert('Format Excel tidak sesuai. Kolom "Kode CPMK" tidak ditemukan.');
                    return;
                }

                let cplHeaderRow = json[headerRowIdx];
                if (json[headerRowIdx + 1] && json[headerRowIdx + 1].some(cell => cell && cell.toString().toLowerCase().includes('cpl'))) {
                    cplHeaderRow = json[headerRowIdx + 1];
                }

                const rows = json.slice(headerRowIdx + 1);
                let appliedCount = 0;

                rows.forEach(row => {
                    if (!row || row.length === 0) return;
                    const rawKode = row[cpmkColIdx] ? row[cpmkColIdx].toString().trim() : '';
                    if (!rawKode || rawKode.toLowerCase() === 'total') return;

                    const cleanKode = rawKode.replace(/[^a-zA-Z0-9]/g, '').toLowerCase();

                    $('#tblBobotCPLMatrix tbody tr').each(function() {
                        const tblRawKode = $(this).find('td:eq(1)').text().trim();
                        const tblCleanKode = tblRawKode.replace(/[^a-zA-Z0-9]/g, '').toLowerCase();

                        if (tblCleanKode === cleanKode || tblRawKode.toLowerCase() === rawKode.toLowerCase()) {
                            cplHeaderRow.forEach((cplH, colIdx) => {
                                if (colIdx <= cpmkColIdx || !cplH) return;
                                const cplCodeStr = cplH.toString().trim();
                                const val = row[colIdx];

                                if (val !== undefined && val !== null && val !== '') {
                                    $('.cpl-header-col').each(function() {
                                        const cplDomCode = $(this).text().trim();
                                        const cleanCplDom = cplDomCode.replace(/[^a-zA-Z0-9]/g, '').toLowerCase();
                                        const cleanCplHeader = cplCodeStr.replace(/[^a-zA-Z0-9]/g, '').toLowerCase();

                                        if (cleanCplDom === cleanCplHeader || cplDomCode.toLowerCase() === cplCodeStr.toLowerCase()) {
                                            const cplId = $(this).data('cpl-id');
                                            const $input = $(`tr:contains('${tblRawKode}') .input-matrix-bobot-cpl[data-cpl-id="${cplId}"]`);
                                            if ($input.length) {
                                                const parsedVal = val.toString().replace(',', '.');
                                                $input.val(parsedVal);
                                                appliedCount++;
                                            }
                                        }
                                    });
                                }
                            });
                        }
                    });
                });

                calculateCplTotals();
                alert(`Berhasil memuat ${appliedCount} data bobot dari file Excel. Klik "Simpan Matriks Bobot CPL" untuk menyimpan ke database.`);
            } catch (err) {
                console.error(err);
                alert('Gagal membaca file Excel.');
            }
        };
        reader.readAsArrayBuffer(file);
    });
});
</script>
@endpush

@section('inti')
<div class="page-breadcrumb">
    <div class="row">
        <div class="col-12">
            <div class="d-flex align-items-center justify-content-between">
                <h4 class="page-title text-dark font-weight-bold">Matriks Pemetaan & Bobot CPMK - CPL (Kaprodi Level)</h4>
            </div>
        </div>
    </div>
</div>

<div class="container-fluid">
    <div class="card shadow-sm border-0" style="border-radius: 12px;">
        <div class="card-body">
            {{-- Header Toolbar & Filter --}}
            <form method="GET" action="{{ route('cpmkcpl.index') }}" id="filterForm">
                <div class="d-flex align-items-center justify-content-between mb-4 pb-2 border-bottom flex-wrap" style="gap: 10px;">

                    {{-- Filter Kiri: Prodi + Kurikulum + TA Badge --}}
                    <div class="d-flex align-items-center" style="gap: 8px; flex-wrap: nowrap;">
                        @if(isset($programs) && count($programs) > 1)
                            <select name="program_id" class="form-control form-control-sm" style="min-width: 180px; max-width: 220px; height: 34px; border-radius: 6px;" onchange="this.form['id_kurikulum'].value=''; this.form.submit()">
                                <option value="">-- Pilih Program Studi --</option>
                                @foreach($programs as $prog)
                                    <option value="{{ $prog->ID_PRODI }}" {{ (isset($selectedProdi) && $selectedProdi == $prog->ID_PRODI) ? 'selected' : '' }}>
                                        {{ $prog->NAMA_PRODI }}
                                    </option>
                                @endforeach
                            </select>
                        @else
                            <input type="hidden" name="program_id" value="{{ $selectedProdi ?? '' }}">
                        @endif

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

                        <span class="badge badge-secondary px-3 py-2 font-weight-bold text-dark bg-light border" style="border-radius: 8px; font-size: 12px; white-space: nowrap;" title="Tahun Akademik & Semester Aktif">
                            <i class="fas fa-calendar-check mr-1 text-info"></i> TA: {{ $aktifTahunAjaranGlobal ?? '2025/2026' }} ({{ $aktifSemesterGlobal ?? 'Ganjil' }})
                        </span>
                    </div>

                    {{-- Aksi Kanan: Template Excel, Import, Mode Edit --}}
                    @if($selectedProdi && isset($cpmks) && !$cpmks->isEmpty())
                    <div class="d-flex align-items-center" style="gap: 8px; flex-wrap: nowrap;">
                        <button type="button" class="btn btn-outline-info btn-rounded btn-sm font-weight-bold download-template-bobot-cpl">
                            <i class="fas fa-download mr-1"></i> Unduh Template Excel
                        </button>

                        <label class="btn btn-outline-success btn-rounded btn-sm font-weight-bold mb-0" style="cursor: pointer;">
                            <i class="fas fa-file-excel mr-1"></i> Import Excel/CSV
                            <input type="file" id="file_import_bobot_cpl" accept=".csv, .xlsx, .xls" style="display: none;">
                        </label>

                        <button type="button" class="btn btn-warning btn-rounded btn-sm font-weight-bold text-dark shadow-sm" onclick="toggleEditMode()">
                            <i class="fas fa-edit mr-1"></i> Mode Edit Matriks
                        </button>
                    </div>
                    @endif
                </div>
            </form>

            @if(session('success'))
                <div class="alert alert-success alert-dismissible fade show font-weight-bold" role="alert">
                    <i class="fas fa-check-circle mr-1"></i> {{ session('success') }}
                    <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
            @endif
            @if(session('error'))
                <div class="alert alert-danger alert-dismissible fade show font-weight-bold" role="alert">
                    <i class="fas fa-exclamation-circle mr-1"></i> {{ session('error') }}
                    <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
            @endif

            <div class="alert-placeholder"></div>

            @if(!$selectedProdi)
                <div class="text-center py-5 text-muted">
                    <i class="fas fa-graduation-cap fa-3x mb-3 text-secondary"></i>
                    <h5 class="font-weight-bold mb-1">Silakan Pilih Program Studi Terlebih Dahulu</h5>
                    <p class="small text-muted mb-0">Pilih program studi pada bilah filter di atas untuk menampilkan matriks CPL - CPMK.</p>
                </div>
            @elseif(!isset($cpmks) || $cpmks->isEmpty())
                <div class="text-center py-5 text-muted">
                    <i class="fas fa-table fa-3x mb-3 text-secondary"></i>
                    <p class="font-weight-bold mb-0">Belum ada data CPMK yang dikonfigurasi pada filter mata kuliah/prodi ini.</p>
                </div>
            @else
                {{-- TABEL MATRIKS PEMETAAN CPMK VS CPL --}}
                <form method="POST" action="{{ route('cpmkcpl.store') }}" id="formMatrix">
                    @csrf
                    <input type="hidden" name="program_id" value="{{ $selectedProdi }}">
                    <input type="hidden" name="id_matkul" value="{{ $selectedMatkulId }}">
                    <input type="hidden" name="id_kurikulum" value="{{ $selectedKurikulum }}">

                    <div class="table-responsive" style="border: 1px solid #ced4da; border-radius: 8px; overflow-x: auto; max-height: 65vh;">
                        <table class="table table-bordered text-center align-middle mb-0" id="tblBobotCPLMatrix" style="font-size: 13px; color: #000;">
                            <thead style="position: sticky; top: 0; z-index: 10;">
                                <tr style="background-color: #17a2b8 !important; color: #000 !important;" class="font-weight-bold">
                                    <th rowspan="2" style="width: 45px; vertical-align: middle; color: #000; background-color: #17a2b8; border: 1px solid #117a8b;" class="font-weight-bold">No</th>
                                    <th rowspan="2" style="width: 120px; vertical-align: middle; color: #000; background-color: #17a2b8; border: 1px solid #117a8b;" class="font-weight-bold">Kode CPMK</th>
                                    <th rowspan="2" style="min-width: 250px; vertical-align: middle; color: #000; background-color: #17a2b8; border: 1px solid #117a8b;" class="text-left font-weight-bold">Deskripsi CPMK</th>
                                    <th colspan="{{ max(1, $cpls->count()) }}" class="text-center py-2 font-weight-bold" style="font-size: 14px; color: #000; background-color: #17a2b8; border: 1px solid #117a8b;">
                                        <i class="fas fa-list-ol mr-1 text-dark"></i> Daftar Capaian Pembelajaran Lulusan (CPL)
                                    </th>
                                </tr>
                                <tr style="background-color: #f8f9fa; color: #000;" class="font-weight-bold border-bottom">
                                    @forelse($cpls as $cpl)
                                        @php
                                            $cplCode = $cpl->kode_cpl ?: $cpl->id_pl;
                                        @endphp
                                        <th class="text-center py-2 cpl-header-col" style="min-width: 90px; color: #000; background-color: #f8f9fa; border: 1px solid #ced4da;" title="{{ $cpl->deskripsi_cpl }}" data-cpl-id="{{ $cpl->id }}">
                                            <span class="d-block font-weight-bold" style="color: #000;">{{ $cplCode }}</span>
                                        </th>
                                    @empty
                                        <th class="text-center py-2 text-muted" style="color: #000;">Belum Ada CPL</th>
                                    @endforelse
                                    <th class="text-center py-2 font-weight-bold" style="min-width: 70px; color: #000; background-color: #e9ecef; border: 1px solid #ced4da; border-left: 2px solid #adb5bd;">
                                        Total
                                    </th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($cpmks as $index => $cpmk)
                                    <tr data-cpmk-id="{{ $cpmk->id }}">
                                        <td class="text-center align-middle font-weight-bold text-dark bg-light">{{ $index + 1 }}</td>
                                        <td class="text-center align-middle font-weight-bold text-primary">
                                            {{ $cpmk->kode_cpmk }}
                                        </td>
                                        <td class="text-left align-middle font-weight-medium text-dark">
                                            {{ $cpmk->deskripsi }}
                                        </td>

                                        @forelse($cpls as $cpl)
                                            @php
                                                $bobot = $matrix[$cpmk->id][$cpl->id] ?? null;
                                                $formattedBobot = ($bobot !== null && $bobot > 0) ? number_format($bobot, 2, ',', '') : '';
                                                if ($formattedBobot !== '' && rtrim(rtrim($formattedBobot, '0'), ',') !== '') {
                                                    $formattedBobot = rtrim(rtrim($formattedBobot, '0'), ',');
                                                }
                                            @endphp
                                            <td class="text-center align-middle font-weight-bold {{ $bobot ? 'text-primary' : '' }}" style="{{ $bobot ? 'background-color: #e6f2ff; font-size: 13.5px;' : '' }}">
                                                <span class="view-mode">{{ $formattedBobot !== '' ? $formattedBobot : '-' }}</span>
                                                <input type="text" 
                                                       name="matrix[{{ $cpmk->id }}][{{ $cpl->id }}]" 
                                                       value="{{ $formattedBobot }}" 
                                                       data-cpl-id="{{ $cpl->id }}"
                                                       class="form-control form-control-sm text-center edit-mode-input font-weight-bold border-info d-none input-matrix-bobot-cpl" 
                                                       style="min-width: 65px; height: 28px; padding: 2px 4px; margin: auto;"
                                                       placeholder="0">
                                            </td>
                                        @empty
                                            <td class="text-center text-muted align-middle">-</td>
                                        @endforelse
                                        @php
                                            // Hitung total baris per CPMK
                                            $rowTotal = 0;
                                            foreach ($cpls as $cpl) {
                                                $rowTotal += (float)($matrix[$cpmk->id][$cpl->id] ?? 0);
                                            }
                                            $displayTotal = $rowTotal > 1 ? $rowTotal : $rowTotal * 100;
                                            $displayTotal = round($displayTotal, 1);
                                            $rowColor = $displayTotal > 0 ? 'text-dark' : 'text-secondary';
                                        @endphp
                                        <td class="text-center align-middle font-weight-bold {{ $rowColor }} row-total-cell" data-cpmk-id="{{ $cpmk->id }}" style="background-color: #f9f9f9; min-width: 70px; border-left: 2px solid #dee2e6;">
                                            <span class="row-total-val">{{ $displayTotal > 0 ? (rtrim(rtrim(number_format($displayTotal, 1, ',', ''), '0'), ',') . '%') : '-' }}</span>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                            <tfoot style="position: sticky; bottom: 0; z-index: 10; background-color: #f8f9fa !important; border-top: 2px solid #333;">
                                <tr>
                                    <td colspan="3" class="text-right py-2 pr-3 text-dark font-weight-bold" style="background-color: #f8f9fa !important;">TOTAL BOBOT CPL:</td>
                                    @foreach($cpls as $cpl)
                                        @php
                                            $tot = $cplTotals[$cpl->id] ?? 0;
                                            $formattedTot = $tot > 0 ? number_format($tot, 2, ',', '') : '0%';
                                        @endphp
                                        <td class="text-center py-2 font-weight-bold total-cpl-cell cpl-total-cell" data-cpl-id="{{ $cpl->id }}" style="background-color: #f8f9fa !important; min-width: 90px;">
                                            <span class="total-val">{{ $formattedTot }}</span>
                                        </td>
                                    @endforeach
                                    <td style="background-color: #f8f9fa !important; border-left: 2px solid #dee2e6;"></td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>

                    <div class="mt-3 text-right edit-action-bar d-none">
                        <button type="button" class="btn btn-secondary btn-rounded px-4 font-weight-bold mr-2" onclick="toggleEditMode()">Batal</button>
                        <button type="submit" class="btn btn-success btn-rounded px-4 font-weight-bold shadow-sm">
                            <i class="fas fa-save mr-1"></i> Simpan Matriks Bobot CPL
                        </button>
                    </div>
                </form>
            @endif
        </div>
    </div>
</div>
@endsection