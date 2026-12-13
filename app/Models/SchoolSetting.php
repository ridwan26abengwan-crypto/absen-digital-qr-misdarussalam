<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SchoolSetting extends Model
{
    protected $fillable = [
        'foundation_name',
        'school_name',
        'madrasah_level',
        'nsm',
        'npsn',
        'address',
        'phone',
        'email',
        'website',
        'headmaster_name',
        'headmaster_nip',
        'logo_path',
        'card_header_title',
        'card_footer_text',
        'tagline',
    ];

    public static function current(): self
    {
        return static::first() ?? static::create([
            'foundation_name' => 'YPI-DTQ',
            'school_name' => 'MIS DARUSSALAM WANASARI',
            'madrasah_level' => 'MADRASAH IBTIDAIYAH DARUSSALAM',
            'address' => 'Jl. Wanasari RT.003 RW.003 Desa Pinangsari, Kecamatan Ciasem, Kabupaten Subang.',
            'card_header_title' => 'MIS DARUSSALAM',
            'card_footer_text' => 'KARTU ABSENSI DIGITAL',
            'tagline' => 'Madrasah Digital, Disiplin, dan Berkarakter Islami',
        ]);
    }

    public function getLogoUrlAttribute(): ?string
    {
        return $this->logo_path ? asset('storage/' . $this->logo_path) : null;
    }
}
