@extends('layout.home')
@section('inti')
<div class="page-breadcrumb">
    <div class="row">
        <div class="col-12">
            <div class="d-flex align-items-center">
                <h4 class="page-title">Data MK CPMK</h4>
            </div>
        </div>
    </div>
</div>
<div class="container-fluid">
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-body">
                    <h4 class="card-title">Ubah MK CPMK</h4>
                    <form method="POST" action="{{ route('mkcpmk.update', $mkcpmk->id) }}">
                        @csrf
                        @method('PUT')
                        <label>CPMK</label>
                        <select name="id_cpmk" class="form-control mb-3">
                            @foreach ($cpmk as $p)
                            <option value="{{ $p->id }}" {{ $mkcpmk->id_cpmk == $p->id ? 'selected' : '' }}>
                                {{ $p->deskripsi }}
                            </option>
                            @endforeach
                        </select>
                        <label>CPL</label>
                        <select name="id_mk" class="form-control mb-3">
                            @foreach ($matkul as $p)
                            <option value="{{ $p->id }}" {{ $mkcpmk->id_mk == $p->id ? 'selected' : '' }}>
                                {{ $p->kode_mk }}
                            </option>
                            @endforeach
                        </select>=
                        <label>Bobot</label><br>
                        <input type="number" name="bobot" value="{{ $mkcpmk->bobot }}" class="form-control mb-3">
                        <div class="form-group">
                            <button type="submit" class="btn btn-rounded btn-primary mb-3">Simpan</button>
                            <a class="btn btn-rounded btn-warning mb-3" href="{{ route('mkcpmk.index') }}">Kembali</a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection