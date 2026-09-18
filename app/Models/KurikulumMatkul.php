<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class KurikulumMatkul extends Model
{
    protected $table = 'kurikulum_matkul';

    protected $fillable = [
        'id_kurikulum',
        'id_prodi',
        'kode_mk',
        'nama_mk',
        'sks',
        'semester',
        'jenis',
        'konsentrasi',
        'is_aktif',
        'id_matkul',
    ];

    protected $casts = [
        'sks'      => 'integer',
        'semester' => 'integer',
        'is_aktif' => 'boolean',
    ];

    // ─── Relasi ───────────────────────────────────────────────────────────────

    public function kurikulum()
    {
        return $this->belongsTo(Kurikulum::class, 'id_kurikulum');
    }

    public function matkul()
    {
        return $this->belongsTo(Matkul::class, 'id_matkul');
    }

    public function prodi()
    {
        return $this->belongsTo(Prodi::class, 'id_prodi', 'ID_PRODI');
    }
}
