@extends('layout.home')

@push('styles')
<style>
    /* Full-width container and table styling */
    .page-wrapper > .page-breadcrumb {
        padding-left: 24px !important;
        padding-right: 24px !important;
    }
    #tblMkCpmk, .table-mk-cpmk {
        width: 100% !important;
        min-width: 100%;
        border-collapse: separate;
        border-spacing: 0;
    }
    #tblMkCpmk th, #tblMkCpmk td,
    .table-mk-cpmk th, .table-mk-cpmk td {
        vertical-align: middle !important;
    }
    .shadow-2xs {
        box-shadow: 0 1px 2px 0 rgba(0, 0, 0, 0.05);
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
                        <i class="fas fa-th text-primary mr-2"></i> Matriks Pemetaan Mata Kuliah ke CPMK
                    </h4>
                    <p class="text-muted small mb-0">
                        Format Matriks Standar OBE: Setiap baris Mata Kuliah dibobotkan ke CPMK (Akumulasi bobot per Mata Kuliah wajib 100%).
                    </p>
                </div>
                <div class="d-flex align-items-center" style="gap: 8px;">
                    <a href="{{ route('cpmk.index', ['program_id' => $selectedProdi, 'id_kurikulum' => $selectedKurikulum]) }}" class="btn btn-outline-primary btn-rounded px-3 py-2 font-weight-bold shadow-sm" style="font-size: 13px;">
                        <i class="fas fa-list mr-1"></i> Master CPMK
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="px-3 px-md-4 mt-3">
    <div class="card shadow-sm border-0" style="border-radius: 12px; width: 100%;">
        <div class="card-body">
            {{-- Header Toolbar & Filter --}}
            <div class="d-flex flex-wrap align-items-center justify-content-between mb-4 pb-2 border-bottom" style="gap: 10px;">
                <div class="d-flex align-items-center flex-wrap" style="gap: 8px;">
                    @if($selectedProdi)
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
                    @endif
                </div>
                <form method="GET" action="{{ route('mkcpmk.index') }}" class="d-flex align-items-center flex-wrap" style="gap: 8px;">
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
                    <select name="tahun_akademik" class="form-control form-control-sm" style="min-width: 140px; max-width: 180px; height: 34px; border-radius: 6px;" onchange="this.form.submit()">
                        @if(isset($tahunAkademikList))
                            @foreach($tahunAkademikList as $ta)
                                <option value="{{ $ta }}" {{ $selectedTahun == $ta ? 'selected' : '' }}>
                                    T.A. {{ $ta }} {{ $ta == $currentTa ? '(Aktif)' : '' }}
                                </option>
                            @endforeach
                        @endif
                    </select>
                    <button class="btn btn-primary btn-sm btn-rounded font-weight-bold px-3" type="submit" style="height: 34px; white-space: nowrap;">
                        <i class="fas fa-search mr-1"></i> Filter
                    </button>
                </form>
            </div>

            @if(session('success'))
                <div class="alert alert-success alert-dismissible fade show font-weight-bold shadow-sm" role="alert" style="border-radius: 8px; background-color: #ecfdf5; border-color: #a7f3d0; color: #065f46;">
                    <i class="fas fa-check-circle mr-2 text-success" style="font-size: 16px;"></i> {{ session('success') }}
                    <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
            @endif
            @if(session('error'))
                <div class="alert alert-danger alert-dismissible fade show font-weight-bold shadow-sm" role="alert" style="border-radius: 8px; background-color: #fef2f2; border-color: #fecaca; color: #991b1b;">
                    <i class="fas fa-exclamation-circle mr-2 text-danger" style="font-size: 16px;"></i> {{ session('error') }}
                    <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
            @endif

            @if($selectedProdi && !$hasYearData && count($matkuls) > 0)
                <div class="alert alert-warning border-left border-warning shadow-sm font-weight-bold d-flex align-items-center justify-content-between flex-wrap" role="alert" style="border-left-width: 5px !important; border-radius: 8px; background-color: #fffbeb; border-color: #fde68a; color: #92400e;">
                    <div>
                        <i class="fas fa-info-circle fa-lg mr-2 text-warning"></i>
                        Matriks Bobot untuk <u>Tahun Akademik {{ $selectedTahun }}</u> belum disimpan secara spesifik.
                    </div>
                    <button type="button" class="btn btn-sm btn-warning font-weight-bold shadow-sm mt-2 mt-sm-0" data-toggle="modal" data-target="#modalSalinMatriks">
                        <i class="fas fa-copy mr-1"></i> Salin dari Tahun Lain
                    </button>
                </div>
            @endif

            @if($selectedProdi && count($cpmks) == 0 && count($matkuls) > 0)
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

            @if($selectedProdi)
            {{-- Info Box Panduan Standar OBE --}}
            <div class="alert alert-info border-0 mb-3 py-2 px-3 shadow-sm d-flex align-items-center" style="border-radius: 8px; font-size: 13px; background-color: #f0f7ff; color: #1e40af; border-left: 4px solid #3b82f6 !important;">
                <i class="fas fa-info-circle mr-2 fa-lg text-primary"></i>
                <div>
                    <strong>Panduan Matriks OBE:</strong> Setiap baris mewakili 1 Mata Kuliah. Masukkan bobot kontribusi ke tiap CPMK (dalam persen, misal <code>40</code> atau <code>30</code>). Akumulasi total bobot per baris Mata Kuliah <strong>wajib tepat 100%</strong>. Kosongkan / isi 0 jika tidak terkait.
                </div>
            </div>
            @endif

            @if(!$selectedProdi)
                <div class="card border-0 shadow-sm" style="border-radius: 12px;">
                    <div class="card-body text-center py-5 text-muted">
                        <i class="fas fa-graduation-cap fa-3x mb-3 text-secondary"></i>
                        <h5 class="font-weight-bold mb-1 text-dark">Silakan Pilih Program Studi Terlebih Dahulu</h5>
                        <p class="small text-muted mb-0">Pilih program studi pada bilah filter di atas untuk menampilkan matriks MK–CPMK.</p>
                    </div>
                </div>
            @elseif(count($matkuls) == 0)
                <div class="card border-0 shadow-sm" style="border-radius: 12px;">
                    <div class="card-body text-center py-5 text-muted">
                        <i class="fas fa-table fa-3x mb-3 text-secondary" style="opacity: 0.5;"></i>
                        <p class="font-weight-bold mb-0">Belum ada data Mata Kuliah / CPMK yang dikonfigurasi pada program studi ini.</p>
                    </div>
                </div>
            @else
                {{-- TABEL MATRIKS PEMETAAN MATKUL VS CPMK (ELEGAN STANDAR OBE) --}}
                <form method="POST" action="{{ route('mkcpmk.store_matrix') }}" id="formMatrix">
                    @csrf
                    <input type="hidden" name="program_id" value="{{ $selectedProdi }}">
                    <input type="hidden" name="tahun_akademik" value="{{ $selectedTahun }}">
                    <input type="hidden" name="id_kurikulum" value="{{ $selectedKurikulum }}">

                    <div class="table-responsive" style="border: 1px solid #cbd5e1; border-radius: 10px; overflow-x: auto; max-height: 72vh; width: 100%;">
                        <table class="table table-bordered table-mk-cpmk text-center align-middle mb-0" id="tblMkCpmk" style="font-size: 13px; color: #0f172a; width: 100% !important; min-width: 100%;">
                            <thead style="position: sticky; top: 0; z-index: 10;">
                                {{-- Baris 1: Header Matriks Utama --}}
                                <tr>
                                    <th rowspan="2" style="width: 45px; vertical-align: middle; background-color: #1e293b !important; color: #ffffff !important; border: 1px solid #334155;">No</th>
                                    <th rowspan="2" style="width: 90px; vertical-align: middle; background-color: #1e293b !important; color: #ffffff !important; border: 1px solid #334155;">Sem</th>
                                    <th rowspan="2" style="width: 110px; vertical-align: middle; background-color: #1e293b !important; color: #ffffff !important; border: 1px solid #334155;">Kode MK</th>
                                    <th rowspan="2" style="min-width: 280px; vertical-align: middle; background-color: #1e293b !important; color: #ffffff !important; border: 1px solid #334155;" class="text-left">Nama Mata Kuliah</th>
                                    <th rowspan="2" style="width: 55px; vertical-align: middle; background-color: #1e293b !important; color: #ffffff !important; border: 1px solid #334155;">SKS</th>
                                    <th colspan="{{ max(1, count($cpmks)) }}" class="text-center py-2 font-weight-bold" style="background-color: #0f172a !important; color: #ffffff !important; border: 1px solid #334155; font-size: 13.5px; letter-spacing: 0.5px;">
                                        <i class="fas fa-bullseye mr-1 text-info"></i> Capaian Pembelajaran Mata Kuliah (CPMK)
                                    </th>
                                    <th rowspan="2" style="width: 140px; vertical-align: middle; background-color: #1e293b !important; color: #ffffff !important; border: 1px solid #334155;">
                                        Total Bobot (%)<br>
                                        <small style="font-size: 11px; font-weight: normal; color: #94a3b8;">(Wajib Tepat 100%)</small>
                                    </th>
                                </tr>
                                {{-- Baris 2: Header Kolom Masing-Masing CPMK --}}
                                <tr style="background-color: #334155; color: #ffffff;" class="font-weight-bold">
                                    @forelse($cpmks as $cpmk)
                                        @php
                                            $cId = is_array($cpmk) ? $cpmk['id'] : $cpmk->id;
                                            $cKode = is_array($cpmk) ? ($cpmk['kode_cpmk'] ?? '') : ($cpmk->kode_cpmk ?? '');
                                            $cDesk = is_array($cpmk) ? ($cpmk['deskripsi'] ?? '') : ($cpmk->deskripsi ?? '');
                                        @endphp
                                        <th class="text-center py-2" style="min-width: 85px; color: #ffffff !important; background-color: #334155 !important; border: 1px solid #475569;" title="{{ $cDesk }}">
                                            <span class="d-block font-weight-bold" style="font-size: 12.5px;">{{ $cKode }}</span>
                                        </th>
                                    @empty
                                        <th class="text-center py-2 text-muted" style="color: #cbd5e1 !important; background-color: #334155 !important; border: 1px solid #475569;">Belum Ada CPMK</th>
                                    @endforelse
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
                                    <tr style="transition: background-color 0.15s ease;">
                                        {{-- No --}}
                                        <td class="text-center align-middle font-weight-bold text-secondary bg-light" style="border: 1px solid #e2e8f0;">
                                            {{ $index + 1 }}
                                        </td>
                                        {{-- Semester --}}
                                        <td class="text-center align-middle" style="border: 1px solid #e2e8f0;">
                                            <span class="badge px-2 py-1 font-weight-bold" style="background-color: #f1f5f9; color: #334155; border: 1px solid #cbd5e1; border-radius: 6px; font-size: 11.5px;">
                                                Sem {{ $mSem ?? '-' }}
                                            </span>
                                        </td>
                                        {{-- Kode MK --}}
                                        <td class="text-center align-middle" style="border: 1px solid #e2e8f0;">
                                            <span class="badge px-2 py-1 font-weight-bold" style="background-color: #f8fafc; color: #1e293b; border: 1px solid #cbd5e1; border-radius: 6px; font-size: 12px;">
                                                {{ $mKode }}
                                            </span>
                                        </td>
                                        {{-- Nama Mata Kuliah --}}
                                        <td class="text-left align-middle font-weight-medium text-dark" style="border: 1px solid #e2e8f0; font-size: 13px;">
                                            {{ $mNama }}
                                        </td>
                                        {{-- SKS --}}
                                        <td class="text-center align-middle font-weight-bold text-dark" style="border: 1px solid #e2e8f0;">
                                            {{ $mSks }}
                                        </td>

                                        {{-- Kolom Nilai Bobot per CPMK --}}
                                        @forelse($cpmks as $cpmk)
                                            @php
                                                $cId = is_array($cpmk) ? $cpmk['id'] : $cpmk->id;
                                                $rawBobot = $matrix[$mId][$cId] ?? null;
                                                $bobotPct = null;
                                                $inputVal = '';
                                                if ($rawBobot !== null && $rawBobot !== '') {
                                                    $floatVal = (float)$rawBobot;
                                                    $pctVal = $floatVal <= 1.0 ? ($floatVal * 100) : $floatVal;
                                                    $pctVal = round($pctVal, 2);
                                                    if ($pctVal > 0) {
                                                        $bobotPct = ($pctVal == (int)$pctVal) ? (int)$pctVal : number_format($pctVal, 1, ',', '');
                                                        $inputVal = ($pctVal == (int)$pctVal) ? (int)$pctVal : $pctVal;
                                                    }
                                                }
                                            @endphp
                                            <td class="text-center align-middle" style="border: 1px solid #e2e8f0; padding: 6px 4px;">
                                                <span class="view-mode font-weight-bold" style="font-size: 12.5px;">
                                                    @if($bobotPct !== null)
                                                        <span class="badge px-2 py-1 font-weight-bold shadow-2xs" style="background:#eff6ff; color:#1d4ed8; font-size:12px; border-radius:4px; border:1px solid #bfdbfe;">
                                                            {{ $bobotPct }}%
                                                        </span>
                                                    @else
                                                        <span class="text-muted font-italic" style="opacity: 0.6;">-</span>
                                                    @endif
                                                </span>
                                                <div class="edit-mode-input d-none">
                                                    <input type="number" 
                                                           step="any"
                                                           min="0"
                                                           max="100"
                                                           name="matrix[{{ $mId }}][{{ $cId }}]" 
                                                           value="{{ $inputVal }}" 
                                                           data-cpmk-id="{{ $cId }}"
                                                           class="form-control form-control-sm text-center font-weight-bold input-bobot-cell" 
                                                           style="min-width: 60px; max-width: 75px; height: 32px; padding: 2px 4px; margin: auto; border: 1.5px solid #cbd5e1; border-radius: 6px; font-size: 12.5px;"
                                                           placeholder="0">
                                                </div>
                                            </td>
                                        @empty
                                            <td class="text-center text-muted align-middle" style="border: 1px solid #e2e8f0;">-</td>
                                        @endforelse

                                        {{-- Kolom Total Bobot per Mata Kuliah --}}
                                        @php
                                            $mkRowTotal = 0;
                                            foreach ($cpmks as $cpmk) {
                                                $cIdTmp = is_array($cpmk) ? $cpmk['id'] : $cpmk->id;
                                                $bTmp = (float)($matrix[$mId][$cIdTmp] ?? 0);
                                                $mkRowTotal += ($bTmp <= 1.0 ? ($bTmp * 100) : $bTmp);
                                            }
                                            $mkRowTotal = round($mkRowTotal, 1);
                                            
                                            if ($mkRowTotal == 0) {
                                                $rowBadgeBg = '#64748b';
                                                $rowBadgeTitle = 'Belum ada bobot (0%)';
                                                $rowBadgeText = '0%';
                                                $rowBadgeIcon = '';
                                            } elseif (abs($mkRowTotal - 100.0) < 0.1) {
                                                $rowBadgeBg = '#10b981';
                                                $rowBadgeTitle = 'Sesuai Standar OBE (100%)';
                                                $rowBadgeText = '100%';
                                                $rowBadgeIcon = '<i class="fas fa-check-circle mr-1"></i>';
                                            } elseif ($mkRowTotal > 100.01) {
                                                $rowBadgeBg = '#ef4444';
                                                $rowBadgeTitle = 'Melebihi batas maksimal 100%!';
                                                $rowBadgeText = $mkRowTotal . '%';
                                                $rowBadgeIcon = '<i class="fas fa-exclamation-triangle mr-1"></i>';
                                            } else {
                                                $rowBadgeBg = '#f59e0b';
                                                $rowBadgeTitle = 'Belum mencapai 100%';
                                                $rowBadgeText = $mkRowTotal . '%';
                                                $rowBadgeIcon = '';
                                            }
                                        @endphp
                                        <td class="text-center align-middle font-weight-bold row-total-mk-cell" style="background-color: #f8fafc; border: 1px solid #e2e8f0; border-left: 2px solid #cbd5e1; min-width: 120px;">
                                            <span class="badge px-3 py-1 font-weight-bold shadow-sm row-total-mk-badge" 
                                                  style="background-color: {{ $rowBadgeBg }} !important; color: #ffffff !important; border-radius: 6px; font-size: 12px; letter-spacing: 0.3px;"
                                                  title="{{ $rowBadgeTitle }}">
                                                {!! $rowBadgeIcon !!}<span class="row-total-mk-val">{{ $rowBadgeText }}</span>
                                            </span>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    <div class="mt-4 p-3 bg-light rounded d-flex align-items-center justify-content-between flex-wrap edit-action-bar d-none" style="gap: 12px; border: 1px solid #cbd5e1;">
                        <div id="warningExceededMsg" class="text-danger font-weight-bold d-none" style="font-size: 13.5px;">
                            <i class="fas fa-exclamation-triangle fa-lg mr-1 text-danger"></i>
                            <span class="bg-danger text-white px-2 py-1 rounded mr-1">Peringatan:</span> Terdapat total bobot Mata Kuliah yang melebihi 100%. Tombol simpan dinonaktifkan sementara.
                        </div>
                        <div class="ml-auto d-flex align-items-center" style="gap: 8px;">
                            <button type="button" class="btn btn-secondary btn-rounded px-4 font-weight-bold" onclick="toggleEditMode()">Batal</button>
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
        let anyRowExceeded = false;

        // Check row sum per Mata Kuliah (tr)
        document.querySelectorAll('#tblMkCpmk tbody tr').forEach(function(tr) {
            let rowSum = 0;
            const inputs = tr.querySelectorAll('.input-bobot-cell');
            inputs.forEach(function(input) {
                let rawVal = input.value.replace(',', '.').trim();
                let val = parseFloat(rawVal);
                if (!isNaN(val) && val > 0) {
                    // Normalisasi jika user memasukkan desimal <= 1.0 (misal 0.4 -> 40%)
                    let pct = (val <= 1.0) ? (val * 100) : val;
                    rowSum += pct;
                }
            });

            rowSum = Math.round(rowSum * 10) / 10;
            const totalBadge = tr.querySelector('.row-total-mk-badge');
            const totalValSpan = tr.querySelector('.row-total-mk-val');

            if (totalBadge && totalValSpan) {
                let formatted = (rowSum % 1 === 0 ? rowSum : rowSum.toFixed(1)).toString().replace('.', ',');

                if (rowSum === 0) {
                    totalBadge.style.setProperty('background-color', '#64748b', 'important');
                    totalBadge.title = 'Belum ada bobot (0%)';
                    totalBadge.innerHTML = '<span class="row-total-mk-val">0%</span>';
                } else if (Math.abs(rowSum - 100.0) < 0.1) {
                    totalBadge.style.setProperty('background-color', '#10b981', 'important');
                    totalBadge.title = 'Sesuai Standar OBE (100%)';
                    totalBadge.innerHTML = '<i class="fas fa-check-circle mr-1"></i><span class="row-total-mk-val">100%</span>';
                } else if (rowSum > 100.01) {
                    totalBadge.style.setProperty('background-color', '#ef4444', 'important');
                    totalBadge.title = 'Melebihi batas maksimal 100%!';
                    totalBadge.innerHTML = '<i class="fas fa-exclamation-triangle mr-1"></i><span class="row-total-mk-val">' + formatted + '%</span>';
                } else {
                    totalBadge.style.setProperty('background-color', '#f59e0b', 'important');
                    totalBadge.title = 'Belum mencapai 100%';
                    totalBadge.innerHTML = '<span class="row-total-mk-val">' + formatted + '%</span>';
                }
            }

            if (rowSum > 100.01) {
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

        const warningMsg = document.getElementById('warningExceededMsg');
        const btnSubmit = document.getElementById('btnSubmitMatrix');

        if (anyRowExceeded) {
            if (warningMsg) {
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

    document.querySelectorAll('.input-bobot-cell').forEach(function(input) {
        input.addEventListener('input', calculateTotals);
        input.addEventListener('change', calculateTotals);
    });

    calculateTotals();
});
</script>
@endsection