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
                    <!-- Ringkasan Audit Bobot PL (Harus = 1.00) -->
                    @php
                        $groupedAudit = $auditData->groupBy('id_pl');
                    @endphp
                    @if($groupedAudit->count() > 0)
                    <div class="card bg-light border-0 shadow-sm mb-4">
                        <div class="card-body py-3">
                            <h6 class="font-weight-bold text-dark mb-3"><i class="fas fa-chart-pie text-primary"></i> Ringkasan Total Bobot per PL (Harus = 1.00)</h6>
                            <div class="d-flex flex-wrap">
                                @foreach($groupedAudit as $idPl => $mappings)
                                    @php
                                        $first = $mappings->first();
                                        $totalBobot = $mappings->sum('bobot');
                                        $badgeClass = abs($totalBobot - 1.0) < 0.0001 ? 'bg-success text-white' : 'bg-danger text-white';
                                        if (abs($totalBobot - 1.0) >= 0.0001 && $totalBobot < 1.0) $badgeClass = 'bg-warning text-dark';
                                    @endphp
                                    <div class="p-2 border rounded bg-white mr-3 mb-2" style="min-width: 160px; display: inline-block;">
                                        <div class="text-muted small font-weight-bold">{{ $first->pls->kode_pl ?? '-' }}</div>
                                        <div class="d-flex align-items-center justify-content-between">
                                            <span class="font-weight-bold" style="font-size: 16px;">{{ number_format($totalBobot, 2) }}</span>
                                            <span class="badge {{ $badgeClass }} px-2" style="font-size: 11px; border-radius: 10px;">
                                                {{ abs($totalBobot - 1.0) < 0.0001 ? 'OK' : 'Belum 1.0' }}
                                            </span>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    </div>
                    @endif

                    <div class="table-responsive">
                        <table class="table table-bordered table-striped">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Kode PL</th>
                                    <th>Deskripsi PL</th>
                                    <th>Kode CPL</th>
                                    <th>Deskripsi CPL</th>
                                    <th class="text-center">Bobot</th>
                                    @if(session('siakad_user_role') != 5)
                                    <th>Aksi</th>
                                    @endif
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($data as $item)
                                <tr>
                                    <td>{{ $item->id }}</td>
                                    <td>{{ $item->pls->kode_pl ?? '-' }}</td>
                                    <td>{{ $item->pls->deskripsi_pl ?? 'PL tidak ditemukan' }}</td>
                                    <td>{{ $item->cpls->kode_cpl ?? '-' }}</td>
                                    <td>{{ $item->cpls->deskripsi_cpl ?? 'CPL tidak ditemukan' }}</td>
                                    <td class="text-center">{{ $item->bobot }}</td>
                                    @if(session('siakad_user_role') != 5)
                                    <td>
                                        <a href="{{ route('cplpl.edit', $item->id) }}"
                                            class="btn btn-rounded btn-warning btn-sm">Edit</a>
                                        <form action="{{ route('cplpl.destroy', $item->id) }}" method="POST"
                                            style="display:inline;">
                                            @csrf @method('DELETE')
                                            <button type="submit" class="btn btn-rounded btn-danger btn-sm"
                                                onclick="return confirm('Hapus data ini?')">Hapus</button>
                                        </form>
                                    </td>
                                    @endif
                                </tr>
                                @empty
                                <tr>
                                    <td colspan="7" class="text-center text-muted">Belum ada pemetaan CPL PL yang diinput.</td>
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
@endsection