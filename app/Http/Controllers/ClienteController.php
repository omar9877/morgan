<?php

namespace App\Http\Controllers;

use App\Support\ImagenOptimizada;
use App\Mail\CambioCorreoMail;
use App\Models\Ajuste;
use App\Models\Aviso;
use App\Models\Carrito;
use App\Models\Orden;
use App\Models\Recibo;
use App\Models\User;
use App\Services\EnvioReciboService;
use App\Support\Ubicaciones;
use App\Support\Validacion;
use Illuminate\Support\Facades\Validator;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Illuminate\Validation\Rule;

/**
 * Panel del cliente: inicio (dashboard), configuración del perfil y detalle de pedidos.
 */
class ClienteController extends Controller
{
    public function dashboard()
    {
        $usuario = Auth::user();
        $ordenes = Orden::where('usuario_id', $usuario->id);

        // Pedidos por estado (cada pedido cuenta una sola vez)
        $pagados = (clone $ordenes)->where('estado_pago', Orden::PAGO_COMPLETADO)->where('estado_orden', '!=', 'Cancelada');
        $estados = [
            'pendientes' => (clone $ordenes)->where('estado_pago', Orden::PAGO_PENDIENTE)->count(),
            'en_proceso' => (clone $pagados)->whereIn('estado_orden', ['Procesando', 'Enviada'])->count(),
            'entregados' => (clone $pagados)->where('estado_orden', 'Entregada')->count(),
            'cancelados' => (clone $ordenes)->where(fn ($q) => $q->where('estado_orden', 'Cancelada')->orWhere('estado_pago', Orden::PAGO_RECHAZADO))->count(),
        ];

        $resumen = [
            'compras' => (clone $pagados)->count(),
            'gastado' => round((float) (clone $pagados)->sum('total_base'), 2),
            'pendientes' => $estados['pendientes'],
            'en_proceso' => $estados['en_proceso'],
            'entregados' => $estados['entregados'],
            'favoritos' => $usuario->productoFavoritos()->whereHas('producto')->count(),
            'carrito' => (int) Carrito::where('usuario_id', $usuario->id)->sum('cantidad'),
        ];

        return view('web.dashboard', [
            'ajuste' => Ajuste::first(),
            'usuario' => $usuario,
            'resumen' => $resumen,
            'estados' => $estados,
            'recientes' => Orden::with('detalles.producto.imagenes')->where('usuario_id', $usuario->id)->latest('id')->take(4)->get(),
            'recibos' => Recibo::where('usuario_id', $usuario->id)->latest('emitido_at')->take(3)->get(),
            'avisos' => Aviso::where('usuario_id', $usuario->id)->latest('id')->take(4)->get(),
            'favoritos' => $usuario->productoFavoritos()->whereHas('producto')->with('producto.imagenes')->latest('id')->get(),
        ]);
    }

    public function configuracion()
    {
        return view('web.configuracion', [
            'ajuste' => Ajuste::first(),
            'usuario' => Auth::user(),
            'correoListo' => app(EnvioReciboService::class)->correoConfigurado(),
        ]);
    }

    public function actualizarDatos(Request $request)
    {
        $usuario = Auth::user();
        $ubicacion = Ubicaciones::separar($request->input('ubicacion'));

        $validador = Validator::make($request->all(), [
            'name' => 'required|string|max:255',
            'telefono' => 'nullable|string|max:30',
            'whatsapp' => 'nullable|string|max:30',
            'ubicacion' => 'nullable|string|max:60',
            'direccion' => 'nullable|string|max:255',
        ], Validacion::mensajes());

        if (filled($request->input('ubicacion')) && ! $ubicacion) {
            $validador->after(fn ($v) => $v->errors()->add('ubicacion', 'Elige un departamento de Bolivia o un país de la lista.'));
        }

        // El teléfono y el WhatsApp se validan según el país elegido (Bolivia si no eligió ninguno)
        $pais = $ubicacion['pais'] ?? Ubicaciones::BASE;
        Validacion::telefonoPorPais($validador, 'telefono', $pais);
        Validacion::telefonoPorPais($validador, 'whatsapp', $pais);

        $datos = $validador->validate();

        $usuario->update([
            'name' => trim($datos['name']),
            'telefono' => Ubicaciones::formatearTelefono($pais, $datos['telefono'] ?? null),
            'whatsapp' => Ubicaciones::formatearTelefono($pais, $datos['whatsapp'] ?? null),
            'pais' => $ubicacion['pais'] ?? null,
            'departamento' => $ubicacion['departamento'] ?? null,
            'direccion' => filled($datos['direccion'] ?? null) ? trim($datos['direccion']) : null,
        ]);

        if ($ubicacion) {
            $request->session()->put('ubicacion', Ubicaciones::juntar($ubicacion['pais'], $ubicacion['departamento']));
        }

        return redirect()->route('web.configuracion')
            ->with('mensaje', 'Tus datos se guardaron correctamente.')
            ->with('icono', 'success');
    }

    /** Foto de perfil: llega ya recortada desde el navegador; aquí se valida y se vuelve a codificar. */
    public function foto(Request $request)
    {
        $request->validate([
            'foto' => ImagenOptimizada::reglas(ImagenOptimizada::MAXIMO_KB, true, false, true),
        ], [
            'foto.required' => 'Elige una imagen.',
            'foto.image' => 'El archivo debe ser una imagen (JPG, PNG o WEBP).',
            'foto.mimes' => 'La foto debe ser una imagen (JPG, PNG, WEBP, GIF, BMP, AVIF...).',
            'foto.max' => 'La foto pesa demasiado (máximo 4 MB).',
        ]);

        $usuario = Auth::user();
        $ruta = $this->guardarFoto($request->file('foto'), $usuario->id);

        if ($usuario->foto) {
            Storage::disk('public')->delete($usuario->foto);
        }
        $usuario->update(['foto' => $ruta]);

        return redirect()->route('web.configuracion')->with('mensaje', 'Tu foto se actualizó.')->with('icono', 'success');
    }

    public function eliminarFoto()
    {
        $usuario = Auth::user();

        if ($usuario->foto) {
            Storage::disk('public')->delete($usuario->foto);
            $usuario->update(['foto' => null]);
        }

        return redirect()->route('web.configuracion')->with('mensaje', 'Quitamos tu foto de perfil.')->with('icono', 'success');
    }

    /** Pide el cambio de correo: no cambia hasta que el cliente confirma desde el nuevo correo. */
    public function solicitarCorreo(Request $request, EnvioReciboService $envios)
    {
        $usuario = Auth::user();

        $datos = $request->validate([
            'email_nuevo' => Validacion::correo([Rule::unique('users', 'email')]),
            'clave_actual' => 'required|current_password',
        ], [
            'email_nuevo.unique' => 'Ese correo ya está en uso por otra cuenta.',
            'email_nuevo.regex' => 'El correo debe incluir un dominio completo, por ejemplo nombre@dominio.com.',
            'email_nuevo.email' => 'Escribe un correo válido, por ejemplo nombre@dominio.com.',
            'clave_actual.current_password' => 'La contraseña no es correcta.',
        ]);

        if (mb_strtolower($datos['email_nuevo']) === mb_strtolower($usuario->email)) {
            return back()->withErrors(['email_nuevo' => 'Ese ya es tu correo actual.']);
        }

        // Sin un correo saliente real no se puede verificar: se avisa en vez de cambiarlo sin comprobar
        if (! $envios->correoConfigurado()) {
            return back()->with('mensaje', 'Por ahora no podemos verificar correos nuevos porque el envío de correos de la tienda no está configurado.')->with('icono', 'info');
        }

        $usuario->update(['email_nuevo' => $datos['email_nuevo'], 'email_nuevo_expira_at' => now()->addMinutes(60)]);

        $enlace = URL::temporarySignedRoute('web.configuracion.correo.confirmar', now()->addMinutes(60), [
            'id' => $usuario->id,
            'h' => sha1(mb_strtolower($datos['email_nuevo'])),
        ]);

        try {
            Mail::to($datos['email_nuevo'])->send(new CambioCorreoMail($usuario->name, $enlace, Ajuste::first()->nombre ?? config('app.name')));
        } catch (\Throwable $e) {
            $usuario->update(['email_nuevo' => null, 'email_nuevo_expira_at' => null]);

            return back()->with('mensaje', 'No pudimos enviar el correo de verificación. Revisa la dirección e inténtalo más tarde.')->with('icono', 'error');
        }

        return redirect()->route('web.configuracion')
            ->with('mensaje', "Te enviamos un enlace a {$datos['email_nuevo']}. Tu correo cambiará cuando lo confirmes.")
            ->with('icono', 'success');
    }

    public function confirmarCorreo(Request $request, $id)
    {
        $usuario = Auth::user();

        $valido = (int) $id === (int) $usuario->id
            && $usuario->email_nuevo
            && $usuario->email_nuevo_expira_at?->isFuture()
            && hash_equals(sha1(mb_strtolower($usuario->email_nuevo)), (string) $request->query('h'));

        if (! $valido) {
            return redirect()->route('web.configuracion')->with('mensaje', 'El enlace no es válido o ya venció. Pide el cambio de correo otra vez.')->with('icono', 'error');
        }

        if (User::where('email', $usuario->email_nuevo)->where('id', '!=', $usuario->id)->exists()) {
            $usuario->update(['email_nuevo' => null, 'email_nuevo_expira_at' => null]);

            return redirect()->route('web.configuracion')->with('mensaje', 'Ese correo ya lo usa otra cuenta.')->with('icono', 'error');
        }

        $usuario->forceFill([
            'email' => $usuario->email_nuevo,
            'email_verified_at' => now(),
            'email_nuevo' => null,
            'email_nuevo_expira_at' => null,
        ])->save();

        return redirect()->route('web.configuracion')->with('mensaje', 'Listo: tu nuevo correo quedó confirmado.')->with('icono', 'success');
    }

    public function cambiarClave(Request $request)
    {
        $request->validate([
            'clave_actual' => 'required|current_password',
            'password' => Validacion::clave(),
        ], Validacion::mensajes() + [
            'clave_actual.current_password' => 'La contraseña actual no es correcta.',
        ]);

        // El modelo User ya cifra la contraseña (cast "hashed")
        Auth::user()->update(['password' => $request->password]);

        return redirect()->route('web.configuracion')
            ->with('mensaje', 'Tu contraseña se cambió correctamente.')
            ->with('icono', 'success');
    }

    public function pedido($id)
    {
        // Solo puede ver sus propios pedidos
        $orden = Orden::with(['detalles.producto.imagenes', 'recibo'])
            ->where('usuario_id', Auth::id())
            ->findOrFail($id);

        return view('web.pedido_detalle', ['ajuste' => Ajuste::first(), 'orden' => $orden]);
    }

    /** Guarda la foto como JPG cuadrado de 600 px (se descarta cualquier metadato o contenido ajeno a la imagen). */
    private function guardarFoto(UploadedFile $archivo, int $usuarioId): string
    {
        $nombre = 'perfiles/' . $usuarioId . '-' . bin2hex(random_bytes(6));

        if (function_exists('imagecreatefromstring')) {
            $origen = ImagenOptimizada::abrir($archivo);

            if ($origen !== false) {
                $ancho = imagesx($origen);
                $alto = imagesy($origen);
                $lado = min($ancho, $alto);
                $lienzo = imagecreatetruecolor(600, 600);
                imagefill($lienzo, 0, 0, imagecolorallocate($lienzo, 255, 255, 255));
                imagecopyresampled($lienzo, $origen, 0, 0, intdiv($ancho - $lado, 2), intdiv($alto - $lado, 2), 600, 600, $lado, $lado);

                ob_start();
                imagejpeg($lienzo, null, 86);
                $binario = (string) ob_get_clean();

                Storage::disk('public')->put($nombre . '.jpg', $binario);

                return $nombre . '.jpg';
            }
        }

        // Sin la extensión GD: se guarda tal cual (ya validado como imagen)
        return $archivo->storeAs('perfiles', basename($nombre) . '.' . $archivo->extension(), 'public');
    }
}
