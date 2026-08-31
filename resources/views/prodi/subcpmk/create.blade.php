@extends('layout.home')
@section('inti')
<div class="page-breadcrumb">
    <div class="row">
        <div class="col-12">
            <div class="d-flex align-items-center">
                <h4 class="page-title">Tambah Data Sub CPMK</h4>
            </div>
        </div>
    </div>
</div>

<div class="container-fluid">
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-body">
                    <h4 class="card-title">Tambah Sub CPMK</h4>
                    <form method="POST" action="{{ route('subcpmk.store') }}">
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
                        <div class="form-group mb-3">
                            <label>Program Studi</label>
                            <select id="program_id" name="program_id" class="form-control" required>
                                <option value="">Pilih Program Studi</option>
                                @foreach ($programs as $program)
                                <option value="{{ $program->ID_PRODI }}">{{ $program->NAMA_PRODI }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="form-group mb-3">
                            <label>Mata Kuliah</label>
                            <select id="id_matkul" class="form-control" required>
                                <option value="">Pilih Mata Kuliah</option>
                            </select>
                        </div>
                        <div class="form-group mb-3">
                            <label>CPMK Induk</label>
                            <select id="id_cpmk" name="id_cpmk" class="form-control" required>
                                <option value="">Pilih CPMK</option>
                            </select>
                        </div>
                        <div class="form-group mb-3">
                            <label>Kode Sub CPMK (Misal: Sub-CPMK-1)</label>
                            <input type="text" name="kode_sub_cpmk" class="form-control" required>
                        </div>
                        <div class="form-group mb-3">
                            <label>Deskripsi Sub CPMK</label>
                            <textarea name="deskripsi" class="form-control" rows="3" required></textarea>
                        </div>
                        <div class="form-group">
                            <button type="submit" class="btn btn-rounded btn-primary mb-3">Simpan</button>
                            <a href="{{ route('subcpmk.index') }}" class="btn btn-rounded btn-secondary mb-3">Kembali</a>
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
    // 1. Saat Program Studi berubah, ambil Mata Kuliah
    $('#program_id').on('change', function() {
        const programId = $(this).val();
        $('#id_matkul').html('<option value="">Memuat...</option>');
        $('#id_cpmk').html('<option value="">Pilih CPMK</option>');
        
        if (programId) {
            $.ajax({
                url: '/get-matkul-by-prodi/' + programId, // ini route dari CPMKController
                type: 'GET',
                success: function(response) {
                    let options = '<option value="">Pilih Mata Kuliah</option>';
                    response.forEach(function(matkul) {
                        options += `<option value="${matkul.id}">${matkul.kode_mk} - ${matkul.nama_mk}</option>`;
                    });
                    $('#id_matkul').html(options);
                },
                error: function() {
                    alert("Gagal memuat mata kuliah.");
                    $('#id_matkul').html('<option value="">Pilih Mata Kuliah</option>');
                }
            });
        } else {
            $('#id_matkul').html('<option value="">Pilih Mata Kuliah</option>');
        }
    });

    // 2. Saat Mata Kuliah berubah, ambil CPMK yang terkait
    $('#id_matkul').on('change', function() {
        const programId = $('#program_id').val();
        const matkulId = $(this).val();
        $('#id_cpmk').html('<option value="">Memuat...</option>');
        
        if (programId && matkulId) {
            $.ajax({
                url: `/get-cpmk-by-prodi-matkul/${programId}/${matkulId}`,
                type: 'GET',
                success: function(response) {
                    let options = '<option value="">Pilih CPMK</option>';
                    response.forEach(function(item) {
                        options += `<option value="${item.id}">${item.kode_cpmk ? item.kode_cpmk + ' - ' : ''}${item.deskripsi}</option>`;
                    });
                    $('#id_cpmk').html(options);
                },
                error: function() {
                    alert("Gagal memuat CPMK.");
                    $('#id_cpmk').html('<option value="">Pilih CPMK</option>');
                }
            });
        } else {
            $('#id_cpmk').html('<option value="">Pilih CPMK</option>');
        }
    });
});
</script>
@endsection
