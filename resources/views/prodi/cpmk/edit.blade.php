@extends('layout.home')
@section('inti')
<div class="page-breadcrumb">
    <div class="row">
        <div class="col-12">
            <div class="d-flex align-items-center">
                <h4 class="page-title text-dark font-weight-bold">Master Data CPMK</h4>
            </div>
        </div>
    </div>
</div>

<div class="container-fluid">
    <div class="row">
        <div class="col-12">
            <div class="card shadow-sm border-0" style="border-radius: 12px;">
                <div class="card-body">
                    <h4 class="card-title font-weight-bold mb-4">Ubah Master CPMK</h4>
                    <form method="POST" action="{{ route('cpmk.update', $cpmk->id) }}">
                        @if ($errors->any())
                            <div class="alert alert-danger">
                                <ul class="mb-0">
                                    @foreach ($errors->all() as $error)
                                        <li>{{ $error }}</li>
                                    @endforeach
                                </ul>
                            </div>
                        @endif
                        @csrf
                        @method('PUT')

                        <div class="form-group mb-3">
                            <label class="font-weight-bold">Kurikulum <span class="text-danger">*</span></label>
                            <select name="id_kurikulum" class="form-control" required>
                                <option value="">Pilih Kurikulum</option>
                                @foreach ($kurikulums as $kurikulum)
                                    <option value="{{ $kurikulum->id }}" {{ $cpmk->id_kurikulum == $kurikulum->id ? 'selected' : '' }}>
                                        {{ $kurikulum->NAMA_KURIKULUM }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div class="form-group mb-3">
                            <label class="font-weight-bold">Kode CPMK <span class="text-danger">*</span></label>
                            <input type="text" name="kode_cpmk" value="{{ $cpmk->kode_cpmk }}" class="form-control" placeholder="Contoh: CPMK-01" required>
                        </div>

                        <div class="form-group mb-4">
                            <label class="font-weight-bold">Deskripsi CPMK <span class="text-danger">*</span></label>
                            <textarea name="deskripsi" class="form-control" rows="3" required>{{ $cpmk->deskripsi }}</textarea>
                        </div>

                        <div class="form-group mb-0">
                            <button type="submit" class="btn btn-rounded btn-primary px-4 font-weight-bold">Simpan Perubahan</button>
                            <a href="{{ route('cpmk.index') }}" class="btn btn-rounded btn-secondary px-4 font-weight-bold ml-2">Kembali</a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection