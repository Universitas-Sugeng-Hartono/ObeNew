@extends('layout.home')
@section('inti')
<div class="page-breadcrumb">
    <div class="row">
        <div class="col-12">
            <div class="d-flex align-items-center">
                <h4 class="page-title">Daftar CPL PL</h4>
            </div>
        </div>
    </div>
</div>

<div class="container-fluid">
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-body">
                    <h4 class="card-title">Data CPL PL</h4>
                    <div class="d-flex justify-content-between mb-3">
                        @if(session('siakad_user_role') != 5)
                        <a href="{{ route('cplpl.create') }}" class="btn btn-rounded btn-primary btn-sm">Tambah CPL
                            PL</a>
                        @else
                        <div></div>
                        @endif
                        <form method="GET" action="{{ route('cplpl.index') }}">
                            <div class="row">
                                <div class="col-md-6">
                                    <select name="program_id" class="form-control btn-sm">
                                        <option value="">- Pilih Prodi -</option>
                                        <option value="24" {{ request('program_id') == '24' ? 'selected' : '' }}>
                                            BISNIS DIGITAL</option>
                                        <option value="25" {{ request('program_id') == '25' ? 'selected' : '' }}>
                                            GIZI</option>
                                        <option value="26" {{ request('program_id') == '26' ? 'selected' : '' }}>
                                            INFORMATIKA</option>
                                        <option value="31" {{ request('program_id') == '31' ? 'selected' : '' }}>
                                            MANAJEMEN BISNIS INTERNASIONAL</option>
                                        <option value="32" {{ request('program_id') == '32' ? 'selected' : '' }}>
                                            HUKUM BISNIS</option>
                                        <option value="33" {{ request('program_id') == '33' ? 'selected' : '' }}>
                                            TEKNOLOGI PANGAN</option>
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
                                    <th>No</th>
                                    <th>Kode PL</th>
                                    <th>Deskripsi PL</th>
                                    <th class="text-center">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                @php
                                    $groupedData = $data->groupBy('id_pl');
                                @endphp
                                @forelse ($groupedData as $plId => $items)
                                @php $first = $items->first(); @endphp
                                <tr>
                                    <td>{{ $loop->iteration }}</td>
                                    <td>{{ $first->pls->kode_pl ?? '-' }}</td>
                                    <td>{{ $first->pls->deskripsi_pl ?? 'PL tidak ditemukan' }}</td>
                                    <td class="text-center">
                                        <button class="btn btn-rounded btn-info btn-sm show-detail-btn"
                                            data-pl-id="{{ $first->id_pl }}"
                                            data-pl-code="{{ $first->pls->kode_pl ?? '-' }}"
                                            data-pl-desc="{{ $first->pls->deskripsi_pl ?? '-' }}">
                                            Detail CPL & Aksi
                                        </button>
                                    </td>
                                </tr>
                                @empty
                                <tr>
                                    <td colspan="4" class="text-center text-muted">Belum ada pemetaan CPL PL yang diinput.</td>
                                </tr>
                                @endforelse
                            </tbody>
                        </table>
                        <div class="mt-3 d-flex justify-content-center">
                            {{ $data->links() }}
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Modal Detail CPL-PL -->
<div class="modal fade" id="detailCplPlModal" tabindex="-1" aria-labelledby="detailCplPlModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title font-weight-bold text-dark" id="detailCplPlModalLabel">
                    <i class="fas fa-chart-bar text-primary"></i> Detail Pemetaan CPL ke PL
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="mb-4 p-3 bg-light rounded">
                    <span class="text-muted d-block small font-weight-bold">Profil Lulusan (PL)</span>
                    <h5 class="font-weight-bold text-dark mb-0" id="modalPlInfo">PL-1 - Deskripsi PL</h5>
                </div>
                
                <div class="table-responsive">
                    <table class="table table-bordered table-striped mb-0">
                        <thead class="bg-primary text-white">
                            <tr>
                                <th width="15%">Kode CPL</th>
                                <th>Deskripsi CPL</th>
                                <th width="15%" class="text-center">Bobot</th>
                                <th width="20%" class="text-center">Aksi</th>
                            </tr>
                        </thead>
                        <tbody id="modalCplTableBody">
                            <!-- Data dimuat dengan JavaScript -->
                        </tbody>
                        <tfoot>
                            <tr class="table-secondary">
                                <th colspan="2" class="text-right">Total Akumulasi Bobot:</th>
                                <th class="text-center" id="modalTotalBobot">0.00</th>
                                <th></th>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-rounded btn-secondary" data-bs-dismiss="modal">Tutup</button>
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
        const plId = $(this).data('pl-id');
        const plCode = $(this).data('pl-code');
        const plDesc = $(this).data('pl-desc');

        // Render info PL di header modal
        $('#modalPlInfo').text(`${plCode} - ${plDesc}`);

        // Saring baris pemetaan CPL yang memiliki id_pl sesuai PL ini
        const mappings = auditData.filter(item => item.id_pl == plId);

        let tableRows = '';
        let totalBobot = 0;

        mappings.forEach(item => {
            const cplCode = item.cpls ? item.cpls.kode_cpl : '-';
            const cplDesc = item.cpls ? item.cpls.deskripsi_cpl : 'CPL tidak ditemukan';
            const bobot = parseFloat(item.bobot) || 0;
            const itemId = item.id;
            totalBobot += bobot;

            let actionHtml = '';
            @if(session('siakad_user_role') != 5)
            actionHtml = `
                <a href="/cplpl/${itemId}/edit" class="btn btn-rounded btn-warning btn-sm">Edit</a>
                <form action="/cplpl/${itemId}" method="POST" style="display:inline;">
                    <input type="hidden" name="_token" value="{{ csrf_token() }}">
                    <input type="hidden" name="_method" value="DELETE">
                    <button type="submit" class="btn btn-rounded btn-danger btn-sm" onclick="return confirm('Hapus data ini?')">Hapus</button>
                </form>
            `;
            @endif

            tableRows += `
                <tr>
                    <td><strong>${cplCode}</strong></td>
                    <td>${cplDesc}</td>
                    <td class="text-center font-weight-bold text-primary" style="font-size: 15px;">${bobot.toFixed(2)}</td>
                    <td class="text-center">${actionHtml}</td>
                </tr>
            `;
        });

        if (mappings.length === 0) {
            tableRows = '<tr><td colspan="3" class="text-center text-muted">Belum ada CPL yang terhubung ke PL ini.</td></tr>';
        }

        $('#modalCplTableBody').html(tableRows);

        // Styling status akumulasi total bobot
        const badgeClass = Math.abs(totalBobot - 1.0) < 0.0001 ? 'bg-success text-white' : 'bg-danger text-white';
        const statusText = Math.abs(totalBobot - 1.0) < 0.0001 ? 'OK (Pas 1.00)' : 'Belum Seimbang (Harus 1.00)';
        
        $('#modalTotalBobot').html(`
            <span class="badge ${badgeClass} px-3 py-1 font-weight-bold" style="font-size: 13px; border-radius: 10px;">
                ${totalBobot.toFixed(2)} - ${statusText}
            </span>
        `);

        // Tampilkan modal detail
        const detailModal = new bootstrap.Modal(document.getElementById('detailCplPlModal'));
        detailModal.show();
    });
});
</script>
@endsection