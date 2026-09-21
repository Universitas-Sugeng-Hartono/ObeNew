@extends('layout.home')
@section('inti')
<div class="page-breadcrumb">
    <div class="row">
        <div class="col-12">
            <div class="d-flex align-items-center">
                <h4 class="page-title">Daftar Mata Kuliah OBE</h4>
            </div>
        </div>
    </div>
</div>

<div class="container-fluid">
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-body">
                    <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 pb-2 border-bottom">
                        <div>
                            <h4 class="card-title mb-1">Data Mata Kuliah (Pengaturan Parameter OBE)</h4>
                            <span class="text-muted small"><i class="fas fa-info-circle text-info"></i> Silakan klik tombol pada baris mata kuliah untuk mengonfigurasi parameter OBE secara langsung via Pop-up.</span>
                        </div>
                        <div>
                            <span class="badge badge-secondary px-3 py-2 font-weight-bold text-dark bg-light border" style="border-radius: 8px; font-size: 12px;" title="Setting Global (default awal)">
                                <i class="fas fa-cog mr-1 text-secondary"></i> Default Global: {{ $aktifTahunAjaranGlobal ?? '2025/2026' }} ({{ $aktifSemesterGlobal ?? 'Ganjil' }})
                            </span>
                        </div>
                    </div>

                    <form method="GET" action="{{ route('matkul.index') }}" id="formFilterOBE" class="mb-3">
                        <input type="hidden" name="mode" value="obe">
                        {{-- Baris 1: Filter Utama --}}
                        <div class="row align-items-end">
                            <div class="col-xl-2 col-md-3 col-sm-6 mb-2">
                                <label class="small font-weight-bold text-dark mb-1"><i class="fas fa-university text-primary mr-1"></i> Program Studi:</label>
                                <select name="id_prodi" class="form-control form-control-sm border-secondary font-weight-bold" style="border-radius: 6px;" onchange="this.form.submit()">
                                    <option value="">-- Semua Prodi --</option>
                                    @foreach($prodi as $p)
                                        <option value="{{ $p->ID_PRODI }}" {{ request('id_prodi') == $p->ID_PRODI ? 'selected' : '' }}>{{ $p->NAMA_PRODI }}</option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="col-xl-2 col-md-3 col-sm-6 mb-2">
                                <label class="small font-weight-bold text-dark mb-1"><i class="fas fa-bookmark text-info mr-1"></i> Kurikulum:</label>
                                <select name="id_kurikulum" class="form-control form-control-sm border-secondary font-weight-bold" style="border-radius: 6px;" onchange="this.form.submit()">
                                    <option value="">-- Semua Kurikulum --</option>
                                    @if(isset($kurikulum))
                                        @foreach($kurikulum as $k)
                                            <option value="{{ $k->id }}" {{ request('id_kurikulum') == $k->id ? 'selected' : '' }}>{{ $k->NAMA_KURIKULUM }}</option>
                                        @endforeach
                                    @endif
                                </select>
                            </div>

                            <div class="col-xl-2 col-md-3 col-sm-6 mb-2">
                                <label class="small font-weight-bold text-dark mb-1"><i class="fas fa-calendar-alt text-success mr-1"></i> Tahun Akademik:</label>
                                <select name="tahun_akademik" id="filterTahunAkademik" class="form-control form-control-sm border-secondary font-weight-bold" style="border-radius: 6px;" onchange="this.form.submit()">
                                    @if(isset($tahunAkademikList))
                                        @foreach($tahunAkademikList as $ta)
                                            <option value="{{ $ta }}" {{ (isset($selectedTahunAkademik) && $selectedTahunAkademik == $ta) ? 'selected' : '' }}>{{ $ta }}</option>
                                        @endforeach
                                    @endif
                                </select>
                            </div>

                            <div class="col-xl-2 col-md-3 col-sm-6 mb-2">
                                <label class="small font-weight-bold text-dark mb-1"><i class="fas fa-exchange-alt text-danger mr-1"></i> Tipe Semester:</label>
                                <select name="tipe_semester" id="filterTipeSemester" class="form-control form-control-sm border-secondary font-weight-bold" style="border-radius: 6px;" onchange="filterSemesterOptions(); this.form.submit();">
                                    <option value="" {{ !request('tipe_semester') ? 'selected' : '' }}>-- Semua --</option>
                                    <option value="Ganjil" {{ request('tipe_semester') == 'Ganjil' ? 'selected' : '' }}>Ganjil (1,3,5,7,9)</option>
                                    <option value="Genap" {{ request('tipe_semester') == 'Genap' ? 'selected' : '' }}>Genap (2,4,6,8,10)</option>
                                </select>
                            </div>

                            <div class="col-xl-2 col-md-3 col-sm-6 mb-2">
                                <label class="small font-weight-bold text-dark mb-1"><i class="fas fa-list-ol text-warning mr-1"></i> Semester:</label>
                                <select name="semester" id="filterSemester" class="form-control form-control-sm border-secondary font-weight-bold" style="border-radius: 6px;" onchange="this.form.submit()">
                                    <option value="">-- Sem. (Semua) --</option>
                                    @for($s = 1; $s <= 10; $s++)
                                        <option value="{{ $s }}" {{ request('semester') == (string)$s ? 'selected' : '' }}>Semester {{ $s }}</option>
                                    @endfor
                                </select>
                            </div>

                            <div class="col-xl-2 col-md-3 col-sm-6 mb-2">
                                <label class="small font-weight-bold text-dark mb-1"><i class="fas fa-search text-secondary mr-1"></i> Pencarian:</label>
                                <div class="d-flex" style="gap: 4px;">
                                    <div class="input-group input-group-sm flex-grow-1">
                                        <input type="text" name="search" class="form-control border-secondary" style="border-radius: 6px 0 0 6px;" placeholder="Kode/Nama MK..." value="{{ request('search') }}">
                                        <div class="input-group-append">
                                            <button type="submit" class="btn btn-primary font-weight-bold px-2" style="border-radius: 0 6px 6px 0;">
                                                <i class="fas fa-search"></i>
                                            </button>
                                        </div>
                                    </div>
                                    @if(request('id_prodi') || request('id_kurikulum') || request('semester') || request('search') || request('tahun_akademik') || request('tipe_semester'))
                                        <a href="{{ route('matkul.index', ['mode' => 'obe']) }}" class="btn btn-outline-secondary btn-sm font-weight-bold px-2 d-flex align-items-center" style="border-radius: 6px;" title="Reset Filter">
                                            <i class="fas fa-undo"></i>
                                        </a>
                                    @endif
                                </div>
                            </div>
                        </div>
                    </form>
                    <div class="table-responsive">
                        <table class="table table-bordered">
                            <thead>
                                <tr class="bg-light">
                                    <th width="5%">No.</th>
                                    <th width="12%">Kode Mata Kuliah</th>
                                    <th>Nama Mata Kuliah</th>
                                    <th width="6%">SKS</th>
                                    <th width="8%" class="text-center">Semester</th>
                                    <th width="14%">Prodi</th>
                                    <th width="14%">Kurikulum</th>
                                    <th width="32%">Pengaturan OBE</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($data as $item)
                                <tr>
                                    <td>{{ $loop->iteration + ($data->currentPage() - 1) * $data->perPage() }}</td>
                                    <td><strong>{{ $item->kode_mk }}</strong></td>
                                    <td>{{ $item->nama_mk }}</td>
                                    <td>{{ $item->sks }}</td>
                                    <td class="text-center align-middle">
                                        <span class="badge badge-dark px-2 py-1 font-weight-bold" style="background-color: #212529 !important; color: #ffffff !important; font-size: 13px !important; border-radius: 6px; min-width: 28px; display: inline-block;">
                                            {{ $item->semester ?? '-' }}
                                        </span>
                                    </td>
                                    <td>{{ $item->prodis->NAMA_PRODI ?? 'Prodi tidak ditemukan' }}</td>
                                    <td>
                                        @php
                                            $idKurikulumResolved = $item->id_kurikulum ?? ($item->kurikulumMatkul->id_kurikulum ?? '');
                                            $namaKurikulum = $item->kurikulums->NAMA_KURIKULUM ?? $item->kurikulumMatkul->kurikulum->NAMA_KURIKULUM ?? null;
                                        @endphp
                                        @if($namaKurikulum)
                                            <span class="badge text-white px-2 py-1 font-weight-bold" style="font-size: 12px; border-radius: 6px; background-color: #0284c7; border: 1px solid #0369a1;">
                                                <i class="fas fa-bookmark mr-1"></i> {{ $namaKurikulum }}
                                            </span>
                                        @else
                                            <span class="badge badge-secondary px-2 py-1 text-muted" style="font-size: 12px; border-radius: 6px;">
                                                Belum Ditentukan
                                            </span>
                                        @endif
                                    </td>
                                    <td>
                                        <div class="d-flex flex-wrap" style="gap: 5px;">
                                            <button type="button" class="btn btn-sm btn-danger text-white btn-manage-cpmk" 
                                                data-id="{{ $item->id }}" 
                                                data-kode="{{ $item->kode_mk }}" 
                                                data-nama="{{ $item->nama_mk }}" 
                                                data-prodi-id="{{ $item->id_prodi }}"
                                                data-prodi-name="{{ $item->prodis->NAMA_PRODI ?? '' }}"
                                                data-kurikulum-id="{{ $idKurikulumResolved }}"
                                                data-kurikulum-name="{{ $namaKurikulum ?? 'Belum Ditentukan' }}">CPMK</button>
                                            
                                            <button type="button" class="btn btn-sm btn-purple text-white btn-manage-subcpmk" 
                                                data-id="{{ $item->id }}" 
                                                data-kode="{{ $item->kode_mk }}" 
                                                data-nama="{{ $item->nama_mk }}" 
                                                data-prodi-id="{{ $item->id_prodi }}"
                                                data-prodi-name="{{ $item->prodis->NAMA_PRODI ?? '' }}"
                                                data-kurikulum-id="{{ $idKurikulumResolved }}"
                                                data-kurikulum-name="{{ $namaKurikulum ?? 'Belum Ditentukan' }}"
                                                style="background-color: #6f42c1; border-color: #6f42c1;">Sub CPMK</button>
                                            
                                            <button type="button" class="btn btn-sm btn-warning text-white btn-manage-assesment" 
                                                data-id="{{ $item->id }}" 
                                                data-kode="{{ $item->kode_mk }}" 
                                                data-nama="{{ $item->nama_mk }}" 
                                                data-prodi-id="{{ $item->id_prodi }}"
                                                data-prodi-name="{{ $item->prodis->NAMA_PRODI ?? '' }}"
                                                data-kurikulum-id="{{ $idKurikulumResolved }}"
                                                data-kurikulum-name="{{ $namaKurikulum ?? 'Belum Ditentukan' }}">Assesment</button>
                                            
                                            <button type="button" class="btn btn-sm btn-success text-white btn-manage-bobot-assesment" 
                                                data-id="{{ $item->id }}" 
                                                data-kode="{{ $item->kode_mk }}" 
                                                data-nama="{{ $item->nama_mk }}" 
                                                data-prodi-id="{{ $item->id_prodi }}"
                                                data-prodi-name="{{ $item->prodis->NAMA_PRODI ?? '' }}"
                                                data-kurikulum-id="{{ $idKurikulumResolved }}"
                                                data-kurikulum-name="{{ $namaKurikulum ?? 'Belum Ditentukan' }}">Bobot Assesment</button>
                                            
                                            <button type="button" class="btn btn-sm btn-info text-white btn-manage-bobot-cpl" 
                                                data-id="{{ $item->id }}" 
                                                data-kode="{{ $item->kode_mk }}" 
                                                data-nama="{{ $item->nama_mk }}" 
                                                data-prodi-id="{{ $item->id_prodi }}"
                                                data-prodi-name="{{ $item->prodis->NAMA_PRODI ?? '' }}"
                                                data-kurikulum-id="{{ $idKurikulumResolved }}"
                                                data-kurikulum-name="{{ $namaKurikulum ?? 'Belum Ditentukan' }}"><i class="fas fa-eye mr-1"></i> Preview Bobot CPL</button>
                                        </div>
                                    </td>
                                </tr>
                                @empty
                                <tr>
                                    <td colspan="8" class="text-center text-muted">Data mata kuliah tidak ditemukan.</td>
                                </tr>
                                @endforelse
                            </tbody>
                        </table>
                        {{ $data->links() }}
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- ========================================== -->
<!-- 1. MODAL CPMK -->
<!-- ========================================== -->
<div class="modal fade" id="modalCPMK" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content border-0 shadow-lg" style="border-radius: 12px;">
            <div class="modal-header bg-danger text-white" style="border-top-left-radius: 12px; border-top-right-radius: 12px;">
                <h5 class="modal-title font-weight-bold text-white"><i class="fas fa-eye mr-1"></i> Preview CPMK & Bobot Matriks - <span class="lbl-matkul"></span></h5>
                <button type="button" class="close text-white" data-dismiss="modal" data-bs-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body p-4">
                <!-- Info Header Matkul -->
                <div class="card bg-light border-0 mb-3 shadow-sm" style="border-radius: 8px;">
                    <div class="card-body p-3">
                        <div class="row">
                            <div class="col-md-6">
                                <table class="table table-sm table-borderless mb-0 small">
                                    <tr><td width="35%" class="font-weight-bold p-1 text-muted">KODE MK</td><td width="5%" class="p-1">:</td><td class="p-1"><strong class="lbl-info-kodemk text-dark"></strong></td></tr>
                                    <tr><td class="font-weight-bold p-1 text-muted">NAMA MK</td><td class="p-1">:</td><td class="p-1"><strong class="lbl-info-namamk text-dark"></strong></td></tr>
                                </table>
                            </div>
                            <div class="col-md-6 border-left">
                                <table class="table table-sm table-borderless mb-0 small">
                                    <tr><td width="35%" class="font-weight-bold p-1 text-muted">PRODI</td><td width="5%" class="p-1">:</td><td class="p-1"><strong class="lbl-info-prodi text-dark"></strong></td></tr>
                                    <tr><td class="font-weight-bold p-1 text-muted">KURIKULUM</td><td class="p-1">:</td><td class="p-1"><span class="badge text-white lbl-info-kurikulum font-weight-bold px-2 py-1" style="font-size: 11px; background-color: #0284c7;"></span></td></tr>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h6 class="font-weight-bold text-dark mb-0"><i class="fas fa-list-ol mr-1 text-danger"></i> Daftar CPMK & Bobot Terpasang</h6>
                    <a href="/mkcpmk" class="btn btn-sm btn-outline-danger btn-rounded font-weight-bold"><i class="fas fa-external-link-alt mr-1"></i> Buka Menu CPMK Matrix</a>
                </div>

                <div class="table-responsive" style="max-height: 350px; overflow-y: auto; border: 1px solid #dee2e6; border-radius: 8px;">
                    <table class="table table-bordered text-center align-middle mb-0" id="tblCPMK" style="font-size: 13px;">
                        <thead class="bg-danger text-white font-weight-bold">
                            <tr>
                                <th width="8%" class="text-center">No.</th>
                                <th width="22%" class="text-left">Kode CPMK</th>
                                <th class="text-left">Deskripsi Capaian</th>
                                <th width="20%" class="text-center">Bobot Matriks</th>
                            </tr>
                        </thead>
                        <tbody>
                            <!-- Loaded dynamically via JS -->
                        </tbody>
                    </table>
                </div>
            </div>
            <div class="modal-footer bg-light" style="border-bottom-left-radius: 12px; border-bottom-right-radius: 12px;">
                <button type="button" class="btn btn-secondary btn-rounded px-4 font-weight-bold" data-dismiss="modal" data-bs-dismiss="modal">Tutup</button>
            </div>
        </div>
    </div>
</div>

<!-- ========================================== -->
<!-- 1b. MODAL SUB CPMK -->
<!-- ========================================== -->
<div class="modal fade" id="modalSubCPMK" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content border-0 shadow-lg" style="border-radius: 12px;">
            <div class="modal-header text-white" style="background-color: #6f42c1; border-top-left-radius: 12px; border-top-right-radius: 12px;">
                <h5 class="modal-title font-weight-bold text-white"><i class="fas fa-layer-group mr-1"></i> Kelola Sub CPMK - <span class="lbl-matkul"></span></h5>
                <button type="button" class="close text-white" data-dismiss="modal" data-bs-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body p-4">
                <!-- Info Header Matkul -->
                <div class="card bg-light border-0 mb-3 shadow-sm" style="border-radius: 8px;">
                    <div class="card-body p-3">
                        <div class="row">
                            <div class="col-md-6">
                                <table class="table table-sm table-borderless mb-0 small">
                                    <tr><td width="35%" class="font-weight-bold p-1 text-muted">KODE MK</td><td width="5%" class="p-1">:</td><td class="p-1"><strong class="lbl-info-kodemk text-dark"></strong></td></tr>
                                    <tr><td class="font-weight-bold p-1 text-muted">NAMA MK</td><td class="p-1">:</td><td class="p-1"><strong class="lbl-info-namamk text-dark"></strong></td></tr>
                                </table>
                            </div>
                            <div class="col-md-6 border-left">
                                <table class="table table-sm table-borderless mb-0 small">
                                    <tr><td width="35%" class="font-weight-bold p-1 text-muted">PRODI</td><td width="5%" class="p-1">:</td><td class="p-1"><strong class="lbl-info-prodi text-dark"></strong></td></tr>
                                    <tr><td class="font-weight-bold p-1 text-muted">KURIKULUM</td><td class="p-1">:</td><td class="p-1"><span class="badge text-white lbl-info-kurikulum font-weight-bold px-2 py-1" style="font-size: 11px; background-color: #0284c7;"></span></td></tr>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="alert-placeholder"></div>
                <div class="row">
                    <!-- Form Input Sub CPMK -->
                    <div class="col-md-5 border-right">
                        <h6 class="font-weight-bold mb-3" style="color: #6f42c1;"><i class="fas fa-plus mr-1"></i> <span id="subcpmk-form-title">Tambah Sub CPMK Baru</span></h6>
                        <form id="formSubCPMK">
                            <input type="hidden" name="id_matkul" id="subcpmk_id_matkul">
                            <input type="hidden" name="program_id" id="subcpmk_program_id">
                            <input type="hidden" name="id_kurikulum" id="subcpmk_id_kurikulum">
                            <input type="hidden" name="_subcpmk_edit_id" id="subcpmk_edit_id" value="">
                            <div class="form-group mb-2">
                                <label class="small font-weight-bold">CPMK Induk <span class="text-danger">*</span></label>
                                <select name="id_cpmk" id="subcpmk_id_cpmk" class="form-control form-control-sm" required>
                                    <option value="">-- Pilih CPMK --</option>
                                </select>
                            </div>
                            <div class="form-group mb-2">
                                <label class="small font-weight-bold">Kode Sub CPMK <span class="text-danger">*</span></label>
                                <input type="text" name="kode_sub_cpmk" id="subcpmk_kode" class="form-control form-control-sm" placeholder="Contoh: Sub-CPMK-1.1" required>
                            </div>
                            <div class="form-group mb-2">
                                <label class="small font-weight-bold">Deskripsi <span class="text-danger">*</span></label>
                                <textarea name="deskripsi" id="subcpmk_deskripsi" class="form-control form-control-sm" rows="3" placeholder="Deskripsi kemampuan yang dicapai..." required></textarea>
                            </div>
                            <div class="d-flex" style="gap: 6px;">
                                <button type="submit" class="btn btn-sm text-white btn-block font-weight-bold" id="subcpmk_submit_btn" style="background-color: #6f42c1; border-color: #6f42c1;"><i class="fas fa-save mr-1"></i> Simpan</button>
                                <button type="button" class="btn btn-sm btn-secondary d-none" id="subcpmk_cancel_edit_btn" onclick="resetSubCPMKForm()"><i class="fas fa-times mr-1"></i> Batal</button>
                            </div>
                        </form>
                    </div>
                    <!-- Tabel Sub CPMK Saat Ini -->
                    <div class="col-md-7">
                        <h6 class="font-weight-bold mb-3 text-dark"><i class="fas fa-list mr-1"></i> Daftar Sub CPMK Aktif</h6>
                        <div class="table-responsive" style="max-height: 320px; overflow-y: auto;">
                            <table class="table table-sm table-bordered" id="tblSubCPMK">
                                <thead class="bg-light">
                                    <tr>
                                        <th>CPMK</th>
                                        <th>Kode Sub CPMK</th>
                                        <th>Deskripsi</th>
                                        <th width="18%" class="text-center">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <!-- Dinamis via AJAX -->
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer bg-light" style="border-bottom-left-radius: 12px; border-bottom-right-radius: 12px;">
                <button type="button" class="btn btn-secondary btn-rounded px-4 font-weight-bold" data-dismiss="modal" data-bs-dismiss="modal">Tutup</button>
            </div>
        </div>
    </div>
</div>

<!-- ========================================== -->
<!-- 2. MODAL ASSESSMENT -->
<!-- ========================================== -->
<div class="modal fade" id="modalAssesment" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header bg-warning text-white">
                <h5 class="modal-title font-weight-bold">Pengaturan Assesment - <span class="lbl-matkul"></span></h5>
                <button type="button" class="close text-white" data-dismiss="modal" data-bs-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <!-- Info Header Matkul -->
                <div class="card bg-light border-0 mb-3">
                    <div class="card-body p-3">
                        <div class="row">
                            <div class="col-md-6">
                                <table class="table table-sm table-borderless mb-0 small">
                                    <tr><td width="35%" class="font-weight-bold p-1 text-muted">KODE MK</td><td width="5%" class="p-1">:</td><td class="p-1"><strong class="lbl-info-kodemk"></strong></td></tr>
                                    <tr><td class="font-weight-bold p-1 text-muted">NAMA MK</td><td class="p-1">:</td><td class="p-1"><strong class="lbl-info-namamk"></strong></td></tr>
                                </table>
                            </div>
                            <div class="col-md-6 border-left">
                                <table class="table table-sm table-borderless mb-0 small">
                                    <tr><td width="35%" class="font-weight-bold p-1 text-muted">PRODI</td><td width="5%" class="p-1">:</td><td class="p-1"><strong class="lbl-info-prodi"></strong></td></tr>
                                    <tr><td class="font-weight-bold p-1 text-muted">KURIKULUM</td><td class="p-1">:</td><td class="p-1"><span class="badge text-white lbl-info-kurikulum font-weight-bold px-2 py-1" style="font-size: 11px; background-color: #0284c7;"></span></td></tr>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="d-flex justify-content-between align-items-center mb-3 no-print bg-light p-3 rounded" style="border-radius: 8px;">
                    <div>
                        <a href="/templates/template_assessment.xlsx?v={{ time() }}" download class="btn btn-sm btn-outline-warning text-dark btn-rounded"><i class="fas fa-download"></i> Unduh Template Assessment</a>
                    </div>
                    <div class="d-flex align-items-center">
                        <label class="small font-weight-bold mb-0 mr-2 text-warning"><i class="fas fa-file-excel"></i> Import Excel/CSV:</label>
                        <input type="file" id="file_import_assesment" accept=".csv, .xlsx, .xls" class="form-control-file form-control-sm w-auto mr-2" style="font-size: 11px;">
                        <button type="button" class="btn btn-sm btn-warning text-white btn-rounded btn-import-assesment"><i class="fas fa-upload"></i> Import</button>
                    </div>
                </div>
                <div class="alert-placeholder"></div>
                <div class="row">
                    <!-- Form Input Assessment -->
                    <div class="col-md-5 border-right">
                        <h6 class="font-weight-bold mb-3 text-warning"><i class="fas fa-plus"></i> Tambah Assesment Baru</h6>
                        <form id="formAssesment">
                            <input type="hidden" name="id_matkul" id="assesment_id_matkul">
                            <input type="hidden" name="program_id" id="assesment_program_id">
                            <input type="hidden" name="id_kurikulum" id="assesment_id_kurikulum">
                            <div class="form-group mb-2">
                                <label class="small font-weight-bold">Nama Assesment (Ujian/Tugas)</label>
                                <input type="text" name="nama_assesment" class="form-control form-control-sm" placeholder="Contoh: UTS, UAS, Tugas 1" required>
                            </div>
                            <input type="hidden" name="bobot" value="0">
                            <button type="submit" class="btn btn-sm btn-warning text-white btn-block"><i class="fas fa-save"></i> Simpan Assesment</button>
                        </form>
                    </div>
                    <!-- Tabel Assessment Saat Ini -->
                    <div class="col-md-7">
                        <h6 class="font-weight-bold mb-3 text-dark"><i class="fas fa-list"></i> Daftar Assesment Aktif</h6>
                        <div class="table-responsive" style="max-height: 300px; overflow-y: auto;">
                            <table class="table table-sm table-bordered" id="tblAssesment">
                                <thead class="bg-light">
                                    <tr>
                                        <th>Nama Assesment</th>
                                        <th width="15%" class="text-center">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <!-- Dinamis via AJAX -->
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- ========================================== -->
<!-- 3. MODAL BOBOT ASSESSMENT (RELASI UJIAN KE SUB CPMK) -->
<!-- ========================================== -->
<div class="modal fade" id="modalBobotAssesment" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header bg-success text-white">
                <h5 class="modal-title font-weight-bold">Bobot Assesment - <span class="lbl-matkul"></span></h5>
                <button type="button" class="close text-white" data-dismiss="modal" data-bs-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <!-- Info Header Matkul -->
                <div class="card bg-light border-0 mb-3">
                    <div class="card-body p-3">
                        <div class="row">
                            <div class="col-md-6">
                                <table class="table table-sm table-borderless mb-0 small">
                                    <tr><td width="35%" class="font-weight-bold p-1 text-muted">KODE MK</td><td width="5%" class="p-1">:</td><td class="p-1"><strong class="lbl-info-kodemk"></strong></td></tr>
                                    <tr><td class="font-weight-bold p-1 text-muted">NAMA MK</td><td class="p-1">:</td><td class="p-1"><strong class="lbl-info-namamk"></strong></td></tr>
                                </table>
                            </div>
                            <div class="col-md-6 border-left">
                                <table class="table table-sm table-borderless mb-0 small">
                                    <tr><td width="35%" class="font-weight-bold p-1 text-muted">PRODI</td><td width="5%" class="p-1">:</td><td class="p-1"><strong class="lbl-info-prodi"></strong></td></tr>
                                    <tr><td class="font-weight-bold p-1 text-muted">KURIKULUM</td><td class="p-1">:</td><td class="p-1"><span class="badge text-white lbl-info-kurikulum font-weight-bold px-2 py-1" style="font-size: 11px; background-color: #0284c7;"></span></td></tr>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="d-flex justify-content-between align-items-center mb-3 no-print bg-light p-3 rounded" style="border-radius: 8px;">
                    <div>
                        <button type="button" class="btn btn-sm btn-outline-success btn-rounded download-template-bobot-assesment"><i class="fas fa-download"></i> Unduh Template Matriks</button>
                    </div>
                    <div class="d-flex align-items-center">
                        <label class="small font-weight-bold mb-0 mr-2 text-success"><i class="fas fa-file-excel"></i> Import Excel/CSV:</label>
                        <input type="file" id="file_import_bobot_assesment" accept=".csv, .xlsx, .xls" class="form-control-file form-control-sm w-auto mr-2" style="font-size: 11px;">
                        <button type="button" class="btn btn-sm btn-success btn-rounded btn-import-bobot-assesment"><i class="fas fa-upload"></i> Import</button>
                    </div>
                </div>
                <div class="alert-placeholder"></div>
                <div class="alert alert-info py-2 small mb-3">
                    <i class="fas fa-info-circle text-primary"></i> Hubungkan Assessment (Ujian/Tugas) dengan Sub-CPMK yang sesuai dengan memasukkan nilai bobotnya (persentase, contoh: 100 atau 50). Total akumulasi per baris akan dihitung secara real-time.
                </div>
                <form id="formBobotAssesment">
                    <input type="hidden" name="program_id" id="bobot_assesment_program_id">
                    <input type="hidden" name="id_matkul" id="bobot_assesment_id_matkul">
                    <input type="hidden" name="id_kurikulum" id="bobot_assesment_id_kurikulum">
                    <div class="table-responsive" style="max-height: 450px; overflow-y: auto;">
                        <table class="table table-sm table-bordered text-center mb-0" id="tblBobotAssesmentMatrix">
                            <thead class="bg-success text-white">
                                <!-- Dinamis via JS -->
                            </thead>
                            <tbody>
                                <!-- Dinamis via JS -->
                            </tbody>
                        </table>
                    </div>
                    <div class="form-group text-right mt-3 mb-0">
                        <button type="button" class="btn btn-sm btn-secondary mr-2" data-dismiss="modal" data-bs-dismiss="modal">Tutup</button>
                        <button type="submit" class="btn btn-sm btn-success"><i class="fas fa-save"></i> Simpan Matriks Bobot</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- ========================================== -->
<!-- 4. MODAL BOBOT CPL (CPMK - CPL MAPPING) -->
<!-- ========================================== -->
<div class="modal fade" id="modalBobotCPL" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header bg-info text-white">
                <h5 class="modal-title font-weight-bold"><i class="fas fa-eye mr-1"></i> Preview Bobot CPL (CPMK - CPL) - <span class="lbl-matkul"></span></h5>
                <button type="button" class="close text-white" data-dismiss="modal" data-bs-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <!-- Info Header Matkul -->
                <div class="card bg-light border-0 mb-3">
                    <div class="card-body p-3">
                        <div class="row">
                            <div class="col-md-6">
                                <table class="table table-sm table-borderless mb-0 small">
                                    <tr><td width="35%" class="font-weight-bold p-1 text-muted">KODE MK</td><td width="5%" class="p-1">:</td><td class="p-1"><strong class="lbl-info-kodemk"></strong></td></tr>
                                    <tr><td class="font-weight-bold p-1 text-muted">NAMA MK</td><td class="p-1">:</td><td class="p-1"><strong class="lbl-info-namamk"></strong></td></tr>
                                </table>
                            </div>
                            <div class="col-md-6 border-left">
                                <table class="table table-sm table-borderless mb-0 small">
                                    <tr><td width="35%" class="font-weight-bold p-1 text-muted">PRODI</td><td width="5%" class="p-1">:</td><td class="p-1"><strong class="lbl-info-prodi"></strong></td></tr>
                                    <tr><td class="font-weight-bold p-1 text-muted">KURIKULUM</td><td class="p-1">:</td><td class="p-1"><span class="badge text-white lbl-info-kurikulum font-weight-bold px-2 py-1" style="font-size: 11px; background-color: #0284c7;"></span></td></tr>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="alert alert-info py-2 font-weight-bold small shadow-sm mb-3" style="border-radius: 8px;">
                    <i class="fas fa-info-circle mr-1"></i> Mode Preview: Pengisian dan perubahan Bobot CPL CPMK dikelola oleh Kaprodi Program Studi.
                </div>
                <div class="alert-placeholder"></div>
                <form id="formBobotCPL">
                    <input type="hidden" name="program_id" id="bobot_cpl_program_id">
                    <input type="hidden" name="id_matkul" id="bobot_cpl_id_matkul">
                    <div class="table-responsive" style="max-height: 450px; overflow-y: auto;">
                        <table class="table table-sm table-bordered text-center mb-0" id="tblBobotCPLMatrix">
                            <thead class="bg-info text-white">
                                <!-- Dinamis via JS -->
                            </thead>
                            <tbody>
                                <!-- Dinamis via JS -->
                            </tbody>
                        </table>
                    </div>
                    <div class="form-group text-right mt-3 mb-0">
                        <button type="button" class="btn btn-sm btn-secondary mr-2" data-dismiss="modal" data-bs-dismiss="modal">Tutup</button>
                        @if(session('siakad_user_role') != 5)
                            <a id="btnGoToCpmkCpl" href="/cpmkcpl" class="btn btn-sm btn-info text-white font-weight-bold" style="border-radius: 6px;">
                                <i class="fas fa-external-link-alt mr-1"></i> Kelola Matriks di Menu Kaprodi
                            </a>
                        @endif
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/xlsx-js-style@1.2.0/dist/xlsx.bundle.js"></script>
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script>
$(document).ready(function() {
    // -------------------------------------------------------------
    // SETUP AJAX HEADERS & UTILITIES
    // -------------------------------------------------------------
    $.ajaxSetup({
        headers: {
            'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content'),
            'Accept': 'application/json'
        }
    });

    // --- Global: get selected Tahun Akademik from toolbar dropdown ---
    function getSelectedTahunAkademik() {
        return $('#filterTahunAkademik').val() || '';
    }

    // --- Filter Semester options based on Tipe Semester (Ganjil/Genap) ---
    window.filterSemesterOptions = function() {
        const tipe = $('#filterTipeSemester').val();
        const $semSelect = $('#filterSemester');
        const currentVal = $semSelect.val();
        $semSelect.find('option').each(function() {
            const val = parseInt($(this).val());
            if (isNaN(val)) { $(this).show(); return; } // "-- Sem. (Semua) --"
            if (tipe === 'Ganjil') {
                $(this).toggle(val % 2 === 1); // 1,3,5,7,9
            } else if (tipe === 'Genap') {
                $(this).toggle(val % 2 === 0); // 2,4,6,8,10
            } else {
                $(this).show();
            }
        });
        // Reset semester selection if hidden
        if (currentVal) {
            const v = parseInt(currentVal);
            if (tipe === 'Ganjil' && v % 2 === 0) $semSelect.val('');
            if (tipe === 'Genap' && v % 2 === 1) $semSelect.val('');
        }
    };
    // Apply filter on page load
    filterSemesterOptions();

    function showAlert(modalId, type, message) {
        const html = `<div class="alert alert-${type} alert-dismissible fade show" role="alert">
            ${message}
            <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                <span aria-hidden="true">&times;</span>
            </button>
        </div>`;
        $(`#${modalId} .alert-placeholder`).html(html);
    }

    function showErrors(modalId, errors) {
        let list = '<ul class="mb-0">';
        for (let field in errors) {
            errors[field].forEach(err => {
                list += `<li>${err}</li>`;
                
            });
        }
        list += '</ul>';
        showAlert(modalId, 'danger', list);
    }

    // Populate matkul metadata headers dynamically
    function populateMetadataHeaders(modalId, kode, nama, prodi, kurikulum) {
        $(`#${modalId} .lbl-info-kodemk`).text(kode);
        $(`#${modalId} .lbl-info-namamk`).text(nama);
        $(`#${modalId} .lbl-info-prodi`).text(prodi);
        $(`#${modalId} .lbl-info-kurikulum`).text(kurikulum || 'Belum Ditentukan');
    }

    // -------------------------------------------------------------
    // 1b. DYNAMIC AJAX LOGIC FOR SUB CPMK MODAL
    // -------------------------------------------------------------
    window.resetSubCPMKForm = function() {
        $('#subcpmk_edit_id').val('');
        $('#formSubCPMK')[0].reset();
        $('#subcpmk-form-title').text('Tambah Sub CPMK Baru');
        $('#subcpmk_submit_btn').html('<i class="fas fa-save mr-1"></i> Simpan');
        $('#subcpmk_cancel_edit_btn').addClass('d-none');
    };

    $('.btn-manage-subcpmk').on('click', function() {
        const matkulId = $(this).data('id');
        const matkulKode = $(this).data('kode');
        const matkulNama = $(this).data('nama');
        const prodiId = $(this).data('prodi-id');
        const prodiName = $(this).data('prodi-name');
        const kurikulumId = $(this).data('kurikulum-id');
        const kurikulumName = $(this).data('kurikulum-name');

        $('#modalSubCPMK').data('kurikulum-id', kurikulumId);
        $('#modalSubCPMK .lbl-matkul').text(`${matkulKode} - ${matkulNama}`);
        populateMetadataHeaders('modalSubCPMK', matkulKode, matkulNama, prodiName, kurikulumName);

        $('#subcpmk_id_matkul').val(matkulId);
        $('#subcpmk_program_id').val(prodiId);
        $('#subcpmk_id_kurikulum').val(kurikulumId);
        $('#modalSubCPMK .alert-placeholder').empty();
        resetSubCPMKForm();

        // Load CPMK options for dropdown
        const taParam = getSelectedTahunAkademik();
        let cpmkUrl = `/get-cpmk-by-matkul/${matkulId}`;
        const cpmkParams = [];
        if (kurikulumId) cpmkParams.push(`id_kurikulum=${kurikulumId}`);
        if (taParam) cpmkParams.push(`tahun_akademik=${taParam}`);
        if (cpmkParams.length) cpmkUrl += '?' + cpmkParams.join('&');
        $.get(cpmkUrl, function(cpmkList) {
            let opts = '<option value="">-- Pilih CPMK --</option>';
            cpmkList.forEach(c => {
                opts += `<option value="${c.id}">[${c.kode_cpmk}] ${c.deskripsi}</option>`;
            });
            $('#subcpmk_id_cpmk').html(opts);
        });

        loadSubCPMKTable(matkulId, kurikulumId);
        $('#modalSubCPMK').modal('show');
    });

    function loadSubCPMKTable(matkulId, kurikulumId) {
        if (!kurikulumId) {
            kurikulumId = $('#modalSubCPMK').data('kurikulum-id') || '';
        }
        $('#tblSubCPMK tbody').html('<tr><td colspan="4" class="text-center py-3 text-muted"><i class="fas fa-spinner fa-spin mr-1"></i> Memuat data Sub CPMK...</td></tr>');
        const taParam = getSelectedTahunAkademik();
        let url = `/get-subcpmk-by-matkul/${matkulId}`;
        const params = [];
        if (kurikulumId) params.push(`id_kurikulum=${kurikulumId}`);
        if (taParam) params.push(`tahun_akademik=${taParam}`);
        if (params.length) url += '?' + params.join('&');
        $.get(url, function(response) {
            let rows = '';
            if (!response || response.length === 0) {
                rows = '<tr><td colspan="4" class="text-center text-muted py-3"><i class="fas fa-info-circle mr-1 text-secondary"></i> Belum ada Sub CPMK untuk mata kuliah ini.</td></tr>';
            } else {
                response.forEach(item => {
                    const cpmkKode = item.cpmks ? item.cpmks.kode_cpmk : '-';
                    rows += `<tr>
                        <td><span class="badge text-white font-weight-bold px-2 py-1" style="background-color:#6f42c1; font-size:11px;">${cpmkKode}</span></td>
                        <td><strong class="text-dark">${item.kode_sub_cpmk}</strong></td>
                        <td style="font-size:12px;">${item.deskripsi}</td>
                        <td class="text-center align-middle">
                            <button type="button" class="btn btn-xs btn-warning btn-edit-subcpmk mr-1"
                                data-id="${item.id}"
                                data-id-cpmk="${item.id_cpmk}"
                                data-kode="${item.kode_sub_cpmk}"
                                data-deskripsi="${item.deskripsi.replace(/"/g, '&quot;')}"
                                style="font-size:11px; padding: 2px 6px;"><i class="fas fa-edit"></i></button>
                            <button type="button" class="btn btn-xs btn-danger btn-del-subcpmk"
                                data-id="${item.id}"
                                style="font-size:11px; padding: 2px 6px;"><i class="fas fa-trash-alt"></i></button>
                        </td>
                    </tr>`;
                });
            }
            $('#tblSubCPMK tbody').html(rows);
        });
    }

    $('#formSubCPMK').on('submit', function(e) {
        e.preventDefault();
        const matkulId = $('#subcpmk_id_matkul').val();
        const editId = $('#subcpmk_edit_id').val();
        const isEdit = editId !== '';
        const kurikulumId = $('#modalSubCPMK').data('kurikulum-id') || '';

        const prodiId = $('#subcpmk_program_id').val();
        const payload = {
            _token: $('meta[name="csrf-token"]').attr('content'),
            id_matkul: matkulId,
            program_id: prodiId,
            id_cpmk: $('#subcpmk_id_cpmk').val(),
            id_kurikulum: $('#subcpmk_id_kurikulum').val() || kurikulumId,
            kode_sub_cpmk: $('#subcpmk_kode').val(),
            deskripsi: $('#subcpmk_deskripsi').val(),
        };

        const url = isEdit ? `/subcpmk/${editId}` : '/subcpmk';
        const method = isEdit ? 'PUT' : 'POST';

        if (isEdit) {
            payload['_method'] = 'PUT';
        }

        $.ajax({
            url: url,
            type: isEdit ? 'POST' : 'POST',
            data: payload,
            success: function(response) {
                showAlert('modalSubCPMK', 'success', isEdit ? 'Sub CPMK berhasil diperbarui.' : 'Sub CPMK berhasil ditambahkan.');
                resetSubCPMKForm();
                $('#subcpmk_id_matkul').val(matkulId);
                $('#subcpmk_program_id').val(prodiId);
                $('#subcpmk_id_kurikulum').val(kurikulumId);
                // Reload CPMK dropdown and sub cpmk table
                const taParam = getSelectedTahunAkademik();
                let cpmkUrl = `/get-cpmk-by-matkul/${matkulId}`;
                const cpmkParams = [];
                if (kurikulumId) cpmkParams.push(`id_kurikulum=${kurikulumId}`);
                if (taParam) cpmkParams.push(`tahun_akademik=${taParam}`);
                if (cpmkParams.length) cpmkUrl += '?' + cpmkParams.join('&');
                $.get(cpmkUrl, function(cpmkList) {
                    let opts = '<option value="">-- Pilih CPMK --</option>';
                    cpmkList.forEach(c => {
                        opts += `<option value="${c.id}">[${c.kode_cpmk}] ${c.deskripsi}</option>`;
                    });
                    $('#subcpmk_id_cpmk').html(opts);
                });
                loadSubCPMKTable(matkulId, kurikulumId);
            },
            error: function(xhr) {
                if (xhr.status === 422) {
                    showErrors('modalSubCPMK', xhr.responseJSON.errors);
                } else {
                    showAlert('modalSubCPMK', 'danger', xhr.responseJSON ? xhr.responseJSON.message : 'Gagal menyimpan Sub CPMK.');
                }
            }
        });
    });

    $(document).on('click', '.btn-edit-subcpmk', function() {
        const id = $(this).data('id');
        const idCpmk = $(this).data('id-cpmk');
        const kode = $(this).data('kode');
        const deskripsi = $(this).data('deskripsi');

        $('#subcpmk_edit_id').val(id);
        $('#subcpmk_id_cpmk').val(idCpmk);
        $('#subcpmk_kode').val(kode);
        $('#subcpmk_deskripsi').val(deskripsi);
        $('#subcpmk-form-title').text('Edit Sub CPMK');
        $('#subcpmk_submit_btn').html('<i class="fas fa-save mr-1"></i> Update');
        $('#subcpmk_cancel_edit_btn').removeClass('d-none');

        // Scroll to form
        $('#modalSubCPMK .modal-body').animate({ scrollTop: 0 }, 300);
    });

    $(document).on('click', '.btn-del-subcpmk', function() {
        if (!confirm('Hapus Sub CPMK ini?')) return;
        const id = $(this).data('id');
        const matkulId = $('#subcpmk_id_matkul').val();
        const kurikulumId = $('#modalSubCPMK').data('kurikulum-id') || '';
        $.ajax({
            url: `/subcpmk/${id}`,
            type: 'POST',
            data: {
                _token: $('meta[name="csrf-token"]').attr('content'),
                _method: 'DELETE'
            },
            success: function(response) {
                showAlert('modalSubCPMK', 'success', 'Sub CPMK berhasil dihapus.');
                loadSubCPMKTable(matkulId, kurikulumId);
            },
            error: function() {
                showAlert('modalSubCPMK', 'danger', 'Gagal menghapus Sub CPMK.');
            }
        });
    });

    // -------------------------------------------------------------
    // 1. DYNAMIC AJAX LOGIC FOR CPMK MODAL
    // -------------------------------------------------------------
    $('.btn-manage-cpmk').on('click', function() {
        const matkulId = $(this).data('id');
        const matkulKode = $(this).data('kode');
        const matkulNama = $(this).data('nama');
        const prodiName = $(this).data('prodi-name');
        const kurikulumId = $(this).data('kurikulum-id');
        const kurikulumName = $(this).data('kurikulum-name');

        $('#modalCPMK').data('kurikulum-id', kurikulumId);
        $('#modalCPMK .lbl-matkul').text(`${matkulKode} - ${matkulNama}`);
        populateMetadataHeaders('modalCPMK', matkulKode, matkulNama, prodiName, kurikulumName);

        loadCPMKTable(matkulId, kurikulumId);
        $('#modalCPMK').modal('show');
    });

    function loadCPMKTable(matkulId, kurikulumId) {
        if (!kurikulumId) {
            kurikulumId = $('#modalCPMK').data('kurikulum-id') || '';
        }
        $('#tblCPMK tbody').html('<tr><td colspan="4" class="text-center py-4 text-muted"><i class="fas fa-spinner fa-spin mr-1"></i> Memuat data CPMK & bobot...</td></tr>');
        const taParam = getSelectedTahunAkademik();
        let url = `/get-cpmk-by-matkul/${matkulId}`;
        const params = [];
        if (kurikulumId) params.push(`id_kurikulum=${kurikulumId}`);
        if (taParam) params.push(`tahun_akademik=${taParam}`);
        if (params.length) url += '?' + params.join('&');
        $.get(url, function(response) {
            let rows = '';
            if(!response || response.length === 0) {
                rows = '<tr><td colspan="4" class="text-center text-muted py-4"><i class="fas fa-info-circle mr-1 text-secondary"></i> Belum ada CPMK / bobot matriks yang terpasang pada mata kuliah ini.<br><small class="text-muted">Pengaturan bobot dapat dilakukan via menu CPMK Matrix.</small></td></tr>';
            } else {
                response.forEach((item, index) => {
                    let badgeText = item.bobot_label ? item.bobot_label : (item.bobot !== null && item.bobot > 0 ? `Porsi: ${(item.bobot * 100).toFixed(0)}% (${item.bobot.toString().replace('.', ',')})` : null);
                    let formattedBobot = badgeText 
                        ? `<span class="badge bg-primary text-white px-3 py-1 font-weight-bold" style="font-size: 12.5px;"><i class="fas fa-chart-pie mr-1"></i> ${badgeText}</span>` 
                        : '<span class="badge bg-secondary text-white px-2 py-1">Belum Terpasang</span>';

                    rows += `<tr>
                        <td class="text-center font-weight-bold bg-light align-middle">${index + 1}</td>
                        <td class="text-left align-middle"><strong class="text-danger">${item.kode_cpmk}</strong></td>
                        <td class="text-left align-middle">${item.deskripsi}</td>
                        <td class="text-center align-middle">${formattedBobot}</td>
                    </tr>`;
                });
            }
            $('#tblCPMK tbody').html(rows);
        });
    }

    $('#formCPMK').on('submit', function(e) {
        e.preventDefault();
        const matkulId = $('#cpmk_id_matkul').val();
        const kurikulumId = $('#modalCPMK').data('kurikulum-id') || '';
        $.ajax({
            url: '/cpmk',
            type: 'POST',
            data: $(this).serialize(),
            success: function(response) {
                showAlert('modalCPMK', 'success', response.message);
                $('#formCPMK')[0].reset();
                $('#cpmk_id_matkul').val(matkulId);
                loadCPMKTable(matkulId, kurikulumId);
            },
            error: function(xhr) {
                if (xhr.status === 422) {
                    showErrors('modalCPMK', xhr.responseJSON.errors);
                } else {
                    showAlert('modalCPMK', 'danger', 'Gagal menyimpan data CPMK.');
                }
            }
        });
    });

    $(document).on('click', '.btn-del-cpmk', function() {
        if(!confirm('Hapus data CPMK ini?')) return;
        const id = $(this).data('id');
        const matkulId = $('#cpmk_id_matkul').val();
        const kurikulumId = $('#modalCPMK').data('kurikulum-id') || '';
        $.ajax({
            url: `/cpmk/${id}`,
            type: 'DELETE',
            success: function(response) {
                showAlert('modalCPMK', 'success', response.message);
                loadCPMKTable(matkulId, kurikulumId);
            },
            error: function() {
                showAlert('modalCPMK', 'danger', 'Gagal menghapus data CPMK.');
            }
        });
    });

    // -------------------------------------------------------------
    // 2. DYNAMIC AJAX LOGIC FOR ASSESSMENT MODAL
    // -------------------------------------------------------------
    $('.btn-manage-assesment').on('click', function() {
        const matkulId = $(this).data('id');
        const matkulKode = $(this).data('kode');
        const matkulNama = $(this).data('nama');
        const prodiId = $(this).data('prodi-id');
        const prodiName = $(this).data('prodi-name');
        const kurikulumId = $(this).data('kurikulum-id');
        const kurikulumName = $(this).data('kurikulum-name');

        $('#modalAssesment').data('kurikulum-id', kurikulumId);
        $('#modalAssesment .lbl-matkul').text(`${matkulKode} - ${matkulNama}`);
        populateMetadataHeaders('modalAssesment', matkulKode, matkulNama, prodiName, kurikulumName);

        $('#assesment_id_matkul').val(matkulId);
        $('#assesment_program_id').val(prodiId);
        $('#assesment_id_kurikulum').val(kurikulumId);
        $('#modalAssesment .alert-placeholder').empty();
        $('#formAssesment')[0].reset();
        $('#assesment_id_matkul').val(matkulId);
        $('#assesment_program_id').val(prodiId);
        $('#assesment_id_kurikulum').val(kurikulumId);

        loadAssesmentTable(matkulId, kurikulumId);
        $('#modalAssesment').modal('show');
    });

    function loadAssesmentTable(matkulId, kurikulumId) {
        if (!kurikulumId) {
            kurikulumId = $('#modalAssesment').data('kurikulum-id') || '';
        }
        $('#tblAssesment tbody').html('<tr><td colspan="2" class="text-center">Memuat...</td></tr>');
        const taParam = getSelectedTahunAkademik();
        let url = `/get-assesment-by-matkul/${matkulId}`;
        const params = [];
        if (kurikulumId) params.push(`id_kurikulum=${kurikulumId}`);
        if (taParam) params.push(`tahun_akademik=${taParam}`);
        if (params.length) url += '?' + params.join('&');
        $.get(url, function(response) {
            let rows = '';
            if(response.length === 0) {
                rows = '<tr><td colspan="2" class="text-center text-muted">Belum ada data Assesment.</td></tr>';
            } else {
                response.forEach(item => {
                    rows += `<tr>
                        <td>${item.nama_assesment}</td>

                        <td class="text-center">
                            <button type="button" class="btn btn-xs btn-danger btn-del-assesment" data-id="${item.id}"><i class="fas fa-trash-alt"></i></button>
                        </td>
                    </tr>`;
                });
            }
            $('#tblAssesment tbody').html(rows);
        });
    }

    $('#formAssesment').on('submit', function(e) {
        e.preventDefault();
        const matkulId = $('#assesment_id_matkul').val();
        const prodiId = $('#assesment_program_id').val();
        const kurikulumId = $('#modalAssesment').data('kurikulum-id') || '';
        
        let formData = $(this).serialize();
        const taParam = getSelectedTahunAkademik();
        if (taParam) formData += '&tahun_akademik=' + encodeURIComponent(taParam);

        $.ajax({
            url: '/assesment',
            type: 'POST',
            data: formData,
            success: function(response) {
                showAlert('modalAssesment', 'success', response.message);
                $('#formAssesment')[0].reset();
                $('#assesment_id_matkul').val(matkulId);
                $('#assesment_program_id').val(prodiId);
                $('#assesment_id_kurikulum').val(kurikulumId);
                loadAssesmentTable(matkulId, kurikulumId);
            },
            error: function(xhr) {
                if (xhr.status === 422) {
                    showErrors('modalAssesment', xhr.responseJSON.errors);
                } else {
                    showAlert('modalAssesment', 'danger', 'Gagal menyimpan data Assesment.');
                }
            }
        });
    });

    $(document).on('click', '.btn-del-assesment', function() {
        if(!confirm('Hapus data Assesment ini?')) return;
        const id = $(this).data('id');
        const matkulId = $('#assesment_id_matkul').val();
        const kurikulumId = $('#modalAssesment').data('kurikulum-id') || '';
        $.ajax({
            url: `/assesment/${id}`,
            type: 'DELETE',
            data: {
                _token: '{{ csrf_token() }}'
            },
            success: function(response) {
                showAlert('modalAssesment', 'success', response.message);
                loadAssesmentTable(matkulId, kurikulumId);
            },
            error: function() {
                showAlert('modalAssesment', 'danger', 'Gagal menghapus data Assesment.');
            }
        });
    });

    // -------------------------------------------------------------
    // 3. DYNAMIC AJAX LOGIC FOR BOBOT ASSESSMENT MODAL
    // -------------------------------------------------------------
    $('.btn-manage-bobot-assesment').on('click', function() {
        const matkulId = $(this).data('id');
        const matkulKode = $(this).data('kode');
        const matkulNama = $(this).data('nama');
        const prodiId = $(this).data('prodi-id');
        const prodiName = $(this).data('prodi-name');
        const kurikulumId = $(this).data('kurikulum-id');
        const kurikulumName = $(this).data('kurikulum-name');

        $('#modalBobotAssesment').data('kurikulum-id', kurikulumId);
        $('#modalBobotAssesment .lbl-matkul').text(`${matkulKode} - ${matkulNama}`);
        populateMetadataHeaders('modalBobotAssesment', matkulKode, matkulNama, prodiName, kurikulumName);

        $('#bobot_assesment_program_id').val(prodiId);
        $('#bobot_assesment_id_matkul').val(matkulId);
        $('#bobot_assesment_id_kurikulum').val(kurikulumId);
        $('#modalBobotAssesment .alert-placeholder').empty();
        $('#tblBobotAssesmentMatrix thead').empty();
        $('#tblBobotAssesmentMatrix tbody').html('<tr><td class="text-center p-3">Memuat Matriks...</td></tr>');

        const taParam = getSelectedTahunAkademik();
        const queryParams = [];
        if (kurikulumId) queryParams.push(`id_kurikulum=${kurikulumId}`);
        if (taParam) queryParams.push(`tahun_akademik=${taParam}`);
        const queryString = queryParams.length ? '?' + queryParams.join('&') : '';

        // Fetch Assessments, Sub-CPMKs, and existing mappings in parallel
        Promise.all([
            $.get(`/get-assesment-by-matkul/${matkulId}${queryString}`),
            $.get(`/get-subcpmk-by-matkul/${matkulId}${queryString}`),
            $.get(`/get-bobot-assesment-by-matkul/${matkulId}${queryString}`)
        ]).then(([assessments, subCpmks, currentWeights]) => {
            if (assessments.length === 0) {
                $('#tblBobotAssesmentMatrix tbody').html(
                    '<tr><td class="text-center p-3 text-danger font-weight-bold">' +
                    '[PENTING] Belum ada Assessment. Tambahkan dahulu di modal Assessment.' +
                    '</td></tr>'
                );
                return;
            }
            if (subCpmks.length === 0) {
                $('#tblBobotAssesmentMatrix tbody').html(
                    '<tr><td class="text-center p-3 text-danger font-weight-bold">' +
                    '[PENTING] Belum ada Sub-CPMK. Tambahkan dahulu di menu 5. Sub CPMK.' +
                    '</td></tr>'
                );
                return;
            }

            // Create matrix map for quick lookup: map[id_assesment][id_sub_cpmk] = bobot
            const weightMap = {};
            currentWeights.forEach(item => {
                const aId = item.id_assesment;
                const sId = item.id_sub_cpmk;
                if (!weightMap[aId]) weightMap[aId] = {};
                weightMap[aId][sId] = item.bobot;
            });

            // --- Group sub-cpmks by CPMK parent ---
            // cpmkGroups: [ { id_cpmk, kode_cpmk, deskripsi_cpmk, bobotLabel, subs: [...] }, ... ]
            const cpmkGroupMap = {};
            const cpmkGroupOrder = [];
            subCpmks.forEach(sub => {
                const cpmkId   = sub.cpmks ? sub.cpmks.id     : ('none_' + sub.id);
                const cpmkKode = sub.cpmks ? sub.cpmks.kode_cpmk : 'CPMK';
                const cpmkDesc = sub.cpmks ? (sub.cpmks.deskripsi || '') : '';
                const cpmkBobot = sub.cpmks && sub.cpmks.mk_bobot !== null && sub.cpmks.mk_bobot !== undefined ? parseFloat(sub.cpmks.mk_bobot) : 1.0;
                const cpmkPct   = sub.cpmks && sub.cpmks.mk_bobot_pct !== undefined ? parseFloat(sub.cpmks.mk_bobot_pct) : 100;
                const cpmkBobotLabel = sub.cpmks ? (sub.cpmks.mk_bobot_label || '') : '';
                if (!cpmkGroupMap[cpmkId]) {
                    cpmkGroupMap[cpmkId] = { 
                        id: cpmkId, 
                        kode: cpmkKode, 
                        desc: cpmkDesc, 
                        bobot: cpmkBobot,
                        pct: cpmkPct,
                        bobotLabel: cpmkBobotLabel, 
                        subs: [] 
                    };
                    cpmkGroupOrder.push(cpmkId);
                }
                cpmkGroupMap[cpmkId].subs.push(sub);
            });
            const cpmkGroups = cpmkGroupOrder.map(id => cpmkGroupMap[id]);

            // ============================================================
            // 1. Build 3-Level Header
            //    Row 1: [Assessment (rowspan=3)] | [CPMK-A colspan=n] | [CPMK-B colspan=m] | [Total Bobot/Baris (rowspan=3)]
            //    Row 2: [Sub-CPMK-A1] [Sub-CPMK-A2] ... [Sub-CPMK-B1] ...
            // ============================================================
            // Row 1 — CPMK group headers
            let headerRow1 = `
                <tr>
                    <th rowspan="2" class="align-middle text-center bg-dark text-white"
                        style="min-width: 190px; font-size: 13px; vertical-align: middle;">
                        Daftar Assessment
                    </th>
            `;
            cpmkGroups.forEach(group => {
                const groupColor = '#155724'; // dark green
                const bobotBadge = group.bobotLabel && group.bobotLabel !== 'Belum diatur'
                    ? `<br><span class="badge badge-warning text-dark font-weight-bold my-1" style="font-size:10.5px;"><i class="fas fa-chart-pie mr-1"></i> Porsi Matriks: ${group.bobotLabel}</span>`
                    : `<br><span class="badge badge-light text-muted my-1" style="font-size:9.5px;">Porsi: Belum diatur</span>`;
                headerRow1 += `
                    <th colspan="${group.subs.length}"
                        class="text-center align-middle font-weight-bold"
                        style="background-color: #1e7e34; color:#fff; font-size:12px; border: 2px solid #155724;"
                        title="${group.desc}" data-toggle="tooltip">
                        ${group.kode}
                        ${bobotBadge}
                        ${group.subs.length > 1
                            ? `<br><small style="font-weight:normal; font-size:10px; opacity:.85;">${group.subs.length} Sub-CPMK</small>`
                            : `<br><small style="font-weight:normal; font-size:10px; opacity:.85;">1 Sub-CPMK</small>`
                        }
                    </th>
                `;
            });
            headerRow1 += `
                </tr>
            `;

            // Row 2 — individual Sub-CPMK columns
            let headerRow2 = `<tr>`;
            cpmkGroups.forEach(group => {
                group.subs.forEach((sub, subIdx) => {
                    const isFirst  = subIdx === 0;
                    const isLast   = subIdx === group.subs.length - 1;
                    const borderL  = isFirst  ? '2px solid #1e7e34' : '1px solid #c3e6cb';
                    const borderR  = isLast   ? '2px solid #1e7e34' : '1px solid #c3e6cb';
                    // Unique label: "[CPMK-Kode] Sub-Kode" — dipakai juga sbg key di template Excel
                    const uniqueLabel = `[${group.kode}] ${sub.kode_sub_cpmk}`;
                    headerRow2 += `
                        <th class="text-center align-middle sub-cpmk-header"
                            data-sub-id="${sub.id}"
                            data-sub-label="${uniqueLabel}"
                            style="min-width: 90px; font-size: 11px;
                                   background-color: #d4edda; color: #155724;
                                   border-left: ${borderL}; border-right: ${borderR};"
                            title="${sub.deskripsi || ''}" data-toggle="tooltip">
                            <strong style="font-size:12px;">${sub.kode_sub_cpmk}</strong>
                            <br><small style="font-size:9px; opacity:.7;">${group.kode}</small>
                        </th>
                    `;
                });
            });
            headerRow2 += `</tr>`;

            $('#tblBobotAssesmentMatrix thead').html(headerRow1 + headerRow2);

            // Enable bootstrap tooltips on dynamically added headers
            $('#tblBobotAssesmentMatrix [data-toggle="tooltip"]').tooltip({ boundary: 'window' });

            // ============================================================
            // 2. Build Body Rows — ordered by CPMK group
            // ============================================================
            // flat ordered subCpmks array (grouped order)
            const orderedSubs = [];
            cpmkGroups.forEach(g => g.subs.forEach(s => orderedSubs.push(s)));

            let bodyHtml = '';
            assessments.forEach(ass => {
                bodyHtml += `
                    <tr data-assessment-id="${ass.id}">
                        <td class="text-left align-middle font-weight-bold" style="font-size:13px;">${ass.nama_assesment}</td>
                `;

                orderedSubs.forEach((sub, subIdx) => {
                    const savedVal = (weightMap[ass.id] && weightMap[ass.id][sub.id] !== undefined)
                        ? weightMap[ass.id][sub.id]
                        : '';
                    // Visual separator between CPMK groups
                    const group     = cpmkGroups.find(g => g.subs.some(s => s.id === sub.id));
                    const isFirstOfGroup = group && group.subs[0].id === sub.id;
                    const isLastOfGroup  = group && group.subs[group.subs.length - 1].id === sub.id;
                    const bL = isFirstOfGroup ? '2px solid #1e7e34' : '1px solid #dee2e6';
                    const bR = isLastOfGroup  ? '2px solid #1e7e34' : '1px solid #dee2e6';
                    bodyHtml += `
                        <td class="align-middle p-1" style="border-left:${bL}; border-right:${bR};">
                            <input type="number"
                                   name="matrix[${ass.id}][${sub.id}]"
                                   class="form-control form-control-sm text-center input-matrix-bobot px-1"
                                   min="0" max="100" step="0.01"
                                   value="${savedVal}"
                                   style="height: 28px; font-size: 13px;"
                                   placeholder="0">
                        </td>
                    `;
                });

                bodyHtml += `
                    </tr>
                `;
            });
            $('#tblBobotAssesmentMatrix tbody').html(bodyHtml);

            // ============================================================
            // 3. Build Footer — Total per Sub-CPMK + Akumulasi per CPMK group + Grand Total MK
            // ============================================================
            // Baris 1 Footer: Total per Sub-CPMK
            let footerHtml = `
                <tr style="background-color:#d1e7dd;" class="sub-total-row">
                    <td class="text-left align-middle font-weight-bold" style="font-size:12px; color:#0f5132;">
                        <i class="fas fa-sigma mr-1"></i> Total per Sub-CPMK
                    </td>
            `;
            orderedSubs.forEach((sub, idx) => {
                const subKode    = sub.kode_sub_cpmk || (`Sub-${idx + 1}`);
                const group      = cpmkGroups.find(g => g.subs.some(s => s.id === sub.id));
                const isFirstOfGroup = group && group.subs[0].id === sub.id;
                const isLastOfGroup  = group && group.subs[group.subs.length - 1].id === sub.id;
                const bL = isFirstOfGroup ? '2px solid #1e7e34' : '1px solid #aed6b8';
                const bR = isLastOfGroup  ? '2px solid #1e7e34' : '1px solid #aed6b8';

                const groupKode  = group ? group.kode : 'CPMK';
                const groupId    = group ? group.id : '';
                const groupBobot = group ? group.bobot : 1.0;
                const groupPct   = group ? group.pct : 100;

                footerHtml += `
                    <td class="align-middle col-total text-center font-weight-bold"
                        data-sub-id="${sub.id}"
                        data-sub-idx="${idx}"
                        data-sub-kode="${subKode}"
                        data-cpmk-id="${groupId}"
                        data-cpmk-kode="${groupKode}"
                        data-cpmk-bobot="${groupBobot}"
                        data-cpmk-pct="${groupPct}"
                        style="border-left:${bL}; border-right:${bR}; color:#0f5132; font-size:12px;">
                        0.00
                    </td>
                `;
            });
            footerHtml += `</tr>`;

            // Baris 2 Footer: Akumulasi per CPMK (Dibatasi Kuota Matriks CPMK)
            let cpmkGroupFooterRow = `
                <tr style="background-color:#e8f4fd; border-top: 2px solid #0d6efd;" class="cpmk-group-total-row">
                    <td class="text-left align-middle font-weight-bold" style="font-size:12px; color:#084298;">
                        <i class="fas fa-chart-pie mr-1"></i> Akumulasi per CPMK<br>
                        <small class="text-muted font-weight-normal">(Batas Kuota Porsi Matriks)</small>
                    </td>
            `;
            cpmkGroups.forEach(group => {
                cpmkGroupFooterRow += `
                    <td colspan="${group.subs.length}"
                        class="text-center align-middle font-weight-bold cpmk-group-total-cell"
                        data-cpmk-id="${group.id}"
                        data-cpmk-kode="${group.kode}"
                        data-cpmk-bobot="${group.bobot}"
                        data-cpmk-pct="${group.pct}"
                        data-cpmk-label="${group.bobotLabel || ''}"
                        style="border: 2px solid #1e7e34; font-size:12.5px; padding: 6px;">
                        0.00 / ${group.bobotLabel || group.bobot}
                    </td>
                `;
            });
            cpmkGroupFooterRow += `</tr>`;

            // Baris 3 Footer: Total Seluruh Asesmen Mata Kuliah (Harus 100% / 1.0)
            let grandTotalFooterRow = `
                <tr style="background-color:#f8fafc; border-top: 2px solid #64748b;" class="grand-total-row">
                    <td class="text-left align-middle font-weight-bold" style="font-size:12px; color:#1e293b;">
                        <i class="fas fa-check-double mr-1 text-primary"></i> Total Asesmen MK
                    </td>
                    <td colspan="${orderedSubs.length}" class="text-center align-middle font-weight-bold grand-total-cell" style="font-size:13px; color:#1e293b; padding: 6px;">
                        0.00 / 1.00 (100%)
                    </td>
                </tr>
            `;

            if ($('#tblBobotAssesmentMatrix tfoot').length === 0) {
                $('#tblBobotAssesmentMatrix').append('<tfoot></tfoot>');
            }
            $('#tblBobotAssesmentMatrix tfoot').html(footerHtml + cpmkGroupFooterRow + grandTotalFooterRow);

            // Initial calculate totals
            calculateAllTotals();
        }).catch(err => {
            console.error(err);
            $('#tblBobotAssesmentMatrix tbody').html('<tr><td class="text-center p-3 text-danger">Gagal memuat data matriks.</td></tr>');
        });

        $('#modalBobotAssesment').modal('show');
    });

    // Helper functions to calculate totals dynamically
    function calculateAllTotals() {
        calculateColumnTotals();
    }

    function calculateColumnTotals() {
        const numCols = $('#tblBobotAssesmentMatrix tbody tr:first .input-matrix-bobot').length;
        if (!numCols) return;

        let hasAnyValue = false;
        let isDecimalMode = false;

        // 1. Hitung total per kolom Sub-CPMK
        for (let colIdx = 0; colIdx < numCols; colIdx++) {
            let colTotal = 0;
            let colHasVal = false;

            $('#tblBobotAssesmentMatrix tbody tr').each(function() {
                const $input = $(this).find('.input-matrix-bobot').eq(colIdx);
                if ($input.length && $input.val() !== '') {
                    const rawVal = $input.val().toString().replace(',', '.');
                    const val = parseFloat(rawVal) || 0;
                    if (val > 0 && val <= 1) isDecimalMode = true;
                    colTotal += val;
                    colHasVal = true;
                    hasAnyValue = true;
                }
            });

            const $colCell = $('#tblBobotAssesmentMatrix tfoot td.col-total').eq(colIdx);
            if ($colCell.length) {
                const displayVal = colTotal.toFixed(2) + (isDecimalMode ? '' : '%');
                $colCell.text(displayVal);
                $colCell.attr('data-calculated-total', colTotal.toFixed(4));
            }
        }

        // 2. Hitung akumulasi gabungan Sub-CPMK per kelompok CPMK
        let grandTotal = 0;
        $('#tblBobotAssesmentMatrix tfoot td.cpmk-group-total-cell').each(function() {
            const cpmkId    = $(this).attr('data-cpmk-id');
            const cpmkKode  = $(this).attr('data-cpmk-kode') || 'CPMK';
            const rawBobot  = parseFloat($(this).attr('data-cpmk-bobot'));
            const rawPct    = parseFloat($(this).attr('data-cpmk-pct'));

            const cpmkBobot = isNaN(rawBobot) ? 1.0 : rawBobot;
            const cpmkPct   = isNaN(rawPct) ? 100.0 : rawPct;

            // Jumlahkan seluruh Sub-CPMK di bawah kelompok CPMK ini
            let groupSum = 0;
            let groupHasVal = false;
            $('#tblBobotAssesmentMatrix tfoot td.col-total[data-cpmk-id="' + cpmkId + '"]').each(function() {
                const subTot = parseFloat($(this).attr('data-calculated-total')) || 0;
                groupSum += subTot;
                if (subTot > 0) groupHasVal = true;
            });

            grandTotal += groupSum;
            $(this).attr('data-group-sum', groupSum.toFixed(4));

            const limitVal = isDecimalMode ? cpmkBobot : cpmkPct;
            const limitStr = isDecimalMode ? `${cpmkBobot.toFixed(2)}` : `${cpmkPct}%`;
            const displayGroupSum = isDecimalMode ? groupSum.toFixed(2) : (groupSum.toFixed(2) + '%');

            const isOverLimit = isDecimalMode ? (groupSum > (cpmkBobot + 0.0001)) : (groupSum > (cpmkPct + 0.001));
            const isIdeal     = isDecimalMode
                ? (Math.abs(groupSum - cpmkBobot) < 0.001)
                : (Math.abs(groupSum - cpmkPct) < 0.1);

            // Reset styling
            $(this).css({'color': '', 'background-color': ''});

            if (groupHasVal && isOverLimit) {
                $(this).css({'color': '#721c24', 'background-color': '#f8d7da'});
                $(this).html(`<i class="fas fa-times-circle mr-1"></i> ${displayGroupSum} / ${limitStr}<br><span class="badge badge-danger">Melebihi Kuota ${cpmkKode}! (Maks: ${limitStr})</span>`);
                $(this).attr('title', `Akumulasi Sub-CPMK untuk ${cpmkKode} (${displayGroupSum}) melebihi kuota porsi matriks (${limitStr})!`).tooltip({ boundary: 'window' });
            } else if (groupHasVal && isIdeal) {
                $(this).css({'color': '#155724', 'background-color': '#d1e7dd'});
                $(this).html(`<i class="fas fa-check-circle mr-1"></i> ${displayGroupSum} / ${limitStr} <span class="badge badge-success ml-1">Pas (100%)</span>`);
                $(this).removeAttr('title');
            } else if (groupHasVal) {
                const sisa = limitVal - groupSum;
                const sisaStr = isDecimalMode ? sisa.toFixed(2) : (sisa.toFixed(2) + '%');
                $(this).css({'color': '#856404', 'background-color': '#fff3cd'});
                $(this).html(`${displayGroupSum} / ${limitStr} <span class="badge badge-warning text-dark ml-1">Sisa Kuota: ${sisaStr}</span>`);
                $(this).attr('title', `Total belum memenuhi kuota ${limitStr}`).tooltip({ boundary: 'window' });
            } else {
                $(this).css({'color': '#475569', 'background-color': '#f8fafc'});
                $(this).html(`0.00 / ${limitStr}`);
                $(this).removeAttr('title');
            }
        });

        // 3. Update Grand Total Keseluruhan Matkul
        const $grandCell = $('#tblBobotAssesmentMatrix tfoot td.grand-total-cell');
        if ($grandCell.length) {
            const targetTotal = isDecimalMode ? 1.0 : 100.0;
            const targetStr   = isDecimalMode ? '1.00 (100%)' : '100%';
            const displayGrand = isDecimalMode ? grandTotal.toFixed(2) : (grandTotal.toFixed(2) + '%');

            const isGrandOver  = isDecimalMode ? (grandTotal > (1.0 + 0.0001)) : (grandTotal > (100.0 + 0.001));
            const isGrandIdeal = isDecimalMode ? (Math.abs(grandTotal - 1.0) < 0.001) : (Math.abs(grandTotal - 100.0) < 0.1);

            if (hasAnyValue && isGrandOver) {
                $grandCell.css({'color': '#721c24', 'background-color': '#f8d7da'});
                $grandCell.html(`<i class="fas fa-exclamation-triangle mr-1"></i> Total MK: <strong>${displayGrand}</strong> / ${targetStr} <span class="badge badge-danger ml-2">Melebihi 100%!</span>`);
            } else if (hasAnyValue && isGrandIdeal) {
                $grandCell.css({'color': '#155724', 'background-color': '#d1e7dd'});
                $grandCell.html(`<i class="fas fa-check-circle mr-1"></i> Total MK: <strong>${displayGrand}</strong> / ${targetStr} <span class="badge badge-success ml-2">Sempurna (100%)</span>`);
            } else if (hasAnyValue) {
                $grandCell.css({'color': '#856404', 'background-color': '#fff3cd'});
                $grandCell.html(`Total MK: <strong>${displayGrand}</strong> / ${targetStr} <span class="badge badge-warning text-dark ml-2">Belum Mencapai 100%</span>`);
            } else {
                $grandCell.css({'color': '#64748b', 'background-color': '#f8fafc'});
                $grandCell.html(`0.00 / ${targetStr}`);
            }
        }
    }

    // Listener for input weight changes
    $(document).on('input', '.input-matrix-bobot', function() {
        calculateColumnTotals();
    });

    // Form submit handler for saving Bobot Assessment Matrix
    $('#formBobotAssesment').on('submit', function(e) {
        e.preventDefault();
        
        let isValid = true;
        let validationMsg = '';

        // Deteksi mode desimal vs persen
        let isDecimalMode = false;
        $('#tblBobotAssesmentMatrix tbody input.input-matrix-bobot').each(function() {
            const rawVal = $(this).val().toString().replace(',', '.');
            const val = parseFloat(rawVal) || 0;
            if (val > 0 && val <= 1) isDecimalMode = true;
        });

        // Validasi Akumulasi Gabungan Sub-CPMK per Kelompok CPMK
        $('#tblBobotAssesmentMatrix tfoot td.cpmk-group-total-cell').each(function() {
            const cpmkId    = $(this).attr('data-cpmk-id');
            const cpmkKode  = $(this).attr('data-cpmk-kode') || 'CPMK';
            const rawBobot  = parseFloat($(this).attr('data-cpmk-bobot'));
            const rawPct    = parseFloat($(this).attr('data-cpmk-pct'));

            const cpmkBobot = isNaN(rawBobot) ? 1.0 : rawBobot;
            const cpmkPct   = isNaN(rawPct) ? 100.0 : rawPct;
            const limitStr  = isDecimalMode ? `${cpmkBobot.toFixed(2)}` : `${cpmkPct}%`;

            let groupSum = 0;
            $('#tblBobotAssesmentMatrix tfoot td.col-total[data-cpmk-id="' + cpmkId + '"]').each(function() {
                groupSum += parseFloat($(this).attr('data-calculated-total')) || 0;
            });

            const isOverLimit = isDecimalMode ? (groupSum > (cpmkBobot + 0.0001)) : (groupSum > (cpmkPct + 0.001));

            if (groupSum > 0 && isOverLimit) {
                isValid = false;
                const groupDisplay = isDecimalMode ? groupSum.toFixed(2) : (groupSum.toFixed(2) + '%');
                validationMsg += `Akumulasi seluruh Sub-CPMK di bawah <strong>${cpmkKode}</strong> (${groupDisplay}) melebihi Kuota Porsi Matriks (${limitStr})! Total gabungan semua Sub-CPMK di ${cpmkKode} tidak boleh melebihi ${limitStr}.<br>`;
            }
        });

        // Validasi Grand Total Keseluruhan Matkul
        let grandTotal = 0;
        $('#tblBobotAssesmentMatrix tfoot td.cpmk-group-total-cell').each(function() {
            grandTotal += parseFloat($(this).attr('data-group-sum')) || 0;
        });
        const isGrandOver = isDecimalMode ? (grandTotal > (1.0 + 0.0001)) : (grandTotal > (100.0 + 0.001));
        if (grandTotal > 0 && isGrandOver) {
            isValid = false;
            const grandDisplay = isDecimalMode ? grandTotal.toFixed(2) : (grandTotal.toFixed(2) + '%');
            const grandLimit = isDecimalMode ? '1.00' : '100%';
            validationMsg += `Total bobot seluruh asesmen mata kuliah (${grandDisplay}) melebihi 100% (${grandLimit})!<br>`;
        }

        if (!isValid) {
            showAlert('modalBobotAssesment', 'danger', validationMsg);
            return;
        }

        let formData = $(this).serialize();
        const taParam = getSelectedTahunAkademik();
        if (taParam) formData += '&tahun_akademik=' + encodeURIComponent(taParam);

        $.ajax({
            url: '/bobot_assesment',
            type: 'POST',
            data: formData,
            success: function(response) {
                showAlert('modalBobotAssesment', 'success', response.message);
                // Reload the matrix to ensure latest data is displayed
                const matkulId = $('#bobot_assesment_id_matkul').val();
                setTimeout(() => {
                    const btn = $('.btn-manage-bobot-assesment[data-id="' + matkulId + '"]');
                    if (btn.length) {
                        btn.trigger('click');
                    }
                }, 1000);
            },
            error: function(xhr) {
                showAlert('modalBobotAssesment', 'danger', xhr.responseJSON ? xhr.responseJSON.message : 'Gagal menyimpan matriks bobot.');
            }
        });
    });

    // -------------------------------------------------------------
    // 4. DYNAMIC AJAX LOGIC FOR BOBOT CPL MODAL
    // -------------------------------------------------------------
    $('.btn-manage-bobot-cpl').on('click', function() {
        const matkulId = $(this).data('id');
        const matkulKode = $(this).data('kode');
        const matkulNama = $(this).data('nama');
        const prodiId = $(this).data('prodi-id');
        const prodiName = $(this).data('prodi-name');
        const kurikulumId = $(this).data('kurikulum-id');
        const kurikulumName = $(this).data('kurikulum-name');

        $('#modalBobotCPL').data('matkul-id', matkulId);
        $('#modalBobotCPL').data('kurikulum-id', kurikulumId);
        $('#modalBobotCPL .lbl-matkul').text(`${matkulKode} - ${matkulNama}`);
        populateMetadataHeaders('modalBobotCPL', matkulKode, matkulNama, prodiName, kurikulumName);

        $('#bobot_cpl_program_id').val(prodiId);
        $('#bobot_cpl_id_matkul').val(matkulId);
        if ($('#btnGoToCpmkCpl').length) {
            $('#btnGoToCpmkCpl').attr('href', `/cpmkcpl?id_matkul=${matkulId}&program_id=${prodiId}` + (kurikulumId ? `&id_kurikulum=${kurikulumId}` : ''));
        }
        $('#modalBobotCPL .alert-placeholder').empty();

        loadBobotCPLMatrix(matkulId, prodiId, kurikulumId);
        $('#modalBobotCPL').modal('show');
    });

    function loadBobotCPLMatrix(matkulId, prodiId, kurikulumId) {
        if (!kurikulumId) {
            kurikulumId = $('#modalBobotCPL').data('kurikulum-id') || '';
        }
        $('#tblBobotCPLMatrix thead').html('<tr><th class="p-3 text-center">Memuat...</th></tr>');
        $('#tblBobotCPLMatrix tbody').html('');

        const taParam = getSelectedTahunAkademik();
        const queryParams = [];
        if (kurikulumId) queryParams.push(`id_kurikulum=${kurikulumId}`);
        if (taParam) queryParams.push(`tahun_akademik=${taParam}`);
        const queryString = queryParams.length ? '?' + queryParams.join('&') : '';
        const ampersandString = queryParams.length ? '&' + queryParams.join('&') : '';

        Promise.all([
            $.get(`/get-cpmk-by-matkul/${matkulId}${queryString}`),
            $.get(`/get-cpl-by-prodi/${prodiId}?id_matkul=${matkulId}${ampersandString}`),
            $.get(`/get-cpmkcpl-by-matkul/${matkulId}${queryString}`)
        ]).then(([cpmks, cpls, existingWeights]) => {
            if (cpmks.length === 0) {
                $('#tblBobotCPLMatrix thead').html('<tr><th class="p-3 text-center text-danger">Mata kuliah ini belum memiliki data CPMK. Silakan isi CPMK terlebih dahulu.</th></tr>');
                return;
            }
            if (cpls.length === 0) {
                $('#tblBobotCPLMatrix thead').html('<tr><th class="p-3 text-center text-danger">Program studi ini belum memiliki data CPL. Silakan hubungi Admin.</th></tr>');
                return;
            }

            // Create index of existing weights: key = cpmkId_cplId => weight
            const weightsMap = {};
            existingWeights.forEach(item => {
                const key = `${item.id_cpmk}_${item.id_cpl}`;
                weightsMap[key] = item.bobot;
            });

            // 1. Construct Header
            let theadHtml = `
                <tr>
                    <th rowspan="2" class="align-middle text-center" style="width: 25%;">Daftar CPMK \\ Daftar CPL</th>
                    <th colspan="${cpls.length}" class="text-center bg-info text-white">Daftar CPL</th>
                </tr>
                <tr>
            `;
            cpls.forEach(cpl => {
                const cplCode = cpl.kode_cpl ? cpl.kode_cpl : cpl.id_pl;
                const cplDesc = cpl.deskripsi_cpl ? cpl.deskripsi_cpl.replace(/"/g, '&quot;') : '';
                theadHtml += `
                    <th class="text-center align-middle cpl-header-col" style="min-width: 100px; cursor: help;" data-toggle="tooltip" data-placement="top" title="${cplDesc}" data-cpl-id="${cpl.id}">
                        <small class="font-weight-bold d-block text-white">${cplCode}</small>
                    </th>
                `;
            });
            theadHtml += '</tr>';
            $('#tblBobotCPLMatrix thead').html(theadHtml);
 
            // Initialize bootstrap tooltips in modal
            $('#tblBobotCPLMatrix [data-toggle="tooltip"]').tooltip({ trigger: 'hover' });
 
            // 2. Construct Body Rows (Preview Mode)
            let tbodyHtml = '';
            cpmks.forEach(cpmk => {
                let rowHtml = `
                    <tr>
                        <td class="text-left align-middle font-weight-bold" style="font-size: 12px; cursor: help;" data-toggle="tooltip" title="${cpmk.deskripsi.replace(/"/g, '&quot;')}">
                            ${cpmk.kode_cpmk}
                        </td>
                `;
 
                cpls.forEach(cpl => {
                    const key = `${cpmk.id}_${cpl.id}`;
                    const weightVal = weightsMap[key] !== undefined ? parseFloat(weightsMap[key]) : 0;
                    const displayVal = weightVal > 0 ? (weightVal <= 1 ? weightVal.toFixed(2) : weightVal) : '-';
                    const textStyle = weightVal > 0 ? 'background-color: #e6f2ff; color: #0056b3; font-weight: bold;' : 'color: #aaa;';
                    rowHtml += `
                        <td class="align-middle text-center p-2" style="${textStyle} font-size: 13px;" data-cpl-id="${cpl.id}" data-val="${weightVal}">
                            ${displayVal}
                        </td>
                    `;
                });
 
                tbodyHtml += rowHtml + `
                    </tr>
                `;
            });

            // 3. Add Vertical Total Row at the bottom
            let totalRowHtml = `
                <tr class="bg-light font-weight-bold text-center text-dark" id="trBobotCPLTotal">
                    <td class="align-middle text-left font-weight-bold" style="font-size: 12px;">TOTAL</td>
            `;
            cpls.forEach(cpl => {
                totalRowHtml += `
                    <td class="align-middle py-2 cpl-total-cell" data-cpl-id="${cpl.id}" style="font-size: 13px;">0%</td>
                `;
            });
            totalRowHtml += '</tr>';
            tbodyHtml += totalRowHtml;

            $('#tblBobotCPLMatrix tbody').html(tbodyHtml);
 
            // Re-apply tooltip to newly added rows
            $('#tblBobotCPLMatrix tbody [data-toggle="tooltip"]').tooltip({ trigger: 'hover' });
 
            // Calculate sums
            calculateCplTotals();
        }).catch(err => {
            console.error(err);
            $('#tblBobotCPLMatrix thead').html('<tr><th class="p-3 text-center text-danger">Gagal mengambil data pemetaan.</th></tr>');
        });
    }
 
    function calculateCplTotals() {
        $('.cpl-header-col').each(function() {
            const cplId = $(this).data('cpl-id');
            let colSum = 0;
            
            $(`#tblBobotCPLMatrix td[data-cpl-id="${cplId}"]`).each(function() {
                const val = parseFloat($(this).attr('data-val')) || 0;
                colSum += val;
            });

            const $totalCell = $(`.cpl-total-cell[data-cpl-id="${cplId}"]`);
            
            if (colSum > 0) {
                if (colSum <= 1.05 && colSum >= 0.01) {
                    $totalCell.text(colSum.toFixed(2));
                    if (Math.abs(colSum - 1.0) < 0.001) {
                        $totalCell.removeClass('text-danger').addClass('text-success');
                    } else {
                        $totalCell.removeClass('text-success').addClass('text-danger');
                    }
                } else {
                    $totalCell.text(colSum.toFixed(1) + '%');
                    if (Math.abs(colSum - 100.0) < 0.1) {
                        $totalCell.removeClass('text-danger').addClass('text-success');
                    } else {
                        $totalCell.removeClass('text-success').addClass('text-danger');
                    }
                }
            } else {
                $totalCell.text('0%').removeClass('text-success text-danger');
            }
        });
    }
 
    $(document).on('input', '.input-matrix-bobot-cpl', function() {
        calculateCplTotals();
    });
 
    $('#formBobotCPL').on('submit', function(e) {
        e.preventDefault();
        const matkulId = $('#bobot_cpl_id_matkul').val();
        
        let hasError = false;
        let errorMessage = '';

        $('.cpl-header-col').each(function() {
            const cplId = $(this).data('cpl-id');
            const cplName = $(this).find('small').text().trim();
            let colSum = 0;

            $(`.input-matrix-bobot-cpl[data-cpl-id="${cplId}"]`).each(function() {
                const val = parseFloat($(this).val()) || 0;
                colSum += val;
            });

            if (colSum > 0) {
                const isPercentageBalanced = Math.abs(colSum - 100.0) < 0.1;
                const isDecimalBalanced = Math.abs(colSum - 1.0) < 0.001;

                if (!isPercentageBalanced && !isDecimalBalanced) {
                    hasError = true;
                    errorMessage += `<li>Total bobot untuk <strong>${cplName}</strong> harus bernilai pas 100% atau 1.00 (Saat ini: ${colSum}).</li>`;
                }
            }
        });
 
        if (hasError) {
            showAlert('modalBobotCPL', 'danger', `<ul class="mb-0">${errorMessage}</ul>`);
            return;
        }

        $.ajax({
            url: '/cpmkcpl',
            type: 'POST',
            data: $(this).serialize(),
            success: function(response) {
                showAlert('modalBobotCPL', 'success', response.message);
                loadBobotCPLMatrix(matkulId, $('#bobot_cpl_program_id').val(), $('#modalBobotCPL').data('kurikulum-id'));
            },
            error: function(xhr) {
                if (xhr.status === 422) {
                    showErrors('modalBobotCPL', xhr.responseJSON.errors);
                } else {
                    showAlert('modalBobotCPL', 'danger', 'Gagal menyimpan matriks Bobot CPL.');
                }
            }
        });
    });

    // -------------------------------------------------------------
    // EXCEL / CSV IMPORT AND EXPORT FOR MODALS
    // -------------------------------------------------------------
    
    // helper to download CSV client side
    function downloadCSV(filename, csvData) {
        const blob = new Blob([csvData], { type: 'text/csv;charset=utf-8;' });
        const link = document.createElement("a");
        if (link.download !== undefined) {
            const url = URL.createObjectURL(blob);
            link.setAttribute("href", url);
            link.setAttribute("download", filename);
            link.style.visibility = 'hidden';
            document.body.appendChild(link);
            link.click();
            document.body.removeChild(link);
        }
    }

    // A. CPMK IMPORT (Template uses direct file link /templates/template_cpmk.xlsx)
    $(document).on('click', '.btn-import-cpmk', function() {
        const fileInput = $('#file_import_cpmk')[0];
        const matkulId = $('#cpmk_id_matkul').val();
        const prodiId = $('#cpmk_program_id').val();

        if (fileInput.files.length === 0) {
            showAlert('modalCPMK', 'danger', 'Silakan pilih file terlebih dahulu.');
            return;
        }

        const file = fileInput.files[0];
        const reader = new FileReader();
        reader.onload = function(e) {
            try {
                const data = new Uint8Array(e.target.result);
                const workbook = XLSX.read(data, { type: 'array' });
                const firstSheetName = workbook.SheetNames[0];
                const worksheet = workbook.Sheets[firstSheetName];
                const rows = XLSX.utils.sheet_to_json(worksheet, { header: 1 });
                
                const bulk = [];
                for (let i = 4; i < rows.length; i++) {
                    const row = rows[i];
                    if (row && row[0] && row[1]) {
                        bulk.push({
                            kode_cpmk: row[0].toString().trim(),
                            deskripsi: row[1].toString().trim()
                        });
                    }
                }

                if (bulk.length === 0) {
                    showAlert('modalCPMK', 'danger', 'File kosong atau format salah.');
                    return;
                }

                $.ajax({
                    url: '/cpmk',
                    type: 'POST',
                    data: {
                        id_cpmk: matkulId,
                        program_id: prodiId,
                        bulk: bulk
                    },
                    success: function(res) {
                        showAlert('modalCPMK', 'success', res.message);
                        loadCPMKTable(matkulId);
                        fileInput.value = '';
                    },
                    error: function(xhr) {
                        showAlert('modalCPMK', 'danger', xhr.responseJSON ? xhr.responseJSON.message : 'Gagal mengimport CPMK.');
                    }
                });
            } catch (err) {
                console.error(err);
                showAlert('modalCPMK', 'danger', 'Gagal membaca file. Pastikan format Excel/CSV benar.');
            }
        };
        reader.readAsArrayBuffer(file);
    });

    // B. ASSESSMENT IMPORT (Template uses direct file link /templates/template_assessment.xlsx)
    $(document).on('click', '.btn-import-assesment', function() {
        const fileInput = $('#file_import_assesment')[0];
        const matkulId = $('#assesment_id_matkul').val();
        const prodiId = $('#assesment_program_id').val();

        if (fileInput.files.length === 0) {
            showAlert('modalAssesment', 'danger', 'Silakan pilih file terlebih dahulu.');
            return;
        }

        const file = fileInput.files[0];
        const reader = new FileReader();
        reader.onload = function(e) {
            try {
                const data = new Uint8Array(e.target.result);
                const workbook = XLSX.read(data, { type: 'array' });
                const firstSheetName = workbook.SheetNames[0];
                const worksheet = workbook.Sheets[firstSheetName];
                const rows = XLSX.utils.sheet_to_json(worksheet, { header: 1 });
                
                const bulk = [];
                for (let i = 4; i < rows.length; i++) {
                    const row = rows[i];
                    if (row && row[0]) {
                        bulk.push({
                            nama_assesment: row[0].toString().trim()
                        });
                    }
                }

                if (bulk.length === 0) {
                    showAlert('modalAssesment', 'danger', 'File kosong atau format salah.');
                    return;
                }

                $.ajax({
                    url: '/assesment',
                    type: 'POST',
                    data: {
                        id_matkul: matkulId,
                        program_id: prodiId,
                        bulk: bulk
                    },
                    success: function(res) {
                        showAlert('modalAssesment', 'success', res.message);
                        loadAssesmentTable(matkulId);
                        fileInput.value = '';
                    },
                    error: function(xhr) {
                        showAlert('modalAssesment', 'danger', xhr.responseJSON ? xhr.responseJSON.message : 'Gagal mengimport Assessment.');
                    }
                });
            } catch (err) {
                console.error(err);
                showAlert('modalAssesment', 'danger', 'Gagal membaca file.');
            }
        };
        reader.readAsArrayBuffer(file);
    });

    // C. BOBOT ASSESSMENT MATRIX IMPORT & TEMPLATE (Generates native XLSX on the fly!)
    $(document).on('click', '.download-template-bobot-assesment', function() {
        // Gunakan data-sub-label (format "[CPMK] SubCPMK") agar unik meskipun kode sub sama di CPMK berbeda
        const subCpmkHeaders = [];
        $('#tblBobotAssesmentMatrix thead tr.sub-header-row th.sub-cpmk-header, #tblBobotAssesmentMatrix thead tr:last th.sub-cpmk-header').each(function() {
            const label = $(this).data('sub-label');
            if (label) subCpmkHeaders.push(label);
        });

        // Fallback: jika tidak ada sub-cpmk-header, coba ambil semua th di row terakhir selain yang rowspan
        if (subCpmkHeaders.length === 0) {
            $('#tblBobotAssesmentMatrix thead tr:last th').each(function() {
                const label = $(this).data('sub-label') || $(this).text().trim();
                if (label) subCpmkHeaders.push(label);
            });
        }

        if (subCpmkHeaders.length === 0) {
            alert('Tidak dapat mengunduh template: Data Sub-CPMK kosong.');
            return;
        }

        const headers = ["Assessment", ...subCpmkHeaders];
        const rows = [headers];

        $('#tblBobotAssesmentMatrix tbody tr').each(function() {
            const rowName = $(this).find('td:first').text().trim();
            const cols = subCpmkHeaders.map(() => 0);
            rows.push([rowName, ...cols]);
        });

        const ws = XLSX.utils.aoa_to_sheet(rows);
        ws['!cols'] = [{ wch: 25 }, ...subCpmkHeaders.map(() => ({ wch: 22 }))];

        // Apply styles to matrix template cells
        const headerStyle = {
            fill: { fgColor: { rgb: "27AE60" } },
            font: { name: "Segoe UI", sz: 11, bold: true, color: { rgb: "FFFFFF" } },
            alignment: { vertical: "middle", horizontal: "center", wrapText: true },
            border: {
                top: { style: "thin", color: { rgb: "BDC3C7" } },
                left: { style: "thin", color: { rgb: "BDC3C7" } },
                bottom: { style: "medium", color: { rgb: "2C3E50" } },
                right: { style: "thin", color: { rgb: "BDC3C7" } }
            }
        };

        const dataStyle = {
            font: { name: "Segoe UI", sz: 10 },
            alignment: { vertical: "middle", horizontal: "left" },
            border: {
                top: { style: "thin", color: { rgb: "E0E0E0" } },
                left: { style: "thin", color: { rgb: "E0E0E0" } },
                bottom: { style: "thin", color: { rgb: "E0E0E0" } },
                right: { style: "thin", color: { rgb: "E0E0E0" } }
            }
        };

        for (let key in ws) {
            if (key[0] === '!') continue;
            const cell = ws[key];
            const rowNum = parseInt(key.replace(/[^0-9]/g, ''));
            if (rowNum === 1) {
                cell.s = headerStyle;
            } else {
                cell.s = dataStyle;
                if (key.startsWith('A')) {
                    cell.s = { ...dataStyle, alignment: { vertical: "middle", horizontal: "center" } };
                }
            }
        }

        const wb = XLSX.utils.book_new();
        XLSX.utils.book_append_sheet(wb, ws, "Template Matriks Bobot");
        XLSX.writeFile(wb, "template_matriks_bobot.xlsx");
    });

    $(document).on('click', '.btn-import-bobot-assesment', function() {
        const fileInput = $('#file_import_bobot_assesment')[0];
        if (fileInput.files.length === 0) {
            showAlert('modalBobotAssesment', 'danger', 'Silakan pilih file terlebih dahulu.');
            return;
        }

        const file = fileInput.files[0];
        const reader = new FileReader();
        reader.onload = function(e) {
            try {
                const data = new Uint8Array(e.target.result);
                const workbook = XLSX.read(data, { type: 'array' });
                const firstSheetName = workbook.SheetNames[0];
                const worksheet = workbook.Sheets[firstSheetName];
                const rows = XLSX.utils.sheet_to_json(worksheet, { header: 1 });
                
                if (rows.length < 2) {
                    showAlert('modalBobotAssesment', 'danger', 'File kosong atau tidak lengkap.');
                    return;
                }

                // Header baris pertama Excel: ["Assessment", "[CPMK-1] Sub-1.1", "[CPMK-1] Sub-1.2", ...]
                const fileHeaders = rows[0].slice(1).map(h => h.toString().trim());

                // Buat mapping: label unik → index kolom input di tabel
                // Gunakan data-sub-label dari th.sub-cpmk-header (BUKAN text matching)
                const labelToColIndex = {};
                $('#tblBobotAssesmentMatrix thead tr:last th.sub-cpmk-header').each(function(idx) {
                    const label = ($(this).data('sub-label') || '').toString().trim();
                    if (label) labelToColIndex[label] = idx;
                });

                let appliedCount = 0;
                for (let i = 1; i < rows.length; i++) {
                    const row = rows[i];
                    if (!row || !row[0]) continue;
                    const assessmentName = row[0].toString().trim();
                    
                    let $rowEl = null;
                    $('#tblBobotAssesmentMatrix tbody tr').each(function() {
                        if ($(this).find('td:first').text().trim() === assessmentName) {
                            $rowEl = $(this);
                        }
                    });

                    if (!$rowEl) continue;

                    for (let j = 0; j < fileHeaders.length; j++) {
                        const headerLabel = fileHeaders[j];
                        const cellVal = parseFloat(row[j + 1]) || 0;

                        // Match by unique label (data-sub-label)
                        const colIndex = labelToColIndex.hasOwnProperty(headerLabel)
                            ? labelToColIndex[headerLabel]
                            : -1;

                        if (colIndex === -1) continue;

                        const $input = $rowEl.find('.input-matrix-bobot').eq(colIndex);
                        if ($input.length) {
                            $input.val(cellVal > 0 ? cellVal : '');
                            appliedCount++;
                        }
                    }
                }

                calculateAllTotals();
                showAlert('modalBobotAssesment', 'success', `Berhasil memuat ${appliedCount} nilai bobot ke tabel matriks di bawah. Klik tombol "Simpan Matriks Bobot" di bawah untuk menyimpannya ke database.`);
                fileInput.value = '';
            } catch (err) {
                console.error(err);
                showAlert('modalBobotAssesment', 'danger', 'Gagal membaca file matriks.');
            }
        };
        reader.readAsArrayBuffer(file);
    });

    // D. BOBOT CPL IMPORT & TEMPLATE (Generates native CPL matrix template and parses it client-side)
    $(document).on('click', '.download-template-bobot-cpl', function() {
        const cplHeaders = [];
        $('#tblBobotCPLMatrix thead tr:last th').each(function() {
            const text = $(this).find('small').text().trim();
            if (text) cplHeaders.push(text);
        });

        if (cplHeaders.length === 0) {
            alert('Tidak dapat mengunduh template: Data CPL kosong.');
            return;
        }

        const headers = ["CPMK", ...cplHeaders];
        const rows = [headers];

        $('#tblBobotCPLMatrix tbody tr').each(function() {
            const rowName = $(this).find('td:first').text().trim();
            const cols = cplHeaders.map(() => 0);
            rows.push([rowName, ...cols]);
        });

        const ws = XLSX.utils.aoa_to_sheet(rows);
        ws['!cols'] = [{ wch: 25 }, ...cplHeaders.map(() => ({ wch: 15 }))];

        // Apply styles to Bobot CPL template cells
        const headerStyle = {
            fill: { fgColor: { rgb: "2980B9" } },
            font: { name: "Segoe UI", sz: 11, bold: true, color: { rgb: "FFFFFF" } },
            alignment: { vertical: "middle", horizontal: "center" },
            border: {
                top: { style: "thin", color: { rgb: "BDC3C7" } },
                left: { style: "thin", color: { rgb: "BDC3C7" } },
                bottom: { style: "medium", color: { rgb: "2C3E50" } },
                right: { style: "thin", color: { rgb: "BDC3C7" } }
            }
        };

        const dataStyle = {
            font: { name: "Segoe UI", sz: 10 },
            alignment: { vertical: "middle", horizontal: "left" },
            border: {
                top: { style: "thin", color: { rgb: "E0E0E0" } },
                left: { style: "thin", color: { rgb: "E0E0E0" } },
                bottom: { style: "thin", color: { rgb: "E0E0E0" } },
                right: { style: "thin", color: { rgb: "E0E0E0" } }
            }
        };

        for (let key in ws) {
            if (key[0] === '!') continue;
            const cell = ws[key];
            const rowNum = parseInt(key.replace(/[^0-9]/g, ''));
            if (rowNum === 1) {
                cell.s = headerStyle;
            } else {
                cell.s = dataStyle;
                if (key.startsWith('A')) {
                    cell.s = { ...dataStyle, alignment: { vertical: "middle", horizontal: "center" } };
                }
            }
        }

        const wb = XLSX.utils.book_new();
        XLSX.utils.book_append_sheet(wb, ws, "Template Bobot CPL");
        XLSX.writeFile(wb, "template_bobot_cpl.xlsx");
    });

    $(document).on('click', '.btn-import-bobot-cpl', function() {
        const fileInput = $('#file_import_bobot_cpl')[0];
        if (fileInput.files.length === 0) {
            showAlert('modalBobotCPL', 'danger', 'Silakan pilih file terlebih dahulu.');
            return;
        }

        const file = fileInput.files[0];
        const reader = new FileReader();
        reader.onload = function(e) {
            try {
                const data = new Uint8Array(e.target.result);
                const workbook = XLSX.read(data, { type: 'array' });
                const firstSheetName = workbook.SheetNames[0];
                const worksheet = workbook.Sheets[firstSheetName];
                const rows = XLSX.utils.sheet_to_json(worksheet, { header: 1 });
                
                if (rows.length < 2) {
                    showAlert('modalBobotCPL', 'danger', 'File kosong atau tidak lengkap.');
                    return;
                }

                const fileHeaders = rows[0].slice(1).map(h => h.toString().trim());
                
                let appliedCount = 0;
                for (let i = 1; i < rows.length; i++) {
                    const row = rows[i];
                    if (!row || !row[0]) continue;
                    const cpmkCode = row[0].toString().trim();
                    
                    let $rowEl = null;
                    $('#tblBobotCPLMatrix tbody tr').each(function() {
                        if ($(this).find('td:first').text().trim() === cpmkCode) {
                            $rowEl = $(this);
                        }
                    });

                    if (!$rowEl) continue;

                    for (let j = 0; j < fileHeaders.length; j++) {
                        const cplCode = fileHeaders[j];
                        const cellVal = parseFloat(row[j + 1]) || 0;

                        let colIndex = -1;
                        $('#tblBobotCPLMatrix thead tr:last th').each(function(index) {
                            if ($(this).find('small').text().trim() === cplCode) {
                                colIndex = index;
                            }
                        });

                        if (colIndex === -1) continue;

                        const $input = $rowEl.find('.input-matrix-bobot-cpl').eq(colIndex);
                        if ($input.length) {
                            $input.val(cellVal > 0 ? cellVal : '');
                            appliedCount++;
                        }
                    }
                }

                calculateCplTotals();
                showAlert('modalBobotCPL', 'success', `Berhasil memuat ${appliedCount} nilai bobot ke tabel matriks di bawah. Klik tombol "Simpan Matriks Bobot CPL" di bawah untuk menyimpannya ke database.`);
                fileInput.value = '';
            } catch (err) {
                console.error(err);
                showAlert('modalBobotCPL', 'danger', 'Gagal membaca file matriks.');
            }
        };
        reader.readAsArrayBuffer(file);
    });
});
</script>
@endsection
