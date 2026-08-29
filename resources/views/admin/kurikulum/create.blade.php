@extends('layout.home')
@section('inti')
<div class="page-breadcrumb">
    <div class="row">
        <div class="col-12">
            <div class="d-flex align-items-center">
                <h4 class="page-title">Tambah Kurikulum</h4>
            </div>
        </div>
    </div>
</div>

<div class="container-fluid">
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-body">
                    <h4 class="card-title">Tambah Kurikulum</h4>
                    <form method="POST" action="{{ route('kurikulum.store') }}">
                        @csrf
                        <label>Kode Kurikulum (ID)</label>
                        <input type="text" name="ID_KURIKULUM" class="form-control mb-3" placeholder="Contoh: K2026" required>

                        <label>Nama Kurikulum</label>
                        <input type="text" name="NAMA_KURIKULUM" class="form-control mb-3" placeholder="Contoh: Kurikulum 2026" required>

                        <label>Prodi</label>
                        <select name="ID_PRODI" class="form-control mb-3" required>
                            <option value="">Pilih Prodi</option>
                            @foreach ($prodi as $p)
                            <option value="{{ $p->ID_PRODI }}">{{ $p->NAMA_PRODI }}</option>
                            @endforeach
                        </select>
                        <div class="form-group">
                            <button type="submit" class="btn btn-rounded btn-primary mb-3">Simpan</button>
                            <a href="{{ route('kurikulum.index') }}"
                                class="btn btn-rounded btn-secondary mb-3">Kembali</a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection