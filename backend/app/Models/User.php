<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;

class User extends Authenticatable
{
    protected $table = 'users';
    protected $primaryKey = 'Id';
    public $timestamps = false;

    protected $fillable = [
        'Username',
        'DisplayName',
        'Email',
        'Phone',
        'PasswordHash',
    ];

    protected $hidden = ['PasswordHash'];

    public function getAuthPasswordName(): string
    {
        return 'PasswordHash';
    }
}
