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
                    <div class="d-flex justify-content-between mb-3">
                        <a href="{{ route('subcpmk.create') }}" class="btn btn-rounded btn-primary btn-sm">Tambah Sub CPMK</a>
                        <form method="GET" action="{{ route('subcpmk.index') }}">
                            <div class="row">
                                <div class="col-md-6">
                                    <select name="program_id" class="form-control btn-sm">
                                        <option value="">- Pilih Prodi -</option>
                                        @foreach ($programs as $prog)
                                            <option value="{{ $prog->ID_PRODI }}" {{ request('program_id') == $prog->ID_PRODI ? 'selected' : '' }}>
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
                        <table class="table table-bordered table-striped">
                            <thead>
                                <tr>
                                    <th width="8%">No</th>
                                    <th>Program Studi</th>
                                    <th>Mata Kuliah</th>
                                    <th class="text-center" width="20%">Jumlah Sub-CPMK</th>
                                    <th class="text-center" width="20%">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                @php
                                    $groupedData = $data->groupBy(function($item) {
                                        return $item->cpmks->id_cpmk ?? 0;
                                    });
                                @endphp
                                @forelse ($groupedData as $matkulId => $items)
                                @php $first = $items->first(); @endphp
                                <tr>
                                    <td>{{ $loop->iteration }}</td>
                                    <td>{{ $first->prodis->NAMA_PRODI ?? '-' }}</td>
                                    <td>
                                        {{ ($first->cpmks && $first->cpmks->matkuls) ? $first->cpmks->matkuls->kode_mk . ' - ' . $first->cpmks->matkuls->nama_mk : 'Mata Kuliah tidak ditemukan' }}
                                    </td>
                                    <td class="text-center">
                                        <span class="badge bg-primary text-white px-2 py-1 font-weight-bold" style="font-size: 13px; border-radius: 6px;">
                                            {{ $items->count() }} Sub-CPMK
                                        </span>
                                    </td>
                                    <td class="text-center">
                                        <button class="btn btn-rounded btn-info btn-sm show-detail-btn"
                                            data-matkul-id="{{ $matkulId }}"
                                            data-matkul-code="{{ ($first->cpmks && $first->cpmks->matkuls) ? $first->cpmks->matkuls->kode_mk : '-' }}"
                                            data-matkul-name="{{ ($first->cpmks && $first->cpmks->matkuls) ? $first->cpmks->matkuls->nama_mk : '-' }}">
                                            <i class="fas fa-list"></i> Detail Sub-CPMK & Aksi
                                        </button>
                                    </td>
                                </tr>
                                @empty
                                <tr>
                                    <td colspan="5" class="text-center text-muted py-3">Belum ada data Sub-CPMK yang diinput.</td>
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
        <div class="modal-content">
            <div class="modal-header bg-info text-white">
                <h5 class="modal-title font-weight-bold" id="detailSubCpmkModalLabel">
                    <i class="fas fa-list-ul"></i> Detail Sub-CPMK Mata Kuliah
                </h5>
                <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <div class="mb-4 p-3 bg-light rounded border-left border-info" style="border-left-width: 4px !important;">
                    <span class="text-muted d-block small font-weight-bold text-uppercase">Mata Kuliah</span>
                    <h5 class="font-weight-bold text-dark mb-0" id="modalMatkulInfo">Kode MK - Nama MK</h5>
                </div>
                
                <div class="table-responsive">
                    <table class="table table-bordered table-striped mb-0">
                        <thead class="bg-light">
                            <tr>
                                <th width="18%">CPMK Induk</th>
                                <th width="25%">Kode Sub-CPMK</th>
                                <th>Deskripsi Sub-CPMK</th>
                                <th width="20%" class="text-center">Aksi</th>
                            </tr>
                        </thead>
                        <tbody id="modalSubCpmkTableBody">
                            <!-- Data dimuat dengan JavaScript -->
                        </tbody>
                    </table>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-rounded btn-secondary" data-dismiss="modal">Tutup</button>
            </div>
        </div>
    </div>
</div>

<!-- JavaScript & jQuery untuk memuat Detail secara Dinamis -->
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script>
$(document).ready(function() {
    // Membaca data audit lengkap dari PHP ke variabel Javascript
    const auditData = @json($auditData);

    $('.show-detail-btn').on('click', function() {
        const matkulId = $(this).data('matkul-id');
        const matkulCode = $(this).data('matkul-code');
        const matkulName = $(this).data('matkul-name');

        // Render info Mata Kuliah di header modal
        $('#modalMatkulInfo').text(`${matkulCode} - ${matkulName}`);

        // Saring baris pemetaan Sub-CPMK yang memiliki id_matkul sesuai
        const mappings = auditData.filter(item => {
            return (item.cpmks && item.cpmks.id_cpmk == matkulId);
        });

        let tableRows = '';

        mappings.forEach(item => {
            const cpmkKode = item.cpmks ? item.cpmks.kode_cpmk : '-';
            const subCpmkCode = item.kode_sub_cpmk || '-';
            const subCpmkDesc = item.deskripsi || '-';
            const itemId = item.id;

            tableRows += `
                <tr>
                    <td><strong>${cpmkKode}</strong></td>
                    <td><strong>${subCpmkCode}</strong></td>
                    <td>${subCpmkDesc}</td>
                    <td class="text-center">
                        <a href="/subcpmk/${itemId}/edit" class="btn btn-rounded btn-warning btn-xs px-2 mb-1" style="font-size: 11px;">Edit</a>
                        <form action="/subcpmk/${itemId}" method="POST" style="display:inline;">
                            <input type="hidden" name="_token" value="{{ csrf_token() }}">
                            <input type="hidden" name="_method" value="DELETE">
                            <button type="submit" class="btn btn-rounded btn-danger btn-xs px-2 mb-1" style="font-size: 11px;" onclick="return confirm('Hapus data ini?')">Hapus</button>
                        </form>
                    </td>
                </tr>
            `;
        });

        if (mappings.length === 0) {
            tableRows = '<tr><td colspan="4" class="text-center text-muted py-3">Belum ada Sub-CPMK untuk mata kuliah ini.</td></tr>';
        }

        $('#modalSubCpmkTableBody').html(tableRows);

        // Tampilkan modal detail
        $('#detailSubCpmkModal').modal('show');
    });
});
</script>
@endsection
