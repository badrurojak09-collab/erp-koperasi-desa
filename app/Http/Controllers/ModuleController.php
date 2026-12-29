<?php

namespace App\Http\Controllers;

use Illuminate\View\View;

class ModuleController extends Controller
{
    public function show(string $modul): View
    {
        $info = config('akses.modul.'.$modul);
        abort_if(! is_array($info), 404);

        return view('modules.soon', [
            'modul' => $modul,
            'info' => $info,
        ]);
    }
}
