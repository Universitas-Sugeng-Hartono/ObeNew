@extends('layout.home')
@section('inti')
<div class="page-breadcrumb">
    <div class="row">
        <div class="col-12">
            <div class="d-flex align-items-center">
                <h4 class="page-title">Edit Dosen</h4>
            </div>
        </div>
    </div>
</div>

<div class="container-fluid">
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-body">
                    <h4 class="card-title">Edit Dosen</h4>
                    <form method="POST" action="{{ route('dosen.update', $dosen->id) }}">
                        @csrf
                        @method('PUT')
                        <div class="form-group">
                            <label>Nama</label>
                            <input type="text" name="nama" value="{{ $dosen->nama }}" class="form-control mb-3">
                        </div>
                        <div class="form-group">
                            <label>NIP</label>
                            <input type="number" name="nip" value="{{ $dosen->nip }}" class="form-control mb-3">
                        </div>
                        <div class="form-group">
                            <button type="submit" class="btn btn-rounded btn-primary mb-3">Update</button>
                            <a href="{{ route('dosen.index') }}" class="btn btn-rounded btn-secondary mb-3">Kembali</a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection