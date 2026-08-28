@extends('layout.home')
@section('inti')

<div class="page-breadcrumb">
    <div class="row">
        <div class="col-12">
            <div class="d-flex align-items-center">
                <h4 class="page-title">Edit Statistik CPMK-CPL</h4>
            </div>
        </div>
    </div>
</div>

<div class="container-fluid">
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-body">
                    <form method="POST" action="{{ route('statisik.update', $statisik->id) }}">
                        @csrf
                        @method('PUT')

                        <label for="id_cpmk">CPMK</label>
                        <select name="id_cpmk" class="form-control mb-3">
                            <option value="">Pilih CPMK</option>
                            @foreach ($cpmk as $item)
                            <option value="{{ $item->id }}" {{ $item->id == $statisik->id_cpmk ? 'selected' : '' }}>
                                {{ $item->kode ?? 'CPMK '.$item->id }} - {{ $item->deskripsi ?? '' }}
                            </option>
                            @endforeach
                        </select>

                        <label for="id_cpl">CPL</label>
                        <select name="id_cpl" class="form-control mb-3">
                            <option value="">Pilih CPL</option>
                            @foreach ($cpl as $item)
                            <option value="{{ $item->id }}" {{ $item->id == $statisik->id_cpl ? 'selected' : '' }}>
                                {{ $item->id_pl ?? 'CPL '.$item->id }} - {{ $item->deskripsi_cpl ?? '' }}
                            </option>
                            @endforeach
                        </select>

                        <label for="rata_rata_cpmk">Rata-Rata CPMK</label>
                        <input type="number" name="rata_rata_cpmk" step="0.01" min="0" class="form-control mb-3"
                            value="{{ $statisik->rata_rata_cpmk }}">

                        <label for="rata_rata_cpl">Rata-Rata CPL</label>
                        <input type="number" name="rata_rata_cpl" step="0.01" min="0" class="form-control mb-3"
                            value="{{ $statisik->rata_rata_cpl }}">

                        <div class="form-group">
                            <button type="submit" class="btn btn-rounded btn-primary mb-3">Update</button>
                            <a href="{{ route('statisik.index') }}"
                                class="btn btn-rounded btn-secondary mb-3">Kembali</a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection