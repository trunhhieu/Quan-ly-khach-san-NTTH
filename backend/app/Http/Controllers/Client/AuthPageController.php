<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;

class AuthPageController extends Controller
{
    public function login(): View
    {
        return view('client.auth.login');
    }

    public function register(): View
    {
        return view('client.auth.register');
    }
}
