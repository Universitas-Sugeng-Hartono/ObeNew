@extends('layout.home')
@section('inti')
<div class="page-breadcrumb">
    <div class="row">
        <div class="col-12">
            <div class="d-flex align-items-center">
                <h4 class="page-title">Data MK CPMK</h4>
            </div>
        </div>
    </div>
</div>
<div class="container-fluid">
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-body">
                    <h4 class="card-title">Tambah MK CPMK</h4>
                    <form method="POST" action="{{ route('mkcpmk.store') }}">
                        @csrf
                        <label>Program Studi</label>
                        <select id="program_id" name="program_id" class="form-control mb-3">
                            <option value="">Pilih Program Studi</option>
                            @foreach ($programs as $program)
                            <option value="{{ $program->ID_PRODI }}">{{ $program->NAMA_PRODI }}</option>
                            @endforeach
                        </select>
                        <label>ID CPMK</label>
                        <select name="id_cpmk" id="id_cpmk" class="form-control mb-3">
                            <option value="">Pilih CPMK Prodi</option>
                        </select>
                        <label>ID MK</label>
                        <select name="id_mk" id="id_mk" class="form-control mb-3">
                            <option value="">Pilih Mata Kuliah</option>
                        </select>
                        <label>Bobot</label>
                        <input type="number" name="bobot" step="0.1" min="0" class="form-control mb-3">
                        <div class="form-group">
                            <button type="submit" class="btn btn-rounded btn-primary mb-3">Simpan</button>
                            <a class="btn btn-rounded btn-warning mb-3" href="{{ route('mkcpmk.index') }}">Kembali</a>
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
        $('#id_mk').html('<option value="">Memuat data...</option>');

        if (programId) {
            $.ajax({
                url: '/get-matkulss-by-prodi/' + programId,
                type: 'GET',
                success: function(response) {
                    console.log("Response dari server:", response);

                    let options = '<option value="">Pilih Mata Kuliah</option>';
                    response.forEach(function(matkul) {
                        options +=
                            `<option value="${matkul.id}">${matkul.kode_mk} - ${matkul.nama_mk}</option>`;
                    });

                    $('#id_mk').html(options);
                },
                error: function() {
                    alert("Gagal memuat mata kuliah");
                    $('#id_mk').html('<option value="">Pilih Mata Kuliah</option>');
                }
            });
        } else {
            $('#id_mk').html('<option value="">Pilih Mata Kuliah</option>');
        }
    });
});
</script>
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script>
$(document).ready(function() {
    $('#program_id').on('change', function() {
        const programId = $(this).val();
        $('#id_mk').html('<option value="">Memuat data...</option>');
        if (programId) {
            $.ajax({
                url: '/get-matkulss-by-prodi/' + programId,
                type: 'GET',
                success: function(response) {
                    let options = '<option value="">Pilih Mata Kuliah</option>';
                    response.forEach(function(matkul) {
                        options +=
                            `<option value="${matkul.id}">${matkul.kode_mk} - ${matkul.nama_mk}</option>`;
                    });
                    $('#id_mk').html(options);
                },
                error: function() {
                    alert("Gagal memuat mata kuliah");
                    $('#id_mk').html('<option value="">Pilih Mata Kuliah</option>');
                }
            });

            $('#id_cpmk').html('<option value="">Memuat data...</option>');
            $.ajax({
                url: '/get-cpmk-by-prodi/' + programId,
                type: 'GET',
                success: function(response) {
                    let options = '<option value="">Pilih CPMK</option>';
                    response.forEach(function(cpmk) {
                        options +=
                            `<option value="${cpmk.id}"> ${cpmk.deskripsi}</option>`;
                    });
                    $('#id_cpmk').html(options);
                },
                error: function() {
                    alert("Gagal memuat CPL");
                    $('#id_cpmk').html('<option value="">Pilih CPL</option>');
                }
            });

        } else {
            $('#id_mk').html('<option value="">Pilih Mata Kuliah</option>');
            $('#id_cpmk').html('<option value="">Pilih CPMK</option>');
        }
    });
});
</script>
@endsection