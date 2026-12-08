<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\Auth;

class HelpController extends Controller
{
    public function index()
    {
        return view('help.index', ['user' => Auth::user()]);
    }
}
