@extends('layout.home')
@section('inti')
<div class="page-breadcrumb">
    <div class="row">
        <div class="col-12">
            <div class="d-flex align-items-center">
                <h4 class="page-title">Data PL</h4>
            </div>
        </div>
    </div>
</div>

<div class="container-fluid">
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-body">
                    <h4 class="card-title">Ubah PL</h4>
                    <form method="POST" action="{{ route('pl.update', $pl->id) }}">
                        @csrf
                        @method('PUT')
                        <label>Kode PL</label>
                        <input type="text" name="kode_pl" value="{{ $pl->kode_pl }}" class="form-control mb-3">
                        <label>Jenis PL</label>
                        <select name="jenis_pl" class="form-control mb-3">
                            <option value="{{$pl->jenis_pl}}">{{$pl->jenis_pl}}</option>
                            <option value="">Pilih Jenis PL</option>
                            <option value="Universitas">Universitas</option>
                            <option value="Fakultas">Fakultas</option>
                            <option value="Prodi">Program Studi</option>
                        </select>
                        <label>Program Studi</label>
                        <select name="program_id" class="form-control mb-3">
                            <option value="">Pilih Progam Studi</option>
                            <option value="Non">Non Program</option>
                            @foreach ($program as $p)
                            <option value="{{ $p->ID_PRODI }}" {{ $pl->program_id == $p->ID_PRODI ? 'selected' : '' }}>
                                {{ $p->NAMA_PRODI }}
                            </option>
                            @endforeach
                        </select>
                        <label>Deskripsi PL</label>
                        <input type="text" name="deskripsi_pl" value="{{ $pl->deskripsi_pl }}"
                            class="form-control mb-3">

                        <label>Capaian PL</label>
                        <input type="text" name="capaian_pl" value="{{ $pl->capaian_pl }}" class="form-control mb-3">

                        <label>Kurikulum</label>
                        <select name="id_kurikulum" class="form-control mb-3">
                            @foreach ($kurikulum as $p)
                            <option value="{{ $p->id }}" {{ $pl->id_kurikulum == $p->id ? 'selected' : '' }}>
                                {{ $p->NAMA_KURIKULUM }}
                            </option>
                            @endforeach
                        </select><br><br>
                        <div class="form-group">
                            <button type="submit" class="btn btn-rounded btn-primary mb-3">Simpan</button>
                            <a class="btn btn-rounded btn-warning mb-3" href="{{ route('pl.index') }}">Kembali</a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection