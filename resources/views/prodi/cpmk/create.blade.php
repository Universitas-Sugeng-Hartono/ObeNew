@extends('layout.home')
@section('inti')
<div class="page-breadcrumb">
    <div class="row">
        <div class="col-12">
            <div class="d-flex align-items-center">
                <h4 class="page-title">Data CPMK</h4>
            </div>
        </div>
    </div>
</div>

<div class="container-fluid">
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-body">
                    <h4 class="card-title">Tambah CPMK</h4>
                    <form method="POST" action="{{ route('cpmk.store') }}">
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
                        <select id="id_cpmk" name="id_cpmk" class="form-control mb-3" required>
                            @if(isset($selectedMatkul))
                                <option value="{{ $selectedMatkul->id }}" selected>{{ $selectedMatkul->kode_mk }} - {{ $selectedMatkul->nama_mk }}</option>
                            @else
                                <option value="">Pilih Mata Kuliah</option>
                            @endif
                        </select>

                        <label>Kode CPMK</label>
                        <input type="text" name="kode_cpmk" class="form-control mb-3" placeholder="Contoh: CPMK-1" required>

                        <label>Deskripsi</label>
                        <input type="text" name="deskripsi" class="form-control mb-3" required>
                        <div class="form-group">
                            <button type="submit" class="btn btn-rounded btn-primary mb-3">Simpan</button>
                             <a href="{{ route('cpmk.index', ['id_matkul' => request('id_matkul')]) }}" class="btn btn-rounded btn-secondary mb-3">Kembali</a>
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
        $('#id_cpmk').html('<option value="">Memuat data...</option>');

        if (programId) {
            $.ajax({
                url: '/get-matkul-by-prodi/' + programId,
                type: 'GET',
                success: function(response) {
                    console.log("Response dari server:", response);

                    let options = '<option value="">Pilih Mata Kuliah</option>';
                    response.forEach(function(matkul) {
                        options +=
                            `<option value="${matkul.id}">${matkul.kode_mk} - ${matkul.nama_mk}</option>`;
                    });

                    $('#id_cpmk').html(options);
                },
                error: function() {
                    alert("Gagal memuat mata kuliah");
                    $('#id_cpmk').html('<option value="">Pilih Mata Kuliah</option>');
                }
            });
        } else {
            $('#id_cpmk').html('<option value="">Pilih Mata Kuliah</option>');
        }
    });
});
</script>
@endsection