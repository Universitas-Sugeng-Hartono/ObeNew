@extends('layout.home')
@section('inti')
<div class="page-breadcrumb">
    <div class="row">
        <div class="col-12">
            <div class="d-flex align-items-center">
                <h4 class="page-title">Ubah Kurikulum</h4>
            </div>
        </div>
    </div>
</div>

<div class="container-fluid">
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-body">
                    <h4 class="card-title">Ubah Kurikulum</h4>
                    <form method="POST" action="{{ route('kurikulum.update', $kurikulum->id) }}">
                        @csrf
                        @method('PUT')

                        <label>Kode Kurikulum (ID)</label>
                        <input type="text" name="ID_KURIKULUM" value="{{ $kurikulum->ID_KURIKULUM }}" class="form-control mb-3" required>

                        <label>Nama Kurikulum</label><br>
                        <input type="text" name="NAMA_KURIKULUM" value="{{ $kurikulum->NAMA_KURIKULUM }}"
                            class="form-control mb-3" required>

                        <label>Prodi</label>
                        <select name="ID_PRODI" class="form-control mb-3" required>
                            @foreach ($prodi as $p)
                            <option value="{{ $p->ID_PRODI }}" {{ $kurikulum->ID_PRODI == $p->ID_PRODI ? 'selected' : '' }}>
                                {{ $p->NAMA_PRODI }}
                            </option>
                            @endforeach
                        </select>
                        <div class="form-group">
                            <button type="submit" class="btn btn-rounded btn-primary mb-3">Ubah</button>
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