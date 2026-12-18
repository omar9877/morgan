<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Spatie\Permission\Models\Role;
use App\Models\User;
use App\Support\Validacion;
use App\Support\Ubicaciones;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;



class UsuarioController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
{
    $buscar = $request->get('buscar');
    $query = User::whereDoesntHave('roles', function ($q) {
        $q->where('name', 'SUPER ADMIN');
    })->withTrashed();
    if ($buscar) {
        // Agrupado: el buscador nunca debe mostrar al SUPER ADMIN
        $query->where(function ($q) use ($buscar) {
            $q->where('name', 'like', '%' . $buscar . '%')
              ->orWhere('email', 'like', '%' . $buscar . '%');
        });
    }

    $usuarios = $query->paginate(10);
    return view('admin.usuarios.index', compact('usuarios'));
}

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        $roles = Role::all();
        return view('admin.usuarios.create', compact('roles'));
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
{
    $datos = $this->validar($request);

    $usuario = new User();
    $usuario->name = trim($datos['name']);
    $usuario->email = $datos['email'];
    $usuario->password = bcrypt($datos['password']);
    $usuario->telefono = $datos['telefono_guardado'];
    $usuario->pais = $datos['pais'];
    $usuario->departamento = $datos['departamento'];
    $usuario->save();

    $usuario->assignRole($datos['rol']);
    $this->sincronizarPermisos($request, $usuario);

    return redirect()->route('admin.usuarios.index')
        ->with('mensaje', 'Usuario creado exitosamente')
        ->with('icono', 'success');
}

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        $usuario = User::find($id);

        return view('admin.usuarios.show', compact('usuario'));
    }
    //solucion rapida es esta en caso de qeu no funcione
   /*  public function show(string $id)
{
    $usuario = User::with('roles')->findOrFail($id);

    return view('admin.usuarios.show', compact('usuario'));
} */
    


    /**
     * Show the form for editing the specified resource.
     */
    public function edit(string $id)
    {
        $usuario = User::find($id);
        $roles = Role::all();
        return view('admin.usuarios.edit', compact('usuario', 'roles'));
    }

    /**
     * Update the specified resource in storage.
     */
   public function update(Request $request, $id)
{
    $usuario = User::findOrFail($id);
    $datos = $this->validar($request, $usuario);

    $usuario->name = trim($datos['name']);
    $usuario->email = $datos['email'];
    if (! empty($datos['password'])) {
        $usuario->password = bcrypt($datos['password']);
    }
    $usuario->telefono = $datos['telefono_guardado'];
    $usuario->pais = $datos['pais'];
    $usuario->departamento = $datos['departamento'];
    $usuario->save();
    $usuario->syncRoles($datos['rol']);
    $this->sincronizarPermisos($request, $usuario);

    return redirect()->route('admin.usuarios.index')
        ->with('mensaje', 'Usuario actualizado exitosamente')
        ->with('icono', 'success');
}

/**
 * Permisos propios del usuario (ademas de los de su rol). Solo el SUPER ADMIN puede editarlos.
 * Un administrador normal no puede darle a nadie permisos que el no tenga.
 */
private function sincronizarPermisos(Request $request, User $usuario): void
{
    $quien = $request->user();

    if (! $quien || ! $quien->hasRole('SUPER ADMIN') || ! $request->has('permisos_enviados')) {
        return;
    }

    $permisos = array_values(array_filter((array) $request->input('permisos', []), 'is_string'));
    $validos = \Spatie\Permission\Models\Permission::whereIn('name', $permisos)->pluck('name')->all();

    $usuario->syncPermissions($validos);
}

/** Mismas validaciones que el registro de la tienda: correo con dominio, contraseña segura y teléfono por país. */
private function validar(Request $request, ?User $actual = null): array
{
    $ubicacion = Ubicaciones::separar($request->input('ubicacion'));

    $validador = Validator::make($request->all(), [
        'rol' => 'required|string|exists:roles,name',
        'name' => 'required|string|max:255',
        'email' => Validacion::correo([Rule::unique('users', 'email')->ignore($actual?->id)]),
        'password' => Validacion::clave(obligatoria: $actual === null),
        'ubicacion' => 'nullable|string|max:60',
        'telefono' => 'nullable|string|max:30',
    ], Validacion::mensajes() + ['rol.required' => 'Selecciona un rol.']);

    if (filled($request->input('ubicacion')) && ! $ubicacion) {
        $validador->after(fn ($v) => $v->errors()->add('ubicacion', 'Elige un departamento de Bolivia o un país de la lista.'));
    }

    $pais = $ubicacion['pais'] ?? Ubicaciones::BASE;
    Validacion::telefonoPorPais($validador, 'telefono', $pais);

    $datos = $validador->validate();
    $datos['pais'] = $ubicacion['pais'] ?? null;
    $datos['departamento'] = $ubicacion['departamento'] ?? null;
    $datos['telefono_guardado'] = Ubicaciones::formatearTelefono($pais, $datos['telefono'] ?? null);

    return $datos;
}

    /**
     * Remove the specified resource from storage.
     */
    public function destroy($id)
    {
        $usuario = User::find($id);
        $usuario->estado = false;
        $usuario->save();
        $usuario->delete();

        return redirect()->route('admin.usuarios.index')
            ->with('mensaje', 'Usuario eliminado exitosamente')
            ->with('icono', 'success');
    }

    public function restore($id)
{
    $usuario = User::withTrashed()->find($id);
    $usuario->restore();
    $usuario->estado = true;
    $usuario->save();

    return redirect()->route('admin.usuarios.index')
        ->with('mensaje', 'Usuario restaurado exitosamente')
        ->with('icono', 'success');
}
}
