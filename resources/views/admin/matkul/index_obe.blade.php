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
                    <h4 class="card-title">Data Mata Kuliah (Pengaturan Parameter OBE)</h4>
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <div>
                            <span class="text-muted"><i class="fas fa-info-circle"></i> Silakan klik tombol pada baris mata kuliah untuk mengonfigurasi parameter OBE secara langsung via Pop-up.</span>
                        </div>
                        <form method="GET" action="{{ route('matkul.index') }}" class="d-flex align-items-center" style="gap: 8px;">
                            <input type="hidden" name="mode" value="obe">
                            <select name="id_prodi" class="form-control form-control-sm" style="min-width: 180px;" onchange="this.form.submit()">
                                <option value="">-- Semua Prodi --</option>
                                @foreach($prodi as $p)
                                    <option value="{{ $p->ID_PRODI }}" {{ request('id_prodi') == $p->ID_PRODI ? 'selected' : '' }}>{{ $p->NAMA_PRODI }}</option>
                                @endforeach
                            </select>
                            <input type="text" name="search" class="form-control form-control-sm" placeholder="Cari Kode atau Nama MK..." value="{{ request('search') }}">
                            <button type="submit" class="btn btn-rounded btn-primary btn-sm">Cari</button>
                        </form>
                    </div>
                    <div class="table-responsive">
                        <table class="table table-bordered">
                            <thead>
                                <tr class="bg-light">
                                    <th width="5%">No.</th>
                                    <th width="15%">Kode Mata Kuliah</th>
                                    <th>Nama Mata Kuliah</th>
                                    <th width="8%">SKS</th>
                                    <th width="15%">Prodi</th>
                                    <th width="15%">Kurikulum</th>
                                    <th width="35%">Pengaturan OBE</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($data as $item)
                                <tr>
                                    <td>{{ $loop->iteration + ($data->currentPage() - 1) * $data->perPage() }}</td>
                                    <td><strong>{{ $item->kode_mk }}</strong></td>
                                    <td>{{ $item->nama_mk }}</td>
                                    <td>{{ $item->sks }}</td>
                                    <td>{{ $item->prodis->NAMA_PRODI ?? 'Prodi tidak ditemukan' }}</td>
                                    <td>{{ $item->kurikulums->NAMA_KURIKULUM ?? 'Kurikulum tidak ditemukan' }}</td>
                                    <td>
                                        <div class="d-flex flex-wrap" style="gap: 5px;">
                                            <button type="button" class="btn btn-sm btn-danger text-white btn-manage-cpmk" 
                                                data-id="{{ $item->id }}" 
                                                data-kode="{{ $item->kode_mk }}" 
                                                data-nama="{{ $item->nama_mk }}" 
                                                data-prodi-id="{{ $item->id_prodi }}"
                                                data-prodi-name="{{ $item->prodis->NAMA_PRODI ?? '' }}">CPMK</button>
                                            
                                            <button type="button" class="btn btn-sm btn-warning text-white btn-manage-assesment" 
                                                data-id="{{ $item->id }}" 
                                                data-kode="{{ $item->kode_mk }}" 
                                                data-nama="{{ $item->nama_mk }}" 
                                                data-prodi-id="{{ $item->id_prodi }}"
                                                data-prodi-name="{{ $item->prodis->NAMA_PRODI ?? '' }}">Assesment</button>
                                            
                                            <button type="button" class="btn btn-sm btn-success text-white btn-manage-bobot-assesment" 
                                                data-id="{{ $item->id }}" 
                                                data-kode="{{ $item->kode_mk }}" 
                                                data-nama="{{ $item->nama_mk }}" 
                                                data-prodi-id="{{ $item->id_prodi }}"
                                                data-prodi-name="{{ $item->prodis->NAMA_PRODI ?? '' }}">Bobot Assesment</button>
                                            
                                            <button type="button" class="btn btn-sm btn-info text-white btn-manage-bobot-cpl" 
                                                data-id="{{ $item->id }}" 
                                                data-kode="{{ $item->kode_mk }}" 
                                                data-nama="{{ $item->nama_mk }}" 
                                                data-prodi-id="{{ $item->id_prodi }}"
                                                data-prodi-name="{{ $item->prodis->NAMA_PRODI ?? '' }}">Bobot CPL</button>
                                        </div>
                                    </td>
                                </tr>
                                @empty
                                <tr>
                                    <td colspan="7" class="text-center text-muted">Data mata kuliah tidak ditemukan.</td>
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
        <div class="modal-content">
            <div class="modal-header bg-danger text-white">
                <h5 class="modal-title font-weight-bold">Pengaturan CPMK - <span class="lbl-matkul"></span></h5>
                <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <!-- Info Header Matkul (Sesuai PDF Hal 10) -->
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
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="d-flex justify-content-between align-items-center mb-3 no-print">
                    <a href="{{ route('cpmk.download_template') }}" class="btn btn-sm btn-outline-danger btn-rounded"><i class="fas fa-download"></i> Unduh Template CPMK</a>
                    <div class="alert-placeholder w-75 mb-0 ml-2"></div>
                </div>

                <div class="row">
                    <!-- Form Input CPMK -->
                    <div class="col-md-5 border-right">
                        <h6 class="font-weight-bold mb-3 text-danger"><i class="fas fa-plus"></i> Tambah CPMK Baru</h6>
                        <form id="formCPMK">
                            <input type="hidden" name="id_cpmk" id="cpmk_id_matkul">
                            <input type="hidden" name="program_id" id="cpmk_program_id">
                            <div class="form-group mb-2">
                                <label class="small font-weight-bold">Kode CPMK</label>
                                <input type="text" name="kode_cpmk" class="form-control form-control-sm" placeholder="Contoh: CPMK-1" required>
                            </div>
                            <div class="form-group mb-3">
                                <label class="small font-weight-bold">Deskripsi Capaian</label>
                                <textarea name="deskripsi" class="form-control form-control-sm" rows="3" placeholder="Deskripsi kompetensi..." required></textarea>
                            </div>
                            <button type="submit" class="btn btn-sm btn-danger btn-block"><i class="fas fa-save"></i> Simpan CPMK</button>
                        </form>
                    </div>
                    <!-- Tabel CPMK Saat Ini -->
                    <div class="col-md-7">
                        <h6 class="font-weight-bold mb-3 text-dark"><i class="fas fa-list"></i> Daftar CPMK Aktif</h6>
                        <div class="table-responsive" style="max-height: 300px; overflow-y: auto;">
                            <table class="table table-sm table-bordered" id="tblCPMK">
                                <thead class="bg-light">
                                    <tr>
                                        <th>Kode</th>
                                        <th>Deskripsi</th>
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
<!-- 2. MODAL ASSESSMENT -->
<!-- ========================================== -->
<div class="modal fade" id="modalAssesment" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header bg-warning text-white">
                <h5 class="modal-title font-weight-bold">Pengaturan Assesment - <span class="lbl-matkul"></span></h5>
                <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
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
                                </table>
                            </div>
                        </div>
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
                            <div class="form-group mb-2">
                                <label class="small font-weight-bold">Nama Assesment (Ujian/Tugas)</label>
                                <input type="text" name="nama_assesment" class="form-control form-control-sm" placeholder="Contoh: UTS, UAS, Tugas 1" required>
                            </div>
                            <div class="form-group mb-3">
                                <label class="small font-weight-bold">Bobot Penilaian (%)</label>
                                <input type="number" name="bobot" step="0.01" min="0" max="100" class="form-control form-control-sm" placeholder="Contoh: 30" required>
                            </div>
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
                                        <th class="text-center">Bobot</th>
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
                <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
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
                                </table>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="alert-placeholder"></div>
                <div class="row">
                    <!-- Form Input Bobot Assessment -->
                    <div class="col-md-5 border-right">
                        <h6 class="font-weight-bold mb-3 text-success"><i class="fas fa-link"></i> Petakan Ujian ke Sub CPMK</h6>
                        <form id="formBobotAssesment">
                            <input type="hidden" name="program_id" id="bobot_assesment_program_id">
                            <div class="form-group mb-2">
                                <label class="small font-weight-bold">Pilih Assesment (Ujian/Tugas)</label>
                                <select name="id_assesment" id="opt_bobot_assesment" class="form-control form-control-sm" required>
                                    <!-- Dinamis -->
                                </select>
                            </div>
                            <div class="form-group mb-2">
                                <label class="small font-weight-bold">Pilih Sub CPMK yang Diukur</label>
                                <select name="id_sub_cpmk" id="opt_bobot_sub_cpmk" class="form-control form-control-sm" required>
                                    <!-- Dinamis -->
                                </select>
                            </div>
                            <div class="form-group mb-3">
                                <label class="small font-weight-bold">Bobot Pengaruh terhadap Sub CPMK (%)</label>
                                <input type="number" name="bobot" step="0.01" min="0" max="100" class="form-control form-control-sm" placeholder="Contoh: 100" required>
                            </div>
                            <button type="submit" class="btn btn-sm btn-success btn-block"><i class="fas fa-save"></i> Simpan Relasi</button>
                        </form>
                    </div>
                    <!-- Tabel Bobot Assessment Saat Ini -->
                    <div class="col-md-7">
                        <h6 class="font-weight-bold mb-3 text-dark"><i class="fas fa-list"></i> Matriks Bobot Aktif</h6>
                        <div class="table-responsive" style="max-height: 300px; overflow-y: auto;">
                            <table class="table table-sm table-bordered" id="tblBobotAssesment">
                                <thead class="bg-light">
                                    <tr>
                                        <th>Assesment</th>
                                        <th>Sub CPMK</th>
                                        <th class="text-center">Bobot</th>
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
<!-- 4. MODAL BOBOT CPL (CPMK - CPL MAPPING) -->
<!-- ========================================== -->
<div class="modal fade" id="modalBobotCPL" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header bg-info text-white">
                <h5 class="modal-title font-weight-bold">Bobot CPL (CPMK - CPL) - <span class="lbl-matkul"></span></h5>
                <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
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
                                </table>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="alert-placeholder"></div>
                <div class="row">
                    <!-- Form Input Bobot CPL -->
                    <div class="col-md-5 border-right">
                        <h6 class="font-weight-bold mb-3 text-info"><i class="fas fa-link"></i> Petakan CPMK ke CPL Prodi</h6>
                        <form id="formBobotCPL">
                            <input type="hidden" name="program_id" id="bobot_cpl_program_id">
                            <input type="hidden" name="id_matkul" id="bobot_cpl_id_matkul">
                            <div class="form-group mb-2">
                                <label class="small font-weight-bold">Pilih CPMK</label>
                                <select name="id_cpmk" id="opt_bobot_cpmk" class="form-control form-control-sm" required>
                                    <!-- Dinamis -->
                                </select>
                            </div>
                            <div class="form-group mb-2">
                                <label class="small font-weight-bold">Pilih CPL yang Diturunkan</label>
                                <select name="id_cpl" id="opt_bobot_cpl" class="form-control form-control-sm" required>
                                    <!-- Dinamis -->
                                </select>
                            </div>
                            <div class="form-group mb-3">
                                <label class="small font-weight-bold">Bobot CPMK terhadap CPL (%)</label>
                                <input type="number" name="bobot" step="0.01" min="0" max="100" class="form-control form-control-sm" placeholder="Contoh: 50" required>
                            </div>
                            <button type="submit" class="btn btn-sm btn-info btn-block"><i class="fas fa-save"></i> Simpan Relasi</button>
                        </form>
                    </div>
                    <!-- Tabel Bobot CPL Saat Ini -->
                    <div class="col-md-7">
                        <h6 class="font-weight-bold mb-3 text-dark"><i class="fas fa-list"></i> Matriks CPMK-CPL Aktif</h6>
                        <div class="table-responsive" style="max-height: 300px; overflow-y: auto;">
                            <table class="table table-sm table-bordered" id="tblBobotCPL">
                                <thead class="bg-light">
                                    <tr>
                                        <th>CPMK</th>
                                        <th>CPL</th>
                                        <th class="text-center">Bobot</th>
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
    function populateMetadataHeaders(modalId, kode, nama, prodi) {
        $(`#${modalId} .lbl-info-kodemk`).text(kode);
        $(`#${modalId} .lbl-info-namamk`).text(nama);
        $(`#${modalId} .lbl-info-prodi`).text(prodi);
    }

    // -------------------------------------------------------------
    // 1. DYNAMIC AJAX LOGIC FOR CPMK MODAL
    // -------------------------------------------------------------
    $('.btn-manage-cpmk').on('click', function() {
        const matkulId = $(this).data('id');
        const matkulKode = $(this).data('kode');
        const matkulNama = $(this).data('nama');
        const prodiId = $(this).data('prodi-id');
        const prodiName = $(this).data('prodi-name');

        $('#modalCPMK .lbl-matkul').text(`${matkulKode} - ${matkulNama}`);
        populateMetadataHeaders('modalCPMK', matkulKode, matkulNama, prodiName);
        
        $('#cpmk_id_matkul').val(matkulId);
        $('#cpmk_program_id').val(prodiId);
        $('#modalCPMK .alert-placeholder').empty();
        $('#formCPMK')[0].reset();

        loadCPMKTable(matkulId);
        $('#modalCPMK').modal('show');
    });

    function loadCPMKTable(matkulId) {
        $('#tblCPMK tbody').html('<tr><td colspan="3" class="text-center">Memuat...</td></tr>');
        $.get(`/get-cpmk-by-matkul/${matkulId}`, function(response) {
            let rows = '';
            if(response.length === 0) {
                rows = '<tr><td colspan="3" class="text-center text-muted">Belum ada data CPMK.</td></tr>';
            } else {
                response.forEach((item, index) => {
                    rows += `<tr>
                        <td><strong>${item.kode_cpmk}</strong></td>
                        <td>${item.deskripsi}</td>
                        <td class="text-center">
                            <button type="button" class="btn btn-xs btn-danger btn-del-cpmk" data-id="${item.id}"><i class="fas fa-trash-alt"></i></button>
                        </td>
                    </tr>`;
                });
            }
            $('#tblCPMK tbody').html(rows);
        });
    }

    $('#formCPMK').on('submit', function(e) {
        e.preventDefault();
        const matkulId = $('#cpmk_id_matkul').val();
        $.ajax({
            url: '/cpmk',
            type: 'POST',
            data: $(this).serialize(),
            success: function(response) {
                showAlert('modalCPMK', 'success', response.message);
                $('#formCPMK')[0].reset();
                $('#cpmk_id_matkul').val(matkulId);
                loadCPMKTable(matkulId);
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
        $.ajax({
            url: `/cpmk/${id}`,
            type: 'DELETE',
            success: function(response) {
                showAlert('modalCPMK', 'success', response.message);
                loadCPMKTable(matkulId);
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

        $('#modalAssesment .lbl-matkul').text(`${matkulKode} - ${matkulNama}`);
        populateMetadataHeaders('modalAssesment', matkulKode, matkulNama, prodiName);

        $('#assesment_id_matkul').val(matkulId);
        $('#assesment_program_id').val(prodiId);
        $('#modalAssesment .alert-placeholder').empty();
        $('#formAssesment')[0].reset();

        loadAssesmentTable(matkulId);
        $('#modalAssesment').modal('show');
    });

    function loadAssesmentTable(matkulId) {
        $('#tblAssesment tbody').html('<tr><td colspan="3" class="text-center">Memuat...</td></tr>');
        $.get(`/get-assesment-by-matkul/${matkulId}`, function(response) {
            let rows = '';
            if(response.length === 0) {
                rows = '<tr><td colspan="3" class="text-center text-muted">Belum ada data Assesment.</td></tr>';
            } else {
                response.forEach(item => {
                    rows += `<tr>
                        <td>${item.nama_assesment}</td>
                        <td class="text-center">${item.bobot}%</td>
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
        $.ajax({
            url: '/assesment',
            type: 'POST',
            data: $(this).serialize(),
            success: function(response) {
                showAlert('modalAssesment', 'success', response.message);
                $('#formAssesment')[0].reset();
                $('#assesment_id_matkul').val(matkulId);
                loadAssesmentTable(matkulId);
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
        $.ajax({
            url: `/assesment/${id}`,
            type: 'DELETE',
            success: function(response) {
                showAlert('modalAssesment', 'success', response.message);
                loadAssesmentTable(matkulId);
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

        $('#modalBobotAssesment').data('matkul-id', matkulId);
        $('#modalBobotAssesment .lbl-matkul').text(`${matkulKode} - ${matkulNama}`);
        populateMetadataHeaders('modalBobotAssesment', matkulKode, matkulNama, prodiName);

        $('#bobot_assesment_program_id').val(prodiId);
        $('#modalBobotAssesment .alert-placeholder').empty();
        $('#formBobotAssesment')[0].reset();

        // Load Select Options via AJAX
        $('#opt_bobot_assesment').html('<option value="">Memuat Assessment...</option>');
        $('#opt_bobot_sub_cpmk').html('<option value="">Memuat Sub CPMK...</option>');

        // Fetch Assessments
        $.get(`/get-assesment-by-matkul/${matkulId}`, function(response) {
            let opts = '<option value="">Pilih Assesment</option>';
            if (response.length === 0) {
                opts = '<option value="">[PENTING] Belum ada Assessment. Tambahkan dahulu di modal Assessment</option>';
            } else {
                response.forEach(item => {
                    opts += `<option value="${item.id}">${item.nama_assesment} (Bobot: ${item.bobot}%)</option>`;
                });
            }
            $('#opt_bobot_assesment').html(opts);
        });

        // Fetch Sub-CPMKs (using our new custom helper route)
        $.get(`/get-subcpmk-by-matkul/${matkulId}`, function(response) {
            let opts = '<option value="">Pilih Sub CPMK</option>';
            if (response.length === 0) {
                opts = '<option value="">[PENTING] Belum ada Sub CPMK. Tambahkan dahulu di menu 5. Sub CPMK</option>';
            } else {
                response.forEach(item => {
                    opts += `<option value="${item.id}">[${item.cpmks ? item.cpmks.kode_cpmk : ''}] ${item.kode_sub_cpmk}</option>`;
                });
            }
            $('#opt_bobot_sub_cpmk').html(opts);
        });

        loadBobotAssesmentTable(matkulId);
        $('#modalBobotAssesment').modal('show');
    });

    function loadBobotAssesmentTable(matkulId) {
        $('#tblBobotAssesment tbody').html('<tr><td colspan="4" class="text-center">Memuat...</td></tr>');
        $.get(`/get-bobot-assesment-by-matkul/${matkulId}`, function(response) {
            let rows = '';
            if(response.length === 0) {
                rows = '<tr><td colspan="4" class="text-center text-muted">Belum ada matrik bobot assessment.</td></tr>';
            } else {
                response.forEach(item => {
                    const assesmentName = item.assesments ? item.assesments.nama_assesment : '-';
                    const cpmkKode = (item.subcpmks && item.subcpmks.cpmks) ? item.subcpmks.cpmks.kode_cpmk : '';
                    const subcpmkKode = item.subcpmks ? item.subcpmks.kode_sub_cpmk : '-';
                    
                    rows += `<tr>
                        <td>${assesmentName}</td>
                        <td>[${cpmkKode}] ${subcpmkKode}</td>
                        <td class="text-center">${item.bobot}%</td>
                        <td class="text-center">
                            <button type="button" class="btn btn-xs btn-danger btn-del-bobot-assesment" data-id="${item.id}"><i class="fas fa-trash-alt"></i></button>
                        </td>
                    </tr>`;
                });
            }
            $('#tblBobotAssesment tbody').html(rows);
        });
    }

    $('#formBobotAssesment').on('submit', function(e) {
        e.preventDefault();
        const currentMatkulId = $('#modalBobotAssesment').data('matkul-id');

        $.ajax({
            url: '/bobot_assesment',
            type: 'POST',
            data: $(this).serialize(),
            success: function(response) {
                showAlert('modalBobotAssesment', 'success', response.message);
                $('#formBobotAssesment')[0].reset();
                loadBobotAssesmentTable(currentMatkulId);
            },
            error: function(xhr) {
                if (xhr.status === 422) {
                    showErrors('modalBobotAssesment', xhr.responseJSON.errors);
                } else {
                    showAlert('modalBobotAssesment', 'danger', 'Gagal menyimpan relasi bobot.');
                }
            }
        });
    });

    $(document).on('click', '.btn-del-bobot-assesment', function() {
        if(!confirm('Hapus relasi bobot ini?')) return;
        const id = $(this).data('id');
        const currentMatkulId = $('#modalBobotAssesment').data('matkul-id');
        $.ajax({
            url: `/bobot_assesment/${id}`,
            type: 'DELETE',
            success: function(response) {
                showAlert('modalBobotAssesment', 'success', response.message);
                loadBobotAssesmentTable(currentMatkulId);
            },
            error: function() {
                showAlert('modalBobotAssesment', 'danger', 'Gagal menghapus relasi bobot.');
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

        $('#modalBobotCPL').data('matkul-id', matkulId);
        $('#modalBobotCPL .lbl-matkul').text(`${matkulKode} - ${matkulNama}`);
        populateMetadataHeaders('modalBobotCPL', matkulKode, matkulNama, prodiName);

        $('#bobot_cpl_program_id').val(prodiId);
        $('#bobot_cpl_id_matkul').val(matkulId);
        $('#modalBobotCPL .alert-placeholder').empty();
        $('#formBobotCPL')[0].reset();

        // Load Select Options via AJAX
        $('#opt_bobot_cpmk').html('<option value="">Memuat CPMK...</option>');
        $('#opt_bobot_cpl').html('<option value="">Memuat CPL...</option>');

        // Fetch CPMKs
        $.get(`/get-cpmk-by-matkul/${matkulId}`, function(response) {
            let opts = '<option value="">Pilih CPMK</option>';
            if (response.length === 0) {
                opts = '<option value="">[PENTING] Belum ada CPMK. Tambahkan dahulu di modal CPMK</option>';
            } else {
                response.forEach(item => {
                    opts += `<option value="${item.id}">${item.kode_cpmk} - ${item.deskripsi}</option>`;
                });
            }
            $('#opt_bobot_cpmk').html(opts);
        });

        // Fetch CPLs
        $.get(`/get-cpl-by-prodi/${prodiId}`, function(response) {
            let opts = '<option value="">Pilih CPL</option>';
            if (response.length === 0) {
                opts = '<option value="">[PENTING] Belum ada CPL. Hubungi Admin untuk input CPL prodi</option>';
            } else {
                response.forEach(item => {
                    opts += `<option value="${item.id}">${item.kode_cpl ? item.kode_cpl : item.id_pl} - ${item.deskripsi_cpl}</option>`;
                });
            }
            $('#opt_bobot_cpl').html(opts);
        });

        loadBobotCPLTable(matkulId);
        $('#modalBobotCPL').modal('show');
    });

    function loadBobotCPLTable(matkulId) {
        $('#tblBobotCPL tbody').html('<tr><td colspan="4" class="text-center">Memuat...</td></tr>');
        $.get(`/get-cpmkcpl-by-matkul/${matkulId}`, function(response) {
            let rows = '';
            if(response.length === 0) {
                rows = '<tr><td colspan="4" class="text-center text-muted">Belum ada pemetaan CPMK ke CPL.</td></tr>';
            } else {
                response.forEach(item => {
                    const cpmkKode = item.cpmks ? item.cpmks.kode_cpmk : '-';
                    const cplKode = item.cpls ? (item.cpls.kode_cpl ? item.cpls.kode_cpl : item.cpls.id_pl) : '-';
                    rows += `<tr>
                        <td><strong>${cpmkKode}</strong></td>
                        <td>${cplKode}</td>
                        <td class="text-center">${item.bobot}%</td>
                        <td class="text-center">
                            <button type="button" class="btn btn-xs btn-danger btn-del-bobot-cpl" data-id="${item.id}"><i class="fas fa-trash-alt"></i></button>
                        </td>
                    </tr>`;
                });
            }
            $('#tblBobotCPL tbody').html(rows);
        });
    }

    $('#formBobotCPL').on('submit', function(e) {
        e.preventDefault();
        const matkulId = $('#bobot_cpl_id_matkul').val();
        $.ajax({
            url: '/cpmkcpl',
            type: 'POST',
            data: $(this).serialize(),
            success: function(response) {
                showAlert('modalBobotCPL', 'success', response.message);
                $('#formBobotCPL')[0].reset();
                $('#bobot_cpl_id_matkul').val(matkulId);
                loadBobotCPLTable(matkulId);
            },
            error: function(xhr) {
                if (xhr.status === 422) {
                    showErrors('modalBobotCPL', xhr.responseJSON.errors);
                } else {
                    showAlert('modalBobotCPL', 'danger', 'Gagal menyimpan relasi CPMK-CPL.');
                }
            }
        });
    });

    $(document).on('click', '.btn-del-bobot-cpl', function() {
        if(!confirm('Hapus pemetaan CPMK-CPL ini?')) return;
        const id = $(this).data('id');
        const matkulId = $('#bobot_cpl_id_matkul').val();
        $.ajax({
            url: `/cpmkcpl/${id}`,
            type: 'DELETE',
            success: function(response) {
                showAlert('modalBobotCPL', 'success', response.message);
                loadBobotCPLTable(matkulId);
            },
            error: function() {
                showAlert('modalBobotCPL', 'danger', 'Gagal menghapus pemetaan CPMK-CPL.');
            }
        });
    });
});
</script>
@endsection
