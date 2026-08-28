@extends('layout.home')
@section('inti')
<div class="page-breadcrumb">
    <div class="row">
        <div class="col-12">
            <div class="d-flex align-items-center">
                <h4 class="page-title">Ubah Data Assesment</h4>
            </div>
        </div>
    </div>
</div>

<div class="container-fluid">
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-body">
                    <h4 class="card-title">Ubah Assesment</h4>
                    <form method="POST" action="{{ route('assesment.update', $assesment->id) }}">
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
                            <input type="hidden" name="program_id" value="{{ $assesment->program_id }}">
                            <input type="text" class="form-control" value="{{ $assesment->prodis->NAMA_PRODI ?? '-' }}" readonly>
                        </div>
                        <div class="form-group mb-3">
                            <label>Mata Kuliah</label>
                            <input type="hidden" name="id_matkul" value="{{ $assesment->id_matkul }}">
                            <input type="text" class="form-control" value="{{ $assesment->matkuls->kode_mk ?? '-' }} - {{ $assesment->matkuls->nama_mk ?? '-' }}" readonly>
                        </div>
                        <div class="form-group mb-3">
                            <label>Nama Assesment (Contoh: UTS, UAS, Tugas 1)</label>
                            <input type="text" name="nama_assesment" class="form-control" value="{{ $assesment->nama_assesment }}" required>
                        </div>
                        <div class="form-group mb-3">
                            <label>Bobot Keseluruhan (%) (Maksimal 100)</label>
                            <input type="number" step="0.01" name="bobot" class="form-control" value="{{ $assesment->bobot }}" required>
                        </div>
                        <div class="form-group">
                            <button type="submit" class="btn btn-rounded btn-primary mb-3">Simpan</button>
                            <a href="{{ route('assesment.index') }}" class="btn btn-rounded btn-secondary mb-3">Kembali</a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
