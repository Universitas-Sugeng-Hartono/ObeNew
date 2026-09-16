@extends('layout.home')
@section('inti')
<div class="page-breadcrumb">
    <div class="row">
        <div class="col-12">
            <div class="d-flex align-items-center">
                <h4 class="page-title">Data CPMK CPL</h4>
            </div>
        </div>
    </div>
</div>

<div class="container-fluid">
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-body">
                    <h4 class="card-title">Ubah CPMK CPL</h4>
                    <form method="POST" action="{{ route('cpmkcpl.update', $cpmkcpl->id) }}">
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
                        <label>CPMK</label>
                        <select name="id_cpmk" class="form-control mb-3" required>
                            @foreach ($cpmks as $p)
                            <option value="{{ $p->id }}" {{ $cpmkcpl->id_cpmk == $p->id ? 'selected' : '' }}>
                                {{ $p->kode_cpmk ?? '' }} - {{ $p->deskripsi }} ({{ $p->matkuls->isNotEmpty() ? $p->matkuls->pluck('kode_mk')->implode(', ') : '' }})
                            </option>
                            @endforeach
                        </select>
                        <label>CPL</label>
                        <select name="id_cpl" class="form-control mb-3" required>
                            @foreach ($cpl as $p)
                            <option value="{{ $p->id }}" {{ $cpmkcpl->id_cpl == $p->id ? 'selected' : '' }}>
                                {{ $p->kode_cpl ?? $p->id_pl }} - {{ $p->deskripsi_cpl }}
                            </option>
                            @endforeach
                        </select>
                        <label>Bobot</label>
                        <input type="number" name="bobot" step="0.01" min="0" value="{{ $cpmkcpl->bobot }}" class="form-control mb-3" required>
                        <div class="form-group">
                            <button type="submit" class="btn btn-rounded btn-primary mb-3">Simpan</button>
                            <a href="{{ route('cpmkcpl.index') }}"
                                class="btn btn-rounded btn-secondary mb-3">Kembali</a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection