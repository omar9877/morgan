<?php

namespace App\Http\Controllers;

use App\Models\Ajuste;
use App\Models\ProductoFavorito;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ProductoFavoritoController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        if (Auth::guest()) {
            return redirect()->route('web.login')
                ->with('mensaje', 'Debes iniciar sesión para ver tus productos favoritos')
                ->with('icono', 'warning');
        }

        // Los favoritos viven dentro del panel del cliente
        return redirect()->to(route('web.dashboard') . '#favoritos');
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        if (Auth::guest()) {
            return redirect()->route('web.login')
                ->with('mensaje', 'Debes iniciar sesión para agregar productos a favoritos')
                ->with('icono', 'warning');
        }

        //return response()->json($request->all());
        $request->validate([
            'producto_id' => 'required|exists:productos,id',
        ]);

        $productoFavorito = ProductoFavorito::firstOrCreate([
            'usuario_id' => Auth::id(),
            'producto_id' => $request->producto_id,
        ]);

        if (!$productoFavorito->wasRecentlyCreated) {
            return redirect()->back()
                ->with('mensaje', 'El producto ya está en tus favoritos')
                ->with('icono', 'info');
        }

        return redirect()->back()
            ->with('mensaje', 'Producto favorito agregado')
            ->with('icono', 'success');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy($id)
    {
        if (Auth::guest()) {
            return redirect()->route('web.login')
                ->with('mensaje', 'Debes iniciar sesión para gestionar tus favoritos')
                ->with('icono', 'warning');
        }

        // Solo se puede borrar un favorito propio
        $productoFavorito = ProductoFavorito::where('id', $id)
            ->where('usuario_id', Auth::id())
            ->first();

        if (!$productoFavorito) {
            return redirect()->back()
                ->with('mensaje', 'El producto no está en tus favoritos')
                ->with('icono', 'error');
        }

        $productoFavorito->delete();

        return redirect()->to(route('web.dashboard') . '#favoritos')
            ->with('mensaje', 'Producto favorito eliminado')
            ->with('icono', 'success');
    }
}