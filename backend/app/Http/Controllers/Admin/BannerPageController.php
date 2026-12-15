<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;

class BannerPageController extends Controller
{
    public function __invoke(): RedirectResponse
    {
        return redirect()->to(url('/admin/dashboard.html') . '#content');
    }
}
