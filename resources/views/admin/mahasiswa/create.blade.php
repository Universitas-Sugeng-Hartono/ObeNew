@extends('layout.home')
@section('inti')
<div class="page-breadcrumb">
    <div class="row">
        <div class="col-12">
            <div class="d-flex align-items-center">
                <h4 class="page-title">Daftar Mahasiswa</h4>
            </div>
        </div>
    </div>
</div>

<div class="container-fluid">
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-body">
                    <h4 class="card-title">Data Mahasiswa</h4>
                    <form method="POST" action="{{ route('mahasiswa.store') }}">
                        @csrf
                        <div class="form-group">
                            <label>Nama Mahasiswa</label>
                            <input type="text" name="nama" class="form-control mb-3">
                        </div>
                        <div class="form-group">
                            <label>NIM Mahasiswa</label>
                            <input type="number" name="nim" class="form-control mb-3">
                        </div>
                        <div class="form-group">
                            <label>Prodi</label>
                            <select name="prodi" class="form-control mb-3">
                                <option value="">Pilih Prodi</option>
                                @foreach ($prodi as $p)
                                <option value="{{ $p->id }}">{{ $p->NAMA_PRODI }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="form-group">
                            <label>Angkatan Mahasiswa</label>
                            <select name="angkatan" id="angkatan" class="form-control mb-3">
                                <option value="">Pilih Angkatan</option>
                                @for($i = date('Y'); $i >= 2021; $i--)
                                <option value="{{ $i }}">{{ $i }}</option>
                                @endfor
                            </select>
                        </div>
                        <div class="form-group">
                            <button type="submit" class="btn btn-rounded btn-primary mb-3">Simpan</button>
                            <a class="btn btn-rounded btn-warning mb-3"
                                href="{{ route('kurikulum.index') }}">Kembali</a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection