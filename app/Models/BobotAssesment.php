<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class BobotAssesment extends Model
{
    use HasFactory;
    protected $table = 'bobot_assesment';
    protected $fillable = [
        'id',
        'id_assesment',
        'id_sub_cpmk',
        'bobot',
        'tahun_akademik',
        'semester',
        'program_id',
        'id_kurikulum',
    ];

    public function assesments()
    {
        return $this->belongsTo(Assesment::class, 'id_assesment');
    }

    public function subcpmks()
    {
        return $this->belongsTo(SubCPMK::class, 'id_sub_cpmk');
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
