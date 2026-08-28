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
                        <table class="table table-bordered table-hover">
                            <thead class="bg-dark text-white">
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
                                @php
                                    $groupedData = $data->groupBy('id_pl');
                                @endphp

                                @forelse ($groupedData as $idPl => $mappings)
                                    @php
                                        $first = $mappings->first();
                                        $totalBobot = $mappings->sum('bobot');
                                        $badgeClass = abs($totalBobot - 1.0) < 0.0001 ? 'bg-success' : ($totalBobot > 1.0 ? 'bg-danger' : 'bg-warning text-dark');
                                    @endphp
                                    
                                    <!-- Header Baris untuk PL -->
                                    <tr class="table-secondary">
                                        <td colspan="5" style="font-size: 15px;">
                                            <strong>{{ $first->pls->kode_pl ?? '-' }}</strong> - {{ $first->pls->deskripsi_pl ?? 'PL tidak ditemukan' }}
                                        </td>
                                        <td class="text-center">
                                            <span class="badge {{ $badgeClass }} btn-rounded px-3 py-1" style="font-size: 13px;">
                                                Total Bobot: <strong>{{ number_format($totalBobot, 2) }}</strong>
                                            </span>
                                        </td>
                                        @if(session('siakad_user_role') != 5)
                                        <td></td>
                                        @endif
                                    </tr>

                                    <!-- Daftar CPL di bawah PL tersebut -->
                                    @foreach ($mappings as $item)
                                    <tr>
                                        <td>{{ $item->id }}</td>
                                        <td colspan="2" class="text-muted text-center" style="font-size: 13px; background-color: #fafafa;">
                                            <i>Matriks Hubungan ke {{ $first->pls->kode_pl ?? '-' }}</i>
                                        </td>
                                        <td><strong>{{ $item->cpls->kode_cpl ?? '-' }}</strong></td>
                                        <td>{{ $item->cpls->deskripsi_cpl ?? 'CPL tidak ditemukan' }}</td>
                                        <td class="text-center font-weight-bold">{{ $item->bobot }}</td>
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
                                    @endforeach
                                @empty
                                    <tr>
                                        <td colspan="7" class="text-center text-muted">Belum ada pemetaan CPL PL yang diinput.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection