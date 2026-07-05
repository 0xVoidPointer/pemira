<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Faculty;
use Illuminate\View\View;

class FakultasController extends Controller
{
    public function index(): View
    {
        $fakultas = Faculty::all()->sortBy('name')->values();

        return view('admin.fakultas.index', compact('fakultas'));
    }
}
