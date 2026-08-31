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
                                    <th>Daftar CPL Terhubung & Bobot</th>
                                    <th class="text-center">Total Bobot PL</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($data as $item)
                                @php
                                    $mappings = $auditData->where('id_pl', $item->id);
                                    $totalBobot = $mappings->sum('bobot');
                                    $cplList = $mappings->map(function($m) {
                                        return ($m->cpls->kode_cpl ?? '-') . ' (' . number_format($m->bobot, 2) . ')';
                                    })->implode(', ');
                                @endphp
                                <tr>
                                    <td>{{ $item->id }}</td>
                                    <td><strong>{{ $item->kode_pl ?? '-' }}</strong></td>
                                    <td>{{ $item->deskripsi_pl ?? '-' }}</td>
                                    <td>
                                        @if($cplList)
                                            <span class="text-dark font-weight-bold" style="font-size: 13px;">{{ $cplList }}</span>
                                        @else
                                            <span class="text-muted italic" style="font-size: 13px; font-style: italic;">Belum ada CPL terhubung</span>
                                        @endif
                                    </td>
                                    <td class="text-center">
                                        @php
                                            $badgeClass = abs($totalBobot - 1.0) < 0.0001 ? 'bg-success text-white' : 'bg-danger text-white';
                                            if ($totalBobot == 0) $badgeClass = 'bg-secondary text-white';
                                            elseif (abs($totalBobot - 1.0) >= 0.0001 && $totalBobot < 1.0) $badgeClass = 'bg-warning text-dark';
                                        @endphp
                                        <span class="badge {{ $badgeClass }} px-2 py-1" style="font-size: 13px; border-radius: 5px;">
                                            {{ number_format($totalBobot, 2) }}
                                        </span>
                                    </td>
                                    <td>
                                        <button class="btn btn-rounded btn-info btn-sm show-detail-btn"
                                            data-pl-id="{{ $item->id }}"
                                            data-pl-code="{{ $item->kode_pl ?? '-' }}"
                                            data-pl-desc="{{ $item->deskripsi_pl ?? '-' }}">
                                            Detail & Kelola
                                        </button>
                                    </td>
                                </tr>
                                @empty
                                <tr>
                                    <td colspan="6" class="text-center text-muted">Belum ada data Profil Lulusan (PL) di program studi ini.</td>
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
                                <th width="25%" class="text-center">Aksi</th>
                            </tr>
                        </thead>
                        <tbody id="modalCplTableBody">
                            <!-- Data dimuat dengan JavaScript -->
                        </tbody>
                        <tfoot>
                            <tr class="table-secondary">
                                <th colspan="3" class="text-right font-weight-bold">Total Akumulasi Bobot:</th>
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
    const csrfToken = '{{ csrf_token() }}';
    const userRole = {{ session('siakad_user_role', 5) }};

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

            // Generate actions: edit/delete only if user is not Dosen (role 5)
            let actionHtml = '';
            if (userRole != 5) {
                actionHtml = `
                    <a href="/cplpl/${item.id}/edit" class="btn btn-warning btn-sm btn-rounded">Edit</a>
                    <form action="/cplpl/${item.id}" method="POST" style="display:inline;">
                        <input type="hidden" name="_token" value="${csrfToken}">
                        <input type="hidden" name="_method" value="DELETE">
                        <button type="submit" class="btn btn-danger btn-sm btn-rounded" onclick="return confirm('Hapus data ini?')">Hapus</button>
                    </form>
                `;
            } else {
                actionHtml = '<span class="text-muted small">-</span>';
            }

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
            tableRows = '<tr><td colspan="4" class="text-center text-muted">Belum ada CPL yang terhubung ke PL ini.</td></tr>';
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