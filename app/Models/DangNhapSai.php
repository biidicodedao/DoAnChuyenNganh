<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DangNhapSai extends Model
{
    protected $table = 'dang_nhap_sai';

    public $timestamps = false;

    protected $fillable = [
        'email',
        'ip',
        'thoi_gian',
    ];
}
