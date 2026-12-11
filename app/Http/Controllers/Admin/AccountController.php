<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\Seo;
use Inertia\Inertia;
use Inertia\Response;

/** Halaman akun staf. Penyimpanan password ditangani Fortify (PUT /user/password). */
class AccountController extends Controller
{
    public function password(): Response
    {
        return Inertia::render('Admin/Account/Password', [
            'seo' => Seo::make(title: 'Ganti password — Admin', noindex: true),
        ]);
    }
}
