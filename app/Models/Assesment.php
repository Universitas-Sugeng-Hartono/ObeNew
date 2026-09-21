<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Assesment extends Model
{
    use HasFactory;
    protected $table = 'assesment';
    protected $fillable = [
        'id',
        'nama_assesment',
        'bobot',
        'is_active',
        'id_matkul',
        'tahun_akademik',
        'semester',
        'program_id',
        'id_kurikulum',
    ];

    public function matkuls()
    {
        return $this->belongsTo(Matkul::class, 'id_matkul');
    }

    public function prodis()
    {
        return $this->belongsTo(Prodi::class, 'program_id', 'ID_PRODI');
    }

    public function kurikulums()
    {
        return $this->belongsTo(Kurikulum::class, 'id_kurikulum', 'id');
    }

    public function kurikulum()
    {
        return $this->belongsTo(Kurikulum::class, 'id_kurikulum', 'id');
    }
}
