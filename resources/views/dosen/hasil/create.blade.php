@extends('layout.home')
@section('inti')
<div class="page-breadcrumb">
    <div class="row">
        <div class="col-12">
            <div class="d-flex align-items-center">
                <h4 class="page-title">Data Nilai Mahasiswa</h4>
            </div>
        </div>
    </div>
</div>

<div class="container-fluid">
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-body">
                    <h2 class="card-title">Tambah Nilai Mahasiswa</h2>
                    <form method="POST" action="{{ route('hasil.store') }}">
                        @csrf
                        <label>Program Studi</label>
                        <select id="program_id" name="program_id" class="form-control mb-3">
                            <option value="">Pilih Program Studi</option>
                            @foreach ($programs as $program)
                            <option value="{{ $program->ID_PRODI }}">{{ $program->NAMA_PRODI }}</option>
                            @endforeach
                        </select>

                        <label>Angkatan</label>
                        <select id="semester" class="form-control mb-3">
                            <option value="">Pilih Angkatan</option>
                            @for ($i = 2022; $i <= 2030; $i++) <option value="{{ $i }}">{{ $i }}</option>
                                @endfor
                        </select>

                        <label>Mahasiswa (NIM)</label>
                        <select name="nim" id="nim" class="form-control mb-3">
                            <option value="">Pilih Mahasiswa</option>
                        </select>

                        <label>ID CPL</label class="form-control mb-3">
                        <select name="id_cpl" id="id_cpl" class="form-control mb-3">
                            <option value="">Pilih CPL</option>
                        </select>

                        <label>Nilai CPL</label>
                        <input type="number" name="nilai_cpl" step="0.1" min="0" class="form-control mb-3">

                        <label>Ajaran Akademik</label>
                        <select id="tahun_akademik" name="tahun_akademik" class="form-control mb-3">
                            <option value="">Pilih Ajaran Akademik</option>
                            @for ($i = 2022; $i <= 2030; $i++) <option value="{{ $i }}">{{ $i }}</option>
                                @endfor
                        </select>
                        <div class="form-group">
                            <button type="submit" class="btn btn-rounded btn-primary mb-3">Simpan</button>
                            <a href="{{ route('hasil.index') }}" class="btn btn-rounded btn-secondary mb-3">Kembali</a>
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
    function loadMahasiswa() {
        const prodi = $('#program_id').val();
        const semester = $('#semester').val();

        if (prodi && semester) {
            $('#nim').html('<option value="">Memuat data...</option>');
            $.ajax({
                url: `/get-mahasiswa-by-prodi-semester/${prodi}/${semester}`,
                type: 'GET',
                success: function(response) {
                    let options = '<option value="">Pilih Mahasiswa</option>';
                    response.forEach(function(mhs) {
                        options +=
                            `<option value="${mhs.nim}">${mhs.nama} (${mhs.nim})</option>`;
                    });
                    $('#nim').html(options);
                },
                error: function() {
                    $('#nim').html('<option value="">Gagal memuat data</option>');
                }
            });
        }
    }

    $('#program_id').on('change', function() {
        const programId = $(this).val();
        if (programId) {
            $('#id_cpl').html('<option value="">Memuat data...</option>');
            $.ajax({
                url: '/get-cpls-by-prodi/' + programId,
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
                    $('#id_cpl').html('<option value="">Gagal memuat data</option>');
                }
            });
        } else {
            $('#id_cpl').html('<option value="">Pilih CPL</option>');
        }

        if ($('#semester').val()) {
            loadMahasiswa();
        }
    });

    $('#semester').on('change', function() {
        if ($('#program_id').val()) {
            loadMahasiswa();
        }
    });
});
</script>


@endsection