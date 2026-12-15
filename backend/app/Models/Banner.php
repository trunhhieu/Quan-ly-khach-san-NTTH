<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Banner extends Model
{
    protected $table = 'banners';
    protected $primaryKey = 'id';
    public $timestamps = false;
    protected $casts = ['is_active' => 'boolean'];
}
