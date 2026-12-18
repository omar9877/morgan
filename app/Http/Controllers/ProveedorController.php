<?php

namespace App\Http\Controllers;

use App\Models\Ajuste;
use App\Models\Proveedor;
use Illuminate\Http\Request;

class ProveedorController extends Controller
{
    private function reglas(): array
    {
        return [
            'nombre' => 'required|string|max:255',
            'contacto' => 'nullable|string|max:255',
            'telefono' => 'nullable|string|max:30',
            'email' => 'nullable|email|max:255',
            'direccion' => 'nullable|string|max:255',
            'notas' => 'nullable|string|max:1000',
        ];
    }

    public function index(Request $request)
    {
        $ajuste = Ajuste::first();
        $buscar = trim((string) $request->get('buscar'));
        $proveedores = Proveedor::withCount('compras')
            ->withSum('compras as total_comprado', 'total')
            ->when($buscar !== '', fn ($q) => $q->where(fn ($w) => $w->where('nombre', 'like', "%{$buscar}%")->orWhere('contacto', 'like', "%{$buscar}%")))
            ->orderBy('nombre')->paginate(15)->withQueryString();

        return view('admin.proveedores.index', compact('ajuste', 'proveedores', 'buscar'));
    }

    public function store(Request $request)
    {
        Proveedor::create($request->validate($this->reglas()) + ['activo' => true]);

        return redirect()->route('admin.proveedores.index')->with('mensaje', 'Proveedor creado')->with('icono', 'success');
    }

    public function edit($id)
    {
        return view('admin.proveedores.edit', ['proveedor' => Proveedor::findOrFail($id)]);
    }

    public function update(Request $request, $id)
    {
        $datos = $request->validate($this->reglas());
        Proveedor::findOrFail($id)->update($datos + ['activo' => $request->boolean('activo')]);

        return redirect()->route('admin.proveedores.index')->with('mensaje', 'Proveedor actualizado')->with('icono', 'success');
    }

    public function destroy($id)
    {
        // Borrado lógico: las compras anteriores conservan su proveedor
        Proveedor::findOrFail($id)->delete();

        return redirect()->route('admin.proveedores.index')->with('mensaje', 'Proveedor eliminado')->with('icono', 'success');
    }
}
