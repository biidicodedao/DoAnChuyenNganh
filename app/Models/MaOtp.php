<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MaOtp extends Model
{
    protected $table = 'ma_otp';

    public $timestamps = false;

    protected $fillable = [
        'email',
        'loai',
        'ma_hash',
        'so_lan_sai',
        'het_han_luc',
        'da_dung_luc',
    ];

    protected $casts = [
        'so_lan_sai'  => 'integer',
        'het_han_luc' => 'datetime',
        'da_dung_luc' => 'datetime',
        'ngay_tao'    => 'datetime',
    ];
}
