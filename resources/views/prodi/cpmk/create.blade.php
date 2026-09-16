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
                    <h4 class="card-title font-weight-bold mb-4">Tambah Master CPMK</h4>
                    <form method="POST" action="{{ route('cpmk.store') }}">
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
                        
                        <div class="form-group mb-3">
                            <label class="font-weight-bold">Program Studi <span class="text-danger">*</span></label>
                            @if(isset($programs) && count($programs) == 1)
                                <input type="hidden" name="program_id" value="{{ $programs->first()->ID_PRODI }}">
                                <input type="text" class="form-control bg-light font-weight-bold text-dark" value="{{ $programs->first()->NAMA_PRODI }}" readonly>
                            @else
                                <select name="program_id" class="form-control" required>
                                    <option value="">Pilih Program Studi</option>
                                    @foreach ($programs as $program)
                                        <option value="{{ $program->ID_PRODI }}">{{ $program->NAMA_PRODI }}</option>
                                    @endforeach
                                </select>
                            @endif
                        </div>

                        <div class="form-group mb-3">
                            <label class="font-weight-bold">Kurikulum <span class="text-danger">*</span></label>
                            <select name="id_kurikulum" class="form-control" required>
                                <option value="">Pilih Kurikulum</option>
                                @foreach ($kurikulums as $kurikulum)
                                    <option value="{{ $kurikulum->id }}" {{ (isset($selectedKurikulum) && ($selectedKurikulum == $kurikulum->id || $selectedKurikulum == $kurikulum->ID_KURIKULUM)) ? 'selected' : '' }}>{{ $kurikulum->NAMA_KURIKULUM }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="form-group mb-3">
                            <label class="font-weight-bold">Kode CPMK <span class="text-danger">*</span></label>
                            <input type="text" name="kode_cpmk" class="form-control" placeholder="Contoh: CPMK-01" required>
                        </div>

                        <div class="form-group mb-4">
                            <label class="font-weight-bold">Deskripsi CPMK <span class="text-danger">*</span></label>
                            <textarea name="deskripsi" class="form-control" rows="3" placeholder="Masukkan deskripsi capaian pembelajaran..." required></textarea>
                        </div>

                        <div class="form-group mb-0">
                            <button type="submit" class="btn btn-rounded btn-primary px-4 font-weight-bold">Simpan CPMK</button>
                            <a href="{{ route('cpmk.index') }}" class="btn btn-rounded btn-secondary px-4 font-weight-bold ml-2">Kembali</a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection