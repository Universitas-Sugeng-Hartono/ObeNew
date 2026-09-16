@extends('layout.home')
@section('inti')
<div class="page-breadcrumb">
    <div class="row">
        <div class="col-12">
            <div class="d-flex align-items-center justify-content-between">
                <h4 class="page-title text-dark font-weight-bold">Matriks Pemetaan Mata Kuliah ke CPMK</h4>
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
                    <button type="button" class="btn btn-primary btn-rounded px-3 py-2 font-weight-bold shadow-sm" style="font-size: 13px;" data-toggle="modal" data-target="#modalTambahCPMK">
                        <i class="fas fa-plus mr-1"></i> Tambah Master CPMK
                    </button>
                    @if(count($cpmks) > 0 && count($matkuls) > 0)
                        <button type="button" class="btn btn-success btn-rounded px-3 py-2 font-weight-bold shadow-sm" style="font-size: 13px;" onclick="toggleEditMode()">
                            <i class="fas fa-edit mr-1"></i> Mode Edit Matriks Bobot
                        </button>
                    @else
                        <button type="button" class="btn btn-secondary btn-rounded px-3 py-2 font-weight-bold shadow-sm" style="font-size: 13px;" onclick="alert('Belum ada data CPMK untuk kurikulum ini. Silakan tambahkan CPMK terlebih dahulu melalui tombol \'Tambah Master CPMK\' atau salin dari kurikulum lain.')">
                            <i class="fas fa-edit mr-1"></i> Mode Edit Matriks Bobot
                        </button>
                    @endif
                    <button type="button" class="btn btn-info btn-rounded px-3 py-2 font-weight-bold shadow-sm" style="font-size: 13px;" data-toggle="modal" data-target="#modalSalinMatriks">
                        <i class="fas fa-copy mr-1"></i> Salin Matriks
                    </button>
                </div>
                <form method="GET" action="{{ route('mkcpmk.index') }}" class="form-inline">
                    <div class="input-group">
                        <select name="program_id" class="form-control form-control-sm bg-light text-dark font-weight-bold border-0 mr-2" style="border-radius: 8px; min-width: 200px;" onchange="this.form.submit()">
                            @if(isset($programs))
                                @foreach($programs as $prog)
                                    <option value="{{ $prog->ID_PRODI }}" {{ (request('program_id') == $prog->ID_PRODI || $selectedProdi == $prog->ID_PRODI) ? 'selected' : '' }}>
                                        {{ $prog->NAMA_PRODI }}
                                    </option>
                                @endforeach
                            @endif
                        </select>
                        <select name="id_kurikulum" class="form-control form-control-sm bg-light text-dark font-weight-bold border-0 mr-2" style="border-radius: 8px; min-width: 170px;" onchange="this.form.submit()">
                            <option value="">-- Semua Kurikulum --</option>
                            @if(isset($kurikulums))
                                @foreach($kurikulums as $kur)
                                    <option value="{{ $kur->id }}" {{ (isset($selectedKurikulum) && ($selectedKurikulum == $kur->id || $selectedKurikulum == $kur->ID_KURIKULUM)) ? 'selected' : '' }}>
                                        {{ $kur->NAMA_KURIKULUM }}
                                    </option>
                                @endforeach
                            @endif
                        </select>
                        <select name="tahun_akademik" class="form-control form-control-sm bg-light text-dark font-weight-bold border-0 mr-2" style="border-radius: 8px; min-width: 150px;" onchange="this.form.submit()">
                            @if(isset($tahunAkademikList))
                                @foreach($tahunAkademikList as $ta)
                                    <option value="{{ $ta }}" {{ $selectedTahun == $ta ? 'selected' : '' }}>
                                        T.A. {{ $ta }} {{ $ta == $currentTa ? '(Aktif)' : '' }}
                                    </option>
                                @endforeach
                            @endif
                        </select>
                        <div class="input-group-append">
                            <button class="btn btn-primary btn-sm btn-rounded font-weight-bold px-3" type="submit">
                                <i class="fas fa-search mr-1"></i> Filter
                            </button>
                        </div>
                    </div>
                </form>
            </div>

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

            @if(!$hasYearData && count($matkuls) > 0)
                <div class="alert alert-warning border-left border-warning shadow-sm font-weight-bold d-flex align-items-center justify-content-between flex-wrap" role="alert" style="border-left-width: 5px !important; border-radius: 8px;">
                    <div>
                        <i class="fas fa-info-circle fa-lg mr-2 text-warning"></i>
                        Matriks Bobot untuk <u>Tahun Akademik {{ $selectedTahun }}</u> belum disimpan secara spesifik.
                    </div>
                    <button type="button" class="btn btn-sm btn-warning font-weight-bold shadow-sm mt-2 mt-sm-0" data-toggle="modal" data-target="#modalSalinMatriks">
                        <i class="fas fa-copy mr-1"></i> Salin dari Tahun Lain
                    </button>
                </div>
            @endif

            @if(count($cpmks) == 0 && count($matkuls) > 0)
                <div class="alert alert-info border-left border-info shadow-sm font-weight-bold d-flex align-items-center justify-content-between flex-wrap mb-3" role="alert" style="border-left-width: 5px !important; border-radius: 8px;">
                    <div>
                        <i class="fas fa-info-circle fa-lg mr-2 text-info"></i>
                        Belum ada CPMK yang dikonfigurasi untuk <u>{{ $kurikulumObj->NAMA_KURIKULUM ?? 'kurikulum ini' }}</u>.
                    </div>
                    <button type="button" class="btn btn-sm btn-primary font-weight-bold shadow-sm mt-2 mt-sm-0" data-toggle="modal" data-target="#modalTambahCPMK">
                        <i class="fas fa-plus mr-1"></i> Tambah Master CPMK
                    </button>
                </div>
            @endif

            @if(count($matkuls) == 0)
                <div class="text-center py-5 text-muted">
                    <i class="fas fa-table fa-3x mb-3 text-secondary"></i>
                    <p class="font-weight-bold mb-0">Belum ada data Mata Kuliah / CPMK yang dikonfigurasi pada program studi ini.</p>
                </div>
            @else
                {{-- TABEL MATRIKS PEMETAAN MATKUL VS CPMK (GAYA EXCEL) --}}
                <form method="POST" action="{{ route('mkcpmk.store_matrix') }}" id="formMatrix">
                    @csrf
                    <input type="hidden" name="program_id" value="{{ $selectedProdi }}">
                    <input type="hidden" name="tahun_akademik" value="{{ $selectedTahun }}">
                    <input type="hidden" name="id_kurikulum" value="{{ $selectedKurikulum }}">

                    <div class="table-responsive" style="border: 1px solid #ced4da; border-radius: 8px; overflow-x: auto; max-height: 70vh;">
                        <table class="table table-bordered text-center align-middle mb-0" style="font-size: 13px; color: #000;">
                            <thead style="position: sticky; top: 0; z-index: 10;">
                                {{-- Baris 1 Header Matriks --}}
                                <tr style="background-color: #ffc107 !important; color: #000 !important;" class="font-weight-bold">
                                    <th rowspan="2" style="width: 45px; vertical-align: middle; color: #000; background-color: #ffc107; border: 1px solid #d39e00;" class="font-weight-bold">No</th>
                                    <th rowspan="2" style="width: 110px; vertical-align: middle; color: #000; background-color: #ffc107; border: 1px solid #d39e00;" class="font-weight-bold">Kode MK</th>
                                    <th rowspan="2" style="min-width: 260px; vertical-align: middle; color: #000; background-color: #ffc107; border: 1px solid #d39e00;" class="text-left font-weight-bold">Nama Mata Kuliah</th>
                                    <th rowspan="2" style="width: 55px; vertical-align: middle; color: #000; background-color: #ffc107; border: 1px solid #d39e00;" class="font-weight-bold">SKS</th>
                                    <th rowspan="2" style="width: 80px; vertical-align: middle; color: #000; background-color: #ffc107; border: 1px solid #d39e00;" class="font-weight-bold">Semester</th>
                                    <th colspan="{{ max(1, count($cpmks)) }}" class="text-center py-2 font-weight-bold" style="font-size: 14px; color: #000; background-color: #ffc107; border: 1px solid #d39e00;">
                                        <i class="fas fa-list-ol mr-1 text-dark"></i> CPMK (Capaian Pembelajaran Mata Kuliah)
                                    </th>
                                </tr>
                                {{-- Baris 2 Header Kolom Masing-Masing CPMK --}}
                                <tr style="background-color: #f8f9fa; color: #000;" class="font-weight-bold border-bottom">
                                    @forelse($cpmks as $cpmk)
                                        @php
                                            $cId = is_array($cpmk) ? $cpmk['id'] : $cpmk->id;
                                            $cKode = is_array($cpmk) ? ($cpmk['kode_cpmk'] ?? '') : ($cpmk->kode_cpmk ?? '');
                                            $cDesk = is_array($cpmk) ? ($cpmk['deskripsi'] ?? '') : ($cpmk->deskripsi ?? '');
                                        @endphp
                                        <th class="text-center py-2" style="min-width: 90px; color: #000; background-color: #f8f9fa; border: 1px solid #ced4da;" title="{{ $cDesk }}">
                                            <span class="d-block font-weight-bold" style="color: #000;">{{ $cKode }}</span>
                                        </th>
                                    @empty
                                        <th class="text-center py-2 text-muted" style="color: #000;">Belum Ada CPMK</th>
                                    @endforelse
                                    <th class="text-center py-2 font-weight-bold" style="min-width: 80px; color: #000; background-color: #e9ecef; border: 1px solid #ced4da; border-left: 2px solid #adb5bd;">
                                        Total
                                    </th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($matkuls as $index => $mk)
                                    @php
                                        $mId = is_array($mk) ? $mk['id'] : $mk->id;
                                        $mKode = is_array($mk) ? ($mk['kode_mk'] ?? '') : ($mk->kode_mk ?? '');
                                        $mNama = is_array($mk) ? ($mk['nama_mk'] ?? '') : ($mk->nama_mk ?? '');
                                        $mSks = is_array($mk) ? ($mk['sks'] ?? '') : ($mk->sks ?? '');
                                        $mSem = is_array($mk) ? ($mk['semester'] ?? '-') : ($mk->semester ?? '-');
                                    @endphp
                                    <tr>
                                        <td class="text-center align-middle font-weight-bold text-dark bg-light">{{ $index + 1 }}</td>
                                        <td class="text-center align-middle font-weight-bold text-dark">
                                            {{ $mKode }}
                                        </td>
                                        <td class="text-left align-middle font-weight-medium text-dark">
                                            {{ $mNama }}
                                        </td>
                                        <td class="text-center align-middle font-weight-bold text-dark">
                                            {{ $mSks }}
                                        </td>
                                        <td class="text-center align-middle font-weight-bold">
                                            <span class="badge badge-dark px-2 py-1" style="background-color: #212529 !important; color: #ffffff !important; font-size: 12px; border-radius: 4px;">
                                                {{ $mSem ?? '-' }}
                                            </span>
                                        </td>

                                        {{-- Kolom Nilai Bobot per CPMK --}}
                                        @forelse($cpmks as $cpmk)
                                            @php
                                                $cId = is_array($cpmk) ? $cpmk['id'] : $cpmk->id;
                                                $bobot = $matrix[$mId][$cId] ?? null;
                                                $formattedBobot = $bobot !== null ? number_format($bobot, 2, ',', '') : '';
                                                if (rtrim(rtrim($formattedBobot, '0'), ',') !== '') {
                                                    $formattedBobot = rtrim(rtrim($formattedBobot, '0'), ',');
                                                }
                                            @endphp
                                            <td class="text-center align-middle font-weight-bold {{ $bobot !== null ? 'text-primary' : '' }}" style="{{ $bobot !== null ? 'background-color: #e6f2ff; font-size: 13.5px;' : '' }}">
                                                <span class="view-mode">{{ $formattedBobot !== '' ? $formattedBobot : '-' }}</span>
                                                <input type="text" 
                                                       name="matrix[{{ $mId }}][{{ $cId }}]" 
                                                       value="{{ $formattedBobot }}" 
                                                       data-cpmk-id="{{ $cId }}"
                                                       class="form-control form-control-sm text-center edit-mode-input font-weight-bold border-primary d-none" 
                                                       style="min-width: 65px; height: 28px; padding: 2px 4px; margin: auto;"
                                                       placeholder="0.0">
                                            </td>
                                        @empty
                                            <td class="text-center text-muted align-middle">-</td>
                                        @endforelse
                                        @php
                                            $mkRowTotal = 0;
                                            foreach ($cpmks as $cpmk) {
                                                $cId = is_array($cpmk) ? $cpmk['id'] : $cpmk->id;
                                                $mkRowTotal += (float)($matrix[$mId][$cId] ?? 0);
                                            }
                                            $displayMkTotal = $mkRowTotal > 1 ? $mkRowTotal : $mkRowTotal * 100;
                                            $displayMkTotal = round($displayMkTotal, 1);
                                            
                                            $mkColor = 'text-secondary';
                                            if ($displayMkTotal > 100.01) {
                                                $mkColor = 'text-danger';
                                            } elseif (abs($displayMkTotal - 100) < 0.1) {
                                                $mkColor = 'text-success';
                                            } elseif ($displayMkTotal > 0) {
                                                $mkColor = 'text-warning';
                                            }
                                        @endphp
                                        <td class="text-center align-middle font-weight-bold {{ $mkColor }} row-total-mk-cell" style="background-color: #f9f9f9; min-width: 80px; border-left: 2px solid #dee2e6;">
                                            <span class="row-total-mk-val">{{ $displayMkTotal > 0 ? (rtrim(rtrim(number_format($displayMkTotal, 1, ',', ''), '0'), ',') . '%') : '-' }}</span>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    <div class="mt-3 d-flex align-items-center justify-content-between flex-wrap edit-action-bar d-none" style="gap: 10px;">
                        <div id="warningExceededMsg" class="text-danger font-weight-bold d-none" style="font-size: 13.5px;">
                            <i class="fas fa-exclamation-triangle fa-lg mr-1 text-danger"></i>
                            <span class="bg-danger text-white px-2 py-1 rounded mr-1">Gagal Simpan:</span> Terdapat total bobot CPMK yang melebihi 100% (1.0). Tombol simpan terkunci.
                        </div>
                        <div class="ml-auto">
                            <button type="button" class="btn btn-secondary btn-rounded px-4 font-weight-bold mr-2" onclick="toggleEditMode()">Batal</button>
                            <button type="submit" id="btnSubmitMatrix" class="btn btn-success btn-rounded px-4 font-weight-bold shadow-sm">
                                <i class="fas fa-save mr-1"></i> Simpan Matriks Bobot
                            </button>
                        </div>
                    </div>
                </form>
            @endif
        </div>
    </div>
</div>

{{-- MODAL TAMBAH MASTER CPMK --}}
<div class="modal fade" id="modalTambahCPMK" tabindex="-1" role="dialog" aria-labelledby="modalTambahCPMKLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content border-0 shadow-lg" style="border-radius: 12px;">
            <div class="modal-header bg-primary text-white" style="border-top-left-radius: 12px; border-top-right-radius: 12px;">
                <h5 class="modal-title font-weight-bold text-white" id="modalTambahCPMKLabel"><i class="fas fa-plus-circle mr-1"></i> Tambah Master CPMK</h5>
                <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <form method="POST" action="{{ route('cpmk.store') }}">
                @csrf
                <div class="modal-body">
                    <input type="hidden" name="program_id" value="{{ $selectedProdi }}">

                    <div class="form-group mb-3">
                        <label class="font-weight-bold text-dark">Pilih Mata Kuliah Acuan <span class="text-muted font-weight-normal">(Opsional)</span></label>
                        <select name="id_cpmk" class="form-control">
                            <option value="">-- Opsional / Master CPMK Prodi --</option>
                            @foreach($matkuls as $mk)
                                @php
                                    $mKode = is_array($mk) ? ($mk['kode_mk'] ?? '') : ($mk->kode_mk ?? '');
                                    $mNama = is_array($mk) ? ($mk['nama_mk'] ?? '') : ($mk->nama_mk ?? '');
                                    $mSem  = is_array($mk) ? ($mk['semester'] ?? '') : ($mk->semester ?? '');
                                    $mId   = is_array($mk) ? $mk['id'] : $mk->id;
                                @endphp
                                <option value="{{ $mId }}">{{ $mKode }} - {{ $mNama }}{{ !empty($mSem) ? ' (Semester ' . $mSem . ')' : '' }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="form-group mb-3">
                        <label class="font-weight-bold text-dark">Kode CPMK <span class="text-danger">*</span></label>
                        <input type="text" name="kode_cpmk" class="form-control" placeholder="Contoh: CPMK-01" required>
                    </div>

                    <div class="form-group mb-3">
                        <label class="font-weight-bold text-dark">Deskripsi CPMK <span class="text-danger">*</span></label>
                        <textarea name="deskripsi" class="form-control" rows="3" placeholder="Masukkan deskripsi CPMK..." required></textarea>
                    </div>
                </div>
                <div class="modal-footer bg-light" style="border-bottom-left-radius: 12px; border-bottom-right-radius: 12px;">
                    <button type="button" class="btn btn-secondary btn-rounded px-3" data-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary btn-rounded px-4 font-weight-bold">Simpan CPMK</button>
                </div>
            </form>
        </div>
    </div>
</div>

{{-- MODAL SALIN MATRIKS BOBOT --}}
<div class="modal fade" id="modalSalinMatriks" tabindex="-1" role="dialog" aria-labelledby="modalSalinMatriksLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content shadow border-0" style="border-radius: 12px;">
            <div class="modal-header bg-info text-white" style="border-top-left-radius: 12px; border-top-right-radius: 12px;">
                <h5 class="modal-title font-weight-bold text-white" id="modalSalinMatriksLabel">
                    <i class="fas fa-copy mr-2"></i> Salin Matriks Bobot CPMK
                </h5>
                <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <form method="POST" action="{{ route('mkcpmk.copy_matrix') }}">
                @csrf
                <div class="modal-body">
                    <input type="hidden" name="program_id" value="{{ $selectedProdi }}">

                    <p class="text-muted font-weight-bold mb-3">
                        Fitur ini akan menyalin seluruh bobot pemetaan MK ke CPMK dari Tahun Akademik sumber ke Tahun Akademik tujuan.
                    </p>

                    <div class="form-group mb-3">
                        <label class="font-weight-bold text-dark">Salin Dari Tahun Akademik (Sumber):</label>
                        <select name="from_tahun_akademik" class="form-control" required style="border-radius: 8px;">
                            @foreach($tahunAkademikList as $ta)
                                @if($ta != $selectedTahun)
                                    <option value="{{ $ta }}">Tahun Akademik {{ $ta }}</option>
                                @endif
                            @endforeach
                        </select>
                    </div>

                    <div class="form-group mb-3">
                        <label class="font-weight-bold text-dark">Ke Tahun Akademik (Tujuan):</label>
                        <select name="to_tahun_akademik" class="form-control bg-light" required style="border-radius: 8px;">
                            <option value="{{ $selectedTahun }}" selected>Tahun Akademik {{ $selectedTahun }} (Tahun Saat Ini)</option>
                        </select>
                    </div>
                </div>
                <div class="modal-footer bg-light" style="border-bottom-left-radius: 12px; border-bottom-right-radius: 12px;">
                    <button type="button" class="btn btn-secondary btn-rounded px-3" data-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-info btn-rounded px-4 font-weight-bold">
                        <i class="fas fa-copy mr-1"></i> Proses Salin Matriks
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function toggleEditMode() {
    $('.view-mode').toggleClass('d-none');
    $('.edit-mode-input').toggleClass('d-none');
    $('.edit-action-bar').toggleClass('d-none');
}

document.addEventListener('DOMContentLoaded', function() {
    function calculateTotals() {
        const cpmkTotals = {};
        let anyRowExceeded = false;

        // Check row sum per Mata Kuliah (tr)
        document.querySelectorAll('table tbody tr').forEach(function(tr) {
            let rowSum = 0;
            const inputs = tr.querySelectorAll('.edit-mode-input');
            inputs.forEach(function(input) {
                const cpmkId = input.getAttribute('data-cpmk-id');
                let rawVal = input.value.replace(',', '.').trim();
                let val = parseFloat(rawVal);
                if (!isNaN(val) && val > 0) {
                    rowSum += val;
                    if (!cpmkTotals[cpmkId]) {
                        cpmkTotals[cpmkId] = 0;
                    }
                    cpmkTotals[cpmkId] += val;
                }
            });

            // Update row total cell per Mata Kuliah
            let displaySum = rowSum > 1 ? rowSum : rowSum * 100;
            displaySum = Math.round(displaySum * 10) / 10;
            const totalCell = tr.querySelector('.row-total-mk-cell');
            const totalValSpan = tr.querySelector('.row-total-mk-val');

            if (totalValSpan) {
                if (displaySum > 0) {
                    const formatted = (displaySum % 1 === 0 ? displaySum : displaySum.toFixed(1)).toString().replace('.', ',');
                    totalValSpan.textContent = formatted + '%';

                    if (totalCell) {
                        totalCell.classList.remove('text-danger', 'text-success', 'text-warning', 'text-secondary');
                        if (displaySum > 100.01) {
                            totalCell.classList.add('text-danger');
                        } else if (Math.abs(displaySum - 100.0) < 0.1) {
                            totalCell.classList.add('text-success');
                        } else {
                            totalCell.classList.add('text-warning');
                        }
                    }
                } else {
                    totalValSpan.textContent = '-';
                    if (totalCell) {
                        totalCell.classList.remove('text-danger', 'text-success', 'text-warning');
                        totalCell.classList.add('text-secondary');
                    }
                }
            }

            if (rowSum > 1.0001) {
                anyRowExceeded = true;
                inputs.forEach(function(input) {
                    input.classList.add('border-danger', 'text-danger');
                });
            } else {
                inputs.forEach(function(input) {
                    input.classList.remove('border-danger', 'text-danger');
                });
            }
        });

        // Update CPMK Column Totals in Footer
        document.querySelectorAll('.total-cpmk-cell').forEach(function(cell) {
            const cpmkId = cell.getAttribute('data-cpmk-id');
            const total = cpmkTotals[cpmkId] || 0;

            let formatted = total > 0 ? total.toFixed(2).replace('.', ',') : '0';
            if (total > 0) {
                formatted = formatted.replace(/,00$/, '').replace(/(,\d)0$/, '$1');
            }
            
            const valSpan = cell.querySelector('.total-cpmk-val');
            if (valSpan) {
                valSpan.textContent = formatted;
            }

            let small = cell.querySelector('small');
            if (total > 0) {
                let pctStr = (total * 100).toFixed(1).replace(/\.0$/, '');
                if (!small) {
                    small = document.createElement('small');
                    small.className = 'd-block text-muted font-weight-bold';
                    small.style.fontSize = '11px';
                    cell.appendChild(small);
                }
                small.textContent = '(' + pctStr + '%)';
            } else if (small) {
                small.textContent = '';
            }
        });

        const warningMsg = document.getElementById('warningExceededMsg');
        const btnSubmit = document.getElementById('btnSubmitMatrix');

        if (anyRowExceeded) {
            if (warningMsg) {
                warningMsg.innerHTML = '<i class="fas fa-exclamation-triangle fa-lg mr-1 text-danger"></i><span class="bg-danger text-white px-2 py-1 rounded mr-1">Gagal Simpan:</span> Terdapat total bobot Mata Kuliah yang melebihi 100% (1.0). Tombol simpan terkunci.';
                warningMsg.classList.remove('d-none');
            }
            if (btnSubmit) {
                btnSubmit.disabled = true;
                btnSubmit.style.opacity = '0.5';
                btnSubmit.style.cursor = 'not-allowed';
            }
        } else {
            if (warningMsg) warningMsg.classList.add('d-none');
            if (btnSubmit) {
                btnSubmit.disabled = false;
                btnSubmit.style.opacity = '1';
                btnSubmit.style.cursor = 'pointer';
            }
        }
    }

    document.querySelectorAll('.edit-mode-input').forEach(function(input) {
        input.addEventListener('input', calculateTotals);
        input.addEventListener('change', calculateTotals);
    });

    calculateTotals();
});
</script>
@endsection