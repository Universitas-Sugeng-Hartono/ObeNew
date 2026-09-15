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
                            <label class="font-weight-bold">Program Studi</label>
                            @if(isset($programs) && count($programs) == 1)
                                <input type="hidden" name="program_id" id="program_id" value="{{ $programs->first()->ID_PRODI }}">
                                <input type="text" class="form-control bg-light font-weight-bold text-dark" value="{{ $programs->first()->NAMA_PRODI }}" readonly>
                            @else
                                <select id="program_id" name="program_id" class="form-control" required>
                                    <option value="">Pilih Program Studi</option>
                                    @foreach ($programs as $program)
                                    <option value="{{ $program->ID_PRODI }}">{{ $program->NAMA_PRODI }}</option>
                                    @endforeach
                                </select>
                            @endif
                        </div>
                        <div class="form-group mb-3">
                            <label class="font-weight-bold">Mata Kuliah</label>
                            <select id="id_matkul" name="id_matkul" class="form-control" required>
                                <option value="">Pilih Mata Kuliah</option>
                            </select>
                        </div>
                        <div class="form-group mb-3">
                            <label class="font-weight-bold">CPMK Induk</label>
                            <select id="id_cpmk" name="id_cpmk" class="form-control" required>
                                <option value="">Pilih CPMK</option>
                            </select>
                        </div>
                        <div class="form-group mb-3">
                            <label class="font-weight-bold">Kode Sub CPMK (Misal: Sub-CPMK-1.1)</label>
                            <input type="text" name="kode_sub_cpmk" class="form-control" placeholder="Contoh: Sub-CPMK-1.1" required>
                        </div>
                        <div class="form-group mb-3">
                            <label class="font-weight-bold">Bobot Sub-CPMK terhadap CPMK Induk (%)</label>
                            <input type="number" step="0.01" min="0" max="100" name="bobot" class="form-control" placeholder="Default: 20%, 25%, 25%, atau 30% (auto jika dikosongkan)">
                            <small class="text-muted">Kosongkan untuk memakai pola standar OBE: Sub1 = 20%, Sub2 = 25%, Sub3 = 25%, Sub4 = 30%.</small>
                        </div>
                        <div class="form-group mb-3">
                            <label class="font-weight-bold">Deskripsi Sub CPMK</label>
                            <textarea name="deskripsi" class="form-control" rows="3" placeholder="Masukkan deskripsi rincian Sub-CPMK..." required></textarea>
                        </div>
                        <div class="form-group">
                            <button type="submit" class="btn btn-rounded btn-primary mb-3 font-weight-bold">Simpan Sub CPMK</button>
                            <a href="{{ route('subcpmk.index') }}" class="btn btn-rounded btn-secondary mb-3 font-weight-bold ml-2">Kembali</a>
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
    function loadMatkul(programId) {
        if (!programId) {
            $('#id_matkul').html('<option value="">Pilih Mata Kuliah</option>');
            $('#id_cpmk').html('<option value="">Pilih CPMK</option>');
            return;
        }
        $('#id_matkul').html('<option value="">Memuat data...</option>');
        $('#id_cpmk').html('<option value="">Pilih CPMK</option>');
        
        $.ajax({
            url: '/get-matkul-by-prodi/' + programId,
            type: 'GET',
            success: function(response) {
                let options = '<option value="">Pilih Mata Kuliah</option>';
                response.forEach(function(matkul) {
                    let semStr = matkul.semester ? ` (Semester ${matkul.semester})` : '';
                    options += `<option value="${matkul.id}">${matkul.kode_mk} - ${matkul.nama_mk}${semStr}</option>`;
                });
                $('#id_matkul').html(options);
            },
            error: function() {
                $('#id_matkul').html('<option value="">Pilih Mata Kuliah</option>');
            }
        });
    }

    $('#program_id').on('change', function() {
        loadMatkul($(this).val());
    });

    if ($('#program_id').val()) {
        loadMatkul($('#program_id').val());
    }

    $('#id_matkul').on('change', function() {
        const programId = $('#program_id').val();
        const matkulId = $(this).val();
        $('#id_cpmk').html('<option value="">Memuat data CPMK...</option>');
        
        if (programId && matkulId) {
            $.ajax({
                url: `/get-cpmk-by-prodi-matkul/${programId}/${matkulId}`,
                type: 'GET',
                success: function(response) {
                    let options = '<option value="">Pilih CPMK Induk</option>';
                    response.forEach(function(item) {
                        options += `<option value="${item.id}">${item.kode_cpmk ? item.kode_cpmk + ' - ' : ''}${item.deskripsi}</option>`;
                    });
                    $('#id_cpmk').html(options);
                },
                error: function() {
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
