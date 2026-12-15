<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Employee extends Model
{
    protected $table = 'employees';
    protected $primaryKey = 'Id';
    public $timestamps = false;
    protected $hidden = ['PasswordHash'];
}
