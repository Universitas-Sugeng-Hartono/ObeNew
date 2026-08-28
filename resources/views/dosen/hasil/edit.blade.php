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
                    <h2 class="card-title">Ubah Nilai Mahasiswa</h2>
                    <form method="POST" action="{{ route('hasil.update', $hasil->id) }}">
                        @csrf
                        @method('PUT')

                        <select name="nim" class="form-control mb-3">
                            @foreach ($mahasiswa as $p)
                            <option value="{{ $p->id }}" {{ $hasil->id == $p->id ? 'selected' : '' }}> {{ $p->nama }}
                            </option>
                            @endforeach
                        </select>
                        <label>ID CPL</label>
                        <select name="id_cpl" class="form-control mb-3">
                            @foreach ($cpl as $p)
                            <option value="{{ $p->id }}" {{ $hasil->id == $p->id ? 'selected' : '' }}>
                                {{ $p->deskripsi_cpl }}
                            </option>
                            @endforeach
                        </select>
                        <label>Nilai CPL</label>
                        <input type="number" name="nilai_cpl" step="0.1" min="0" class="form-control mb-3"
                            value="{{ $hasil->nilai_cpl }}">
                        <label>Ajaran AkademikL</label>
                        <input type="year" name="tahun_akademik" value="{{ $hasil->tahun_akademik }}"
                            class="form-control mb-3">
                        <div class="form-group">
                            <button type="submit" class="btn btn-rounded btn-primary mb-3">Ubah</button>
                            <a href="{{ route('hasil.index') }}" class="btn btn-rounded btn-secondary mb-3">Kembali</a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection