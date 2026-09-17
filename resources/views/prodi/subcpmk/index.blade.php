@extends('layout.home')
@section('inti')
<div class="page-breadcrumb">
    <div class="row">
        <div class="col-12">
            <div class="d-flex align-items-center">
                <h4 class="page-title">Daftar Sub CPMK</h4>
            </div>
        </div>
    </div>
</div>

<div class="container-fluid">
    <div class="row">
        <div class="col-12">
            @if (session('success'))
                <div class="alert alert-success">{{ session('success') }}</div>
            @endif
            <div class="card">
                <div class="card-body">
                    <h4 class="card-title">Data Sub CPMK</h4>
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <div>
                            <a href="{{ route('subcpmk.create') }}" class="btn btn-rounded btn-primary btn-sm">Tambah Sub CPMK</a>
                            <button type="button" class="btn btn-rounded btn-info btn-sm ml-2" data-toggle="modal" data-target="#modalCopySubCpmk">
                                📋 Salin Sub-CPMK dari TA Lain
                            </button>
                        </div>
                        <form method="GET" action="{{ route('subcpmk.index') }}" class="d-flex align-items-center" style="gap: 8px;">
                            <select name="tahun_akademik" class="form-control form-control-sm" style="width: 130px;" onchange="this.form.submit()">
                                @foreach($tahunAkademikList as $ta)
                                    <option value="{{ $ta }}" {{ $selectedTahun == $ta ? 'selected' : '' }}>TA {{ $ta }}</option>
                                @endforeach
                            </select>
                            <select name="semester" class="form-control form-control-sm" style="width: 145px;" onchange="this.form.submit()">
                                <option value="">-- Sem. (Semua) --</option>
                                <option value="Ganjil" {{ $selectedSemester == 'Ganjil' ? 'selected' : '' }}>Semester Ganjil</option>
                                <option value="Genap" {{ $selectedSemester == 'Genap' ? 'selected' : '' }}>Semester Genap</option>
                                @for($s = 1; $s <= 10; $s++)
                                    <option value="{{ $s }}" {{ $selectedSemester == (string)$s ? 'selected' : '' }}>Semester {{ $s }}</option>
                                @endfor
                            </select>
                            <select name="program_id" class="form-control form-control-sm" style="min-width: 170px;" onchange="this.form.submit()">
                                <option value="">-- Semua Prodi --</option>
                                @foreach ($programs as $prog)
                                    <option value="{{ $prog->ID_PRODI }}" {{ request('program_id') == $prog->ID_PRODI ? 'selected' : '' }}>
                                        {{ $prog->NAMA_PRODI }}
                                    </option>
                                @endforeach
                            </select>
                            <button class="btn btn-rounded btn-primary btn-sm" type="submit">Cari</button>
                        </form>
                    </div>
                    <div class="table-responsive">
                        <table class="table table-bordered table-striped align-middle text-dark" style="color: #000;">
                            <thead class="bg-light font-weight-bold text-dark" style="color: #000; border-bottom: 2px solid #ced4da;">
                                <tr>
                                    <th width="8%" class="text-center font-weight-bold" style="color: #000;">No.</th>
                                    <th class="font-weight-bold" style="color: #000;">Program Studi</th>
                                    <th class="font-weight-bold" style="color: #000;">Mata Kuliah</th>
                                    <th class="text-center font-weight-bold" width="20%" style="color: #000;">Jumlah Sub-CPMK</th>
                                    <th class="text-center font-weight-bold" width="22%" style="color: #000;">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                @php
                                    $groupedData = $data->groupBy(function($item) {
                                        return $item->id_matkul ?? ($item->cpmks->id_cpmk ?? $item->id_cpmk);
                                    });
                                @endphp
                                @forelse ($groupedData as $matkulId => $items)
                                @php
                                    $first = $items->first();
                                    $matkulObj = $first->matkuls ?? ($first->cpmks && $first->cpmks->matkuls ? $first->cpmks->matkuls : null);
                                    $matkulName = $matkulObj ? ($matkulObj->kode_mk . ' - ' . $matkulObj->nama_mk) : 'Mata Kuliah Tidak Ditemukan';
                                    $matkulCode = $matkulObj ? $matkulObj->kode_mk : '-';
                                @endphp
                                <tr>
                                    <td class="text-center font-weight-bold">{{ $loop->iteration }}</td>
                                    <td>{{ $first->prodis->NAMA_PRODI ?? '-' }}</td>
                                    <td>
                                        <strong class="text-dark">{{ $matkulName }}</strong>
                                        @if($matkulObj && $matkulObj->semester)
                                            <span class="badge badge-dark ml-2 px-2 py-1 font-weight-bold" style="background-color: #212529 !important; color: #ffffff !important; font-size: 11px; border-radius: 4px;">
                                                Semester {{ $matkulObj->semester }}
                                            </span>
                                        @endif
                                    </td>
                                    <td class="text-center">
                                        <span class="badge bg-primary text-white px-3 py-1 font-weight-bold" style="font-size: 13px; border-radius: 6px;">
                                            {{ $items->count() }} Sub-CPMK
                                        </span>
                                    </td>
                                    <td class="text-center">
                                        <button class="btn btn-rounded btn-info btn-sm show-detail-btn font-weight-bold"
                                            data-matkul-id="{{ $matkulId }}"
                                            data-matkul-code="{{ $matkulCode }}"
                                            data-matkul-name="{{ $matkulName }}">
                                            <i class="fas fa-list mr-1"></i> Detail Sub-CPMK & Aksi
                                        </button>
                                    </td>
                                </tr>
                                @empty
                                <tr>
                                    <td colspan="5" class="text-center text-muted py-4">Belum ada data Sub-CPMK yang diinput.</td>
                                </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                    <div class="mt-3 d-flex justify-content-center">
                        {{ $data->links() }}
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Modal Detail Sub-CPMK -->
<div class="modal fade" id="detailSubCpmkModal" tabindex="-1" aria-labelledby="detailSubCpmkModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg" style="border-radius: 12px;">
            <div class="modal-header bg-info text-white" style="border-top-left-radius: 12px; border-top-right-radius: 12px;">
                <h5 class="modal-title font-weight-bold text-white" id="detailSubCpmkModalLabel">
                    <i class="fas fa-list-ul mr-1"></i> Detail Sub-CPMK Mata Kuliah
                </h5>
                <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body p-4">
                <div class="mb-3 p-3 bg-light rounded border-left border-info shadow-sm" style="border-left-width: 4px !important;">
                    <span class="text-muted d-block small font-weight-bold text-uppercase">Mata Kuliah</span>
                    <h5 class="font-weight-bold text-dark mb-0" id="modalMatkulInfo">Kode MK - Nama MK</h5>
                </div>
                
                <div class="table-responsive" style="max-height: 350px; overflow-y: auto;">
                    <table class="table table-bordered table-striped text-center align-middle mb-0" style="font-size: 13px;">
                        <thead class="bg-light">
                            <tr>
                                <th width="14%" class="text-left">CPMK Induk</th>
                                <th width="14%" class="text-left">Kode Sub-CPMK</th>
                                <th width="12%" class="text-center">Bobot CPMK</th>
                                <th width="14%" class="text-left">Kurikulum</th>
                                <th class="text-left">Deskripsi Sub-CPMK</th>
                                <th width="22%" class="text-center">Aksi</th>
                            </tr>
                        </thead>
                        <tbody id="modalSubCpmkTableBody">
                            <!-- Loaded dynamically via JS -->
                        </tbody>
                    </table>
                </div>
            </div>
            <div class="modal-footer bg-light" style="border-bottom-left-radius: 12px; border-bottom-right-radius: 12px;">
                <button type="button" class="btn btn-secondary btn-rounded px-4 font-weight-bold" data-dismiss="modal">Tutup</button>
            </div>
        </div>
    </div>
</div>

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script>
$(document).ready(function() {
    const auditData = @json($auditData);

    $('.show-detail-btn').on('click', function() {
        const matkulId = $(this).data('matkul-id');
        const matkulName = $(this).data('matkul-name');

        $('#modalMatkulInfo').text(matkulName);

        const mappings = auditData.filter(item => {
            const mId = item.id_matkul || (item.cpmks ? item.cpmks.id_cpmk : item.id_cpmk);
            return mId == matkulId;
        });

        let tableRows = '';
        mappings.forEach((item, idx) => {
            const cpmkKode = item.cpmks ? item.cpmks.kode_cpmk : '-';
            const subCpmkCode = item.kode_sub_cpmk || '-';
            const subCpmkDesc = item.deskripsi || '-';
            const kurikulum = item.kurikulums ? item.kurikulums.NAMA_KURIKULUM : '-';
            const itemId = item.id;
            
            // Format bobot Sub-CPMK
            let bobotVal = item.bobot !== null && item.bobot !== undefined ? parseFloat(item.bobot) : 0;
            if (bobotVal > 0 && bobotVal <= 1) bobotVal = bobotVal * 100;
            const defaultWeights = [20, 25, 25, 30];
            const displayBobot = bobotVal > 0 ? bobotVal.toFixed(0) + '%' : (defaultWeights[idx % 4] + '%');

            tableRows += `
                <tr>
                    <td class="text-left"><span class="badge bg-danger text-white font-weight-bold px-2 py-1">${cpmkKode}</span></td>
                    <td class="text-left"><strong class="text-primary">${subCpmkCode}</strong></td>
                    <td class="text-center"><span class="badge badge-success font-weight-bold px-2 py-1" style="font-size:12px;">${displayBobot}</span></td>
                    <td class="text-left"><span class="badge badge-info">${kurikulum}</span></td>
                    <td class="text-left">${subCpmkDesc}</td>
                    <td class="text-center align-middle">
                        <a href="/subcpmk/${itemId}/edit" class="btn btn-rounded btn-warning btn-xs px-2 py-1 font-weight-bold mr-1" style="font-size: 11px;"><i class="fas fa-edit"></i> Edit</a>
                        <form action="/subcpmk/${itemId}" method="POST" style="display:inline;">
                            <input type="hidden" name="_token" value="{{ csrf_token() }}">
                            <input type="hidden" name="_method" value="DELETE">
                            <button type="submit" class="btn btn-rounded btn-danger btn-xs px-2 py-1 font-weight-bold" style="font-size: 11px;" onclick="return confirm('Hapus data Sub CPMK ini?')"><i class="fas fa-trash-alt"></i> Hapus</button>
                        </form>
                    </td>
                </tr>
            `;
        });

        if (mappings.length === 0) {
            tableRows = '<tr><td colspan="4" class="text-center text-muted py-4">Belum ada Sub-CPMK untuk mata kuliah ini.</td></tr>';
        }

        $('#modalSubCpmkTableBody').html(tableRows);
        $('#detailSubCpmkModal').modal('show');
    });
});
<!-- Modal Salin Sub-CPMK -->
<div class="modal fade" id="modalCopySubCpmk" tabindex="-1" role="dialog" aria-labelledby="modalCopySubCpmkLabel" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <form action="{{ route('subcpmk.copy') }}" method="POST">
                @csrf
                <div class="modal-header">
                    <h5 class="modal-title font-weight-bold" id="modalCopySubCpmkLabel">Salin Sub-CPMK dari Tahun Akademik Lain</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body">
                    @if(request('program_id'))
                        <input type="hidden" name="program_id" value="{{ request('program_id') }}">
                    @endif
                    <div class="form-group">
                        <label class="font-weight-bold">Tahun Akademik Sumber (Disalin):</label>
                        <select name="from_tahun_akademik" class="form-control" required>
                            <option value="">-- Pilih TA Sumber --</option>
                            @foreach($tahunAkademikList as $ta)
                                @if($ta !== $selectedTahun)
                                    <option value="{{ $ta }}">{{ $ta }}</option>
                                @endif
                            @endforeach
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="font-weight-bold">Tahun Akademik Tujuan (Penerima):</label>
                        <input type="text" name="to_tahun_akademik" class="form-control bg-light" value="{{ $selectedTahun }}" readonly>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary btn-sm" data-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary btn-sm">Salin Sub-CPMK</button>
                </div>
            </form>
        </div>
    </div>
</div>

</script>
@endsection
