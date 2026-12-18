<?php

namespace App\Http\Controllers;

use App\Models\Ajuste;
use App\Models\Cupon;
use App\Models\Producto;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Cupones con código personalizado: se crean aquí y los clientes los escriben en el carrito. */
class CuponController extends Controller
{
    public function index(Request $request)
    {
        $estado = $request->input('estado');
        $buscar = trim((string) $request->input('buscar'));

        $consulta = Cupon::withCount('productos')->orderByDesc('activo')->orderByDesc('id');
        if ($buscar !== '') {
            $consulta->where(fn ($q) => $q->where('codigo', 'like', '%' . strtoupper($buscar) . '%')->orWhere('descripcion', 'like', '%' . $buscar . '%'));
        }

        $cupones = $consulta->get();
        if (in_array($estado, ['Activo', 'Programado', 'Vencido', 'Pausado', 'Agotado'], true)) {
            $cupones = $cupones->filter(fn (Cupon $c) => $c->estado() === $estado)->values();
        }

        return view('admin.cupones.index', [
            'ajuste' => Ajuste::first(),
            'cupones' => $cupones,
            'resumen' => Cupon::all()->groupBy(fn (Cupon $c) => $c->estado())->map->count(),
            'usosTotales' => (int) Cupon::sum('usos_count'),
            'estado' => $estado,
            'buscar' => $buscar,
        ]);
    }

    public function create()
    {
        return view('admin.cupones.form', $this->datosFormulario(new Cupon([
            'tipo' => 'porcentaje', 'activo' => true, 'aplica_a' => 'todos', 'fecha_inicio' => now(), 'usos_por_usuario' => 1,
        ])));
    }

    public function store(Request $request)
    {
        $datos = $this->validar($request);

        $cupon = Cupon::create($datos['cupon']);
        $cupon->productos()->sync($datos['productos']);

        return redirect()->route('admin.cupones.index')
            ->with('mensaje', "Cupón {$cupon->codigo} creado. Ya se puede usar en la tienda.")
            ->with('icono', 'success');
    }

    public function edit($id)
    {
        return view('admin.cupones.form', $this->datosFormulario(Cupon::with('productos')->findOrFail($id)));
    }

    public function update(Request $request, $id)
    {
        $cupon = Cupon::findOrFail($id);
        $datos = $this->validar($request, $cupon);

        $cupon->update($datos['cupon']);
        $cupon->productos()->sync($datos['productos']);

        return redirect()->route('admin.cupones.index')
            ->with('mensaje', "Cupón {$cupon->codigo} actualizado.")
            ->with('icono', 'success');
    }

    public function alternar($id)
    {
        $cupon = Cupon::findOrFail($id);
        $cupon->update(['activo' => ! $cupon->activo]);

        return back()->with('mensaje', $cupon->activo ? "Cupón {$cupon->codigo} activado." : "Cupón {$cupon->codigo} pausado: ya no se puede usar.")->with('icono', 'success');
    }

    public function destroy($id)
    {
        $cupon = Cupon::findOrFail($id);

        // Un cupón que ya se usó se conserva para no perder el historial: se puede pausar
        if ($cupon->usos_count > 0 || $cupon->usos()->exists()) {
            return back()->with('mensaje', 'Este cupón ya se usó en pedidos. Para que no se use más, pausa el cupón en lugar de eliminarlo.')->with('icono', 'info');
        }

        $cupon->productos()->detach();
        $cupon->delete();

        return redirect()->route('admin.cupones.index')->with('mensaje', 'Cupón eliminado.')->with('icono', 'success');
    }

    private function datosFormulario(Cupon $cupon): array
    {
        return [
            'ajuste' => Ajuste::first(),
            'cupon' => $cupon,
            'productos' => Producto::with('categoria')->orderBy('nombre')->get()
                ->map(fn (Producto $p) => ['id' => $p->id, 'nombre' => $p->nombre, 'codigo' => $p->codigo, 'precio' => (float) $p->precio_venta, 'categoria' => $p->categoria->nombre ?? 'Sin categoría', 'stock' => (int) $p->stock])
                ->values(),
            'seleccionados' => collect(old('productos', $cupon->exists ? $cupon->productos->pluck('id')->all() : []))->map(fn ($i) => (int) $i)->all(),
        ];
    }

    /** @return array{cupon: array, productos: array<int>} */
    private function validar(Request $request, ?Cupon $actual = null): array
    {
        $request->merge(['codigo' => Cupon::normalizarCodigo($request->input('codigo'))]);

        $datos = $request->validate([
            'codigo' => ['required', 'string', 'min:3', 'max:40', 'regex:/^[A-Z0-9_\-]+$/u', Rule::unique('cupones', 'codigo')->ignore($actual?->id)],
            'descripcion' => 'nullable|string|max:255',
            'tipo' => ['required', Rule::in(array_keys(Cupon::TIPOS))],
            'valor' => ['required', 'numeric', 'gt:0', 'max:99999999', Rule::when($request->input('tipo') === 'porcentaje', ['max:100'])],
            'fecha_inicio' => 'required|date',
            'fecha_fin' => 'nullable|date|after_or_equal:fecha_inicio',
            'activo' => 'nullable|boolean',
            'usos_maximos' => 'nullable|integer|min:1|max:1000000',
            'usos_por_usuario' => 'nullable|integer|min:1|max:1000',
            'monto_minimo' => 'nullable|numeric|min:0|max:99999999',
            'aplica_a' => ['required', Rule::in(['todos', 'productos'])],
            'solo_primera_compra' => 'nullable|boolean',
            'excluir_en_oferta' => 'nullable|boolean',
            'productos' => 'nullable|array',
            'productos.*' => 'integer|exists:productos,id',
        ], [
            'codigo.required' => 'Escribe el código del cupón (por ejemplo: VERANO10).',
            'codigo.min' => 'El código debe tener al menos 3 caracteres.',
            'codigo.regex' => 'El código solo puede llevar letras, números, guion (-) y guion bajo (_), sin espacios.',
            'codigo.unique' => 'Ya existe un cupón con ese código.',
            'valor.required' => 'Escribe el valor del descuento.',
            'valor.gt' => 'El descuento debe ser mayor a 0.',
            'valor.max' => 'Un descuento en porcentaje no puede pasar de 100 %.',
            'fecha_inicio.required' => 'Elige desde cuándo se puede usar.',
            'fecha_fin.after_or_equal' => 'La fecha de fin no puede ser anterior a la de inicio.',
        ]);

        $productos = array_values(array_unique(array_map('intval', $datos['productos'] ?? [])));

        if ($datos['aplica_a'] === 'productos' && $productos === []) {
            throw \Illuminate\Validation\ValidationException::withMessages(['productos' => 'Elige al menos un producto para este cupón o cámbialo a "Toda la tienda".']);
        }

        return [
            'cupon' => [
                'codigo' => $datos['codigo'],
                'descripcion' => filled($datos['descripcion'] ?? null) ? trim($datos['descripcion']) : null,
                'tipo' => $datos['tipo'],
                'valor' => $datos['valor'],
                'fecha_inicio' => $datos['fecha_inicio'],
                'fecha_fin' => $datos['fecha_fin'] ?? null,
                'activo' => (bool) ($datos['activo'] ?? false),
                'usos_maximos' => $datos['usos_maximos'] ?? null,
                'usos_por_usuario' => $datos['usos_por_usuario'] ?? null,
                'monto_minimo' => $datos['monto_minimo'] ?? null,
                'aplica_a' => $datos['aplica_a'],
                'solo_primera_compra' => (bool) ($datos['solo_primera_compra'] ?? false),
                'excluir_en_oferta' => (bool) ($datos['excluir_en_oferta'] ?? false),
            ],
            'productos' => $datos['aplica_a'] === 'productos' ? $productos : [],
        ];
    }
}
