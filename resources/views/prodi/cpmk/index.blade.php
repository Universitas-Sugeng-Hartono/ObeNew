@extends('layout.home')

@push('styles')
<style>
    /* Pelebaran container dan tabel CPMK agar selebar menu PL & CPL */
    .page-wrapper > .page-breadcrumb {
        padding-left: 24px !important;
        padding-right: 24px !important;
    }
    .table-cpmk {
        width: 100% !important;
    }
    .table-cpmk th, .table-cpmk td {
        vertical-align: middle !important;
    }
</style>
@endpush

@section('inti')
<div class="page-breadcrumb">
    <div class="row">
        <div class="col-12">
            <div class="d-flex align-items-center justify-content-between">
                <h4 class="page-title text-dark font-weight-bold">Daftar CPMK</h4>
            </div>
        </div>
    </div>
</div>

<div class="px-3 px-md-4 mt-3">
    <div class="row">
        <div class="col-12">
            <div class="card shadow-sm border-0" style="border-radius: 12px; width: 100%;">
                <div class="card-body">
                    <div class="d-flex flex-wrap align-items-center justify-content-between mb-4 pb-2 border-bottom" style="gap: 10px;">
                        <div>
                            @if(session('siakad_user_role') != 5)
                            <a href="{{ route('cpmk.create', ['id_matkul' => request('id_matkul')]) }}" class="btn btn-primary btn-rounded px-3 py-2 font-weight-bold shadow-sm" style="font-size: 13px;">
                                <i class="fas fa-plus mr-1"></i> Tambah CPMK
                            </a>
                            @endif
                            @if(request('id_matkul'))
                                <a href="/matkul?mode=obe" class="btn btn-rounded btn-outline-secondary btn-sm ml-2 font-weight-bold">🔙 Kembali ke Daftar Matkul OBE</a>
                            @endif
                        </div>
                        <form method="GET" action="{{ route('cpmk.index') }}" class="d-flex align-items-center" style="gap: 8px;">
                            @if(request('id_matkul'))
                                <input type="hidden" name="id_matkul" value="{{ request('id_matkul') }}">
                            @endif
                            @if(isset($programs) && count($programs) == 1)
                                <input type="hidden" name="program_id" value="{{ $selectedProdi }}">
                            @else
                                <select name="program_id" class="form-control form-control-sm" style="min-width: 180px; max-width: 220px; height: 34px; border-radius: 6px;" onchange="this.form['id_kurikulum'].value=''; this.form.submit()" {{ isset($programs) && count($programs) == 1 ? 'disabled' : '' }}>
                                    @if(!isset($programs) || count($programs) > 1)
                                        <option value="">- Pilih Prodi -</option>
                                    @endif
                                    @if(isset($programs))
                                        @foreach ($programs as $prog)
                                            <option value="{{ $prog->ID_PRODI }}" {{ (request('program_id') == $prog->ID_PRODI || (isset($selectedProdi) && $selectedProdi == $prog->ID_PRODI)) ? 'selected' : '' }}>
                                                {{ $prog->NAMA_PRODI }}
                                            </option>
                                        @endforeach
                                    @endif
                                </select>
                            @endif

                            <select name="id_kurikulum" class="form-control form-control-sm" style="min-width: 160px; max-width: 200px; height: 34px; border-radius: 6px;" onchange="this.form.submit()">
                                <option value="">-- Semua Kurikulum --</option>
                                @if(isset($kurikulums))
                                    @foreach($kurikulums as $kur)
                                        <option value="{{ $kur->id }}" {{ (isset($selectedKurikulum) && ($selectedKurikulum == $kur->id || $selectedKurikulum == $kur->ID_KURIKULUM)) ? 'selected' : '' }}>
                                            {{ $kur->NAMA_KURIKULUM }}
                                        </option>
                                    @endforeach
                                @endif
                            </select>

                            <button class="btn btn-primary btn-sm btn-rounded font-weight-bold px-3" type="submit" style="height: 34px; white-space: nowrap;">
                                <i class="fas fa-search mr-1"></i> Filter
                            </button>

                            <span class="badge badge-secondary px-3 py-2 font-weight-bold text-dark bg-light border" style="border-radius: 8px; font-size: 12px; white-space: nowrap;" title="Tahun Akademik & Semester Aktif">
                                <i class="fas fa-calendar-check mr-1 text-info"></i> TA: {{ $aktifTahunAjaranGlobal ?? '2025/2026' }} ({{ $aktifSemesterGlobal ?? 'Ganjil' }})
                            </span>
                        </form>
                    </div>

                    @if($data->isEmpty())
                        <div class="text-center py-5 text-muted">
                            <i class="fas fa-folder-open fa-3x mb-3 text-secondary"></i>
                            <p class="font-weight-bold mb-0">Belum ada data CPMK yang dikonfigurasi pada kurikulum / prodi ini.</p>
                        </div>
                    @else
                        <div class="table-responsive" style="border: 1px solid #ced4da; border-radius: 8px; width: 100%;">
                            <table class="table table-bordered table-cpmk text-dark mb-0" style="color: #000; font-size: 13px; width: 100% !important;">
                                <thead style="background-color: #e2e6ea; color: #000;">
                                    <tr class="font-weight-bold text-dark" style="color: #000; border-bottom: 2px solid #ced4da;">
                                        <th style="width: 50px; color: #000;" class="text-center font-weight-bold">No.</th>
                                        <th style="width: 140px; color: #000;" class="font-weight-bold">Kode CPMK</th>
                                        <th style="width: 180px; color: #000;" class="font-weight-bold">Kurikulum</th>
                                        <th style="color: #000; min-width: 320px;" class="font-weight-bold">Deskripsi CPMK</th>
                                        @if(session('siakad_user_role') != 5)
                                        <th style="width: 140px; color: #000;" class="text-center font-weight-bold">Aksi</th>
                                        @endif
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($data as $item)
                                    <tr>
                                        <td class="text-center font-weight-bold text-dark align-middle">{{ $loop->iteration + ($data->currentPage() - 1) * $data->perPage() }}</td>
                                        <td class="align-middle"><strong class="text-primary font-weight-bold">{{ $item->kode_cpmk ?? '-' }}</strong></td>
                                        <td class="align-middle">
                                            <span class="font-weight-bold text-dark" style="color: #000 !important;">
                                                {{ $item->nama_kurikulum }}
                                            </span>
                                        </td>
                                        <td class="align-middle font-weight-medium text-dark" style="color: #000 !important;">{{ $item->deskripsi }}</td>
                                        @if(session('siakad_user_role') != 5)
                                        <td class="text-center align-middle">
                                            <a href="{{ route('cpmk.edit', $item->id) }}"
                                                class="btn btn-rounded btn-warning btn-sm font-weight-bold text-dark px-3 py-1">Edit</a>
                                            <form action="{{ route('cpmk.destroy', $item->id) }}" method="POST"
                                                style="display:inline;">
                                                @csrf @method('DELETE')
                                                <button type="submit" class="btn btn-rounded btn-danger btn-sm font-weight-bold px-3 py-1"
                                                    onclick="return confirm('Hapus data ini?')">Hapus</button>
                                            </form>
                                        </td>
                                        @endif
                                    </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>

                        {{-- Pagination Links --}}
                        @if(method_exists($data, 'links'))
                            <div class="d-flex justify-content-end mt-3">
                                {{ $data->appends(request()->query())->links() }}
                            </div>
                        @endif
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>
@endsection