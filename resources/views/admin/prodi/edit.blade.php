@extends('layout.home')
@section('inti')
<div class="page-breadcrumb">
    <div class="row">
        <div class="col-12">
            <div class="d-flex align-items-center">
                <h4 class="page-title">Daftar Prodi</h4>
            </div>
        </div>
    </div>
</div>

<div class="container-fluid">
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-body">
                    <h4 class="card-title">Ubah Data Prodi</h4>
                    <form method="POST" action="{{ route('prodi.update', $prodi->id) }}">
                        @csrf
                        @method('PUT')

                        <label>ID Prodi</label>
                        <input type="text" name="ID_PRODI" value="{{ $prodi->ID_PRODI }}" class="form-control mb-3">

                        <label>Nama Prodi</label>
                        <input type="text" name="NAMA_PRODI" value="{{ $prodi->NAMA_PRODI }}" class="form-control mb-3">

                        <label>Fakultas</label>
                        <input type="text" name="FAKULTAS" value="{{ $prodi->FAKULTAS }}" class="form-control mb-3">
                        <div class="form-group">
                            <button type="submit" class="btn btn-rounded btn-primary mb-3">Update</button>
                            <a class="btn btn-rounded btn-warning mb-3" href="{{ route('prodi.index') }}">Kembali</a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection