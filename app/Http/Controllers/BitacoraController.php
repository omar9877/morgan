<?php

namespace App\Http\Controllers;

use App\Models\Bitacora;
use App\Models\User;
use Illuminate\Http\Request;

class BitacoraController extends Controller
{
    public function index(Request $request)
    {
        $registros = Bitacora::with('usuario')
            ->when($request->filled('usuario'), fn ($q) => $q->where('usuario_id', (int) $request->usuario))
            ->when($request->filled('modulo'), fn ($q) => $q->where('modulo', $request->modulo))
            ->when($request->filled('desde'), fn ($q) => $q->whereDate('created_at', '>=', $request->desde))
            ->when($request->filled('hasta'), fn ($q) => $q->whereDate('created_at', '<=', $request->hasta))
            ->latest('id')->paginate(30)->withQueryString();

        $usuarios = User::withTrashed()->whereIn('id', Bitacora::select('usuario_id')->distinct())->orderBy('name')->get(['id', 'name']);
        $modulos = Bitacora::select('modulo')->distinct()->orderBy('modulo')->pluck('modulo');

        return view('admin.bitacora.index', compact('registros', 'usuarios', 'modulos'));
    }
}
