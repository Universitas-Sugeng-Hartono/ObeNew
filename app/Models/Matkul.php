<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Matkul extends Model
{
    use HasFactory;
    protected $table = 'matakuliah';
    protected $fillable = [
        'id',
        'kode_mk',
        'nama_mk',
        'sks',
        'semester',
        'id_prodi',
        'id_kurikulum',
    ];

    public function prodis()
    {
        return $this->belongsTo(Prodi::class, 'id_prodi', 'ID_PRODI');
    }

    public function kurikulums()
    {
        return $this->belongsTo(Kurikulum::class, 'id_kurikulum');
    }

    public function prodi()
    {
        return $this->belongsTo(Prodi::class, 'id_prodi', 'ID_PRODI');
    }

    public static function syncTaughtCourses($siakadCourses)
    {
        if (empty($siakadCourses)) return;
        foreach ($siakadCourses as $sc) {
            $payload = [
                'nama_mk' => $sc['name'],
                'sks' => $sc['sks'] ?? 0,
                'id_prodi' => $sc['id_prodi'] ?? null,
            ];
            if (!empty($sc['semester'])) {
                $payload['semester'] = $sc['semester'];
            }
            self::updateOrCreate(
                ['kode_mk' => $sc['code']],
                $payload
            );
        }
    }
}