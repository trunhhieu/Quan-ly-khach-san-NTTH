<?php

use Illuminate\Support\Facades\Artisan;

Artisan::command('hotel:about', function () {
    $this->comment('NTTH Hotel application is running on Laravel.');
})->purpose('Show the application name');
