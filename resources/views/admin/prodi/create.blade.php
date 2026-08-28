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
                    <h4 class="card-title">Tambah Data Prodi</h4>
                    <form method="POST" action="{{ route('prodi.store') }}">
                        @csrf
                        ID Prodi: <input type="text" name="ID_PRODI" class="form-control mb-3">
                        Nama Prodi: <input type="text" name="NAMA_PRODI" class="form-control mb-3">
                        Fakultas: <input type="text" name="FAKULTAS" class="form-control mb-3">
                        <button type="submit" class="btn btn-rounded btn-primary mb-3">Simpan</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection