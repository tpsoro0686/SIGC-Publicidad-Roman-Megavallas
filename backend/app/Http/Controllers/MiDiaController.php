<?php

namespace App\Http\Controllers;

use App\Services\MiDiaService;
use Illuminate\Http\Request;

class MiDiaController extends Controller
{
    public function __construct(private MiDiaService $miDia)
    {
    }

    public function index(Request $request)
    {
        return response()->json($this->miDia->para($request->user()));
    }
}
