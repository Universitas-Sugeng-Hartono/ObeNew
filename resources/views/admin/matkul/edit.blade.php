@extends('layout.home')
@section('inti')
<div class="page-breadcrumb">
    <div class="row">
        <div class="col-12">
            <div class="d-flex align-items-center">
                <h4 class="page-title">Daftar Mata Kuliah</h4>
            </div>
        </div>
    </div>
</div>

<div class="container-fluid">
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-body">
                    <h4 class="card-title">Ubah Mata Kuliah</h4>
                    <form method="POST" action="{{ route('matkul.update', $matkul->id) }}">
                        @csrf
                        @method('PUT')

                        <label>Kode Mata Kuliah</label>
                        <input type="text" name="kode_mk" value="{{ $matkul->kode_mk }}" class="form-control mb-3">
                        <label>Nama Mata Kuliah</label>
                        <input type="text" name="nama_mk" value="{{ $matkul->nama_mk }}"
                            class="form-control mb-3">
                        <label>SKS Mata Kuliah</label>
                        <input type="number" name="sks" value="{{ $matkul->sks }}" class="form-control mb-3">
                        <label>Semester</label>
                        <input type="text" name="semester" value="{{ $matkul->semester }}" placeholder="Contoh: 1, 2, 3..." class="form-control mb-3">

                        <label>Prodi</label>
                        <select name="id_prodi" class="form-control mb-3">
                            <option value="">Pilih Prodi</option>
                            @foreach ($prodi as $p)
                            <option value="{{ $p->ID_PRODI }}" {{ $matkul->id_prodi == $p->ID_PRODI ? 'selected' : '' }}>
                                {{ $p->NAMA_PRODI }}
                            </option>
                            @endforeach
                        </select>

                        <label>Kurikulum</label>
                        <select name="id_kurikulum" class="form-control mb-3">
                            <option value="">Pilih Kurikulum</option>
                            @foreach ($kurikulum as $k)
                            <option value="{{ $k->id }}" {{ $matkul->id_kurikulum == $k->id ? 'selected' : '' }}>
                                {{ $k->NAMA_KURIKULUM }}
                            </option>
                            @endforeach
                        </select>
                        <div class="form-group">
                            <button type="submit" class="btn btn-rounded btn-primary mb-3">Ubah</button>
                            <a class="btn btn-rounded btn-warning mb-3" href="{{ route('matkul.index') }}">Kembali</a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection