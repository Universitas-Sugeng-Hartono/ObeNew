<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * Model MKCPL
 *
 * Merepresentasikan bobot langsung Mata Kuliah → CPL.
 * Sesuai Sheet "MK-CPL" pada Excel Pembobotan OBE USH.
 *
 * Aturan: SUM(bobot semua CPL per MK) = 1.00 (100%)
 * Dipakai oleh: Kalkulasi CPL Studi 100% (normalisasi berbasis SKS)
 */
class MKCPL extends Model
{
    use HasFactory;

    protected $table = 'mk_cpl';

    protected $fillable = [
        'id_mk',
        'id_cpl',
        'bobot',
        'id_kurikulum',
        'program_id',
        'tahun_akademik',
        'semester',
    ];

    protected $casts = [
        'bobot' => 'float',
    ];

    // ─── Relationships ────────────────────────────────────────────────────────

    public function matkuls()
    {
        return $this->belongsTo(Matkul::class, 'id_mk');
    }

    public function cpls()
    {
        return $this->belongsTo(CPL::class, 'id_cpl');
    }

    public function kurikulums()
    {
        return $this->belongsTo(Kurikulum::class, 'id_kurikulum', 'id');
    }

    public function programs()
    {
        return $this->belongsTo(Prodi::class, 'program_id', 'ID_PRODI');
    }

    // ─── Helper: Bobot dalam persen ──────────────────────────────────────────

    /**
     * Tampilkan bobot sebagai persentase (0.25 → 25.00)
     */
    public function getBobotPersenAttribute(): float
    {
        $val = (float) $this->bobot;
        return $val <= 1.0 ? round($val * 100, 2) : round($val, 2);
    }
}
