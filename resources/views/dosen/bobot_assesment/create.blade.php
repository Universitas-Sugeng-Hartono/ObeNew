@extends('layout.home')
@section('inti')
<div class="page-breadcrumb">
    <div class="row">
        <div class="col-12">
            <div class="d-flex align-items-center">
                <h4 class="page-title">Tambah Data Bobot Assesment</h4>
            </div>
        </div>
    </div>
</div>

<div class="container-fluid">
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-body">
                    <h4 class="card-title">Relasikan Ujian ke Sub CPMK</h4>
                    <form method="POST" action="{{ route('bobot_assesment.store') }}">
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
                        <input type="hidden" name="tahun_akademik" value="{{ $selectedTahun }}">
                        <input type="hidden" name="semester" value="{{ $selectedSemester }}">
                        <div class="form-group mb-3">
                            <label>Program Studi</label>
                            <select id="program_id" name="program_id" class="form-control" required>
                                <option value="">Pilih Program Studi</option>
                                @foreach ($programs as $program)
                                <option value="{{ $program->ID_PRODI }}" {{ (isset($selectedMatkul) && $selectedMatkul->id_prodi == $program->ID_PRODI) ? 'selected' : '' }}>{{ $program->NAMA_PRODI }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="form-group mb-3">
                            <label>Mata Kuliah</label>
                            <select id="id_matkul" class="form-control" required>
                                @if(isset($selectedMatkul))
                                    <option value="{{ $selectedMatkul->id }}" selected>{{ $selectedMatkul->kode_mk }} - {{ $selectedMatkul->nama_mk }}{{ !empty($selectedMatkul->semester) ? ' (Semester ' . $selectedMatkul->semester . ')' : '' }}</option>
                                @else
                                    <option value="">Pilih Mata Kuliah</option>
                                @endif
                            </select>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6 form-group mb-3">
                                <label>Pilih Assesment (Ujian/Tugas)</label>
                                <select id="id_assesment" name="id_assesment" class="form-control" required>
                                    <option value="">Pilih Assesment</option>
                                </select>
                            </div>
                            <div class="col-md-6 form-group mb-3">
                                <label>Pilih Sub CPMK yang Diukur</label>
                                <select id="id_sub_cpmk" name="id_sub_cpmk" class="form-control" required>
                                    <option value="">Pilih Sub CPMK</option>
                                </select>
                            </div>
                        </div>

                        <div class="form-group mb-3">
                            <label>Persentase Bobot (%)</label>
                            <input type="number" step="0.01" name="bobot" class="form-control" placeholder="Contoh: 100" required>
                            <small class="text-muted">Berapa besar porsi bobot ujian ini terhadap Sub CPMK tersebut?</small>
                        </div>
                        <div class="form-group">
                            <button type="submit" class="btn btn-rounded btn-primary mb-3">Simpan</button>
                            <a href="{{ route('bobot_assesment.index', ['id_matkul' => request('id_matkul')]) }}" class="btn btn-rounded btn-secondary mb-3">Kembali</a>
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
        $('#id_assesment').html('<option value="">Pilih Assesment</option>');
        $('#id_sub_cpmk').html('<option value="">Pilih Sub CPMK</option>');
        
        if (programId) {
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
                }
            });
        } else {
            $('#id_matkul').html('<option value="">Pilih Mata Kuliah</option>');
        }
    });

    $('#id_matkul').on('change', function() {
        const matkulId = $(this).val();
        const programId = $('#program_id').val();
        
        $('#id_assesment').html('<option value="">Memuat...</option>');
        $('#id_sub_cpmk').html('<option value="">Memuat...</option>');
        
        if (matkulId) {
            // Get Assesments
            $.ajax({
                url: '/get-assesment-by-matkul/' + matkulId,
                type: 'GET',
                success: function(response) {
                    let options = '<option value="">Pilih Assesment</option>';
                    response.forEach(function(item) {
                        options += `<option value="${item.id}">${item.nama_assesment} (Bobot Matkul: ${item.bobot}%)</option>`;
                    });
                    $('#id_assesment').html(options);
                }
            });

            // Get CPMK first to get Sub CPMK, or direct query? We only have getByCPMK.
            // Wait, we need an endpoint to get all SubCPMK by matkul.
            $.ajax({
                // Create a quick workaround using cpmks -> subcpmk, but we need a direct route. Let's use get-cpmk-by-prodi-matkul first
                url: `/get-cpmk-by-prodi-matkul/${programId}/${matkulId}`,
                type: 'GET',
                success: function(response) {
                    $('#id_sub_cpmk').html('<option value="">Memuat Sub CPMK...</option>');
                    let options = '<option value="">Pilih Sub CPMK</option>';
                    let count = response.length;
                    if(count === 0) {
                         $('#id_sub_cpmk').html('<option value="">Tidak ada CPMK/Sub CPMK</option>');
                    }
                    response.forEach(function(cpmk) {
                        // For each cpmk, get subcpmks
                        $.ajax({
                            url: '/get-subcpmk-by-cpmk/' + cpmk.id,
                            type: 'GET',
                            success: function(subs) {
                                subs.forEach(function(sub) {
                                    options += `<option value="${sub.id}">[${cpmk.kode_cpmk}] ${sub.kode_sub_cpmk}</option>`;
                                });
                                count--;
                                if(count === 0) {
                                    $('#id_sub_cpmk').html(options);
                                }
                            }
                        });
                    });
                }
            });
        }
    });

    @if(isset($selectedMatkul))
        $('#id_matkul').trigger('change');
    @endif
});
</script>
@endsection
