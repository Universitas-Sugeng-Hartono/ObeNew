@extends('layout.home')
@section('inti')
<div class="page-breadcrumb">
    <div class="row">
        <div class="col-12">
            <div class="d-flex align-items-center">
                <h4 class="page-title">Daftar CPMK</h4>
            </div>
        </div>
    </div>
</div>

<div class="container-fluid">
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-body">
                    <h4 class="card-title">Data CPMK</h4>
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <div>
                            <a href="{{ route('cpmk.create', ['id_matkul' => request('id_matkul')]) }}" class="btn btn-rounded btn-primary btn-sm">Tambah CPMK</a>
                            @if(request('id_matkul'))
                                <a href="/matkul?mode=obe" class="btn btn-rounded btn-outline-secondary btn-sm ml-2">🔙 Kembali ke Daftar Matkul OBE</a>
                            @endif
                        </div>
                        <form method="GET" action="{{ route('cpmk.index') }}">
                            @if(request('id_matkul'))
                                <input type="hidden" name="id_matkul" value="{{ request('id_matkul') }}">
                            @endif
                            <div class="row">
                                 <div class="col-md-6">
                                     @if(isset($programs) && count($programs) == 1)
                                         <input type="hidden" name="program_id" value="{{ $programs->first()->ID_PRODI }}">
                                     @endif
                                     <select name="program_id" class="form-control btn-sm" {{ isset($programs) && count($programs) == 1 ? 'disabled' : '' }}>
                                         @if(!isset($programs) || count($programs) > 1)
                                             <option value="">- Pilih Prodi -</option>
                                         @endif
                                         @foreach ($programs as $prog)
                                             <option value="{{ $prog->ID_PRODI }}" {{ (request('program_id') == $prog->ID_PRODI || (count($programs) == 1 && $programs->first()->ID_PRODI == $prog->ID_PRODI)) ? 'selected' : '' }}>
                                                 {{ $prog->NAMA_PRODI }}
                                             </option>
                                         @endforeach
                                     </select>
                                 </div>
                                 <div class="col-md-2">
                                     <button class="btn btn-rounded btn-primary btn-sm" type="submit">Search</button>
                                 </div>
                             </div>
                         </form>
                    </div>
                    <div class="table-responsive">
                        <table class="table table-bordered">
                            <tr class="bg-light">
                                <th style="width: 50px;" class="text-center">No.</th>
                                <th style="width: 140px;">Kode CPMK</th>
                                <th>Deskripsi CPMK</th>
                                <th style="width: 140px;" class="text-center">Aksi</th>
                            </tr>
                            @foreach ($data as $item)
                            <tr>
                                <td class="text-center font-weight-bold">{{ $loop->iteration + ($data->currentPage() - 1) * $data->perPage() }}</td>
                                <td><strong class="text-primary">{{ $item->kode_cpmk ?? '-' }}</strong></td>
                                <td>{{ $item->deskripsi }}</td>
                                <td class="text-center">
                                    <a href="{{ route('cpmk.edit', $item->id) }}"
                                        class="btn btn-rounded btn-warning btn-sm">Edit</a>
                                    <form action="{{ route('cpmk.destroy', $item->id) }}" method="POST"
                                        style="display:inline;">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="btn btn-rounded btn-danger btn-sm"
                                            onclick="return confirm('Hapus data ini?')">Hapus</button>
                                    </form>
                                </td>
                            </tr>
                            @endforeach
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection