@extends('layout.home')
@section('inti')
<style>
    /* Styling tabel Data Tahun Akademik persis SIAKAD */
    .table-tahun-akademik {
        border-collapse: separate;
        border-spacing: 0;
        width: 100%;
        background-color: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 6px;
        overflow: hidden;
    }
    .table-tahun-akademik thead th {
        background-color: #2b3040 !important;
        color: #ffffff !important;
        font-weight: 700;
        font-size: 0.85rem;
        letter-spacing: 0.5px;
        padding: 12px 16px;
        border: none;
        vertical-align: middle;
        text-transform: uppercase;
    }
    .table-tahun-akademik tbody tr:nth-child(even) {
        background-color: #ffffff;
    }
    .table-tahun-akademik tbody tr:nth-child(odd) {
        background-color: #e8f8f9;
    }
    .table-tahun-akademik tbody tr:hover {
        background-color: #d8f3f5 !important;
    }
    .table-tahun-akademik td {
        padding: 12px 16px;
        vertical-align: middle;
        font-size: 0.9rem;
        color: #2d3748;
        border-top: 1px solid #edf2f7;
    }
    .badge-status-aktif {
        background-color: #198754 !important;
        color: #ffffff !important;
        font-weight: 700;
        padding: 5px 14px;
        border-radius: 20px;
        font-size: 0.78rem;
        display: inline-block;
    }
    .badge-status-inaktif {
        background-color: #dc3545 !important;
        color: #ffffff !important;
        font-weight: 700;
        padding: 5px 14px;
        border-radius: 20px;
        font-size: 0.78rem;
        display: inline-block;
    }
    .badge-status-pmb {
        background-color: #0dcaf0 !important;
        color: #ffffff !important;
        font-weight: 700;
        padding: 5px 14px;
        border-radius: 20px;
        font-size: 0.78rem;
        display: inline-block;
    }
    .btn-action-edit {
        background-color: #f59e0b;
        border-color: #f59e0b;
        color: #ffffff !important;
        border-radius: 4px;
        padding: 4px 10px;
        transition: all 0.2s;
    }
    .btn-action-edit:hover {
        background-color: #d97706;
        border-color: #d97706;
    }
    .btn-action-info {
        background-color: #06b6d4;
        border-color: #06b6d4;
        color: #ffffff !important;
        border-radius: 4px;
        padding: 4px 10px;
        transition: all 0.2s;
    }
    .btn-action-info:hover {
        background-color: #0891b2;
        border-color: #0891b2;
    }
    .control-panel-bar {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 8px;
        padding: 14px 18px;
        margin-bottom: 20px;
        box-shadow: 0 2px 6px rgba(0,0,0,0.03);
    }
</style>

<div class="container-fluid px-3 pt-3">
    <!-- Header Page: Title & Action Buttons -->
    <div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between mb-3 pb-2 border-bottom">
        <div>
            <h2 class="font-weight-bold text-dark mb-1" style="font-size: 1.75rem;">Data Tahun Akademik</h2>
            <p class="text-muted small mb-0">Manajemen periode tahun akademik aktif & parameter pengisian nilai sistem OBE.</p>
        </div>
        <div class="mt-3 mt-md-0 d-flex align-items-center flex-wrap">
            <!-- Tombol Sinkron dari SIAKAD -->
            <form method="POST" action="{{ route('settings.store') }}" class="d-inline mr-2 my-1">
                @csrf
                <input type="hidden" name="action" value="sync_siakad">
                <button type="submit" class="btn btn-outline-primary font-weight-bold px-3 py-2 shadow-sm" style="border-radius: 6px;" title="Tarik tahun akademik & semester aktif otomatis dari REST API SIAKAD">
                    <i class="fas fa-sync-alt mr-1"></i> Sinkron dari SIAKAD
                </button>
            </form>
            <!-- Tombol Tambah Data Manual -->
            <button class="btn btn-primary font-weight-bold px-3 py-2 shadow-sm my-1" data-toggle="modal" data-target="#add_modal" style="border-radius: 6px; background-color: #0d6efd; border-color: #0d6efd;">
                <i class="fa fa-plus mr-1"></i> Tambah Data
            </button>
        </div>
    </div>

    <!-- Alert Notifikasi -->
    @if(session('success'))
        <div class="alert alert-success border-0 shadow-sm alert-dismissible fade show d-flex align-items-center mb-3" role="alert" style="border-radius: 8px; background-color: #ecfdf5; color: #065f46;">
            <i class="fas fa-check-circle fa-lg mr-2 text-success"></i>
            <div class="flex-grow-1 font-weight-bold">
                {{ session('success') }}
            </div>
            <button type="button" class="close" data-dismiss="alert" aria-label="Close" style="color: #065f46;">
                <span aria-hidden="true">&times;</span>
            </button>
        </div>
    @endif
    @if(session('error'))
        <div class="alert alert-danger border-0 shadow-sm alert-dismissible fade show d-flex align-items-center mb-3" role="alert" style="border-radius: 8px; background-color: #fef2f2; color: #991b1b;">
            <i class="fas fa-exclamation-triangle fa-lg mr-2 text-danger"></i>
            <div class="flex-grow-1 font-weight-bold">
                {{ session('error') }}
            </div>
            <button type="button" class="close" data-dismiss="alert" aria-label="Close" style="color: #991b1b;">
                <span aria-hidden="true">&times;</span>
            </button>
        </div>
    @endif

    <!-- Control Bar: Mode Sinkronisasi, Tahun Aktif, Semester & Akses Nilai -->
    <div class="control-panel-bar">
        <div class="row align-items-center">
            <!-- Kolom 1: Tahun Ajaran Aktif & Mode -->
            <div class="col-lg-5 col-12 mb-3 mb-lg-0">
                <div class="d-flex align-items-center flex-wrap">
                    <span class="text-muted small font-weight-bold mr-2 text-uppercase" style="letter-spacing: 0.5px;">TAHUN AJARAN AKTIF:</span>
                    <span class="badge px-3 py-2 font-weight-bold mr-2" style="background-color: #10b981 !important; color: #ffffff !important; font-size: 0.95rem; border-radius: 6px;">
                        <i class="fas fa-check-circle mr-1"></i> {{ $settings['aktif_tahun_ajaran'] }}
                    </span>

                    <!-- Mode Badge & Switcher -->
                    @if(($settings['mode_periode'] ?? 'otomatis') === 'otomatis')
                        <form method="POST" action="{{ route('settings.store') }}" class="d-inline">
                            @csrf
                            <input type="hidden" name="action" value="toggle_mode">
                            <input type="hidden" name="mode_periode" value="manual">
                            <button type="submit" class="btn btn-sm btn-light border py-1 px-2 font-weight-medium text-primary shadow-xs" title="Mode saat ini: Otomatis mengikuti SIAKAD. Klik untuk beralih ke Mode Manual.">
                                <i class="fas fa-bolt text-warning mr-1"></i> Mode: Otomatis (SIAKAD)
                            </button>
                        </form>
                    @else
                        <form method="POST" action="{{ route('settings.store') }}" class="d-inline">
                            @csrf
                            <input type="hidden" name="action" value="toggle_mode">
                            <input type="hidden" name="mode_periode" value="otomatis">
                            <button type="submit" class="btn btn-sm btn-light border py-1 px-2 font-weight-medium text-secondary shadow-xs" title="Mode saat ini: Manual OBE. Klik untuk beralih ke Otomatis SIAKAD.">
                                <i class="fas fa-edit text-info mr-1"></i> Mode: Manual (OBE)
                            </button>
                        </form>
                    @endif
                </div>
            </div>

            <!-- Kolom 2: Semester Aktif & Akses Nilai -->
            <div class="col-lg-7 col-12 text-lg-right">
                <div class="d-inline-flex align-items-center flex-wrap">
                    <!-- Semester Aktif Controller -->
                    <form method="POST" action="{{ route('settings.store') }}" class="d-inline-flex align-items-center mr-3 my-1">
                        @csrf
                        <input type="hidden" name="action" value="quick_semester">
                        <span class="text-muted small font-weight-bold mr-2 text-uppercase" style="letter-spacing: 0.5px;">SEMESTER AKTIF:</span>
                        <select name="aktif_semester" class="form-control form-control-sm font-weight-bold text-dark" onchange="this.form.submit()" style="border-radius: 6px; width: auto; font-size: 0.85rem; border-color: #cbd5e1; background-color: #ffffff;">
                            <option value="Ganjil" {{ $settings['aktif_semester'] == 'Ganjil' ? 'selected' : '' }}>Semester Ganjil</option>
                            <option value="Genap" {{ $settings['aktif_semester'] == 'Genap' ? 'selected' : '' }}>Semester Genap</option>
                        </select>
                    </form>

                    <!-- Akses Nilai Ujian Controller -->
                    <form method="POST" action="{{ route('settings.store') }}" class="d-inline-flex align-items-center my-1">
                        @csrf
                        <input type="hidden" name="action" value="quick_status_nilai">
                        <span class="text-muted small font-weight-bold mr-2 text-uppercase" style="letter-spacing: 0.5px;">AKSES NILAI DOSEN:</span>
                        @if($settings['status_pengisian_nilai'] == 'Buka')
                            <input type="hidden" name="status_pengisian_nilai" value="Kunci">
                            <button type="submit" class="btn btn-sm font-weight-bold shadow-sm" title="Klik untuk mengunci batas waktu pengisian nilai dosen" style="background-color: #10b981 !important; color: #ffffff !important; border-radius: 6px; border: none; padding: 6px 14px;">
                                <i class="fas fa-lock-open mr-1"></i> Dibuka (Bebas Input)
                            </button>
                        @else
                            <input type="hidden" name="status_pengisian_nilai" value="Buka">
                            <button type="submit" class="btn btn-sm font-weight-bold shadow-sm" title="Klik untuk membuka kembali akses nilai dosen" style="background-color: #ef4444 !important; color: #ffffff !important; border-radius: 6px; border: none; padding: 6px 14px;">
                                <i class="fas fa-lock mr-1"></i> Dikunci (Read-Only)
                            </button>
                        @endif
                    </form>
                </div>
            </div>
        </div>
    </div>

    <!-- Table Card Container -->
    <div class="card border-0 shadow-sm" style="border-radius: 8px;">
        <div class="card-body p-4">
            <div class="table-responsive">
                <table class="table table-tahun-akademik" id="tableTahunAkademik">
                    <thead>
                        <tr>
                            <th class="text-center" style="width: 70px;">NO</th>
                            <th>NAME</th>
                            <th class="text-center" style="width: 170px;">STATUS</th>
                            <th class="text-center" style="width: 200px;">ACTION</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($batchYears as $index => $row)
                            @php
                                $isCurrent = ($row->name === $settings['aktif_tahun_ajaran']);
                            @endphp
                            <tr>
                                <td class="text-center font-weight-bold">{{ $index + 1 }}</td>
                                <td class="font-weight-medium">
                                    <span class="font-weight-bold text-dark">{{ $row->name }}</span>
                                    @if($isCurrent)
                                        <span class="badge border ml-2 px-2 py-1 font-weight-normal small" style="background-color: #eff6ff; color: #1d4ed8; border-color: #93c5fd !important;">
                                            <i class="fas fa-star text-warning mr-1"></i> Periode Terpasang
                                        </span>
                                    @endif
                                </td>
                                <td class="text-center">
                                    @if($isCurrent || $row->status === 'Y')
                                        <span class="badge-status-aktif">Aktif</span>
                                    @elseif($row->status === 'P')
                                        <span class="badge-status-pmb">Aktif PMB</span>
                                    @else
                                        <span class="badge-status-inaktif">Tidak Aktif</span>
                                    @endif
                                </td>
                                <td class="text-center">
                                    <div class="d-inline-flex align-items-center">
                                        <!-- Tombol Cepat: Jadikan Aktif Secara Manual (jika belum aktif) -->
                                        @if(!$isCurrent)
                                            <form method="POST" action="{{ route('settings.store') }}" class="d-inline mr-1">
                                                @csrf
                                                <input type="hidden" name="action" value="set_active_manual">
                                                <input type="hidden" name="name" value="{{ $row->name }}">
                                                <button type="submit" class="btn btn-sm btn-outline-success font-weight-bold px-2 py-1" style="font-size: 0.78rem; border-radius: 4px;" title="Set tahun ini aktif di OBE secara manual">
                                                    <i class="fas fa-check mr-1"></i> Aktifkan
                                                </button>
                                            </form>
                                        @endif

                                        <!-- Tombol Edit -->
                                        <button type="button" 
                                                class="btn btn-sm btn-action-edit mr-1 btn-edit-year" 
                                                title="Edit Tahun Akademik"
                                                data-id="{{ $row->id }}"
                                                data-name="{{ $row->name }}"
                                                data-status="{{ $isCurrent ? 'Y' : $row->status }}"
                                                data-toggle="modal" 
                                                data-target="#edit_modal">
                                            <i class="fa fa-edit"></i>
                                        </button>

                                        <!-- Tombol Info/Detail -->
                                        <button type="button" 
                                                class="btn btn-sm btn-action-info btn-detail-year" 
                                                title="Detail Data"
                                                data-name="{{ $row->name }}"
                                                data-status="{{ $isCurrent ? 'Y' : $row->status }}"
                                                data-created="{{ isset($row->created_at) ? $row->created_at : '-' }}"
                                                data-updated="{{ isset($row->updated_at) ? $row->updated_at : '-' }}"
                                                data-toggle="modal" 
                                                data-target="#detail_modal">
                                            <i class="fa fa-info-circle"></i>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- ========================================== -->
<!-- MODAL 1: FORM TAMBAH TAHUN AKADEMIK        -->
<!-- ========================================== -->
<div id="add_modal" class="modal fade" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow" style="border-radius: 10px;">
            <div class="modal-header bg-primary text-white" style="border-radius: 10px 10px 0 0;">
                <h5 class="modal-title font-weight-bold text-white">
                    <i class="fa fa-plus-circle mr-1"></i> Form Tambah Tahun Akademik
                </h5>
                <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <form method="POST" action="{{ route('settings.store') }}">
                @csrf
                <input type="hidden" name="action" value="add_year">
                <div class="modal-body p-4">
                    <div class="form-group mb-3">
                        <label class="font-weight-bold text-dark mb-1">Nama Tahun Akademik</label>
                        <input type="text" name="name" class="form-control" placeholder="Contoh: 2027/2028 atau 2027/2028 PMB" required style="border-radius: 6px;">
                        <small class="text-muted">Format standar: TAHUN_AWAL/TAHUN_AKHIR</small>
                    </div>
                    <div class="form-group mb-0">
                        <label class="font-weight-bold text-dark mb-1">Status Keaktifan</label>
                        <select name="status" class="form-control" required style="border-radius: 6px;">
                            <option value="N" selected>Tidak Aktif</option>
                            <option value="Y">Aktif (Jadikan Tahun Akademik Utama)</option>
                            <option value="P">Aktif PMB</option>
                        </select>
                        <small class="text-muted">Jika memilih 'Aktif', tahun ajaran aktif sebelumnya akan otomatis digantikan.</small>
                    </div>
                </div>
                <div class="modal-footer bg-light" style="border-radius: 0 0 10px 10px;">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal" style="border-radius: 6px;">Tutup</button>
                    <button type="submit" class="btn btn-success font-weight-bold text-white" style="border-radius: 6px;">
                        <i class="fa fa-save mr-1"></i> Simpan Data
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- ========================================== -->
<!-- MODAL 2: FORM EDIT TAHUN AKADEMIK          -->
<!-- ========================================== -->
<div id="edit_modal" class="modal fade" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow" style="border-radius: 10px;">
            <div class="modal-header bg-warning text-dark" style="border-radius: 10px 10px 0 0;">
                <h5 class="modal-title font-weight-bold text-dark">
                    <i class="fa fa-edit mr-1"></i> Form Edit Tahun Akademik
                </h5>
                <button type="button" class="close text-dark" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <form method="POST" action="{{ route('settings.store') }}">
                @csrf
                <input type="hidden" name="action" value="update_year">
                <input type="hidden" name="id" id="edit_id">
                <div class="modal-body p-4">
                    <div class="form-group mb-3">
                        <label class="font-weight-bold text-dark mb-1">Nama Tahun Akademik</label>
                        <input type="text" id="edit_name" class="form-control bg-light" readonly style="border-radius: 6px; font-weight: 600;">
                    </div>
                    <div class="form-group mb-3">
                        <label class="font-weight-bold text-dark mb-1">Status Keaktifan</label>
                        <select name="status" id="edit_status" class="form-control" required style="border-radius: 6px;">
                            <option value="Y">Aktif</option>
                            <option value="N">Tidak Aktif</option>
                            <option value="P">Aktif PMB</option>
                        </select>
                        <small class="text-muted">Memilih status 'Aktif' akan menyetel tahun ini sebagai periode berjalan OBE & SIAKAD.</small>
                    </div>

                    <div class="p-3 bg-light rounded border mt-3">
                        <h6 class="font-weight-bold text-dark mb-2" style="font-size: 0.85rem;">
                            <i class="fas fa-sliders-h text-primary mr-1"></i> Parameter Tambahan OBE
                        </h6>
                        <div class="row">
                            <div class="col-6">
                                <label class="small text-muted font-weight-bold mb-1">Semester Aktif</label>
                                <select name="aktif_semester" class="form-control form-control-sm" style="border-radius: 4px;">
                                    <option value="Ganjil" {{ $settings['aktif_semester'] == 'Ganjil' ? 'selected' : '' }}>Ganjil</option>
                                    <option value="Genap" {{ $settings['aktif_semester'] == 'Genap' ? 'selected' : '' }}>Genap</option>
                                </select>
                            </div>
                            <div class="col-6">
                                <label class="small text-muted font-weight-bold mb-1">Akses Nilai Dosen</label>
                                <select name="status_pengisian_nilai" class="form-control form-control-sm" style="border-radius: 4px;">
                                    <option value="Buka" {{ $settings['status_pengisian_nilai'] == 'Buka' ? 'selected' : '' }}>Buka (Bebas Input)</option>
                                    <option value="Kunci" {{ $settings['status_pengisian_nilai'] == 'Kunci' ? 'selected' : '' }}>Kunci (Read-Only)</option>
                                </select>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer bg-light" style="border-radius: 0 0 10px 10px;">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal" style="border-radius: 6px;">Batal</button>
                    <button type="submit" class="btn btn-success font-weight-bold text-white" style="border-radius: 6px;">
                        <i class="fa fa-save mr-1"></i> Simpan Perubahan
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- ========================================== -->
<!-- MODAL 3: DETAIL TAHUN AKADEMIK             -->
<!-- ========================================== -->
<div id="detail_modal" class="modal fade" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow" style="border-radius: 10px;">
            <div class="modal-header bg-info text-white" style="border-radius: 10px 10px 0 0;">
                <h5 class="modal-title font-weight-bold text-white">
                    <i class="fa fa-info-circle mr-1"></i> Data Tahun Akademik: <span id="detail_name_title"></span>
                </h5>
                <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body p-4">
                <table class="table table-bordered mb-0">
                    <tr>
                        <th class="bg-light" style="width: 40%;">Tahun Akademik</th>
                        <td id="detail_name" class="font-weight-bold"></td>
                    </tr>
                    <tr>
                        <th class="bg-light">Status Keaktifan</th>
                        <td id="detail_status"></td>
                    </tr>
                    <tr>
                        <th class="bg-light">Semester Aktif OBE</th>
                        <td>{{ $settings['aktif_semester'] }}</td>
                    </tr>
                    <tr>
                        <th class="bg-light">Mode Pengaturan</th>
                        <td>
                            @if(($settings['mode_periode'] ?? 'otomatis') === 'otomatis')
                                <span class="badge badge-info px-2 py-1"><i class="fas fa-bolt mr-1"></i> Otomatis (SIAKAD)</span>
                            @else
                                <span class="badge badge-warning px-2 py-1 text-dark"><i class="fas fa-edit mr-1"></i> Manual (OBE)</span>
                            @endif
                        </td>
                    </tr>
                    <tr>
                        <th class="bg-light">Akses Nilai Dosen</th>
                        <td>
                            @if($settings['status_pengisian_nilai'] == 'Buka')
                                <span class="badge px-2 py-1 font-weight-bold" style="background-color: #10b981 !important; color: #ffffff !important;"><i class="fas fa-lock-open mr-1"></i> Buka</span>
                            @else
                                <span class="badge px-2 py-1 font-weight-bold" style="background-color: #ef4444 !important; color: #ffffff !important;"><i class="fas fa-lock mr-1"></i> Kunci</span>
                            @endif
                        </td>
                    </tr>
                    <tr>
                        <th class="bg-light">Dibuat Pada</th>
                        <td id="detail_created" class="text-muted"></td>
                    </tr>
                    <tr>
                        <th class="bg-light">Terakhir Diperbarui</th>
                        <td id="detail_updated" class="text-muted"></td>
                    </tr>
                </table>
            </div>
            <div class="modal-footer bg-light" style="border-radius: 0 0 10px 10px;">
                <button type="button" class="btn btn-secondary font-weight-bold" data-dismiss="modal" style="border-radius: 6px;">Tutup</button>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Inisialisasi DataTable jika tersedia
    if (typeof $.fn.DataTable !== 'undefined') {
        $('#tableTahunAkademik').DataTable({
            responsive: true,
            pageLength: 10,
            language: {
                search: "Search:",
                lengthMenu: "Show _MENU_ entries",
                info: "Showing _START_ to _END_ of _TOTAL_ entries",
                paginate: {
                    first: "First",
                    last: "Last",
                    next: "Next",
                    previous: "Previous"
                }
            }
        });
    }

    // Modal Edit Trigger
    $(document).on('click', '.btn-edit-year', function() {
        const id = $(this).data('id');
        const name = $(this).data('name');
        const status = $(this).data('status');

        $('#edit_id').val(id);
        $('#edit_name').val(name);
        $('#edit_status').val(status);
    });

    // Modal Detail Trigger
    $(document).on('click', '.btn-detail-year', function() {
        const name = $(this).data('name');
        const status = $(this).data('status');
        const created = $(this).data('created');
        const updated = $(this).data('updated');

        $('#detail_name_title').text(name);
        $('#detail_name').text(name);
        $('#detail_created').text(created);
        $('#detail_updated').text(updated);

        let badgeHtml = '';
        if (status === 'Y') {
            badgeHtml = '<span class="badge-status-aktif">Aktif</span>';
        } else if (status === 'P') {
            badgeHtml = '<span class="badge-status-pmb">Aktif PMB</span>';
        } else {
            badgeHtml = '<span class="badge-status-inaktif">Tidak Aktif</span>';
        }
        $('#detail_status').html(badgeHtml);
    });
});
</script>
@endsection
