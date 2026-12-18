<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Spatie\Permission\Models\Role;

class RoleController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $roles = Role::paginate(5);
        return view('admin.roles.index', compact('roles'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        return view('admin.roles.create');
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        //return response()->json($request->all());

        // Se normaliza antes de validar, para que el unique compare el nombre
        // tal como se va a guardar (en mayúsculas)
        $request->merge(['name' => mb_strtoupper(trim($request->name))]);

        $request->validate([
            'name' => 'required|string|max:255|unique:roles,name',
        ]);

        // create() asigna el guard por defecto de Spatie
        Role::create(['name' => $request->name]);

        return redirect()->route('admin.roles.index')
            ->with('mensaje', 'Rol creado exitosamente.')
            ->with('icono', 'success');
    }

    /**
     * Display the specified resource.
     */
    public function show($id)
    {
        $rol = Role::findOrFail($id);
        return view('admin.roles.show', compact('rol'));
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit($id)
    {
        $rol = Role::findOrFail($id);
        return view('admin.roles.edit', compact('rol'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, $id)
    {
        //return response()->json($request->all());
        $request->merge(['name' => mb_strtoupper(trim($request->name))]);

        $request->validate([
            'name' => 'required|string|max:255|unique:roles,name,' . $id,
        ]);

        $rol = Role::findOrFail($id);
        $rol->name = $request->name;
        $rol->save();

        return redirect()->route('admin.roles.index')
            ->with('mensaje', 'Rol actualizado exitosamente.')
            ->with('icono', 'success');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        $rol = Role::findOrFail($id);

        // Un rol con usuarios asignados no se elimina, para no dejarlos sin acceso
        if ($rol->users()->count() > 0) {
            return redirect()->route('admin.roles.index')
                ->with('mensaje', 'No se puede eliminar: hay usuarios con este rol')
                ->with('icono', 'error');
        }

        $rol->delete();

        return redirect()->route('admin.roles.index')
            ->with('mensaje', 'Rol eliminado exitosamente.')
            ->with('icono', 'success');
    }
}