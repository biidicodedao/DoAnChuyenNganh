<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LienHe extends Model
{
    protected $table = 'lien_he';

    public $timestamps = false;

    protected $fillable = [
        'ho_ten',
        'email',
        'sdt',
        'noi_dung',
        'anh',
    ];
}
