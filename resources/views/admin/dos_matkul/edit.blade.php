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
                    <h4 class="card-title">Edit Dosen Matkul</h4>
                    <form method="POST" action="{{ route('dosenmatkul.update', $dosen->id) }}">
                        @csrf
                        @method('PUT')

                        <label>Dosen</label>
                        <select name="nip" class="form-control mb-3">
                            @foreach ($dosens as $d)
                            <option value="{{ $d->id }}" {{ $dosen->id == $d->id ? 'selected' : '' }}>
                                {{ $d->nama }}
                            </option>
                            @endforeach
                        </select>

                        <label>Matkul</label>
                        <select name="kode_mk" class="form-control mb-3">
                            @foreach ($matkul as $p)
                            <option value="{{ $p->id }}" {{ $dosen->id == $p->id ? 'selected' : '' }}>
                                {{ $p->nama_mk }}
                            </option>
                            @endforeach
                        </select>

                        <label>Akademik</label>
                        <input type="number" name="akademik" value="{{ $dosen->akademik }}" class="form-control mb-3">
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