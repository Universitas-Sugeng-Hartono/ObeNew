@extends('layout.home')
@section('inti')
<div class="page-breadcrumb">
    <div class="row">
        <div class="col-12">
            <div class="d-flex align-items-center">
                <h4 class="page-title">Tambah Dosen</h4>
            </div>
        </div>
    </div>
</div>

<div class="container-fluid">
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-body">
                    <h4 class="card-title">Tambah Dosen</h4>
                    <form method="POST" action="{{ route('dosen.store') }}">
                        @csrf
                        <div class="form-group">
                            Nama: <input type="text" name="nama" class="form-control mb-3">
                        </div>
                        <div class="form-group">
                            NIP: <input type="text" name="nip" class="form-control mb-3">
                        </div>
                        <div class="form-group">
                            <button type="submit" class="btn btn-rounded btn-primary mb-3">Simpan</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection