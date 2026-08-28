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
                    <h4 class="card-title">Tambah Dosen Matkul</h4>
                    <form method="POST" action="{{ route('dosenmatkul.store') }}">
                        @csrf
                        <label>Dosen</label>
                        <select name="nip" class="form-control mb-3">
                            <option value="">Pilih Dosen</option>
                            @foreach ($dosen as $d)
                            <option value="{{ $d->id }}">{{ $d->nama }}</option>
                            @endforeach
                        </select>

                        <label>Matkul</label>
                        <select name="kode_mk" class="form-control mb-3">
                            <option value="">Pilih Matakuliah</option>
                            @foreach ($matkul as $m)
                            <option value="{{ $m->id }}">{{ $m->nama_mk }}</option>
                            @endforeach
                        </select>

                        <label>Akademik</label>
                        <!-- <input type="number" name="akademik" class="form-control mb-3"> -->
                        <select name="akademik" id="akademik" class="form-control mb-3">
                            <option value="">Pilih Akademik</option>
                            @for($i = date('Y'); $i >= 2021; $i--)
                            <option value="{{ $i }}">{{ $i }}</option>
                            @endfor
                        </select>
                        <div class="form-group">
                            <button type="submit" class="btn btn-rounded btn-primary mb-3">Simpan</button>
                            <a href="{{ route('dosenmatkul.index') }}"
                                class="btn btn-rounded btn-secondary mb-3">Kembali</a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection