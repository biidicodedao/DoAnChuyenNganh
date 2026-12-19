<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AnhSanPham extends Model
{
    protected $table = 'anh_san_pham';

    public $timestamps = false;

    protected $fillable = [
        'san_pham_id',
        'duong_dan',
        'thu_tu',
    ];

    protected $casts = [
        'thu_tu' => 'integer',
    ];

    public function sanPham()
    {
        return $this->belongsTo(SanPham::class, 'san_pham_id');
    }

    public function urlAnh(): string
    {
        $duongDan = (string) ($this->duong_dan ?? '');
        if ($duongDan === '') {
            return '';
        }
        if (str_starts_with($duongDan, 'http://') || str_starts_with($duongDan, 'https://')) {
            return $duongDan;
        }
        $path = ltrim($duongDan, '/');
        if (!str_starts_with($path, 'img/') && !str_starts_with($path, 'uploads/')) {
            $path = 'uploads/' . $path;
        }
        return '/' . implode('/', array_map('rawurlencode', explode('/', $path)));
    }
}
