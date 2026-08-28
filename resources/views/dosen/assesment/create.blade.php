@extends('layout.home')
@section('inti')
<div class="page-breadcrumb">
    <div class="row">
        <div class="col-12">
            <div class="d-flex align-items-center">
                <h4 class="page-title">Tambah Data Assesment</h4>
            </div>
        </div>
    </div>
</div>

<div class="container-fluid">
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-body">
                    <h4 class="card-title">Tambah Assesment</h4>
                    <form method="POST" action="{{ route('assesment.store') }}">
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
                                <option value="{{ $program->id }}" {{ (isset($selectedMatkul) && $selectedMatkul->id_prodi == $program->id) ? 'selected' : '' }}>{{ $program->NAMA_PRODI }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="form-group mb-3">
                            <label>Mata Kuliah</label>
                            <select id="id_matkul" name="id_matkul" class="form-control" required>
                                @if(isset($selectedMatkul))
                                    <option value="{{ $selectedMatkul->id }}" selected>{{ $selectedMatkul->kode_mk }} - {{ $selectedMatkul->nama_mk }}</option>
                                @else
                                    <option value="">Pilih Mata Kuliah</option>
                                @endif
                            </select>
                        </div>
                        <div class="form-group mb-3">
                            <label>Nama Assesment (Contoh: UTS, UAS, Tugas 1)</label>
                            <input type="text" name="nama_assesment" class="form-control" required>
                        </div>
                        <div class="form-group mb-3">
                            <label>Bobot Keseluruhan (%) (Maksimal 100)</label>
                            <input type="number" step="0.01" name="bobot" class="form-control" required>
                        </div>
                        <div class="form-group">
                            <button type="submit" class="btn btn-rounded btn-primary mb-3">Simpan</button>
                            <a href="{{ route('assesment.index', ['id_matkul' => request('id_matkul')]) }}" class="btn btn-rounded btn-secondary mb-3">Kembali</a>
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
        $('#id_matkul').html('<option value="">Memuat...</option>');
        if (programId) {
            $.ajax({
                url: '/get-matkul-by-prodi/' + programId,
                type: 'GET',
                success: function(response) {
                    let options = '<option value="">Pilih Mata Kuliah</option>';
                    response.forEach(function(matkul) {
                        options += `<option value="${matkul.id}">${matkul.kode_mk} - ${matkul.nama_mk}</option>`;
                    });
                    $('#id_matkul').html(options);
                }
            });
        } else {
            $('#id_matkul').html('<option value="">Pilih Mata Kuliah</option>');
        }
    });
});
</script>
@endsection
