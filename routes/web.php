<?php

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AdminController;
use App\Http\Controllers\AjusteController;
use App\Http\Controllers\CarritoController;
use App\Http\Controllers\CategoriaController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\PaypalController;
use App\Http\Controllers\ProductoController;
use App\Http\Controllers\ProductoFavoritoController;
use App\Http\Controllers\RoleController;
use App\Http\Controllers\UsuarioController;
use App\Http\Controllers\WebController;
use App\Http\Controllers\MisPedidosController;
use App\Http\Controllers\PedidoController;
use App\Http\Controllers\QrPagoController;
use App\Http\Controllers\TiendaController;
use App\Http\Controllers\InventarioController;
use App\Http\Controllers\AlertaController;
use App\Http\Controllers\VentaMostradorController;
use App\Http\Controllers\DevolucionController;
use App\Http\Controllers\ProveedorController;
use App\Http\Controllers\CompraController;
use App\Http\Controllers\PeriodoController;
use App\Http\Controllers\FinanzasController;
use App\Http\Controllers\EstadisticasController;
use App\Http\Controllers\ReporteController;
use App\Http\Controllers\BitacoraController;
use App\Http\Controllers\ClienteController;
use App\Http\Controllers\ReciboClienteController;
use App\Http\Controllers\ReciboAdminController;
use App\Http\Controllers\AvisoController;
use App\Http\Controllers\DireccionController;
use App\Http\Controllers\ComprobantePagoController;
use App\Http\Controllers\ProductoBuscadorController;
use App\Http\Controllers\ConciliacionController;
use App\Http\Controllers\CierreCajaController;
use App\Http\Controllers\EnvioAdminController;
use App\Http\Controllers\PromocionController;
use App\Http\Controllers\CuponController;
use App\Http\Controllers\UbicacionController;
use App\Http\Controllers\SimulacionController;

// Acceso a la versión beta privada (solo activo si BETA_CLAVE tiene valor en el .env)
Route::get('/beta-acceso', fn () => config('tienda.beta_clave') === '' || config('tienda.beta_clave') === null ? redirect('/') : view('beta'))->name('beta.acceso');
Route::post('/beta-acceso', function (Illuminate\Http\Request $request) {
    if (! \App\Http\Middleware\AccesoBeta::codigoValido($request->input('codigo'))) {
        return back()->withErrors(['codigo' => 'Código incorrecto.']);
    }

    $request->session()->put('beta_ok', hash('sha256', (string) config('tienda.beta_clave')));

    return redirect()->to($request->session()->pull('beta_destino', '/'));
})->middleware('throttle:10,1')->name('beta.entrar');

// Ícono de la pestaña (logo de Ajustes, cuadrado). /favicon.ico lo pide el navegador por defecto
Route::get('/logo-icono', [\App\Http\Controllers\FaviconController::class, 'icono'])->name('favicon');
Route::get('/favicon.ico', [\App\Http\Controllers\FaviconController::class, 'icono']);

Auth::routes();

// Cierre de sesión del PERSONAL: solo cierra la sesión del panel en este navegador (no afecta a clientes ni a otros usuarios)
Route::post('/admin/logout', [\App\Http\Controllers\Auth\LoginController::class, 'logout'])->name('admin.logout');

/////////////////////////////// rutas del admin ///////////////////////////////
Route::middleware(['auth', 'personal', 'bitacora'])->group(function () {

    Route::get('/home', [AdminController::class, 'index'])->name('home');
    Route::get('/admin', [AdminController::class, 'index'])->name('admin');
    Route::get('/admin/ajustes', [AjusteController::class, 'index'])->name('admin.ajustes.index')->middleware('can:ajustes.gestionar');
    Route::post('/admin/ajustes/create', [AjusteController::class, 'store'])->name('admin.ajustes.store')->middleware('can:ajustes.gestionar');
    Route::post('/admin/ajustes/recalcular', [AjusteController::class, 'recalcular'])->name('admin.ajustes.recalcular')->middleware('can:ajustes.gestionar');

    // roles
    Route::get('/admin/roles', [RoleController::class, 'index'])->name('admin.roles.index')->middleware('can:roles.gestionar');
    Route::get('/admin/roles/create', [RoleController::class, 'create'])->name('admin.roles.create')->middleware('can:roles.gestionar');
    Route::post('/admin/roles/create', [RoleController::class, 'store'])->name('admin.roles.store')->middleware('can:roles.gestionar');
    Route::get('/admin/rol/{id}', [RoleController::class, 'show'])->name('admin.roles.show')->middleware('can:roles.gestionar');
    Route::get('/admin/rol/{id}/edit', [RoleController::class, 'edit'])->name('admin.roles.edit')->middleware('can:roles.gestionar');
    Route::put('/admin/rol/{id}', [RoleController::class, 'update'])->name('admin.roles.update')->middleware('can:roles.gestionar');
    Route::delete('/admin/rol/{id}', [RoleController::class, 'destroy'])->name('admin.roles.destroy')->middleware('can:roles.gestionar');

    // usuarios
    Route::get('/admin/usuarios', [UsuarioController::class, 'index'])->name('admin.usuarios.index')->middleware('can:usuarios.gestionar');
    Route::get('/admin/usuarios/create', [UsuarioController::class, 'create'])->name('admin.usuarios.create')->middleware('can:usuarios.gestionar');
    Route::post('/admin/usuarios/create', [UsuarioController::class, 'store'])->name('admin.usuarios.store')->middleware('can:usuarios.gestionar');
    Route::get('/admin/usuario/{id}', [UsuarioController::class, 'show'])->name('admin.usuarios.show')->middleware('can:usuarios.gestionar');
    Route::get('/admin/usuario/{id}/edit', [UsuarioController::class, 'edit'])->name('admin.usuarios.edit')->middleware('can:usuarios.gestionar');
    Route::put('/admin/usuario/{id}', [UsuarioController::class, 'update'])->name('admin.usuarios.update')->middleware('can:usuarios.gestionar');
    Route::delete('/admin/usuario/{id}', [UsuarioController::class, 'destroy'])->name('admin.usuarios.destroy')->middleware('can:usuarios.gestionar');
    Route::post('/admin/usuario/{id}/restaurar', [UsuarioController::class, 'restore'])->name('admin.usuarios.restore')->middleware('can:usuarios.gestionar');

    // ---------------------------------------------------------------- Personalización de la portada y banners
    Route::middleware('can:portada.gestionar')->group(function () {
        Route::get('/admin/portada', [\App\Http\Controllers\PortadaAdminController::class, 'index'])->name('admin.portada.index');
        Route::put('/admin/portada/guardar/{bloque}', [\App\Http\Controllers\PortadaAdminController::class, 'guardar'])->where('bloque', 'secciones|beneficios|acerca|redes')->name('admin.portada.guardar');
        Route::post('/admin/portada/fotos', [\App\Http\Controllers\PortadaAdminController::class, 'subirFotos'])->name('admin.portada.fotos.store');
        Route::post('/admin/portada/foto/{id}/reemplazar', [\App\Http\Controllers\PortadaAdminController::class, 'reemplazarFoto'])->name('admin.portada.fotos.reemplazar');
        Route::delete('/admin/portada/foto/{id}', [\App\Http\Controllers\PortadaAdminController::class, 'borrarFoto'])->name('admin.portada.fotos.destroy');
        Route::post('/admin/portada/fotos/{tipo}/orden', [\App\Http\Controllers\PortadaAdminController::class, 'ordenarFotos'])->name('admin.portada.fotos.orden');

        Route::get('/admin/banners', [\App\Http\Controllers\BannerController::class, 'index'])->name('admin.banners.index');
        Route::get('/admin/banners/create', [\App\Http\Controllers\BannerController::class, 'create'])->name('admin.banners.create');
        Route::post('/admin/banners/create', [\App\Http\Controllers\BannerController::class, 'store'])->name('admin.banners.store');
        Route::post('/admin/banners/orden', [\App\Http\Controllers\BannerController::class, 'ordenar'])->name('admin.banners.orden');
        Route::get('/admin/banner/{id}/edit', [\App\Http\Controllers\BannerController::class, 'edit'])->name('admin.banners.edit');
        Route::put('/admin/banner/{id}', [\App\Http\Controllers\BannerController::class, 'update'])->name('admin.banners.update');
        Route::post('/admin/banner/{id}/alternar', [\App\Http\Controllers\BannerController::class, 'alternar'])->name('admin.banners.alternar');
        Route::delete('/admin/banner/{id}', [\App\Http\Controllers\BannerController::class, 'destroy'])->name('admin.banners.destroy');
    });

    // categorias
    Route::get('/admin/categorias', [CategoriaController::class, 'index'])->name('admin.categorias.index')->middleware('can:categorias.gestionar');
    Route::get('/admin/categorias/create', [CategoriaController::class, 'create'])->name('admin.categorias.create')->middleware('can:categorias.gestionar');
    Route::post('/admin/categorias/create', [CategoriaController::class, 'store'])->name('admin.categorias.store')->middleware('can:categorias.gestionar');
    Route::get('/admin/categoria/{id}', [CategoriaController::class, 'show'])->name('admin.categorias.show')->middleware('can:categorias.gestionar');
    Route::get('/admin/categoria/{id}/edit', [CategoriaController::class, 'edit'])->name('admin.categorias.edit')->middleware('can:categorias.gestionar');
    Route::put('/admin/categoria/{id}', [CategoriaController::class, 'update'])->name('admin.categorias.update')->middleware('can:categorias.gestionar');
    Route::delete('/admin/categoria/{id}', [CategoriaController::class, 'destroy'])->name('admin.categorias.destroy')->middleware('can:categorias.gestionar');

    // productos
    Route::get('/admin/productos', [ProductoController::class, 'index'])->name('admin.productos.index')->middleware('can:productos.gestionar');
    Route::get('/admin/productos/create', [ProductoController::class, 'create'])->name('admin.productos.create')->middleware('can:productos.gestionar');
    Route::post('/admin/productos/create', [ProductoController::class, 'store'])->name('admin.productos.store')->middleware('can:productos.gestionar');
    Route::get('/admin/producto/{id}', [ProductoController::class, 'show'])->name('admin.productos.show')->middleware('can:productos.gestionar');
    Route::get('/admin/producto/{id}/imagenes', [ProductoController::class, 'imagenes'])->name('admin.productos.imagenes')->middleware('can:productos.gestionar');
    Route::post('/admin/producto/{id}/upload_imagen', [ProductoController::class, 'upload_imagen'])->name('admin.productos.upload_imagen')->middleware('can:productos.gestionar');
    Route::delete('/admin/producto/imagen/{id}/destroy_imagen', [ProductoController::class, 'destroy_imagen'])->name('admin.productos.destroy_imagen')->middleware('can:productos.gestionar');
    Route::get('/admin/producto/{id}/edit', [ProductoController::class, 'edit'])->name('admin.productos.edit')->middleware('can:productos.gestionar');
    Route::put('/admin/producto/{id}', [ProductoController::class, 'update'])->name('admin.productos.update')->middleware('can:productos.gestionar');
    Route::delete('/admin/producto/{id}', [ProductoController::class, 'destroy'])->name('admin.productos.destroy')->middleware('can:productos.gestionar');

    // pedidos (verificar pagos con QR y estado de envío)
    Route::get('/admin/pedidos', [PedidoController::class, 'index'])->name('admin.pedidos.index')->middleware('can:pedidos.gestionar');
    Route::get('/admin/pedido/{id}', [PedidoController::class, 'show'])->name('admin.pedidos.show')->middleware('can:pedidos.gestionar');
    Route::post('/admin/pedido/{id}/confirmar', [PedidoController::class, 'confirmar'])->name('admin.pedidos.confirmar')->middleware('can:pedidos.gestionar');
    Route::post('/admin/pedido/{id}/rechazar', [PedidoController::class, 'rechazar'])->name('admin.pedidos.rechazar')->middleware('can:pedidos.gestionar');
    Route::put('/admin/pedido/{id}/estado', [PedidoController::class, 'estado'])->name('admin.pedidos.estado')->middleware('can:pedidos.gestionar');

    // ---------------------------------------------------------------- Inventario
    Route::get('/admin/inventario', [InventarioController::class, 'index'])->name('admin.inventario.index')->middleware('can:inventario.ver');
    Route::get('/admin/inventario/movimientos', [InventarioController::class, 'movimientos'])->name('admin.inventario.movimientos')->middleware('can:inventario.ver');
    Route::get('/admin/inventario/{id}/historial', [InventarioController::class, 'historial'])->name('admin.inventario.historial')->middleware('can:inventario.ver');
    Route::post('/admin/inventario/{id}/ajustar', [InventarioController::class, 'ajustar'])->name('admin.inventario.ajustar')->middleware('can:inventario.gestionar');
    Route::post('/admin/inventario/{id}/merma', [InventarioController::class, 'merma'])->name('admin.inventario.merma')->middleware('can:inventario.gestionar');
    Route::put('/admin/inventario/{id}/reposicion', [InventarioController::class, 'reposicion'])->name('admin.inventario.reposicion')->middleware('can:inventario.gestionar');

    // ---------------------------------------------------------------- Alertas
    Route::get('/admin/alertas', [AlertaController::class, 'index'])->name('admin.alertas.index')->middleware('can:alertas.ver');
    Route::post('/admin/alertas/sincronizar', [AlertaController::class, 'sincronizar'])->name('admin.alertas.sincronizar')->middleware('can:alertas.ver');
    Route::post('/admin/alertas/leer-todas', [AlertaController::class, 'leerTodas'])->name('admin.alertas.leer_todas')->middleware('can:alertas.ver');
    Route::post('/admin/alertas/{id}/leer', [AlertaController::class, 'leer'])->name('admin.alertas.leer')->middleware('can:alertas.ver');
    Route::post('/admin/alertas/{id}/resolver', [AlertaController::class, 'resolver'])->name('admin.alertas.resolver')->middleware('can:alertas.ver');

    // ---------------------------------------------------------------- Ventas de mostrador y devoluciones
    Route::get('/admin/ventas/mostrador', [VentaMostradorController::class, 'create'])->name('admin.mostrador.create')->middleware('can:ventas.registrar');
    Route::post('/admin/ventas/mostrador', [VentaMostradorController::class, 'store'])->name('admin.mostrador.store')->middleware('can:ventas.registrar');
    Route::get('/admin/devoluciones', [DevolucionController::class, 'index'])->name('admin.devoluciones.index')->middleware('can:devoluciones.gestionar');
    Route::get('/admin/pedido/{id}/devolucion', [DevolucionController::class, 'create'])->name('admin.devoluciones.create')->middleware('can:devoluciones.gestionar');
    Route::post('/admin/pedido/{id}/devolucion', [DevolucionController::class, 'store'])->name('admin.devoluciones.store')->middleware('can:devoluciones.gestionar');

    // ---------------------------------------------------------------- Proveedores y compras
    Route::get('/admin/proveedores', [ProveedorController::class, 'index'])->name('admin.proveedores.index')->middleware('can:proveedores.gestionar');
    Route::post('/admin/proveedores', [ProveedorController::class, 'store'])->name('admin.proveedores.store')->middleware('can:proveedores.gestionar');
    Route::get('/admin/proveedor/{id}/edit', [ProveedorController::class, 'edit'])->name('admin.proveedores.edit')->middleware('can:proveedores.gestionar');
    Route::put('/admin/proveedor/{id}', [ProveedorController::class, 'update'])->name('admin.proveedores.update')->middleware('can:proveedores.gestionar');
    Route::delete('/admin/proveedor/{id}', [ProveedorController::class, 'destroy'])->name('admin.proveedores.destroy')->middleware('can:proveedores.gestionar');
    Route::get('/admin/compras', [CompraController::class, 'index'])->name('admin.compras.index')->middleware('can:compras.gestionar');
    Route::get('/admin/compras/create', [CompraController::class, 'create'])->name('admin.compras.create')->middleware('can:compras.gestionar');
    Route::post('/admin/compras', [CompraController::class, 'store'])->name('admin.compras.store')->middleware('can:compras.gestionar');
    Route::get('/admin/compra/{id}', [CompraController::class, 'show'])->name('admin.compras.show')->middleware('can:compras.gestionar');

    // Gastos por período (viaje y fijos) repartidos entre los productos comprados
    Route::get('/admin/periodos', [PeriodoController::class, 'index'])->name('admin.periodos.index')->middleware('can:compras.gestionar');
    Route::get('/admin/periodos/create', [PeriodoController::class, 'create'])->name('admin.periodos.create')->middleware('can:compras.gestionar');
    Route::post('/admin/periodos/create', [PeriodoController::class, 'store'])->name('admin.periodos.store')->middleware('can:compras.gestionar');
    Route::get('/admin/periodo/{id}', [PeriodoController::class, 'show'])->name('admin.periodos.show')->middleware('can:compras.gestionar');
    Route::delete('/admin/periodo/{id}', [PeriodoController::class, 'destroy'])->name('admin.periodos.destroy')->middleware('can:compras.gestionar');
    Route::post('/admin/periodo/{id}/cerrar', [PeriodoController::class, 'cerrar'])->name('admin.periodos.cerrar')->middleware('can:compras.gestionar');
    Route::post('/admin/periodo/{id}/precios', [PeriodoController::class, 'aplicarPrecios'])->name('admin.periodos.precios')->middleware('can:compras.gestionar');
    Route::post('/admin/periodo/{id}/gastos', [PeriodoController::class, 'storeGasto'])->name('admin.periodos.gastos.store')->middleware('can:compras.gestionar');
    Route::delete('/admin/periodo/gasto/{id}', [PeriodoController::class, 'destroyGasto'])->name('admin.periodos.gastos.destroy')->middleware('can:compras.gestionar');

    // ---------------------------------------------------------------- Finanzas
    Route::get('/admin/finanzas', [FinanzasController::class, 'index'])->name('admin.finanzas.index')->middleware('can:finanzas.ver');
    Route::post('/admin/finanzas/movimiento', [FinanzasController::class, 'store'])->name('admin.finanzas.store')->middleware('can:finanzas.gestionar');
    Route::post('/admin/finanzas/movimiento/{id}/anular', [FinanzasController::class, 'anular'])->name('admin.finanzas.anular')->middleware('can:finanzas.gestionar');
    Route::post('/admin/finanzas/cuenta', [FinanzasController::class, 'cuentaStore'])->name('admin.finanzas.cuenta_store')->middleware('can:finanzas.gestionar');
    Route::put('/admin/finanzas/cuenta/{id}', [FinanzasController::class, 'cuentaUpdate'])->name('admin.finanzas.cuenta_update')->middleware('can:finanzas.gestionar');
    Route::post('/admin/finanzas/categoria', [FinanzasController::class, 'categoriaStore'])->name('admin.finanzas.categoria_store')->middleware('can:finanzas.gestionar');

    // ---------------------------------------------------------------- Estadísticas, reportes y bitácora
    Route::get('/admin/estadisticas', [EstadisticasController::class, 'index'])->name('admin.estadisticas.index')->middleware('can:estadisticas.ver');
    Route::get('/admin/estadisticas/datos', [EstadisticasController::class, 'datos'])->name('admin.estadisticas.datos')->middleware('can:estadisticas.ver');
    Route::get('/admin/geografia', [EstadisticasController::class, 'geografia'])->name('admin.geografia.index')->middleware('can:estadisticas.ver');
    Route::get('/admin/geografia/datos', [EstadisticasController::class, 'geografiaDatos'])->name('admin.geografia.datos')->middleware('can:estadisticas.ver');

    // Simulación con datos ficticios (tablas sim_* separadas de las ventas reales)
    Route::middleware('can:simulacion.gestionar')->group(function () {
        Route::get('/admin/simulacion', [SimulacionController::class, 'index'])->name('admin.simulacion.index');
        Route::post('/admin/simulacion', [SimulacionController::class, 'store'])->name('admin.simulacion.store');
        Route::post('/admin/simulacion/deshacer', [SimulacionController::class, 'deshacer'])->name('admin.simulacion.deshacer');
        Route::get('/admin/simulacion/{id}', [SimulacionController::class, 'show'])->whereNumber('id')->name('admin.simulacion.show');
        Route::get('/admin/simulacion/{id}/datos', [SimulacionController::class, 'datos'])->whereNumber('id')->name('admin.simulacion.datos');
        Route::delete('/admin/simulacion/{id}', [SimulacionController::class, 'destroy'])->whereNumber('id')->name('admin.simulacion.destroy');
    });
    Route::get('/admin/reportes', [ReporteController::class, 'index'])->name('admin.reportes.index')->middleware('can:reportes.ver');
    Route::get('/admin/reportes/{tipo}', [ReporteController::class, 'generar'])->name('admin.reportes.generar')->middleware('can:reportes.ver');
    Route::get('/admin/bitacora', [BitacoraController::class, 'index'])->name('admin.bitacora.index')->middleware('can:bitacora.ver');

    // ---------------------------------------------------------------- Recibos
    Route::get('/admin/recibos', [ReciboAdminController::class, 'index'])->name('admin.recibos.index')->middleware('can:recibos.ver');
    Route::get('/admin/recibo/{id}', [ReciboAdminController::class, 'ver'])->name('admin.recibos.ver')->middleware('can:recibos.ver');
    Route::get('/admin/recibo/{id}/imprimir', [ReciboAdminController::class, 'imprimir'])->name('admin.recibos.imprimir')->middleware('can:recibos.ver');
    Route::get('/admin/recibo/{id}/pdf', [ReciboAdminController::class, 'pdf'])->name('admin.recibos.pdf')->middleware('can:recibos.ver');
    Route::post('/admin/recibo/{id}/reenviar', [ReciboAdminController::class, 'reenviar'])->name('admin.recibos.reenviar')->middleware('can:recibos.gestionar');
    Route::post('/admin/recibo/{id}/regenerar-pdf', [ReciboAdminController::class, 'regenerarPdf'])->name('admin.recibos.regenerar')->middleware('can:recibos.gestionar');

    // ---------------------------------------------------------------- Envíos: puntos de entrega, domicilio y encomiendas
    Route::middleware('can:envios.gestionar')->prefix('admin/envios')->name('admin.envios.')->group(function () {
        Route::get('/', [EnvioAdminController::class, 'index'])->name('index');

        Route::post('/puntos', [EnvioAdminController::class, 'puntoStore'])->name('puntos.store');
        Route::get('/puntos/{id}/edit', [EnvioAdminController::class, 'puntoEdit'])->name('puntos.edit');
        Route::put('/puntos/{id}', [EnvioAdminController::class, 'puntoUpdate'])->name('puntos.update');
        Route::delete('/puntos/{id}', [EnvioAdminController::class, 'puntoDestroy'])->name('puntos.destroy');
        Route::delete('/puntos/imagen/{id}', [EnvioAdminController::class, 'puntoImagenDestroy'])->name('puntos.imagen.destroy');

        Route::post('/domicilio', [EnvioAdminController::class, 'domicilioStore'])->name('domicilio.store');
        Route::get('/domicilio/{id}/edit', [EnvioAdminController::class, 'domicilioEdit'])->name('domicilio.edit');
        Route::put('/domicilio/{id}', [EnvioAdminController::class, 'domicilioUpdate'])->name('domicilio.update');
        Route::delete('/domicilio/{id}', [EnvioAdminController::class, 'domicilioDestroy'])->name('domicilio.destroy');

        Route::post('/empresas', [EnvioAdminController::class, 'empresaStore'])->name('empresas.store');
        Route::get('/empresas/{id}/edit', [EnvioAdminController::class, 'empresaEdit'])->name('empresas.edit');
        Route::put('/empresas/{id}', [EnvioAdminController::class, 'empresaUpdate'])->name('empresas.update');
        Route::delete('/empresas/{id}', [EnvioAdminController::class, 'empresaDestroy'])->name('empresas.destroy');
        Route::post('/empresas/{id}/tarifas', [EnvioAdminController::class, 'tarifaStore'])->name('tarifas.store');
        Route::put('/tarifas/{id}', [EnvioAdminController::class, 'tarifaUpdate'])->name('tarifas.update');
        Route::delete('/tarifas/{id}', [EnvioAdminController::class, 'tarifaDestroy'])->name('tarifas.destroy');
    });

    // ---------------------------------------------------------------- Descuentos, promociones y cupones
    Route::middleware('can:promociones.gestionar')->group(function () {
        Route::get('/admin/promociones', [PromocionController::class, 'index'])->name('admin.promociones.index');
        Route::get('/admin/promociones/create', [PromocionController::class, 'create'])->name('admin.promociones.create');
        Route::post('/admin/promociones/create', [PromocionController::class, 'store'])->name('admin.promociones.store');
        Route::get('/admin/promocion/{id}/edit', [PromocionController::class, 'edit'])->name('admin.promociones.edit');
        Route::put('/admin/promocion/{id}', [PromocionController::class, 'update'])->name('admin.promociones.update');
        Route::post('/admin/promocion/{id}/alternar', [PromocionController::class, 'alternar'])->name('admin.promociones.alternar');
        Route::delete('/admin/promocion/{id}', [PromocionController::class, 'destroy'])->name('admin.promociones.destroy');

        Route::get('/admin/cupones', [CuponController::class, 'index'])->name('admin.cupones.index');
        Route::get('/admin/cupones/create', [CuponController::class, 'create'])->name('admin.cupones.create');
        Route::post('/admin/cupones/create', [CuponController::class, 'store'])->name('admin.cupones.store');
        Route::get('/admin/cupon/{id}/edit', [CuponController::class, 'edit'])->name('admin.cupones.edit');
        Route::put('/admin/cupon/{id}', [CuponController::class, 'update'])->name('admin.cupones.update');
        Route::post('/admin/cupon/{id}/alternar', [CuponController::class, 'alternar'])->name('admin.cupones.alternar');
        Route::delete('/admin/cupon/{id}', [CuponController::class, 'destroy'])->name('admin.cupones.destroy');
    });

    // Buscador de productos para la venta de mostrador
    Route::get('/admin/buscar-productos', [ProductoBuscadorController::class, 'admin'])->name('admin.productos.buscar')->middleware('can:ventas.registrar');

    // Conciliación de pagos y cierre de caja
    Route::get('/admin/conciliacion', [ConciliacionController::class, 'index'])->name('admin.conciliacion.index')->middleware('can:finanzas.ver');
    Route::get('/admin/cierres-caja', [CierreCajaController::class, 'index'])->name('admin.cierres.index')->middleware('can:finanzas.ver');
    Route::post('/admin/cierres-caja', [CierreCajaController::class, 'store'])->name('admin.cierres.store')->middleware('can:finanzas.gestionar');
});

/////////////////////////////// rutas para la parte web ///////////////////////////////
Route::get('/', [WebController::class, 'index'])->name('web.index');
Route::get('/producto/{id}', [ProductoController::class, 'detalle_produto'])->name('web.detalle_produto');
Route::get('/web/login', [DashboardController::class, 'login'])->name('web.login');
Route::post('/web/login', [DashboardController::class, 'autenticacion'])->name('web.autenticacion');
Route::get('/web/registro', [DashboardController::class, 'registro'])->name('web.registro');
Route::post('/web/registro', [DashboardController::class, 'crear_cuenta'])->name('web.crear_cuenta');
Route::get('/buscar', [WebController::class, 'buscar_producto'])->name('web.buscar_producto');
Route::get('/productos/buscar-rapido', [ProductoBuscadorController::class, 'tienda'])->middleware('throttle:60,1')->name('web.productos.rapido');

// Enlace seguro del recibo (llega por correo o WhatsApp): exige una firma válida y vence
Route::get('/recibo/{recibo}/ver', [ReciboClienteController::class, 'firmado'])->middleware(['signed', 'throttle:30,1'])->name('recibos.firmado');

// catálogo, categorías y páginas informativas
Route::get('/productos', [TiendaController::class, 'productos'])->name('web.productos');
Route::get('/categorias', [TiendaController::class, 'categorias'])->name('web.categorias');
Route::get('/categoria/{slug}', [TiendaController::class, 'categoria'])->name('web.categoria');
Route::get('/como-comprar', [TiendaController::class, 'comoComprar'])->name('web.como_comprar');
Route::get('/rastrear-pedido', [TiendaController::class, 'rastrear'])->name('web.rastrear');
Route::post('/rastrear-pedido', [TiendaController::class, 'consultarPedido'])->middleware('throttle:10,1')->name('web.rastrear.buscar');
Route::get('/lugares-de-envio', [TiendaController::class, 'envios'])->name('web.envios');
Route::get('/descuentos', [TiendaController::class, 'ofertas'])->defaults('clase', 'descuento')->name('web.descuentos');
Route::get('/promociones', [TiendaController::class, 'ofertas'])->defaults('clase', 'promocion')->name('web.promociones');
Route::post('/ubicacion', [UbicacionController::class, 'guardar'])->middleware('throttle:30,1')->name('web.ubicacion');
Route::get('/productos-retirados', [TiendaController::class, 'retirados'])->name('web.retirados');
Route::get('/entrega-en-mano', [TiendaController::class, 'entregaEnMano'])->name('web.entrega_mano');
Route::get('/entregas-a-domicilio', [TiendaController::class, 'domicilio'])->name('web.domicilio');
Route::get('/encomiendas/{tipo}', [TiendaController::class, 'encomiendas'])->where('tipo', 'flota|aerea')->name('web.encomiendas');
Route::get('/contacto', [TiendaController::class, 'contacto'])->name('web.contacto');
Route::get('/favoritos', [ProductoFavoritoController::class, 'index'])->name('web.favoritos.index');
Route::post('/favoritos', [ProductoFavoritoController::class, 'store'])->name('web.favoritos.store');
Route::delete('/favorito/{id}', [ProductoFavoritoController::class, 'destroy'])->name('web.favoritos.destroy');

/////////////// carrito y pagos
// index y pago revisan la sesión dentro del controlador (con mensaje personalizado)
Route::get('/carrito', [CarritoController::class, 'index'])->name('web.carrito.index');
Route::post('/paypal/pago', [PaypalController::class, 'pago'])->name('web.paypal.pago');

Route::middleware('auth')->group(function () {
    Route::post('/carrito/agregar', [CarritoController::class, 'store'])->name('web.carrito.store');
    Route::put('/carrito/actualizar', [CarritoController::class, 'update'])->name('web.carrito.update');
    Route::post('/carrito/cupon', [CarritoController::class, 'aplicarCupon'])->middleware('throttle:20,1')->name('web.carrito.cupon');
    Route::delete('/carrito/cupon', [CarritoController::class, 'quitarCupon'])->name('web.carrito.cupon.quitar');
    Route::delete('/carrito/{id}', [CarritoController::class, 'destroy'])->name('web.carrito.destroy');
    Route::post('/carrito/limpiar', [CarritoController::class, 'limpiar'])->name('web.carrito.limpiar');

    Route::get('/paypal/gracias', [PaypalController::class, 'gracias'])->name('web.paypal.gracias');
    Route::get('/paypal/cancelar', [PaypalController::class, 'cancelar'])->name('web.paypal.cancelar');
    Route::get('/paypal/orden_completado', [PaypalController::class, 'orden_completado'])->name('web.paypal.orden_completado');

    // pago con QR y pedidos del cliente
    Route::post('/qr/pago', [QrPagoController::class, 'store'])->name('web.qr.pago');
    Route::get('/mis-pedidos', [MisPedidosController::class, 'index'])->name('web.pedidos.index');
    Route::get('/mis-pedidos/{id}', [ClienteController::class, 'pedido'])->name('web.pedidos.show');

    // comprobante de pago de un pedido pendiente
    Route::post('/mis-pedidos/{id}/comprobante', [ComprobantePagoController::class, 'store'])->middleware('throttle:10,1')->name('web.pedidos.comprobante');

    // recibos del cliente
    Route::get('/mis-recibos', [ReciboClienteController::class, 'index'])->name('web.recibos.index');
    Route::get('/mis-recibos/{id}', [ReciboClienteController::class, 'ver'])->name('web.recibos.show');
    Route::get('/mis-recibos/{id}/imprimir', [ReciboClienteController::class, 'imprimir'])->name('web.recibos.imprimir');
    Route::get('/mis-recibos/{id}/pdf', [ReciboClienteController::class, 'pdf'])->name('web.recibos.pdf');
    Route::post('/mis-recibos/{id}/correo', [ReciboClienteController::class, 'reenviarCorreo'])->middleware('throttle:5,1')->name('web.recibos.correo');
    Route::post('/mis-recibos/{id}/whatsapp', [ReciboClienteController::class, 'solicitarWhatsapp'])->middleware('throttle:5,1')->name('web.recibos.whatsapp');

    // notificaciones
    Route::get('/notificaciones', [AvisoController::class, 'index'])->name('web.avisos.index');
    Route::post('/notificaciones/leer-todas', [AvisoController::class, 'leerTodos'])->name('web.avisos.leer_todas');
    Route::get('/notificaciones/{id}', [AvisoController::class, 'abrir'])->name('web.avisos.abrir');

    // direcciones de entrega
    Route::get('/mis-direcciones', [DireccionController::class, 'index'])->name('web.direcciones.index');
    Route::post('/mis-direcciones', [DireccionController::class, 'store'])->name('web.direcciones.store');
    Route::put('/mis-direcciones/{id}', [DireccionController::class, 'update'])->name('web.direcciones.update');
    Route::post('/mis-direcciones/{id}/predeterminada', [DireccionController::class, 'predeterminar'])->name('web.direcciones.predeterminar');
    Route::delete('/mis-direcciones/{id}', [DireccionController::class, 'destroy'])->name('web.direcciones.destroy');

    // panel del cliente: Mi perfil (dashboard) y Configuración
    Route::get('/dashboard', [ClienteController::class, 'dashboard'])->name('web.dashboard');
    Route::get('/configuracion', [ClienteController::class, 'configuracion'])->name('web.configuracion');
    Route::put('/configuracion/datos', [ClienteController::class, 'actualizarDatos'])->name('web.configuracion.datos');
    Route::put('/configuracion/clave', [ClienteController::class, 'cambiarClave'])->name('web.configuracion.clave');
    Route::post('/configuracion/foto', [ClienteController::class, 'foto'])->middleware('throttle:10,1')->name('web.configuracion.foto');
    Route::delete('/configuracion/foto', [ClienteController::class, 'eliminarFoto'])->name('web.configuracion.foto.eliminar');
    Route::post('/configuracion/correo', [ClienteController::class, 'solicitarCorreo'])->middleware('throttle:5,1')->name('web.configuracion.correo');
    Route::get('/configuracion/correo/confirmar/{id}', [ClienteController::class, 'confirmarCorreo'])->middleware('signed')->name('web.configuracion.correo.confirmar');
});

    // Respaldos (solo SUPER ADMIN o quien tenga el permiso)
    Route::middleware('can:respaldos.gestionar')->group(function () {
        Route::get('/admin/respaldos', [\App\Http\Controllers\RespaldoController::class, 'index'])->name('admin.respaldos.index');
        Route::post('/admin/respaldos/crear', [\App\Http\Controllers\RespaldoController::class, 'crear'])->name('admin.respaldos.crear');
        Route::post('/admin/respaldos/subir', [\App\Http\Controllers\RespaldoController::class, 'subir'])->name('admin.respaldos.subir');
        Route::get('/admin/respaldos/{nombre}/descargar', [\App\Http\Controllers\RespaldoController::class, 'descargar'])->name('admin.respaldos.descargar');
        Route::post('/admin/respaldos/{nombre}/restaurar', [\App\Http\Controllers\RespaldoController::class, 'restaurar'])->name('admin.respaldos.restaurar');
        Route::delete('/admin/respaldos/{nombre}', [\App\Http\Controllers\RespaldoController::class, 'eliminar'])->name('admin.respaldos.eliminar');
    });





Route::fallback(function () {
    if (request()->is('admin*')) {
        return response()->view('errors.404-admin', [], 404);
    }

    return response()->view('errors.404', [], 404);
});


    // Pegar en routes/web.php, dentro del grupo Route::middleware(['auth', 'personal', 'bitacora'])->group(function () { ... }
// por ejemplo justo antes de la linea que dice "Route::middleware('can:portada.gestionar')->group(function () {"

    // Respaldos (solo SUPER ADMIN o quien tenga el permiso)
    Route::middleware('can:respaldos.gestionar')->group(function () {
        Route::get('/admin/respaldos', [\App\Http\Controllers\RespaldoController::class, 'index'])->name('admin.respaldos.index');
        Route::post('/admin/respaldos/crear', [\App\Http\Controllers\RespaldoController::class, 'crear'])->name('admin.respaldos.crear');
        Route::post('/admin/respaldos/subir', [\App\Http\Controllers\RespaldoController::class, 'subir'])->name('admin.respaldos.subir');
        Route::get('/admin/respaldos/{nombre}/descargar', [\App\Http\Controllers\RespaldoController::class, 'descargar'])->name('admin.respaldos.descargar');
        Route::post('/admin/respaldos/{nombre}/restaurar', [\App\Http\Controllers\RespaldoController::class, 'restaurar'])->name('admin.respaldos.restaurar');
        Route::delete('/admin/respaldos/{nombre}', [\App\Http\Controllers\RespaldoController::class, 'eliminar'])->name('admin.respaldos.eliminar');
    });

