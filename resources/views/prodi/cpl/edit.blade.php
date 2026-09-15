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
                    <h4 class="card-title">Ubah CPL</h4>
                    <form method="POST" action="{{ route('cpl.update', $cpl->id) }}">
                        @csrf
                        @method('PUT')
                        <label>Program Studi</label>
                        <select id="program_id" name="program_id" class="form-control mb-3">
                            <option value="">Pilih Program Studi</option>
                            @foreach ($programs as $prodi)
                            <option value="{{ $prodi->ID_PRODI }}" {{ $cpl->program_id == $prodi->ID_PRODI ? 'selected' : '' }}>
                                {{ $prodi->NAMA_PRODI }}
                            </option>
                            @endforeach
                        </select>

                        <label>Kode CPL</label>
                        <input type="text" name="kode_cpl" value="{{ $cpl->kode_cpl }}" class="form-control mb-3">

                        <label>Deskripsi CPL</label>
                        <input type="text" name="deskripsi_cpl" value="{{ $cpl->deskripsi_cpl }}"
                            class="form-control mb-3">

                        <label>Pilih PL</label>
                        <select name="id_pl" id="id_pl" class="form-control mb-3">
                            <option value="">Pilih PL</option>
                            @foreach ($pl as $p)
                            <option value="{{ $p->id }}" {{ $cpl->id_pl == $p->id ? 'selected' : '' }}>
                                {{ $p->kode_pl ? $p->kode_pl : $p->deskripsi_pl }}
                            </option>
                            @endforeach
                        </select>

                        <label>Kurikulum</label>
                        <select id="id_kurikulum" name="id_kurikulum" class="form-control mb-3">
                            <option value="">Pilih Kurikulum (Opsional, bawaan dari PL)</option>
                            @if(isset($kurikulums))
                                @foreach ($kurikulums as $kur)
                                    <option value="{{ $kur->id }}" {{ ($cpl->id_kurikulum == $kur->id || $cpl->id_kurikulum == $kur->ID_KURIKULUM) ? 'selected' : '' }}>
                                        {{ $kur->NAMA_KURIKULUM }}
                                    </option>
                                @endforeach
                            @endif
                        </select>

                        <div class="form-group">
                            <button type="submit" class="btn btn-rounded btn-primary mb-3">Ubah</button>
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
function loadPLByProgram(program_id, selected_id = null) {
    $.ajax({
        url: '/get-pl-by-program/' + program_id,
        type: 'GET',
        dataType: 'json',
        success: function(data) {
            $('#id_pl').empty().append('<option value="">Pilih PL</option>');
            $.each(data, function(index, pl) {
                var textDisplay = pl.kode_pl ? pl.kode_pl : pl.deskripsi_pl;
                $('#id_pl').append('<option value="' + pl.id + '"' +
                    (pl.id == selected_id ? ' selected' : '') + '>' +
                    textDisplay + '</option>');
            });
        }
    });
}

$(document).ready(function() {
    $('#program_id').on('change', function() {
        let programID = $(this).val();
        if (programID) {
            loadPLByProgram(programID);
        } else {
            $('#id_pl').empty().append('<option value="">Pilih PL</option>');
        }
    });

    let initProgram = $('#program_id').val();
    let initPL = '{{ $cpl->id_pl }}';
    if (initProgram) {
        loadPLByProgram(initProgram, initPL);
    }
});
</script>
@endsection