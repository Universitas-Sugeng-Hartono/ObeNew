@extends('layout.home')
@section('inti')
<div class="page-breadcrumb">
    <div class="row">
        <div class="col-12">
            <div class="d-flex align-items-center justify-content-between">
                <h4 class="page-title text-dark font-weight-bold">Matriks Pemetaan CPL ke Profil Lulusan (PL)</h4>
            </div>
        </div>
    </div>
</div>

<div class="container-fluid">
    <div class="card shadow-sm border-0" style="border-radius: 12px;">
        <div class="card-body">
            {{-- Header Toolbar & Filter --}}
            <div class="d-flex flex-wrap align-items-center justify-content-between mb-4 pb-2 border-bottom" style="gap: 10px;">
                <div>
                    @if(session('siakad_user_role') != 5)
                    <a href="{{ route('cplpl.create') }}" class="btn btn-primary btn-rounded px-3 py-2 font-weight-bold shadow-sm" style="font-size: 13px;">
                        <i class="fas fa-plus mr-1"></i> Tambah / Kelola Pemetaan CPL PL
                    </a>
                    @endif
                </div>
                <form method="GET" action="{{ route('cplpl.index') }}" class="form-inline">
                    <div class="input-group">
                        <select name="program_id" class="form-control form-control-sm bg-light text-dark font-weight-bold border-0 mr-2" style="border-radius: 8px; min-width: 220px;" {{ isset($programs) && count($programs) == 1 ? 'disabled' : '' }}>
                            @if(!isset($programs) || count($programs) > 1)
                                <option value="">- Pilih Prodi -</option>
                            @endif
                            @if(isset($programs))
                                @foreach($programs as $prog)
                                    <option value="{{ $prog->ID_PRODI }}" {{ (request('program_id') == $prog->ID_PRODI || $selectedProdi == $prog->ID_PRODI) ? 'selected' : '' }}>
                                        {{ $prog->NAMA_PRODI }}
                                    </option>
                                @endforeach
                            @endif
                        </select>
                        <div class="input-group-append">
                            <button class="btn btn-primary btn-sm btn-rounded font-weight-bold px-3" type="submit">
                                <i class="fas fa-search mr-1"></i> Filter
                            </button>
                        </div>
                    </div>
                </form>
            </div>

            @if($cpls->isEmpty())
                <div class="text-center py-5 text-muted">
                    <i class="fas fa-table fa-3x mb-3 text-secondary"></i>
                    <p class="font-weight-bold mb-0">Belum ada data CPL / PL yang dikonfigurasi pada program studi ini.</p>
                </div>
            @else
                {{-- TABEL MATRIKS PEMETAAN CPL VS PL (GAYA EXCEL) --}}
                <div class="table-responsive" style="border: 1px solid #dee2e6; border-radius: 8px; overflow-x: auto;">
                    <table class="table table-bordered text-center align-middle mb-0" style="font-size: 13px;">
                        <thead>
                            {{-- Baris 1 Header Matriks --}}
                            <tr class="bg-primary text-white font-weight-bold">
                                <th rowspan="2" style="width: 50px; vertical-align: middle;">No</th>
                                <th rowspan="2" style="width: 120px; vertical-align: middle;">Kode CPL</th>
                                <th rowspan="2" style="min-width: 250px; vertical-align: middle;" class="text-left">Deskripsi CPL</th>
                                <th colspan="{{ max(1, $pls->count()) }}" class="text-center py-2" style="font-size: 14px;">
                                    <i class="fas fa-graduation-cap mr-1"></i> Profil Lulusan (PL)
                                </th>
                                @if(session('siakad_user_role') != 5)
                                <th rowspan="2" style="width: 120px; vertical-align: middle;">Aksi</th>
                                @endif
                            </tr>
                            {{-- Baris 2 Header Kolom Masing-Masing PL --}}
                            <tr class="bg-light text-dark font-weight-bold border-bottom">
                                @forelse($pls as $pl)
                                    <th class="text-center py-2" style="min-width: 95px;" title="{{ $pl->deskripsi_pl }}">
                                        {{ $pl->kode_pl ?? 'PL' }}
                                    </th>
                                @empty
                                    <th class="text-center py-2 text-muted">Belum Ada PL</th>
                                @endforelse
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($cpls as $index => $cpl)
                                <tr>
                                    <td class="text-center align-middle font-weight-bold text-dark bg-light" style="color: #000 !important;">{{ $index + 1 }}</td>
                                    <td class="text-center align-middle">
                                        <strong class="text-dark" style="font-size: 13px; color: #000 !important;">
                                            {{ $cpl->kode_cpl }}
                                        </strong>
                                    </td>
                                    <td class="text-left align-middle font-weight-medium text-dark">
                                        {{ $cpl->deskripsi_cpl }}
                                    </td>

                                    {{-- Kolom Nilai Bobot per PL --}}
                                    @forelse($pls as $pl)
                                        @php
                                            $bobot = $matrix[$cpl->id][$pl->id] ?? null;
                                        @endphp
                                        <td class="text-center align-middle font-weight-bold {{ $bobot !== null ? 'text-primary' : 'text-muted' }}" style="{{ $bobot !== null ? 'background-color: #e6f2ff; font-size: 14px;' : '' }}">
                                            @if($bobot !== null)
                                                <strong>{{ number_format($bobot, 2, ',', '.') }}</strong>
                                            @else
                                                <span class="text-muted" style="opacity: 0.3;">-</span>
                                            @endif
                                        </td>
                                    @empty
                                        <td class="text-center align-middle text-muted">-</td>
                                    @endforelse

                                    @if(session('siakad_user_role') != 5)
                                    <td class="text-center align-middle">
                                        @php
                                            $firstMapping = $auditData->where('id_cpl', $cpl->id)->first();
                                        @endphp
                                        @if($firstMapping)
                                            <a href="{{ route('cplpl.edit', $firstMapping->id) }}" class="btn btn-warning btn-sm text-dark font-weight-bold px-2 py-1" style="border-radius: 6px; font-size: 11px;">
                                                <i class="fas fa-edit"></i> Edit
                                            </a>
                                        @else
                                            <a href="{{ route('cplpl.create') }}" class="btn btn-outline-primary btn-sm font-weight-bold px-2 py-1" style="border-radius: 6px; font-size: 11px;">
                                                <i class="fas fa-plus"></i> Set
                                            </a>
                                        @endif
                                    </td>
                                    @endif
                                </tr>
                            @endforeach
                        </tbody>
                        {{-- Baris Total Bobot per PL --}}
                        <tfoot>
                            <tr class="bg-dark text-white font-weight-bold">
                                <td colspan="3" class="text-right align-middle font-weight-bold py-2" style="font-size: 13px;">
                                    Total Akumulasi Bobot per PL:
                                </td>
                                @forelse($pls as $pl)
                                    @php
                                        $total = $plTotals[$pl->id] ?? 0;
                                        $isOk  = abs($total - 1.0) < 0.0001;
                                        $badgeStyle = $isOk ? 'background-color: #28a745; color: #fff;' : ($total == 0 ? 'background-color: #6c757d; color: #fff;' : 'background-color: #dc3545; color: #fff;');
                                    @endphp
                                    <td class="text-center align-middle py-2">
                                        <span class="badge px-2 py-1 font-weight-bold" style="{{ $badgeStyle }} font-size: 12px; border-radius: 6px;" title="{{ $isOk ? 'Ideal (Total 1.00)' : 'Belum seimbang (Total harus 1.00)' }}">
                                            {{ number_format($total, 2, ',', '.') }}
                                        </span>
                                    </td>
                                @empty
                                    <td class="text-center align-middle">-</td>
                                @endforelse

                                @if(session('siakad_user_role') != 5)
                                <td></td>
                                @endif
                            </tr>
                        </tfoot>
                    </table>
                </div>
            @endif
        </div>
    </div>
</div>
@endsection