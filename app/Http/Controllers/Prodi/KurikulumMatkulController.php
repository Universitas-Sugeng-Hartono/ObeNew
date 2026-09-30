<?php

namespace App\Http\Controllers\Prodi;

use App\Http\Controllers\Controller;
use App\Models\KurikulumMatkul;
use App\Models\Kurikulum;
use App\Models\Matkul;
use App\Models\Prodi;
use App\Models\MKCPL;
use Illuminate\Http\Request;

class KurikulumMatkulController extends Controller
{
    // ─── INDEX ────────────────────────────────────────────────────────────────

    public function index(Request $request)
    {
        $userRole = (int) session('siakad_user_role');
        $prodiId  = session('siakad_user_prodi_id');
        $isAdmin  = ($userRole != 5); // Bukan Dosen biasa (Admin, Akademik, Kaprodi bisa edit)

        if (in_array($userRole, [4, 7]) && $prodiId) {
            $programs      = Prodi::where('ID_PRODI', $prodiId)->get();
            $selectedProdi = $prodiId;
        } elseif ($userRole === 17) {
            $programs      = Prodi::getFacultyProdisForDekan();
            $dekanProdiIds = $programs->pluck('ID_PRODI')->toArray();
            $reqProdi      = $request->get('program_id');
            $selectedProdi = ($reqProdi && in_array($reqProdi, $dekanProdiIds)) ? $reqProdi : null;
        } else {
            $programs      = Prodi::where('ID_PRODI', '!=', 1)->get();
            $selectedProdi = $request->get('program_id') ?: null;
        }

        // Kurikulum list (hanya dimuat jika program studi telah dipilih)
        $kurikulums = $selectedProdi
            ? Kurikulum::where('ID_PRODI', $selectedProdi)->get()
            : collect();
        $selectedKurikulum = $selectedProdi ? $request->get('id_kurikulum') : null;
        if ($selectedProdi && !$selectedKurikulum && $kurikulums->isNotEmpty()) {
            $selectedKurikulum = $kurikulums->first()->id;
        }
        $kurikulumObj = ($selectedProdi && $selectedKurikulum)
            ? Kurikulum::where(function($q) use ($selectedKurikulum) {
                $q->where('id', $selectedKurikulum)->orWhere('ID_KURIKULUM', $selectedKurikulum);
            })->where('ID_PRODI', $selectedProdi)->first()
            : null;

        // MK yang sudah terdaftar di kurikulum ini
        $allMatkulKurikulum = $kurikulumObj
            ? KurikulumMatkul::where('id_kurikulum', $kurikulumObj->id)
                ->orderBy('semester')
                ->orderBy('nama_mk')
                ->get()
            : collect();

        // 1. Ambil daftar konsentrasi unik yang ada pada kurikulum ini
        $konsentrasiList = $allMatkulKurikulum
            ->pluck('konsentrasi')
            ->filter(fn($k) => !empty($k) && strtolower(trim($k)) !== 'umum')
            ->unique()
            ->values()
            ->toArray();

        // 2. Filter Konsentrasi
        $filterKonsentrasi = $request->get('filter_konsentrasi', 'all');

        // SKS Umum/Inti (Mata kuliah tanpa konsentrasi khusus)
        $sksUmum = $allMatkulKurikulum
            ->filter(fn($km) => empty($km->konsentrasi) || strtolower(trim($km->konsentrasi)) === 'umum')
            ->sum('sks');

        // Rekapitulasi per Konsentrasi
        $rekapKonsentrasi = [];
        foreach ($konsentrasiList as $kName) {
            $sksKhusus = $allMatkulKurikulum->where('konsentrasi', $kName)->sum('sks');
            $mkCount   = $allMatkulKurikulum->where('konsentrasi', $kName)->count();
            $rekapKonsentrasi[$kName] = [
                'nama'       => $kName,
                'sks_umum'   => $sksUmum,
                'sks_khusus' => $sksKhusus,
                'total_sks'  => $sksUmum + $sksKhusus,
                'count_mk'   => $mkCount,
            ];
        }

        // Tentukan dataset mata kuliah yang aktif dihitung dan ditampilkan
        if (str_starts_with($filterKonsentrasi, 'jalur_')) {
            $targetTrack = substr($filterKonsentrasi, 6);
            $matkulKurikulum = $allMatkulKurikulum->filter(function($km) use ($targetTrack) {
                return empty($km->konsentrasi) || strtolower(trim($km->konsentrasi)) === 'umum' || $km->konsentrasi === $targetTrack;
            });
            $selectedTrackName = $targetTrack;
        } elseif (str_starts_with($filterKonsentrasi, 'only_')) {
            $targetTrack = substr($filterKonsentrasi, 5);
            $matkulKurikulum = $allMatkulKurikulum->filter(function($km) use ($targetTrack) {
                return $km->konsentrasi === $targetTrack;
            });
            $selectedTrackName = 'Khusus ' . $targetTrack;
        } elseif ($filterKonsentrasi === 'umum') {
            $matkulKurikulum = $allMatkulKurikulum->filter(function($km) {
                return empty($km->konsentrasi) || strtolower(trim($km->konsentrasi)) === 'umum';
            });
            $selectedTrackName = 'Umum / Inti Saja';
        } else {
            // 'all': Seluruh mata kuliah
            $matkulKurikulum = $allMatkulKurikulum;
            $selectedTrackName = null;
        }

        $totalSKS = $matkulKurikulum->sum('sks');
        $totalSksWajib = $matkulKurikulum->where('jenis', 'Wajib')->sum('sks');
        $totalSksPilihan = $matkulKurikulum->where('jenis', 'Pilihan')->sum('sks');
        $totalMkWajib = $matkulKurikulum->where('jenis', 'Wajib')->count();
        $totalMkPilihan = $matkulKurikulum->where('jenis', 'Pilihan')->count();

        // Metrics Status Aktif / Ditawarkan
        $totalMkAktif = $matkulKurikulum->where('is_aktif', true)->count();
        $totalMkNonAktif = $matkulKurikulum->where('is_aktif', false)->count();
        $totalSksAktif = $matkulKurikulum->where('is_aktif', true)->sum('sks');

        // Optional Filter Display Table
        $filterStatus = $request->get('filter_status', 'all');
        $filterPeriode = $request->get('filter_periode', 'all');

        $filteredMatkul = $matkulKurikulum;
        if ($filterStatus === 'aktif') {
            $filteredMatkul = $filteredMatkul->where('is_aktif', true);
        } elseif ($filterStatus === 'non_aktif') {
            $filteredMatkul = $filteredMatkul->where('is_aktif', false);
        }

        if ($filterPeriode === 'ganjil') {
            $filteredMatkul = $filteredMatkul->filter(fn($km) => $km->semester % 2 != 0);
        } elseif ($filterPeriode === 'genap') {
            $filteredMatkul = $filteredMatkul->filter(fn($km) => $km->semester % 2 == 0);
        } elseif (is_numeric($filterPeriode) && (int)$filterPeriode >= 1) {
            $filteredMatkul = $filteredMatkul->where('semester', (int)$filterPeriode);
        }

        $bySemester = $filteredMatkul->groupBy('semester');

        // MK dari MASTER DATA SIAKAD yang belum masuk kurikulum ini (per pasangan kode_mk + semester)
        $existingPairs = $allMatkulKurikulum->map(function($km) {
            $normalizedCode = str_replace(' ', '', strtoupper(trim($km->kode_mk)));
            return $normalizedCode . '_sem_' . $km->semester;
        })->toArray();

        $siakadQuery = Matkul::with('prodi');
        if ($selectedProdi) {
            $siakadQuery->where('id_prodi', $selectedProdi);
        }
        $rawSiakad = $siakadQuery->get();
        if ($rawSiakad->isEmpty()) {
            $rawSiakad = Matkul::with('prodi')->get();
        }

        $matkulSiakad = $rawSiakad
            ->map(function($m) {
                $m->kode_mk = str_replace(' ', '', strtoupper(trim($m->kode_mk)));
                $m->nama_mk = trim($m->nama_mk);
                $m->calculated_semester = $this->getStandardSemester($m->kode_mk, $m->semester);
                return $m;
            })
            ->groupBy(fn($m) => $m->kode_mk . '_sem_' . $m->calculated_semester)
            ->map(fn($group) => $group->sortByDesc('sks')->first())
            ->sortBy('kode_mk')
            ->values();

        $matkulBelumTerdaftar = $matkulSiakad->filter(
            fn($mk) => !in_array($mk->kode_mk . '_sem_' . $mk->calculated_semester, $existingPairs)
        )->sortBy('kode_mk')->values();

        // Target SKS: Dinamis berdasarkan Mode Jalur Konsentrasi atau Total Paket Kurikulum (Min 144 Standar Sarjana)
        if ($selectedTrackName && isset($rekapKonsentrasi[$selectedTrackName])) {
            // Mode Jalur Konsentrasi (misal: Visual Design): target dinamis mengikuti total SKS jalur tersebut
            $trackSks = (int) $rekapKonsentrasi[$selectedTrackName]['total_sks'];
            $targetSKS = max(144, $trackSks);
        } elseif (!empty($rekapKonsentrasi)) {
            // Tampilan Global dengan Konsentrasi: target kelulusan per jalur dinamis dari paket konsentrasi tertinggi (min 144)
            $maxTrackSks = (int) max(array_column($rekapKonsentrasi, 'total_sks'));
            $targetSKS = max(144, $maxTrackSks);
        } else {
            // Kurikulum Reguler tanpa peminatan/konsentrasi: dinamis mengikuti total SKS (min 144)
            $targetSKS = max(144, (int) $totalSKS);
        }

        return view('prodi.kurikulum_matkul.index', compact(
            'programs', 'selectedProdi',
            'kurikulums', 'selectedKurikulum', 'kurikulumObj',
            'allMatkulKurikulum', 'matkulKurikulum', 'konsentrasiList', 'filterKonsentrasi',
            'rekapKonsentrasi', 'selectedTrackName', 'sksUmum',
            'totalSKS', 'totalSksWajib', 'totalSksPilihan',
            'totalMkWajib', 'totalMkPilihan', 'totalMkAktif', 'totalMkNonAktif', 'totalSksAktif',
            'filterStatus', 'filterPeriode', 'bySemester',
            'matkulBelumTerdaftar', 'isAdmin', 'targetSKS'
        ));
    }

    // ─── STORE (Tambah MK ke Kurikulum) — Admin Only ─────────────────────────

    public function store(Request $request)
    {
        $this->abortIfNotAdmin();
        $request->validate([
            'id_kurikulum' => 'required|exists:kurikulum,id',
            'id_prodi'     => 'required',
            'matkul_ids'   => 'required|array|min:1',
        ]);

        $kurikulum = Kurikulum::findOrFail($request->id_kurikulum);
        $added = 0;
        $skipped = 0;
        $targetSemester = $request->filled('target_semester') && is_numeric($request->target_semester)
            ? (int) $request->target_semester
            : null;
        $targetJenis = $request->filled('target_jenis') && in_array($request->target_jenis, ['Wajib', 'Pilihan'])
            ? $request->target_jenis
            : null;
        $targetKonsentrasi = $request->filled('target_konsentrasi') ? trim($request->target_konsentrasi) : null;
        if ($targetKonsentrasi === '' || strtolower($targetKonsentrasi) === 'umum') {
            $targetKonsentrasi = null;
        }

        foreach ($request->matkul_ids as $idMatkul) {
            $mk = Matkul::find($idMatkul);
            if (!$mk) continue;

            $normalizedCode = str_replace(' ', '', strtoupper(trim($mk->kode_mk)));
            $semToUse = $targetSemester ?? (is_numeric($mk->semester) && (int)$mk->semester >= 1 && (int)$mk->semester <= 14 ? (int)$mk->semester : $this->getStandardSemester($mk->kode_mk, $mk->semester));
            $jenisToUse = $targetJenis ?? $this->getStandardJenis($normalizedCode, $mk->nama_mk);

            // Cek duplikat (kode_mk + semester) dalam kurikulum ini
            $exists = KurikulumMatkul::where('id_kurikulum', $kurikulum->id)
                ->where('kode_mk', $normalizedCode)
                ->where('semester', $semToUse)
                ->exists();

            if ($exists) {
                $skipped++;
                continue;
            }

            KurikulumMatkul::create([
                'id_kurikulum' => $kurikulum->id,
                'id_prodi'     => $request->id_prodi,
                'kode_mk'      => $normalizedCode,
                'nama_mk'      => trim($mk->nama_mk),
                'sks'          => $mk->sks ?? 0,
                'semester'     => $semToUse,
                'jenis'        => $jenisToUse,
                'konsentrasi'  => $targetKonsentrasi,
                'id_matkul'    => $mk->id,
            ]);
            $mk->update(['id_kurikulum' => $kurikulum->id]);
            $added++;
        }

        $msg = "$added MK berhasil ditambahkan ke kurikulum {$kurikulum->NAMA_KURIKULUM}.";
        if ($skipped > 0) $msg .= " $skipped MK dilewati (kode sudah ada).";

        return redirect()->route('kurikulum-matkul.index', [
            'program_id'     => $request->id_prodi,
            'id_kurikulum'   => $kurikulum->id,
            'filter_periode' => 'all',
        ])->with('success', $msg);
    }

    // ─── TAMBAH MANUAL (satu MK custom) — Admin Only ─────────────────────────

    public function storeManual(Request $request)
    {
        $this->abortIfNotAdmin();
        $request->validate([
            'id_kurikulum' => 'required|exists:kurikulum,id',
            'id_prodi'     => 'required',
            'kode_mk'      => 'required|string|max:50',
            'nama_mk'      => 'required|string|max:255',
            'sks'          => 'required|integer|min:1|max:10',
            'semester'     => 'required|integer|min:1|max:14',
            'jenis'        => 'nullable|in:Wajib,Pilihan',
            'konsentrasi'  => 'nullable|string|max:100',
        ]);

        $kurikulum = Kurikulum::findOrFail($request->id_kurikulum);

        $exists = KurikulumMatkul::where('id_kurikulum', $kurikulum->id)
            ->where('kode_mk', $request->kode_mk)
            ->exists();

        if ($exists) {
            return back()->with('error', "Kode MK {$request->kode_mk} sudah ada di kurikulum ini.");
        }

        $konsentrasi = $request->filled('konsentrasi') ? trim($request->konsentrasi) : null;
        if ($konsentrasi === '' || strtolower($konsentrasi) === 'umum') {
            $konsentrasi = null;
        }

        KurikulumMatkul::create([
            'id_kurikulum' => $kurikulum->id,
            'id_prodi'     => $request->id_prodi,
            'kode_mk'      => strtoupper(trim($request->kode_mk)),
            'nama_mk'      => trim($request->nama_mk),
            'sks'          => (int) $request->sks,
            'semester'     => (int) $request->semester,
            'jenis'        => $request->jenis ?? 'Wajib',
            'konsentrasi'  => $konsentrasi,
            'id_matkul'    => null,
        ]);

        return redirect()->route('kurikulum-matkul.index', [
            'program_id'   => $request->id_prodi,
            'id_kurikulum' => $kurikulum->id,
        ])->with('success', "MK {$request->nama_mk} berhasil ditambahkan ke {$kurikulum->NAMA_KURIKULUM}.");
    }

    // ─── UPDATE (Edit SKS / Semester / Jenis / Konsentrasi) — Admin Only ──────

    public function update(Request $request, $id)
    {
        $this->abortIfNotAdmin();
        $request->validate([
            'sks'         => 'required|integer|min:1|max:10',
            'semester'    => 'required|integer|min:1|max:14',
            'nama_mk'     => 'required|string|max:255',
            'jenis'       => 'nullable|in:Wajib,Pilihan',
            'konsentrasi' => 'nullable|string|max:100',
        ]);

        $km = KurikulumMatkul::findOrFail($id);
        $konsentrasi = $request->filled('konsentrasi') ? trim($request->konsentrasi) : null;
        if ($konsentrasi === '' || strtolower($konsentrasi) === 'umum') {
            $konsentrasi = null;
        }

        $km->update([
            'nama_mk'     => trim($request->nama_mk),
            'sks'         => (int) $request->sks,
            'semester'    => (int) $request->semester,
            'jenis'       => $request->jenis ?? $km->jenis ?? 'Wajib',
            'konsentrasi' => $konsentrasi,
        ]);

        return redirect()->route('kurikulum-matkul.index', [
            'program_id'   => $km->id_prodi,
            'id_kurikulum' => $km->id_kurikulum,
        ])->with('success', "MK {$km->nama_mk} berhasil diperbarui.");
    }

    // ─── DESTROY — Admin Only ─────────────────────────────────────────────────

    public function destroy($id)
    {
        $this->abortIfNotAdmin();
        $km = KurikulumMatkul::findOrFail($id);
        $prodiId     = $km->id_prodi;
        $idKurikulum = $km->id_kurikulum;
        $namaMk      = $km->nama_mk;
        $kodeMk      = $km->kode_mk;

        // Bersihkan pemetaan MK-CPL terkait jika ada
        if ($kodeMk) {
            MKCPL::where('id_kurikulum', $idKurikulum)
                ->where('program_id', $prodiId)
                ->whereHas('matkuls', function($q) use ($kodeMk) {
                    $q->where('kode_mk', $kodeMk);
                })
                ->delete();
        }

        $km->delete();

        return redirect()->route('kurikulum-matkul.index', [
            'program_id'   => $prodiId,
            'id_kurikulum' => $idKurikulum,
        ])->with('success', "Mata kuliah \"$namaMk\" berhasil dihapus dari kurikulum.");
    }

    // ─── AUTO-IMPORT dari SIAKAD — Admin Only ────────────────────────────────

    public function autoImport(Request $request)
    {
        $this->abortIfNotAdmin();
        $request->validate([
            'id_kurikulum' => 'required|exists:kurikulum,id',
            'id_prodi'     => 'required',
        ]);

        $kurikulum = Kurikulum::findOrFail($request->id_kurikulum);

        // Ambil semua MK prodi dari SIAKAD per pasangan (kode_mk + semester)
        $is2025 = str_contains(strtoupper($kurikulum->NAMA_KURIKULUM), '2025');

        $matkulSiakad = Matkul::where('id_prodi', $request->id_prodi)
            ->get()
            ->filter(function($m) use ($is2025) {
                if ($is2025) {
                    $normCode = str_replace(' ', '', strtoupper(trim($m->kode_mk)));
                    return str_starts_with($normCode, 'SIF') || str_starts_with($normCode, 'MKU') || str_starts_with($normCode, 'FTB') || str_starts_with($normCode, 'USH');
                }
                return true;
            })
            ->map(function($m) {
                $m->kode_mk = str_replace(' ', '', strtoupper(trim($m->kode_mk)));
                return $m;
            })
            ->groupBy(fn($m) => $m->kode_mk . '_sem_' . ($m->semester ?? 1))
            ->map(fn($group) => $group->sortByDesc('sks')->first())
            ->values();

        $added = 0;
        $skipped = 0;

        foreach ($matkulSiakad as $mk) {
            $normalizedCode = str_replace(' ', '', strtoupper(trim($mk->kode_mk)));
            $semToUse = is_numeric($mk->semester) && (int)$mk->semester >= 1 && (int)$mk->semester <= 14
                ? (int)$mk->semester
                : $this->getStandardSemester($mk->kode_mk, $mk->semester);

            $exists = KurikulumMatkul::where('id_kurikulum', $kurikulum->id)
                ->where('kode_mk', $normalizedCode)
                ->where('semester', $semToUse)
                ->exists();

            if ($exists) {
                $skipped++;
                continue;
            }

            KurikulumMatkul::create([
                'id_kurikulum' => $kurikulum->id,
                'id_prodi'     => $request->id_prodi,
                'kode_mk'      => $normalizedCode,
                'nama_mk'      => trim($mk->nama_mk),
                'sks'          => $mk->sks ?? 0,
                'semester'     => $semToUse,
                'jenis'        => $this->getStandardJenis($normalizedCode, $mk->nama_mk),
                'id_matkul'    => $mk->id,
            ]);
            $mk->update(['id_kurikulum' => $kurikulum->id]);
            $added++;
        }

        return redirect()->route('kurikulum-matkul.index', [
            'program_id'   => $request->id_prodi,
            'id_kurikulum' => $kurikulum->id,
        ])->with('success', "Auto-import selesai: $added MK ditambahkan, $skipped dilewati (sudah ada).");
    }

    // ─── AUTO-ALIGN SEMESTER DARI SIAKAD — Admin Only ───────────────────────

    public function autoAlignSemesters(Request $request)
    {
        $this->abortIfNotAdmin();
        $request->validate([
            'id_kurikulum' => 'required|exists:kurikulum,id',
            'id_prodi'     => 'required',
        ]);

        $kurikulum = Kurikulum::findOrFail($request->id_kurikulum);
        $matkuls = KurikulumMatkul::where('id_kurikulum', $kurikulum->id)->get();

        $updatedCount = 0;
        foreach ($matkuls as $km) {
            $mkMaster = $km->id_matkul ? Matkul::find($km->id_matkul) : null;
            if ($mkMaster && is_numeric($mkMaster->semester) && (int)$mkMaster->semester >= 1) {
                $standardSem = (int) $mkMaster->semester;
            } else {
                $standardSem = $this->getStandardSemester($km->kode_mk, $km->semester);
            }

            if ($km->semester != $standardSem) {
                $km->update(['semester' => $standardSem]);
                $updatedCount++;
            }
        }

        return redirect()->route('kurikulum-matkul.index', [
            'program_id'   => $request->id_prodi,
            'id_kurikulum' => $kurikulum->id,
        ])->with('success', "Rapikan Semester Otomatis Selesai: $updatedCount Mata Kuliah berhasil disesuaikan posisinya ke semester standar SIAKAD.");
    }

    // ─── RESET (Kosongkan Kurikulum) — Admin Only ─────────────────────────────

    public function reset(Request $request)
    {
        $this->abortIfNotAdmin();
        $request->validate([
            'id_kurikulum' => 'required',
            'id_prodi'     => 'required',
        ]);

        $kurikulumObj = Kurikulum::where('id', $request->id_kurikulum)->first();
        if (!$kurikulumObj) {
            $kurikulumObj = Kurikulum::where('ID_KURIKULUM', $request->id_kurikulum)
                ->where('ID_PRODI', $request->id_prodi)
                ->first() ?? Kurikulum::where('ID_KURIKULUM', $request->id_kurikulum)->first();
        }

        if (!$kurikulumObj) {
            return back()->with('error', 'Kurikulum tidak ditemukan.');
        }

        $deleted = KurikulumMatkul::where('id_kurikulum', $kurikulumObj->id)
            ->where('id_prodi', $request->id_prodi)
            ->delete();

        // Clean up linked MKCPL mappings for this kurikulum & prodi
        MKCPL::where('id_kurikulum', $kurikulumObj->id)
            ->where('program_id', $request->id_prodi)
            ->delete();

        return redirect()->route('kurikulum-matkul.index', [
            'program_id'   => $request->id_prodi,
            'id_kurikulum' => $kurikulumObj->id,
        ])->with('success', "Kurikulum {$kurikulumObj->NAMA_KURIKULUM} berhasil dikosongkan. Total $deleted Mata Kuliah telah dihapus.");
    }

    // ─── BULK DELETE (Hapus Terpilih) — Admin Only ────────────────────────────

    public function bulkDelete(Request $request)
    {
        $this->abortIfNotAdmin();
        $request->validate([
            'ids'          => 'required|array|min:1',
            'id_kurikulum' => 'required',
            'id_prodi'     => 'required',
        ]);

        $kms = KurikulumMatkul::whereIn('id', $request->ids)->get();
        $deleted = 0;

        foreach ($kms as $km) {
            if ($km->kode_mk) {
                MKCPL::where('id_kurikulum', $km->id_kurikulum)
                    ->where('program_id', $km->id_prodi)
                    ->whereHas('matkuls', function($q) use ($km) {
                        $q->where('kode_mk', $km->kode_mk);
                    })
                    ->delete();
            }
            $km->delete();
            $deleted++;
        }

        return redirect()->route('kurikulum-matkul.index', [
            'program_id'   => $request->id_prodi,
            'id_kurikulum' => $request->id_kurikulum,
        ])->with('success', "Berhasil menghapus $deleted Mata Kuliah terpilih.");
    }

    // ─── QUICK UPDATE JENIS — Admin Only ──────────────────────────────────────

    public function quickUpdateJenis(Request $request)
    {
        $this->abortIfNotAdmin();
        $request->validate([
            'id'    => 'required|exists:kurikulum_matkul,id',
            'jenis' => 'required|in:Wajib,Pilihan',
        ]);

        $km = KurikulumMatkul::findOrFail($request->id);
        $km->update(['jenis' => $request->jenis]);

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => "Jenis MK \"{$km->nama_mk}\" diubah menjadi {$km->jenis}."
            ]);
        }

        return back()->with('success', "Jenis MK \"{$km->nama_mk}\" diubah menjadi {$km->jenis}.");
    }

    // ─── QUICK UPDATE SEMESTER — Admin Only ───────────────────────────────────

    public function quickUpdateSemester(Request $request)
    {
        $this->abortIfNotAdmin();
        $request->validate([
            'id'       => 'required|exists:kurikulum_matkul,id',
            'semester' => 'required|integer|min:1|max:14',
        ]);

        $km = KurikulumMatkul::findOrFail($request->id);
        $km->update(['semester' => (int) $request->semester]);

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => "Semester MK \"{$km->nama_mk}\" diubah menjadi Semester {$km->semester}."
            ]);
        }

        return back()->with('success', "Semester MK \"{$km->nama_mk}\" diubah menjadi Semester {$km->semester}.");
    }

    // ─── QUICK UPDATE STATUS AKTIF/DITAWARKAN — Admin Only ─────────────────────

    public function quickUpdateStatus(Request $request)
    {
        $this->abortIfNotAdmin();
        $request->validate([
            'id'       => 'required|exists:kurikulum_matkul,id',
            'is_aktif' => 'required|boolean',
        ]);

        $km = KurikulumMatkul::findOrFail($request->id);
        $km->update(['is_aktif' => (bool)$request->is_aktif]);

        $statusText = $km->is_aktif ? 'Aktif (Ditawarkan)' : 'Non-Aktif (Tidak Ditawarkan)';

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => "Status MK \"{$km->nama_mk}\" diubah menjadi {$statusText}."
            ]);
        }

        return back()->with('success', "Status MK \"{$km->nama_mk}\" diubah menjadi {$statusText}.");
    }

    // ─── QUICK UPDATE KONSENTRASI — Admin Only ────────────────────────────────

    public function quickUpdateKonsentrasi(Request $request)
    {
        $this->abortIfNotAdmin();
        $request->validate([
            'id'          => 'required|exists:kurikulum_matkul,id',
            'konsentrasi' => 'nullable|string|max:100',
        ]);

        $km = KurikulumMatkul::findOrFail($request->id);
        $val = $request->filled('konsentrasi') ? trim($request->konsentrasi) : null;
        if ($val === '' || strtolower($val) === 'umum') {
            $val = null;
        }
        $km->update(['konsentrasi' => $val]);

        $label = $val ?: 'Umum / Inti';

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => "Konsentrasi MK \"{$km->nama_mk}\" diubah menjadi {$label}."
            ]);
        }

        return back()->with('success', "Konsentrasi MK \"{$km->nama_mk}\" diubah menjadi {$label}.");
    }

    // ─── Stubs yang tidak dipakai ─────────────────────────────────────────────

    public function create()  { return redirect()->route('kurikulum-matkul.index'); }
    public function show($id) { return redirect()->route('kurikulum-matkul.index'); }
    public function edit($id) { return redirect()->route('kurikulum-matkul.index'); }

    // ─── Helper ──────────────────────────────────────────────────────────────

    private function getStandardSemester($kodeMk, $currentSem = null)
    {
        // 1. Gunakan murni semester asli dari data master SIAKAD (1..14)
        if (is_numeric($currentSem) && (int)$currentSem >= 1 && (int)$currentSem <= 14) {
            return (int) $currentSem;
        }

        $code = str_replace(' ', '', strtoupper(trim($kodeMk)));
        
        // 2. Fallback digit jika semester dari SIAKAD kosong/null
        if (preg_match('/^SIF([1-9])\d{2}$/', $code, $m)) {
            return (int) $m[1];
        }
        
        return 1;
    }

    private function getStandardJenis($kodeMk, $namaMk = '')
    {
        $code = str_replace(' ', '', strtoupper(trim($kodeMk)));
        $name = strtolower(trim($namaMk));

        // 1. SIF10xx & SIF9xx (MK Pilihan / Konsentrasi / Peminatan)
        if (preg_match('/^SIF10\d{2}$/', $code) || preg_match('/^SIF9\d{2}$/', $code)) {
            return 'Pilihan';
        }

        // 2. Keywords pada nama atau kode MK
        if (str_contains($name, 'pilihan') || str_contains($name, 'elective') || str_contains($name, 'konsentrasi') || str_contains($name, 'peminatan')) {
            return 'Pilihan';
        }

        return 'Wajib';
    }

    private function abortIfNotAdmin()
    {
        if ((int) session('siakad_user_role') === 5) {
            abort(403, 'Anda tidak memiliki hak akses untuk mengubah data Pengelompokan Kurikulum.');
        }
    }
}
