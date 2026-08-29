@extends('layout.home')
@section('inti')
<div class="page-breadcrumb">
    <div class="row">
        <div class="col-12">
            <div class="d-flex align-items-center">
                <h4 class="page-title">Data CPMK</h4>
            </div>
        </div>
    </div>
</div>

<div class="container-fluid">
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-body">
                    <h4 class="card-title">Ubah CPMK</h4>
                    <form method="POST" action="{{ route('cpmk.update', $cpmk->id) }}">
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
                        <label>Mata Kuliah</label>
                        <select name="id_cpmk" class="form-control mb-3" required>
                            @foreach ($matkul as $p)
                            <option value="{{ $p->id }}" {{ $cpmk->id_cpmk == $p->id ? 'selected' : '' }}>
                                {{ $p->kode_mk }} - {{ $p->nama_mk }}
                            </option>
                            @endforeach
                        </select>
                        <label>Kode CPMK</label>
                        <input type="text" name="kode_cpmk" value="{{ $cpmk->kode_cpmk }}" class="form-control mb-3" required>
                        <label>Deskripsi</label>
                        <input type="text" name="deskripsi" value="{{ $cpmk->deskripsi }}" class="form-control mb-3" required>
                        <div class="form-group">
                            <button type="submit" class="btn btn-rounded btn-primary mb-3">Simpan</button>
                            <a href="{{ route('cpmk.index') }}" class="btn btn-rounded btn-secondary mb-3">Kembali</a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection