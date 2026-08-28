<?php

require __DIR__ . '/vendor/autoload.php';
$app = require_once __DIR__ . '/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

// Gunakan prodi pertama yang ada
$prodi = App\Models\Prodi::first();
$program_id = $prodi->id;

// 1. PL
$pl = App\Models\PL::create([
    'kode_pl' => 'PL-1',
    'id_kurikulum' => 1,
    'deskripsi_pl' => 'Profil Lulusan Teknik / Informatika',
    'capaian_pl' => '-',
    'jenis_pl' => '-',
    'program_id' => $program_id
]);

// 2. CPL
$cpls = [];
$cplData = [
    ['CPL 1', 'Mampu analisis matematika'],
    ['CPL 2', 'Memiliki kemampuan analisis matematis'],
    ['CPL 3', 'Mampu Menerapkan Desain Sistem Logika'],
    ['CPL 4', 'Mampu mendesain rangkaian elektronik']
];

foreach ($cplData as $data) {
    $cpls[] = App\Models\CPL::create([
        'kode_cpl' => $data[0],
        'deskripsi_cpl' => $data[1],
        'id_pl' => $pl->id,
        'program_id' => $program_id
    ]);
}

// CPL-PL Mapping
foreach ($cpls as $cpl) {
    App\Models\CPLPL::create([
        'id_pl' => $pl->id,
        'id_cpl' => $cpl->id,
        'bobot' => 25, // dibagi rata
        'program_id' => $program_id
    ]);
}

// 3. Matkul (TKE60219 Dasar Pemrograman)
$matkul = App\Models\Matkul::updateOrCreate(
    ['kode_mk' => 'TKE60219'],
    [
        'nama_mk' => 'Dasar Pemrograman',
        'sks' => 3,
        'id_prodi' => $program_id,
        'id_kurikulum' => null
    ]
);

// 4. CPMK
$cpmks = [];
$cpmkData = [
    ['CPMK 1', 'Mampu menyusun diagram alir'],
    ['CPMK 2', 'Memahami perintah dasar bahasa C'],
    ['CPMK 3', 'Mampu mengembangkan program sederhana menggunakan bahasa C']
];

foreach ($cpmkData as $data) {
    $cpmks[] = App\Models\CPMK::create([
        'kode_cpmk' => $data[0],
        'deskripsi' => $data[1],
        'id_cpmk' => $matkul->id,
        'program_id' => $program_id
    ]);
}

// CPMK-CPL (Bobot CPL)
App\Models\CPMKCPL::create(['id_cpmk' => $cpmks[0]->id, 'id_cpl' => $cpls[0]->id, 'bobot' => 0.5, 'id_matkul' => $matkul->id, 'program_id' => $program_id]);
App\Models\CPMKCPL::create(['id_cpmk' => $cpmks[1]->id, 'id_cpl' => $cpls[1]->id, 'bobot' => 0.5, 'id_matkul' => $matkul->id, 'program_id' => $program_id]);
App\Models\CPMKCPL::create(['id_cpmk' => $cpmks[2]->id, 'id_cpl' => $cpls[2]->id, 'bobot' => 1.0, 'id_matkul' => $matkul->id, 'program_id' => $program_id]);

// 5. Sub CPMK
$subcpmks = [];
foreach ($cpmks as $idx => $cpmk) {
    $subcpmks[] = App\Models\SubCPMK::create([
        'kode_sub_cpmk' => 'SUB ' . $cpmkData[$idx][0],
        'deskripsi_sub_cpmk' => $cpmkData[$idx][1],
        'id_cpmk' => $cpmk->id,
        'program_id' => $program_id
    ]);
}

// 6. Assesment
$assesments = [];
$assesmentData = [
    ['TUGAS1', 'Tugas diagram alir', 10],
    ['TUGAS2', 'Tugas Pemrograman Dasar Bahasa C', 10],
    ['QUIZ1', 'Quiz 1 Diagram Alir', 15],
    ['QUIZ2', 'Quiz 2 Pemrograman Dasar', 15],
    ['UTS1', 'UTS 1 diagram alir', 25],
    ['UAS2', 'UAS 2: Struct', 25]
];

foreach ($assesmentData as $data) {
    $assesments[] = App\Models\Assesment::create([
        'nama_assesment' => $data[1], // name
        'bobot' => $data[2],
        'id_matkul' => $matkul->id,
        'program_id' => $program_id
    ]);
}

// 7. Bobot Assesment (Relasi Assesment -> Sub CPMK)
// Berdasarkan gambar 12 (Matriks Assesment CPMK)
// TUGAS 1 -> CPMK 1 (Sub CPMK 0)
App\Models\BobotAssesment::create(['id_assesment' => $assesments[0]->id, 'id_sub_cpmk' => $subcpmks[0]->id, 'bobot' => 100, 'program_id' => $program_id]);
// TUGAS 2 -> CPMK 2 (Sub CPMK 1)
App\Models\BobotAssesment::create(['id_assesment' => $assesments[1]->id, 'id_sub_cpmk' => $subcpmks[1]->id, 'bobot' => 100, 'program_id' => $program_id]);
// QUIZ 1 -> CPMK 1
App\Models\BobotAssesment::create(['id_assesment' => $assesments[2]->id, 'id_sub_cpmk' => $subcpmks[0]->id, 'bobot' => 100, 'program_id' => $program_id]);
// QUIZ 2 -> CPMK 2
App\Models\BobotAssesment::create(['id_assesment' => $assesments[3]->id, 'id_sub_cpmk' => $subcpmks[1]->id, 'bobot' => 100, 'program_id' => $program_id]);
// UTS 1 -> CPMK 1
App\Models\BobotAssesment::create(['id_assesment' => $assesments[4]->id, 'id_sub_cpmk' => $subcpmks[0]->id, 'bobot' => 100, 'program_id' => $program_id]);
// UAS 2 -> CPMK 3
App\Models\BobotAssesment::create(['id_assesment' => $assesments[5]->id, 'id_sub_cpmk' => $subcpmks[2]->id, 'bobot' => 100, 'program_id' => $program_id]);

echo "Data dari PDF berhasil dimasukkan ke Database!\n";
