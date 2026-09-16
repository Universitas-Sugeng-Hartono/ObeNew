@extends('layout.home')
@section('inti')
<div class="page-breadcrumb">
    <div class="row">
        <div class="col-12">
            <div class="d-flex align-items-center">
                <h4 class="page-title">Tambah PL</h4>
            </div>
        </div>
    </div>
</div>

<div class="container-fluid">
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-body">
                    <h4 class="card-title">Tambah PL</h4>
                    <form method="POST" action="{{ route('pl.store') }}">
                        @csrf
                        <label>Kode PL</label>
                        <input type="text" name="kode_pl" class="form-control mb-3" placeholder="Contoh: PL-1">
                        <label>Jenis PL</label>
                        <select name="jenis_pl" class="form-control mb-3">
                            <option value="">Pilih Jenis PL</option>
                            <option value="Universitas">Universitas</option>
                            <option value="Fakultas">Fakultas</option>
                            <option value="Prodi">Program Studi</option>
                        </select>
                        @php
                            $userProdiId = session('siakad_user_prodi_id') ?? (auth()->check() ? (auth()->user()->id_prodi ?? auth()->user()->program_id) : null);
                        @endphp
                        <label>Program Studi</label>
                        <select name="program_id" class="form-control mb-3">
                            <option value="">Pilih Program Studi</option>
                            @foreach ($program as $p)
                            <option value="{{ $p->ID_PRODI }}" {{ old('program_id', $userProdiId) == $p->ID_PRODI ? 'selected' : '' }}>{{ $p->NAMA_PRODI }}</option>
                            @endforeach
                        </select>
                        <label>Deskripsi PL</label>
                        <input type="text" name="deskripsi_pl" class="form-control mb-3">
                        <label>Capaian PL</label>
                        <input type="text" name="capaian_pl" class="form-control mb-3">
                        <label>Kurikulum</label>
                        <select name="id_kurikulum" class="form-control mb-3">
                            @foreach ($kurikulum as $p)
                            <option value="{{ $p->id }}" {{ (isset($selectedKurikulum) && ($selectedKurikulum == $p->id || $selectedKurikulum == $p->ID_KURIKULUM)) ? 'selected' : '' }}>{{ $p->NAMA_KURIKULUM }}</option>
                            @endforeach
                        </select>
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