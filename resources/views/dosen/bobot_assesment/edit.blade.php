@extends('layout.home')
@section('inti')
<div class="page-breadcrumb">
    <div class="row">
        <div class="col-12">
            <div class="d-flex align-items-center">
                <h4 class="page-title">Ubah Data Bobot Assesment</h4>
            </div>
        </div>
    </div>
</div>

<div class="container-fluid">
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-body">
                    <h4 class="card-title">Ubah Relasi Ujian ke Sub CPMK</h4>
                    <form method="POST" action="{{ route('bobot_assesment.update', $bobotAssesment->id) }}">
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
                        @method('PUT')
                        <div class="form-group mb-3">
                            <label>Program Studi</label>
                            <input type="hidden" name="program_id" value="{{ $bobotAssesment->program_id }}">
                            <input type="text" class="form-control" value="{{ $bobotAssesment->subcpmks->prodis->NAMA_PRODI ?? '-' }}" readonly>
                        </div>
                        <div class="form-group mb-3">
                            <label>Assesment (Ujian)</label>
                            <input type="hidden" name="id_assesment" value="{{ $bobotAssesment->id_assesment }}">
                            <input type="text" class="form-control" value="{{ $bobotAssesment->assesments->nama_assesment ?? '-' }} (Matkul: {{ $bobotAssesment->assesments->matkuls->nama_mk ?? '-' }})" readonly>
                        </div>
                        <div class="form-group mb-3">
                            <label>Sub CPMK Target</label>
                            <input type="hidden" name="id_sub_cpmk" value="{{ $bobotAssesment->id_sub_cpmk }}">
                            <input type="text" class="form-control" value="[{{ $bobotAssesment->subcpmks->cpmks->kode_cpmk ?? '-' }}] {{ $bobotAssesment->subcpmks->kode_sub_cpmk ?? '-' }}" readonly>
                        </div>
                        <div class="form-group mb-3">
                            <label>Persentase Bobot (%)</label>
                            <input type="number" step="0.01" name="bobot" class="form-control" value="{{ $bobotAssesment->bobot }}" required>
                        </div>
                        <div class="form-group">
                            <button type="submit" class="btn btn-rounded btn-primary mb-3">Simpan</button>
                            <a href="{{ route('bobot_assesment.index') }}" class="btn btn-rounded btn-secondary mb-3">Kembali</a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
