<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
/* use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden; */
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable
{
    /** @use HasFactory<\Database\Factories\UserFactory> **/
   
    use HasFactory, Notifiable, HasRoles,softDeletes;

    /**
     * Los roles y permisos de Spatie están registrados con guard 'web'. Al existir también el guard 'personal',
     * se fija aquí para que los permisos (can:...) sigan resolviéndose igual para cualquier guard.
     */
    protected $guard_name = 'web';

    public function guardName(): string
    {
        return 'web';
    }

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'estado',
        'telefono',
        'pais',
        'departamento',
        'direccion',
        'foto',
        'whatsapp',
        'email_nuevo',
        'email_nuevo_expira_at',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'email_nuevo_expira_at' => 'datetime',
            'password' => 'hashed',
        ];
    }
    /** Datos de envío listos para precargar en el carrito: la dirección predeterminada o, si no hay, los datos del perfil. */
    public function direccionEnvio(): string
    {
        try {
            $predeterminada = $this->direcciones()->where('predeterminada', true)->first()
                ?? $this->direcciones()->latest('id')->first();

            if ($predeterminada) {
                return $predeterminada->comoTexto();
            }
        } catch (\Throwable $e) {
            // la tabla de direcciones aún no existe (antes de migrar)
        }

        return collect([
            $this->departamento,
            $this->telefono ? 'Tel. '.$this->telefono : null,
            $this->direccion,
        ])->filter()->implode(', ');
    }

    /** Ubicación del cliente en el formato de los selectores ("BO|La Paz" o "PE"). */
    public function ubicacion(): string
    {
        return \App\Support\Ubicaciones::juntar($this->pais, $this->departamento);
    }

    /** URL de la foto de perfil o null si no subió ninguna. */
    public function fotoUrl(): ?string
    {
        return $this->foto ? asset('storage/'.$this->foto) : null;
    }

    public function iniciales(): string
    {
        return collect(preg_split('/\s+/', trim((string) $this->name)))
            ->filter()->take(2)
            ->map(fn ($p) => mb_strtoupper(mb_substr($p, 0, 1)))
            ->implode('') ?: 'U';
    }

    /** Número al que se envían los recibos por WhatsApp: el de WhatsApp o, si no hay, el teléfono. */
    public function numeroWhatsapp(): ?string
    {
        return $this->whatsapp ?: ($this->telefono ?: null);
    }

    public function avisos()
    {
        return $this->hasMany(Aviso::class, 'usuario_id');
    }

    public function direcciones()
    {
        return $this->hasMany(Direccion::class, 'usuario_id');
    }

    public function recibos()
    {
        return $this->hasMany(Recibo::class, 'usuario_id');
    }

    public function productoFavoritos()
    {
        return $this->hasMany(ProductoFavorito::class, 'usuario_id');
    }
    public function carritos()
    {
        return $this->hasMany(Carrito::class, 'usuario_id');
    }

    public function ordenes()
    {
        return $this->hasMany(Orden::class, 'usuario_id');
    }
    /** Líneas de todas las órdenes del usuario (antes estaba ligada por producto_id, que era incorrecto). */
    public function detallesOrden()
    {
        return $this->hasManyThrough(DetalleOrden::class, Orden::class, 'usuario_id', 'orden_id');
    }



}