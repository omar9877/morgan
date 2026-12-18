<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Recibos comerciales, registro de envíos (correo / WhatsApp), notificaciones del cliente,
 * direcciones de entrega, foto y WhatsApp del perfil, comprobantes de pago y cierres de caja.
 * Es seguro ejecutarla sobre la base actual: solo agrega tablas y columnas.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('recibos')) {
            Schema::create('recibos', function (Blueprint $table) {
                $table->id();
                $table->string('numero', 20)->unique();                       // REC-000123 (igual al pedido)
                $table->foreignId('orden_id')->unique()->constrained('ordens')->restrictOnDelete(); // 1 recibo por pedido
                $table->foreignId('usuario_id')->nullable()->constrained('users')->nullOnDelete();
                $table->decimal('total', 12, 2);
                $table->string('divisa', 10);
                $table->string('metodo_pago', 30)->nullable();
                $table->string('transaccion_id')->nullable();
                $table->timestamp('emitido_at');
                $table->json('datos');                                       // copia fija del contenido al emitirlo
                $table->string('pdf_path')->nullable();                      // PDF guardado en disco privado
                $table->timestamps();
                $table->index(['usuario_id', 'emitido_at']);
            });
        }

        if (! Schema::hasTable('envios_recibo')) {
            Schema::create('envios_recibo', function (Blueprint $table) {
                $table->id();
                $table->foreignId('recibo_id')->constrained('recibos')->cascadeOnDelete();
                $table->string('canal', 20);                                 // correo | whatsapp
                $table->string('destino')->nullable();
                $table->string('estado', 20)->default('pendiente');          // pendiente | enviado | fallido | no_configurado
                $table->unsignedSmallInteger('intentos')->default(0);
                $table->text('error')->nullable();
                $table->string('referencia')->nullable();                    // id del mensaje en el proveedor
                $table->timestamp('proximo_intento_at')->nullable();
                $table->timestamp('enviado_at')->nullable();
                $table->timestamps();
                $table->index(['recibo_id', 'canal']);
                $table->index(['estado', 'proximo_intento_at']);
            });
        }

        if (! Schema::hasTable('avisos')) {
            Schema::create('avisos', function (Blueprint $table) {
                $table->id();
                $table->foreignId('usuario_id')->constrained('users')->cascadeOnDelete();
                $table->string('tipo', 30);
                $table->string('titulo');
                $table->text('mensaje')->nullable();
                $table->string('url')->nullable();
                $table->timestamp('leido_at')->nullable();
                $table->timestamps();
                $table->index(['usuario_id', 'leido_at']);
            });
        }

        if (! Schema::hasTable('direcciones')) {
            Schema::create('direcciones', function (Blueprint $table) {
                $table->id();
                $table->foreignId('usuario_id')->constrained('users')->cascadeOnDelete();
                $table->string('alias', 60);
                $table->string('departamento')->nullable();
                $table->string('direccion');
                $table->string('telefono', 30)->nullable();
                $table->string('referencia')->nullable();
                $table->boolean('predeterminada')->default(false);
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('cierres_caja')) {
            Schema::create('cierres_caja', function (Blueprint $table) {
                $table->id();
                $table->foreignId('cuenta_id')->constrained('cuentas')->restrictOnDelete();
                $table->date('fecha');
                $table->decimal('saldo_sistema', 12, 2);                     // lo que dice el sistema al cerrar
                $table->decimal('saldo_contado', 12, 2);                     // lo que se contó realmente
                $table->decimal('diferencia', 12, 2);                        // contado - sistema
                $table->text('observacion')->nullable();
                $table->foreignId('usuario_id')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
                $table->index(['cuenta_id', 'fecha']);
            });
        }

        Schema::table('users', function (Blueprint $table) {
            if (! Schema::hasColumn('users', 'foto')) {
                $table->string('foto')->nullable();
            }
            if (! Schema::hasColumn('users', 'whatsapp')) {
                $table->string('whatsapp', 30)->nullable();
            }
            if (! Schema::hasColumn('users', 'email_nuevo')) {
                $table->string('email_nuevo')->nullable();
                $table->timestamp('email_nuevo_expira_at')->nullable();
            }
        });

        Schema::table('ordens', function (Blueprint $table) {
            if (! Schema::hasColumn('ordens', 'fecha_pago')) {
                $table->date('fecha_pago')->nullable();                      // fecha del pago que declaró el cliente
                $table->timestamp('comprobante_subido_at')->nullable();
            }
        });
    }

    public function down(): void
    {
        Schema::table('ordens', function (Blueprint $table) {
            $table->dropColumn(['fecha_pago', 'comprobante_subido_at']);
        });
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['foto', 'whatsapp', 'email_nuevo', 'email_nuevo_expira_at']);
        });
        Schema::dropIfExists('cierres_caja');
        Schema::dropIfExists('direcciones');
        Schema::dropIfExists('avisos');
        Schema::dropIfExists('envios_recibo');
        Schema::dropIfExists('recibos');
    }
};
