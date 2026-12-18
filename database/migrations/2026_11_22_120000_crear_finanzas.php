<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cuentas', function (Blueprint $table) {
            $table->id();
            $table->string('nombre');
            $table->string('tipo', 20)->default('otro');       // efectivo | banco | paypal | otro
            $table->decimal('saldo_inicial', 12, 2)->default(0);
            $table->boolean('activa')->default(true);
            $table->timestamps();
        });

        Schema::create('categorias_financieras', function (Blueprint $table) {
            $table->id();
            $table->string('nombre');
            $table->string('tipo', 10);                        // ingreso | egreso
            // grupo: venta | compra | devolucion | gasto_operativo | retiro | otro
            $table->string('grupo', 20);
            $table->boolean('sistema')->default(false);        // las del sistema no se borran
            $table->timestamps();
        });

        Schema::create('movimientos_financieros', function (Blueprint $table) {
            $table->id();
            $table->date('fecha')->index();
            $table->string('tipo', 10);                        // ingreso | egreso
            $table->foreignId('cuenta_id')->constrained('cuentas')->restrictOnDelete();
            $table->foreignId('categoria_financiera_id')->constrained('categorias_financieras')->restrictOnDelete();
            $table->string('concepto');
            $table->decimal('monto', 12, 2);                   // siempre positivo y en moneda base
            $table->string('metodo_pago', 30)->nullable();
            $table->string('origen_tipo', 20)->nullable();     // orden | compra | devolucion
            $table->unsignedBigInteger('origen_id')->nullable();
            $table->foreignId('usuario_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('anulado_at')->nullable();
            $table->text('nota')->nullable();
            $table->timestamps();

            // Un mismo origen no puede registrar dos veces el mismo tipo de movimiento
            $table->unique(['origen_tipo', 'origen_id', 'tipo'], 'mov_fin_origen_unique');
            $table->index(['tipo', 'fecha']);
        });

        $ahora = now();

        DB::table('cuentas')->insert([
            ['nombre' => 'Caja (efectivo)', 'tipo' => 'efectivo', 'saldo_inicial' => 0, 'activa' => true, 'created_at' => $ahora, 'updated_at' => $ahora],
            ['nombre' => 'Banco (QR y transferencias)', 'tipo' => 'banco', 'saldo_inicial' => 0, 'activa' => true, 'created_at' => $ahora, 'updated_at' => $ahora],
            ['nombre' => 'PayPal', 'tipo' => 'paypal', 'saldo_inicial' => 0, 'activa' => true, 'created_at' => $ahora, 'updated_at' => $ahora],
        ]);

        $categorias = [
            ['Venta', 'ingreso', 'venta', true],
            ['Otro ingreso', 'ingreso', 'otro', false],
            ['Compra de mercancía', 'egreso', 'compra', true],
            ['Devolución / reembolso', 'egreso', 'devolucion', true],
            ['Alquiler', 'egreso', 'gasto_operativo', false],
            ['Luz, agua e internet', 'egreso', 'gasto_operativo', false],
            ['Transporte y envíos', 'egreso', 'gasto_operativo', false],
            ['Publicidad', 'egreso', 'gasto_operativo', false],
            ['Sueldos', 'egreso', 'gasto_operativo', false],
            ['Otro gasto operativo', 'egreso', 'gasto_operativo', false],
            ['Retiro del propietario', 'egreso', 'retiro', false],
        ];
        foreach ($categorias as [$nombre, $tipo, $grupo, $sistema]) {
            DB::table('categorias_financieras')->insert([
                'nombre' => $nombre, 'tipo' => $tipo, 'grupo' => $grupo, 'sistema' => $sistema,
                'created_at' => $ahora, 'updated_at' => $ahora,
            ]);
        }

        // Ingresos de las ventas ya confirmadas, para que el balance parta correcto
        $cuentas = DB::table('cuentas')->pluck('id', 'tipo');
        $ventaId = DB::table('categorias_financieras')->where('grupo', 'venta')->value('id');

        DB::table('ordens')->where('estado_pago', 'COMPLETED')->orderBy('id')->chunkById(200, function ($ordenes) use ($cuentas, $ventaId, $ahora) {
            foreach ($ordenes as $o) {
                $cuenta = $o->metodo_pago === 'PayPal' ? $cuentas['paypal'] : $cuentas['banco'];
                DB::table('movimientos_financieros')->insert([
                    'fecha' => substr((string) ($o->pagado_at ?? $o->created_at), 0, 10),
                    'tipo' => 'ingreso', 'cuenta_id' => $cuenta, 'categoria_financiera_id' => $ventaId,
                    'concepto' => 'Venta - pedido #' . $o->id, 'monto' => $o->total_base ?? $o->total,
                    'metodo_pago' => $o->metodo_pago, 'origen_tipo' => 'orden', 'origen_id' => $o->id,
                    'created_at' => $ahora, 'updated_at' => $ahora,
                ]);
            }
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('movimientos_financieros');
        Schema::dropIfExists('categorias_financieras');
        Schema::dropIfExists('cuentas');
    }
};
