<?php

namespace App\Http\Controllers;

use App\Models\Ajuste;
use App\Models\Categoria;
use App\Models\Producto;
use App\Models\Promocion;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Descuentos y promociones por producto, con fechas de inicio y fin. Lo que se crea aquí se refleja solo en la tienda. */
class PromocionController extends Controller
{
    public function index(Request $request)
    {
        $estado = $request->input('estado');
        $clase = in_array($request->input('clase'), array_keys(Promocion::CLASES), true) ? $request->input('clase') : null;
        $buscar = trim((string) $request->input('buscar'));

        $consulta = Promocion::withCount('productos')->orderByDesc('activa')->orderByDesc('fecha_inicio')->orderByDesc('id');

        if ($clase) {
            $consulta->where('clase', $clase);
        }
        if ($buscar !== '') {
            $consulta->where('nombre', 'like', '%' . $buscar . '%');
        }

        $todas = $consulta->get();
        if (in_array($estado, ['Vigente', 'Programada', 'Vencida', 'Pausada'], true)) {
            $todas = $todas->filter(fn (Promocion $p) => $p->estado() === $estado)->values();
        }

        $resumen = Promocion::all()->groupBy(fn (Promocion $p) => $p->estado())->map->count();

        return view('admin.promociones.index', [
            'ajuste' => Ajuste::first(),
            'promociones' => $todas,
            'resumen' => $resumen,
            'productosEnOferta' => Producto::conOferta()->count(),
            'estado' => $estado,
            'clase' => $clase,
            'buscar' => $buscar,
        ]);
    }

    public function create()
    {
        return view('admin.promociones.form', $this->datosFormulario(new Promocion([
            'clase' => 'descuento', 'tipo' => 'porcentaje', 'activa' => true, 'fecha_inicio' => now(),
        ])));
    }

    public function store(Request $request)
    {
        $datos = $this->validar($request);

        $promocion = Promocion::create($datos['promocion']);
        $promocion->productos()->sync($datos['productos']);

        $aviso = $this->avisoBajoCosto($promocion);

        return redirect()->route('admin.promociones.index')
            ->with('mensaje', 'Promoción creada. Ya se ve en la tienda para sus productos.' . $aviso)
            ->with('icono', $aviso ? 'warning' : 'success');
    }

    public function edit($id)
    {
        return view('admin.promociones.form', $this->datosFormulario(Promocion::with('productos')->findOrFail($id)));
    }

    public function update(Request $request, $id)
    {
        $promocion = Promocion::findOrFail($id);
        $datos = $this->validar($request);

        $promocion->update($datos['promocion']);
        $promocion->productos()->sync($datos['productos']);

        $aviso = $this->avisoBajoCosto($promocion);

        return redirect()->route('admin.promociones.index')
            ->with('mensaje', 'Promoción actualizada. La tienda ya muestra los cambios.' . $aviso)
            ->with('icono', $aviso ? 'warning' : 'success');
    }

    /** Pausa o reactiva una promoción sin perder su configuración. */
    public function alternar($id)
    {
        $promocion = Promocion::findOrFail($id);
        $promocion->update(['activa' => ! $promocion->activa]);

        return back()->with('mensaje', $promocion->activa ? 'Promoción activada.' : 'Promoción pausada: dejó de verse en la tienda.')->with('icono', 'success');
    }

    public function destroy($id)
    {
        $promocion = Promocion::findOrFail($id);
        $promocion->productos()->detach();
        $promocion->delete();

        return redirect()->route('admin.promociones.index')
            ->with('mensaje', 'Promoción eliminada. Los pedidos anteriores conservan el precio que se cobró.')
            ->with('icono', 'success');
    }

    /** Texto de aviso si con esta promoción algún producto se vendería por debajo de su costo (no bloquea, solo avisa). */
    private function avisoBajoCosto(Promocion $promocion): string
    {
        $perdidas = $promocion->productos()->with('costos')->get()
            ->filter(fn (Producto $p) => $p->precioBajoCosto($promocion->aplicar((float) $p->precio_venta)));

        if ($perdidas->isEmpty()) {
            return '';
        }

        $nombres = $perdidas->take(3)->pluck('nombre')->implode(', ');
        $mas = $perdidas->count() > 3 ? ' y ' . ($perdidas->count() - 3) . ' más' : '';

        return " ATENCIÓN: con este descuento se vendería por debajo del costo: {$nombres}{$mas}.";
    }

    private function datosFormulario(Promocion $promocion): array
    {
        return [
            'ajuste' => Ajuste::first(),
            'promocion' => $promocion,
            'productos' => Producto::with('categoria')->orderBy('nombre')->get()
                ->map(fn (Producto $p) => ['id' => $p->id, 'nombre' => $p->nombre, 'codigo' => $p->codigo, 'precio' => (float) $p->precio_venta, 'categoria' => $p->categoria->nombre ?? 'Sin categoría', 'stock' => (int) $p->stock])
                ->values(),
            'categorias' => Categoria::orderBy('nombre')->pluck('nombre'),
            'seleccionados' => collect(old('productos', $promocion->exists ? $promocion->productos->pluck('id')->all() : []))->map(fn ($i) => (int) $i)->all(),
        ];
    }

    /** @return array{promocion: array, productos: array<int>} */
    private function validar(Request $request): array
    {
        $datos = $request->validate([
            'nombre' => 'required|string|max:120',
            'clase' => ['required', Rule::in(array_keys(Promocion::CLASES))],
            'descripcion' => 'nullable|string|max:255',
            'tipo' => ['required', Rule::in(array_keys(Promocion::TIPOS))],
            'valor' => ['required', 'numeric', 'gt:0', 'max:99999999', Rule::when($request->input('tipo') === 'porcentaje', ['max:95'])],
            'fecha_inicio' => 'required|date',
            'fecha_fin' => 'nullable|date|after_or_equal:fecha_inicio',
            'activa' => 'nullable|boolean',
            'productos' => 'required|array|min:1',
            'productos.*' => 'integer|exists:productos,id',
        ], [
            'nombre.required' => 'Ponle un nombre a la promoción (por ejemplo: "Black Friday audífonos").',
            'valor.required' => 'Escribe el valor del descuento.',
            'valor.gt' => 'El descuento debe ser mayor a 0.',
            'valor.max' => 'Un descuento en porcentaje no puede pasar de 95 %.',
            'fecha_inicio.required' => 'Elige desde cuándo empieza.',
            'fecha_fin.after_or_equal' => 'La fecha de fin no puede ser anterior a la de inicio.',
            'productos.required' => 'Elige al menos un producto que participe.',
            'productos.min' => 'Elige al menos un producto que participe.',
        ]);

        return [
            'promocion' => [
                'nombre' => trim($datos['nombre']),
                'clase' => $datos['clase'],
                'descripcion' => filled($datos['descripcion'] ?? null) ? trim($datos['descripcion']) : null,
                'tipo' => $datos['tipo'],
                'valor' => $datos['valor'],
                'fecha_inicio' => $datos['fecha_inicio'],
                'fecha_fin' => $datos['fecha_fin'] ?? null,
                'activa' => (bool) ($datos['activa'] ?? false),
            ],
            'productos' => array_values(array_unique(array_map('intval', $datos['productos']))),
        ];
    }
}
