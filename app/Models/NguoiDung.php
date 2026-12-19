<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;

class NguoiDung extends Authenticatable
{
    protected $table = 'nguoi_dung';

    public $timestamps = false;

    protected $fillable = [
        'email',
        'ho_ten',
        'mat_khau',
        'vai_tro',
        'email_xac_thuc_luc',
    ];

    protected $casts = [
        'email_xac_thuc_luc' => 'datetime',
    ];

    protected $hidden = [
        'mat_khau',
    ];

    public function getAuthPasswordName(): string
    {
        return 'mat_khau';
    }

    public function getAuthPassword(): string
    {
        return $this->mat_khau;
    }

    public function laQuanTri(): bool
    {
        return $this->vai_tro === 'quan_tri';
    }

    public function donHangs()
    {
        return $this->hasMany(DonHang::class, 'nguoi_dung_id');
    }
}
