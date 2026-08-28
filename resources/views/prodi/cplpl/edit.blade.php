@extends('layout.home')
@section('inti')
<div class="page-breadcrumb">
    <div class="row">
        <div class="col-12">
            <div class="d-flex align-items-center">
                <h4 class="page-title">Data CPL PL</h4>
            </div>
        </div>
    </div>
</div>

<div class="container-fluid">
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-body">
                    <h4 class="card-title">Tambah CPL PL</h4>
                    <form method="POST" action="{{ route('cplpl.update', $cplpl->id) }}">
                        @csrf
                        @method('PUT')
                        <label>Program Studi</label>
                        <select id="program_id" name="program_id" class="form-control mb-3">
                            <option value="">Pilih Program Studi</option>
                            @foreach ($programs as $prodi)
                            <option value="{{ $prodi->id }}" {{ $prodi->id == $cplpl->program_id ? 'selected' : '' }}>
                                {{ $prodi->NAMA_PRODI }}
                            </option>
                            @endforeach
                        </select>
                        <label>PL</label>
                        <select id="id_pl" name="id_pl" class="form-control mb-3">
                            @foreach ($pl as $p)
                            <option value="{{ $p->id }}" {{ $cplpl->id_pl == $p->id ? 'selected' : '' }}>
                                {{ $p->kode_pl ? $p->kode_pl : $p->deskripsi_pl }}
                            </option>
                            @endforeach
                        </select>

                        <label>CPL</label>
                        <select id="id_cpl" name="id_cpl" class="form-control mb-3">
                            @foreach ($cpl as $p)
                            <option value="{{ $p->id }}" {{ $cplpl->id_cpl == $p->id ? 'selected' : '' }}>
                                {{ $p->kode_cpl ? $p->kode_cpl : $p->deskripsi_cpl }}
                            </option>
                            @endforeach
                        </select>

                        <label>Bobot CPL-PL</label>
                        <input type="number" name="bobot" step="0.01" min="0" class="form-control mb-3"
                            value="{{ $cplpl->bobot }}">

                        <div class="form-group">
                            <button type="submit" class="btn btn-rounded btn-primary mb-3">Simpan</button>
                            <a href="{{ route('cplpl.index') }}" class="btn btn-rounded btn-secondary mb-3">Kembali</a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
<script>
const selectedPL = {{ $cplpl->id_pl ?? 'null' }};
const selectedCPL = {{ $cplpl->id_cpl ?? 'null' }};
const selectedProgram = {{ $cplpl->program_id ?? 'null' }};


$(document).ready(function() {
    if (selectedProgram) {
        loadPLs(selectedProgram, selectedPL, selectedCPL);
    }

    $('#program_id').on('change', function() {
        const programId = $(this).val();
        $('#id_pl').html('<option value="">Memuat PL...</option>');
        $('#id_cpl').html('<option value="">Pilih CPL</option>');
        loadPLs(programId);
    });

    $('#id_pl').on('change', function() {
        const plId = $(this).val();
        $('#id_cpl').html('<option value="">Memuat CPL...</option>');
        loadCPLs(plId);
    });

    function loadPLs(programId, preselectPL = null, preselectCPL = null) {
        $.get(`/get-pl-by-program/${programId}`, function(data) {
            let options = '<option value="">Pilih PL</option>';
            data.forEach(pl => {
                let textDisplay = pl.kode_pl ? pl.kode_pl : pl.deskripsi_pl;
                options +=
                    `<option value="${pl.id}" ${pl.id == preselectPL ? 'selected' : ''}>${textDisplay}</option>`;
            });
            $('#id_pl').html(options);

            if (preselectPL) {
                loadCPLs(preselectPL, preselectCPL);
            }
        });
    }

    function loadCPLs(plId, preselect = null) {
        $.get(`/get-cpl-by-pl/${plId}`, function(data) {
            let options = '<option value="">Pilih CPL</option>';
            data.forEach(cpl => {
                let textDisplay = cpl.kode_cpl ? cpl.kode_cpl : cpl.deskripsi_cpl;
                options +=
                    `<option value="${cpl.id}" ${cpl.id == preselect ? 'selected' : ''}>${textDisplay}</option>`;
            });
            $('#id_cpl').html(options);
        });
    }
});
</script>

@endsection