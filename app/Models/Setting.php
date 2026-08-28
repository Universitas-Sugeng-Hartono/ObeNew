<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Setting extends Model
{
    use HasFactory;

    protected $table = 'settings';
    protected $fillable = ['key', 'value'];

    /**
     * Helper to get setting value by key
     */
    public static function getByKey($key, $default = null)
    {
        $setting = self::where('key', $key)->first();
        return $setting ? $setting->value : $default;
    }

    /**
     * Helper to update or create setting by key
     */
    public static function setByKey($key, $value)
    {
        self::updateOrCreate(['key' => $key], ['value' => $value]);
    }
}
