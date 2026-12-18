<?php

namespace App\Http\Controllers;

use App\Models\Ajuste;
use App\Models\Direccion;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/** Direcciones de entrega del cliente. */
class DireccionController extends Controller
{
    private const MAXIMO = 10;

    public function index()
    {
        return view('web.direcciones', [
            'ajuste' => Ajuste::first(),
            'direcciones' => Direccion::where('usuario_id', Auth::id())->orderByDesc('predeterminada')->orderBy('alias')->get(),
            'departamentos' => array_keys(config('envios.departamentos')),
            'maximo' => self::MAXIMO,
        ]);
    }

    public function store(Request $request)
    {
        if (Direccion::where('usuario_id', Auth::id())->count() >= self::MAXIMO) {
            return back()->with('mensaje', 'Puedes guardar hasta ' . self::MAXIMO . ' direcciones. Elimina alguna para agregar otra.')->with('icono', 'error');
        }

        $datos = $this->validar($request);

        DB::transaction(function () use ($datos) {
            $primera = ! Direccion::where('usuario_id', Auth::id())->exists();
            $predeterminada = $primera || ($datos['predeterminada'] ?? false);

            if ($predeterminada) {
                Direccion::where('usuario_id', Auth::id())->update(['predeterminada' => false]);
            }

            Direccion::create($datos + ['usuario_id' => Auth::id(), 'predeterminada' => $predeterminada]);
        });

        return redirect()->route('web.direcciones.index')->with('mensaje', 'Dirección guardada.')->with('icono', 'success');
    }

    public function update(Request $request, $id)
    {
        $direccion = Direccion::where('usuario_id', Auth::id())->findOrFail($id);
        $datos = $this->validar($request);
        unset($datos['predeterminada']);

        $direccion->update($datos);

        return redirect()->route('web.direcciones.index')->with('mensaje', 'Dirección actualizada.')->with('icono', 'success');
    }

    public function predeterminar($id)
    {
        $direccion = Direccion::where('usuario_id', Auth::id())->findOrFail($id);

        DB::transaction(function () use ($direccion) {
            Direccion::where('usuario_id', Auth::id())->update(['predeterminada' => false]);
            $direccion->update(['predeterminada' => true]);
        });

        return redirect()->route('web.direcciones.index')->with('mensaje', 'Ahora usaremos esta dirección en tus compras.')->with('icono', 'success');
    }

    public function destroy($id)
    {
        $direccion = Direccion::where('usuario_id', Auth::id())->findOrFail($id);
        $eraPredeterminada = $direccion->predeterminada;
        $direccion->delete();

        // Si borró la predeterminada, la más reciente pasa a serlo
        if ($eraPredeterminada) {
            Direccion::where('usuario_id', Auth::id())->latest('id')->first()?->update(['predeterminada' => true]);
        }

        return redirect()->route('web.direcciones.index')->with('mensaje', 'Dirección eliminada.')->with('icono', 'success');
    }

    private function validar(Request $request): array
    {
        $datos = $request->validate([
            'alias' => 'required|string|max:60',
            'departamento' => ['required', Rule::in(array_keys(config('envios.departamentos')))],
            'direccion' => 'required|string|max:255',
            'telefono' => ['nullable', 'string', 'max:30', 'regex:/^[0-9+\-\s()]+$/'],
            'referencia' => 'nullable|string|max:255',
            'predeterminada' => 'nullable|boolean',
        ], [
            'alias.required' => 'Ponle un nombre a la dirección (por ejemplo: Casa u Oficina).',
            'departamento.required' => 'Elige el departamento.',
            'direccion.required' => 'Escribe la calle y el número.',
            'telefono.regex' => 'El teléfono solo puede llevar números, espacios y los signos + - ( ).',
        ]);

        return [
            'alias' => trim($datos['alias']),
            'departamento' => $datos['departamento'],
            'direccion' => trim($datos['direccion']),
            'telefono' => filled($datos['telefono'] ?? null) ? trim($datos['telefono']) : null,
            'referencia' => filled($datos['referencia'] ?? null) ? trim($datos['referencia']) : null,
            'predeterminada' => (bool) ($datos['predeterminada'] ?? false),
        ];
    }
}
