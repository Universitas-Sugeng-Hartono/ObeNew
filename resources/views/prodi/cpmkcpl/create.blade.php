@extends('layout.home')
@section('inti')
<div class="page-breadcrumb">
    <div class="row">
        <div class="col-12">
            <div class="d-flex align-items-center">
                <h4 class="page-title">Data CPMK CPL</h4>
            </div>
        </div>
    </div>
</div>

<div class="container-fluid">
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-body">
                    <h4 class="card-title">Tambah CPMK CPL</h4>
                    <form method="POST" action="{{ route('cpmkcpl.store') }}">
                        @if ($errors->any())
                            <div class="alert alert-danger">
                                <ul>
                                    @foreach ($errors->all() as $error)
                                        <li>{{ $error }}</li>
                                    @endforeach
                                </ul>
                            </div>
                        @endif
                        @csrf
                        <label>Program Studi</label>
                        <select id="program_id" name="program_id" class="form-control mb-3" required>
                            <option value="">Pilih Program Studi</option>
                            @foreach ($programs as $program)
                            <option value="{{ $program->ID_PRODI }}" {{ (isset($selectedMatkul) && $selectedMatkul->id_prodi == $program->ID_PRODI) ? 'selected' : '' }}>{{ $program->NAMA_PRODI }}</option>
                            @endforeach
                        </select>
                        <label>Mata Kuliah</label>
                        <select id="id_cpmk" class="form-control mb-3" required>
                            @if(isset($selectedMatkul))
                                <option value="{{ $selectedMatkul->id }}" selected>{{ $selectedMatkul->kode_mk }} - {{ $selectedMatkul->nama_mk }}</option>
                            @else
                                <option value="">Pilih Mata Kuliah</option>
                            @endif
                        </select>
                        <label>CPMK</label>
                        <select id="id_cpmk_id" name="id_cpmk" class="form-control mb-3" required>
                            <option value="">Pilih CPMK</option>
                        </select>
                        <label>CPL</label>
                        <select name="id_cpl" id="id_cpl" class="form-control mb-3" required>
                            <option value="">Pilih CPL</option>
                        </select>
                        <label>Bobot</label>
                        <input type="number" name="bobot" step="0.01" min="0" class="form-control mb-3" required>
                        <div class="form-group">
                            <button type="submit" class="btn btn-rounded btn-primary mb-3">Simpan</button>
                            <a href="{{ route('cpmkcpl.index', ['id_matkul' => request('id_matkul')]) }}"
                                class="btn btn-rounded btn-secondary mb-3">Kembali</a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script>
$(document).ready(function() {
    $('#program_id').on('change', function() {
        const programId = $(this).val();

        $('#id_cpl').html('<option value="">Memuat data...</option>');
        $.ajax({
            url: '/get-cpl-by-prodi/' + programId,
            type: 'GET',
            success: function(response) {
                let options = '<option value="">Pilih CPL</option>';
                response.forEach(function(cpl) {
                    options +=
                        `<option value="${cpl.id}">${cpl.id_pl} - ${cpl.deskripsi_cpl}</option>`;
                });
                $('#id_cpl').html(options);
            },
            error: function() {
                alert("Gagal memuat CPL");
                $('#id_cpl').html('<option value="">Pilih CPL</option>');
            }
        });

        $('#id_cpmk').html('<option value="">Memuat...</option>');
        $('#id_cpmk_id').html('<option value="">Pilih CPMK</option>');
        if (programId) {
            $.ajax({
                url: '/get-matkul-cpmkcpl-by-prodi/' + programId,
                type: 'GET',
                success: function(response) {
                    let options = '<option value="">Pilih Mata Kuliah</option>';
                    response.forEach(function(matkul) {
                        options +=
                            `<option value="${matkul.id_cpmk}">${matkul.matkuls ? matkul.matkuls.kode_mk + ' - ' + matkul.matkuls.nama_mk : matkul.id_cpmk}</option>`;
                    });
                    $('#id_cpmk').html(options);
                },
                error: function() {
                    alert("Gagal memuat mata kuliah.");
                    $('#id_cpmk').html('<option value="">Pilih Mata Kuliah</option>');
                }
            });
        } else {
            $('#id_cpmk').html('<option value="">Pilih Mata Kuliah</option>');
            $('#id_cpl').html('<option value="">Pilih CPL</option>');
        }
    });

    $('#id_cpmk').on('change', function() {
        const programId = $('#program_id').val();
        const id_cpmk = $(this).val();

        $('#id_cpmk_id').html('<option value="">Memuat...</option>');
        if (programId && id_cpmk) {
            $.ajax({
                url: `/get-cpmk-by-program-and-matkul/${programId}/${id_cpmk}`,
                type: 'GET',
                success: function(response) {
                    let options = '<option value="">Pilih CPMK</option>';
                    response.forEach(function(item) {
                        options +=
                            `<option value="${item.id}">${item.kode_cpmk ? item.kode_cpmk + ' - ' : ''}${item.deskripsi}</option>`;
                    });
                    $('#id_cpmk_id').html(options);
                },
                error: function() {
                    alert("Gagal memuat CPMK.");
                    $('#id_cpmk_id').html('<option value="">Pilih CPMK</option>');
                }
            });
        }
    });

    @if(isset($selectedMatkul))
        // Fetch CPLs for this program
        $.ajax({
            url: '/get-cpl-by-prodi/' + {{ $selectedMatkul->id_prodi }},
            type: 'GET',
            success: function(response) {
                let options = '<option value="">Pilih CPL</option>';
                response.forEach(function(cpl) {
                    options += `<option value="${cpl.id}">${cpl.id_pl} - ${cpl.deskripsi_cpl}</option>`;
                });
                $('#id_cpl').html(options);
            }
        });

        // Fetch CPMKs for this course
        $.ajax({
            url: `/get-cpmk-by-program-and-matkul/${{{ $selectedMatkul->id_prodi }}}/${{{ $selectedMatkul->id }}}`,
            type: 'GET',
            success: function(response) {
                let options = '<option value="">Pilih CPMK</option>';
                response.forEach(function(item) {
                    options += `<option value="${item.id}">${item.kode_cpmk ? item.kode_cpmk + ' - ' : ''}${item.deskripsi}</option>`;
                });
                $('#id_cpmk_id').html(options);
            }
        });
    @endif
});
</script>

@endsection