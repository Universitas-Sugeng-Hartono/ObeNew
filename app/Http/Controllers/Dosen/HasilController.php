<?php

namespace App\Http\Controllers\Dosen;

use App\Http\Controllers\Controller;

use App\Models\CPL;
use App\Models\{Mahasiswa, Prodi};
use App\Models\Hasil;
use Illuminate\Http\Request;

class HasilController extends Controller
{
    public function index()
    {
        $data = Hasil::with('cpls', 'mahasiswa')->get();;
        return view('dosen.hasil.index', compact('data'));
    }

    public function show($nim)
    {
        // 1. Get the student details
        $mahasiswa = Mahasiswa::with('prodis')->where('nim', $nim)->firstOrFail();
        
        // 2. Fetch CPL achievements for this student
        $cplAchievements = Hasil::with('cpls')->where('nim', $nim)->get();
        
        // 3. Calculate CPMK achievements dynamically
        $nilaiAssessments = \App\Models\NilaiAssesment::with('assesment.matkuls')
            ->where('nim', $nim)
            ->get();
            
        // Group assessments by course
        $gradesByCourse = [];
        foreach ($nilaiAssessments as $grade) {
            $matkulId = $grade->assesment->id_matkul ?? null;
            if ($matkulId) {
                $gradesByCourse[$matkulId][] = $grade;
            }
        }
        
        $cpmkAchievements = [];
        
        foreach ($gradesByCourse as $matkulId => $grades) {
            $matkul = \App\Models\Matkul::find($matkulId);
            if (!$matkul) continue;
            
            // Find all CPMK for this course
            $cpmks = \App\Models\CPMK::where('id_cpmk', $matkulId)->get();
            
            foreach ($cpmks as $cpmk) {
                // Calculate CPMK score for this student: CPMK Score = Average of Sub-CPMKs
                $subCpmks = \App\Models\SubCPMK::where('id_cpmk', $cpmk->id)->get();
                if ($subCpmks->isEmpty()) continue;
                
                $totalSubScore = 0;
                $countSub = 0;
                
                foreach ($subCpmks as $subCpmk) {
                    $bobots = \App\Models\BobotAssesment::where('id_sub_cpmk', $subCpmk->id)->get();
                    if ($bobots->isEmpty()) continue;
                    
                    $totalWeightedGrade = 0;
                    $totalWeight = 0;
                    
                    foreach ($bobots as $bobot) {
                        $gradeRecord = \App\Models\NilaiAssesment::where('nim', $nim)
                            ->where('id_assesment', $bobot->id_assesment)
                            ->first();
                            
                        if ($gradeRecord) {
                            $totalWeightedGrade += ($gradeRecord->nilai * $bobot->bobot);
                            $totalWeight += $bobot->bobot;
                        }
                    }
                    
                    if ($totalWeight > 0) {
                        $totalSubScore += ($totalWeightedGrade / $totalWeight);
                        $countSub++;
                    }
                }
                
                if ($countSub > 0) {
                    $cpmkScore = $totalSubScore / $countSub;
                    $cpmkAchievements[] = [
                        'kode_mk' => $matkul->kode_mk,
                        'nama_mk' => $matkul->nama_mk,
                        'kode_cpmk' => $cpmk->kode_cpmk,
                        'deskripsi' => $cpmk->deskripsi,
                        'nilai' => round($cpmkScore, 2)
                    ];
                }
            }
        }

        // 4. Calculate PL achievements dynamically based on CPL achievements and CPL-PL matrix
        $plAchievements = [];
        $pls = \App\Models\PL::where('program_id', $mahasiswa->prodi)->get();
        
        foreach ($pls as $pl) {
            $mappings = \App\Models\CPLPL::where('id_pl', $pl->id)->get();
            
            $totalWeightedCpl = 0;
            $totalCplWeight = 0;
            
            foreach ($mappings as $mapping) {
                $cplScore = $cplAchievements->where('id_cpl', $mapping->id_cpl)->first();
                if ($cplScore) {
                    $totalWeightedCpl += ($cplScore->nilai_cpl * $mapping->bobot);
                    $totalCplWeight += $mapping->bobot;
                }
            }
            
            if ($totalCplWeight > 0) {
                $plScore = $totalWeightedCpl / $totalCplWeight;
                $plAchievements[] = [
                    'kode_pl' => $pl->kode_pl,
                    'deskripsi' => $pl->deskripsi_pl,
                    'nilai' => round($plScore, 2)
                ];
            }
        }
        
        return view('dosen.hasil.show', compact('mahasiswa', 'cplAchievements', 'cpmkAchievements', 'plAchievements'));
    }

    public function create()
    {
        $mahasiswa = Mahasiswa::all();
        $cpl = CPL::all();
        $programs = Prodi::all();
        return view('dosen.hasil.create', compact('mahasiswa', 'cpl', 'programs'));
    }

    public function getByProdiSemester($prodi, $semester)
    {
        $mahasiswa = Mahasiswa::where('prodi', $prodi)
            ->where('angkatan', $semester)
            ->get();

        return response()->json($mahasiswa);
    }

    public function getCPLByProdi($id)
    {
        $cpl = CPL::where('program_id', $id)->get();
        return response()->json($cpl);
    }

    public function store(Request $request)
    {
        Hasil::create($request->all());
        return redirect()->route('hasil.index');
    }

    public function edit($id)
    {
        $hasil = Hasil::findOrFail($id);
        return view('dosen.hasil.edit', compact('hasil'));
    }

    public function update(Request $request, $id)
    {
        $hasil = Hasil::findOrFail($id);
        $hasil->update($request->all());
        return redirect()->route('hasil.index');
    }

    public function destroy($id)
    {
        $hasil = Hasil::findOrFail($id);
        $hasil->delete();
        return redirect()->route('hasil.index');
    }
}