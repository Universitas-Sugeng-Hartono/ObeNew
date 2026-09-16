@extends('layout.home')
@section('inti')
<div class="page-breadcrumb">
    <div class="row">
        <div class="col-12">
            <div class="d-flex align-items-center">
                <h4 class="page-title">Tambah CPL</h4>
            </div>
        </div>
    </div>
</div>

<div class="container-fluid">
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-body">
                    <h4 class="card-title">Tambah CPL</h4>
                    <form method="POST" action="{{ route('cpl.store') }}">
                        @csrf
                        <label>Program Studi</label>
                        <select id="program_id" name="program_id" class="form-control mb-3" required>
                            @if(count($programs) > 1)
                                <option value="">Pilih Program Studi</option>
                            @endif
                            @foreach ($programs as $prodi)
                            <option value="{{ $prodi->ID_PRODI }}" {{ count($programs) == 1 ? 'selected' : '' }}>{{ $prodi->NAMA_PRODI }}</option>
                            @endforeach
                        </select>
                        <label>Pilih PL</label>
                        <select name="id_pl" id="id_pl" class="form-control mb-3">
                            <option value="">Pilih PL</option>
                        </select>
                        <label>Kurikulum</label>
                        <select id="id_kurikulum" name="id_kurikulum" class="form-control mb-3">
                            <option value="">Pilih Kurikulum (Opsional, bawaan dari PL)</option>
                            @if(isset($kurikulums))
                                @foreach ($kurikulums as $kur)
                                    <option value="{{ $kur->id }}" {{ (isset($selectedKurikulum) && ($selectedKurikulum == $kur->id || $selectedKurikulum == $kur->ID_KURIKULUM)) ? 'selected' : '' }}>{{ $kur->NAMA_KURIKULUM }}</option>
                                @endforeach
                            @endif
                        </select>
                        <label>Kode CPL</label>
                        <input type="text" name="kode_cpl" class="form-control mb-3" placeholder="Contoh: CPL-1">
                        <label>Deskripsi CPL</label>
                        <input type="text" name="deskripsi_cpl" class="form-control mb-3">

                        <div class="form-group">
                            <button type="submit" class="btn btn-rounded btn-primary mb-3">Simpan</button>
                            <a href="{{ route('cpl.index') }}" class="btn btn-rounded btn-secondary mb-3">Kembali</a>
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
        var programID = $(this).val();

        if (programID) {
            $.ajax({
                url: '/get-pl-by-program/' + programID,
                type: "GET",
                dataType: "json",
                success: function(data) {
                    $('#id_pl').empty();
                    $('#id_pl').append('<option value="">Pilih PL</option>');
                    $.each(data, function(key, value) {
                        var textDisplay = value.kode_pl ? value.kode_pl : value.deskripsi_pl;
                        $('#id_pl').append('<option value="' + value.id + '">' + textDisplay + '</option>');
                    });
                }
            });
        } else {
            $('#id_pl').empty().append('<option value="">Pilih PL</option>');
        }
    });

    if ($('#program_id').val()) {
        $('#program_id').trigger('change');
    }
});
</script>

@endsection