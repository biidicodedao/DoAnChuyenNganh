<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SuDungMaGiam extends Model
{
    protected $table = 'su_dung_ma_giam';

    public $timestamps = false;

    protected $fillable = [
        'ma_giam_gia_id',
        'nguoi_dung_id',
        'don_hang_id',
        'ngay_su_dung',
    ];
}
