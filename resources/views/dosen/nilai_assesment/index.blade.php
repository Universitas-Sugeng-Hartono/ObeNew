@extends('layout.home')
@section('inti')
<div class="page-breadcrumb">
    <div class="row">
        <div class="col-12">
            <div class="d-flex align-items-center">
                <h4 class="page-title text-dark font-weight-bold">Nilai & Portofolio Mahasiswa</h4>
            </div>
        </div>
    </div>
</div>

<div class="container-fluid">
    <div class="row">
        <div class="col-12">
            <div class="card shadow-sm border-0" style="border-radius: 12px;">
                <div class="card-body p-4">
                    <h4 class="card-title text-dark font-weight-bold mb-3"><i class="fas fa-users text-primary"></i> Daftar Mahasiswa</h4>
                    
                    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-2 mb-3">
                        <a href="{{ route('nilai_assesment.create') }}" class="btn btn-rounded btn-primary shadow-sm mb-2 mb-md-0">
                            <i class="fas fa-plus-circle"></i> Input Nilai Baru (Spreadsheet)
                        </a>
                        <form method="GET" action="{{ route('nilai_assesment.index') }}" class="form-inline">
                            <div class="d-flex gap-2 align-items-center">
                                <input type="text" name="search" class="form-control form-control-sm border-secondary mr-2" placeholder="Cari NIM atau Nama..." value="{{ request('search') }}" style="border-radius: 6px; min-width: 220px;">
                                <select name="program_id" class="form-control form-control-sm border-secondary mr-2" style="border-radius: 6px; min-width: 200px;">
                                    <option value="">- Semua Prodi -</option>
                                    @foreach($programs as $prog)
                                        <option value="{{ $prog->ID_PRODI }}" {{ request('program_id') == $prog->ID_PRODI ? 'selected' : '' }}>
                                            {{ $prog->NAMA_PRODI }}
                                        </option>
                                    @endforeach
                                </select>
                                <button class="btn btn-rounded btn-primary btn-sm px-3" type="submit">Cari & Filter</button>
                            </div>
                        </form>
                    </div>

                    @if(session('success'))
                        <div class="alert alert-success border-0 shadow-sm alert-dismissible fade show" role="alert" style="border-radius: 8px;">
                            <i class="fas fa-check-circle mr-2"></i> {{ session('success') }}
                            <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                                <span aria-hidden="true">&times;</span>
                            </button>
                        </div>
                    @endif
                    @if(session('error'))
                        <div class="alert alert-danger border-0 shadow-sm alert-dismissible fade show" role="alert" style="border-radius: 8px;">
                            <i class="fas fa-exclamation-circle mr-2"></i> {{ session('error') }}
                            <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                                <span aria-hidden="true">&times;</span>
                            </button>
                        </div>
                    @endif

                    <div class="table-responsive" style="border-radius: 8px; border: 1px solid #e9ecef;">
                        <table class="table table-striped table-bordered mb-0 align-middle">
                            <thead class="bg-primary text-white">
                                <tr>
                                    <th class="text-center" style="width: 60px;">No</th>
                                    <th style="width: 150px;">NIM</th>
                                    <th>Nama Mahasiswa</th>
                                    <th>Program Studi</th>
                                    <th class="text-center" style="width: 250px;">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($data as $index => $item)
                                <tr>
                                    <td class="text-center">{{ $data->firstItem() + $index }}</td>
                                    <td><strong class="text-dark">{{ $item->nim }}</strong></td>
                                    <td class="font-weight-medium text-dark">{{ $item->nama }}</td>
                                    <td>{{ $item->prodis->NAMA_PRODI ?? 'Prodi tidak ditemukan' }}</td>
                                    <td class="text-center">
                                        <button class="btn btn-rounded btn-info btn-sm text-white btn-detail-nilai" data-nim="{{ $item->nim }}" data-nama="{{ $item->nama }}">
                                            <i class="fas fa-eye"></i> Detail Ujian
                                        </button>
                                        <a href="{{ route('hasil.show', [$item->nim, 'from' => 'nilai_assesment']) }}" class="btn btn-rounded btn-success btn-sm text-white shadow-sm">
                                            <i class="fas fa-chart-pie"></i> Portofolio CPL
                                        </a>
                                    </td>
                                </tr>
                                @empty
                                <tr>
                                    <td colspan="5" class="text-center text-muted p-4">Belum ada riwayat mahasiswa yang diinputkan nilai dari spreadsheet untuk tahun ajaran aktif ini. Silakan klik tombol "Input Nilai Baru" di atas untuk memasukkan nilai.</td>
                                </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                    <div class="mt-3">
                        {{ $data->links() }}
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- ========================================== -->
<!-- MODAL DETAIL NILAI ASSESSMENT MAHASISWA   -->
<!-- ========================================== -->
<div class="modal fade" id="modalDetailNilai" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered" role="document">
        <div class="modal-content border-0 shadow-lg" style="border-radius: 12px;">
            <div class="modal-header bg-info text-white" style="border-top-left-radius: 12px; border-top-right-radius: 12px;">
                <h5 class="modal-title font-weight-bold"><i class="fas fa-user-graduate mr-2"></i> Rincian Nilai Ujian - <span id="lblStudentName"></span></h5>
                <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body p-4">
                <div id="modalAlertPlaceholder"></div>
                
                <!-- View 1: List Mata Kuliah -->
                <div id="wrapperCourseList">
                    <h6 class="font-weight-bold mb-3 text-muted">Daftar Mata Kuliah Terdaftar Nilai:</h6>
                    <div class="table-responsive" style="border: 1px solid #e9ecef; border-radius: 8px;">
                        <table class="table table-striped table-bordered mb-0 align-middle" id="tblStudentCourses">
                            <thead class="bg-light">
                                <tr>
                                    <th>Kode MK</th>
                                    <th>Nama Mata Kuliah</th>
                                    <th class="text-center" style="width: 180px;">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <!-- Dinamis -->
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- View 2: List Detail Nilai per Mata Kuliah (Hidden by default) -->
                <div id="wrapperGradeDetails" style="display: none;">
                    <div class="d-flex align-items-center justify-content-between mb-3">
                        <button type="button" class="btn btn-sm btn-outline-secondary btn-rounded" id="btnBackToCourses">
                            <i class="fas fa-arrow-left"></i> Kembali ke Daftar Matkul
                        </button>
                        <h6 class="font-weight-bold mb-0 text-dark">Detail Nilai: <span id="lblSelectedCourse"></span></h6>
                    </div>
                    <div class="table-responsive" style="border: 1px solid #e9ecef; border-radius: 8px;">
                        <table class="table table-striped table-bordered mb-0 align-middle" id="tblCourseGrades">
                            <thead class="bg-light">
                                <tr>
                                    <th>Nama Assessment</th>
                                    <th class="text-center" style="width: 120px;">Nilai</th>
                                    <th class="text-center" style="width: 150px;">Tahun Ajaran</th>
                                    <th class="text-center" style="width: 100px;">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <!-- Dinamis -->
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
            <div class="modal-footer bg-light" style="border-bottom-left-radius: 12px; border-bottom-right-radius: 12px;">
                <button type="button" class="btn btn-secondary btn-rounded" data-dismiss="modal">Tutup</button>
            </div>
        </div>
    </div>
</div>

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script>
const isGradingLocked = {{ \App\Models\Setting::getByKey('status_pengisian_nilai', 'Buka') === 'Kunci' ? 'true' : 'false' }};
$(document).ready(function() {
    // Setup AJAX CSRF
    $.ajaxSetup({
        headers: {
            'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content'),
            'Accept': 'application/json'
        }
    });

    let activeNim = null;
    let gradesGroupedByCourse = {};

    // Saat tombol Detail Ujian diklik
    $(document).on('click', '.btn-detail-nilai', function() {
        const nim = $(this).data('nim');
        const nama = $(this).data('nama');
        activeNim = nim;

        $('#lblStudentName').text(`${nim} - ${nama}`);
        $('#modalAlertPlaceholder').empty();
        
        // Reset view states
        $('#wrapperCourseList').show();
        $('#wrapperGradeDetails').hide();

        loadStudentGrades(nim);
        $('#modalDetailNilai').modal('show');
    });

    // Fungsi mengambil detail nilai mahasiswa via AJAX dan mengelompokkan per matkul
    function loadStudentGrades(nim) {
        $('#tblStudentCourses tbody').html('<tr><td colspan="3" class="text-center">Memuat daftar mata kuliah...</td></tr>');

        $.get(`/get-student-grades-detail/${nim}`, function(response) {
            gradesGroupedByCourse = {};
            
            if (response.length === 0) {
                $('#tblStudentCourses tbody').html('<tr><td colspan="3" class="text-center text-muted py-3">Mahasiswa ini belum memiliki riwayat nilai assessment.</td></tr>');
                return;
            }

            // Grouping by course
            response.forEach(item => {
                if (item && item.assesment && item.assesment.matkuls) {
                    const matkulId = item.assesment.id_matkul;
                    if (matkulId) {
                        if (!gradesGroupedByCourse[matkulId]) {
                            gradesGroupedByCourse[matkulId] = {
                                kode_mk: item.assesment.matkuls.kode_mk || 'N/A',
                                nama_mk: item.assesment.matkuls.nama_mk || 'N/A',
                                grades: []
                            };
                        }
                        gradesGroupedByCourse[matkulId].grades.push(item);
                    }
                }
            });

            // Render Course List Table
            renderCourseList();
        });
    }

    function renderCourseList() {
        let rows = '';
        const courseIds = Object.keys(gradesGroupedByCourse);

        if (courseIds.length === 0) {
            rows = '<tr><td colspan="3" class="text-center text-muted py-3">Tidak ada mata kuliah aktif yang dinilai.</td></tr>';
            $('#tblStudentCourses tbody').html(rows);
            // If in detail state, switch back to course list
            $('#wrapperCourseList').show();
            $('#wrapperGradeDetails').hide();
            return;
        }

        courseIds.forEach(id => {
            const course = gradesGroupedByCourse[id];
            rows += `<tr>
                <td><strong class="text-dark">${course.kode_mk}</strong></td>
                <td>${course.nama_mk}</td>
                <td class="text-center">
                    <button type="button" class="btn btn-sm btn-info text-white btn-view-course-grades btn-rounded" data-id="${id}">
                        <i class="fas fa-list-ul"></i> Lihat Rincian (${course.grades.length} Nilai)
                    </button>
                </td>
            </tr>`;
        });
        $('#tblStudentCourses tbody').html(rows);
    }

    // Klik "Lihat Rincian" Mata Kuliah
    $(document).on('click', '.btn-view-course-grades', function() {
        const matkulId = $(this).data('id');
        const course = gradesGroupedByCourse[matkulId];

        if (!course) return;

        $('#lblSelectedCourse').text(`${course.kode_mk} - ${course.nama_mk}`);
        
        let rows = '';
        course.grades.forEach(item => {
            const assessmentName = item.assesment ? item.assesment.nama_assesment : '-';
            const bobot = item.assesment ? item.assesment.bobot : 0;
            
            let deleteBtnHtml = '';
            if (!isGradingLocked) {
                deleteBtnHtml = `<button type="button" class="btn btn-xs btn-danger btn-delete-grade btn-rounded" data-id="${item.id}" data-matkul-id="${matkulId}" title="Hapus Nilai">
                    <i class="fas fa-trash-alt"></i> Hapus
                </button>`;
            } else {
                deleteBtnHtml = `<span class="badge badge-light-danger text-danger"><i class="fas fa-lock"></i> Terkunci</span>`;
            }

            rows += `<tr data-id="${item.id}" data-matkul-id="${matkulId}">
                <td>${assessmentName} <span class="badge badge-light-primary text-primary ml-1">${bobot}%</span></td>
                <td class="text-center font-weight-bold text-dark">${item.nilai}</td>
                <td class="text-center">${item.tahun_ajaran}</td>
                <td class="text-center">
                    ${deleteBtnHtml}
                </td>
            </tr>`;
        });

        $('#tblCourseGrades tbody').html(rows);
        
        // Swap Views
        $('#wrapperCourseList').hide();
        $('#wrapperGradeDetails').fadeIn(200);
    });

    // Klik tombol Kembali ke daftar matkul
    $('#btnBackToCourses').on('click', function() {
        $('#wrapperGradeDetails').hide();
        $('#wrapperCourseList').fadeIn(200);
    });

    // Aksi hapus nilai spesifik dari dalam list rincian
    $(document).on('click', '.btn-delete-grade', function() {
        if (!confirm('Hapus entri nilai assessment mahasiswa ini? Tindakan ini akan memicu hitung ulang CPL.')) return;
        
        const id = $(this).data('id');
        const matkulId = $(this).data('matkul-id');
        
        $.ajax({
            url: `/nilai_assesment/${id}`,
            type: 'DELETE',
            success: function(response) {
                const alertHtml = `<div class="alert alert-success border-0 shadow-sm alert-dismissible fade show" role="alert" style="border-radius: 8px;">
                    <i class="fas fa-check-circle mr-2"></i> Nilai assessment berhasil dihapus dan OBE dihitung ulang.
                    <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>`;
                $('#modalAlertPlaceholder').html(alertHtml);
                
                // Hapus item dari cache JavaScript local
                if (gradesGroupedByCourse[matkulId]) {
                    gradesGroupedByCourse[matkulId].grades = gradesGroupedByCourse[matkulId].grades.filter(item => item.id != id);
                    
                    // Jika grades kosong di matkul ini, hapus matkul dari list
                    if (gradesGroupedByCourse[matkulId].grades.length === 0) {
                        delete gradesGroupedByCourse[matkulId];
                        renderCourseList();
                    } else {
                        // Jika masih ada, refresh tabel rincian matkul tersebut
                        $(`tr[data-id="${id}"]`).remove();
                    }
                }
            },
            error: function() {
                const alertHtml = `<div class="alert alert-danger border-0 shadow-sm alert-dismissible fade show" role="alert" style="border-radius: 8px;">
                    <i class="fas fa-exclamation-circle mr-2"></i> Gagal menghapus nilai.
                    <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>`;
                $('#modalAlertPlaceholder').html(alertHtml);
            }
        });
    });
});
</script>

<style>
.align-middle {
    vertical-align: middle !important;
}
.badge-light-primary {
    background-color: #e0f2fe !important;
}
.gap-2 {
    gap: 0.5rem !important;
}
</style>
@endsection
