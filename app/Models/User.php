<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Str;

class User extends Authenticatable
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasFactory, Notifiable;

    // Roles del sistema (columna users.rol). Vienen de los App roles de Entra (Value en minúsculas).
    public const ROL_SUPERADMIN = 1;
    public const ROL_ADMINISTRADOR = 2;

    public const ROLES = [
        self::ROL_SUPERADMIN => 'SuperAdmin',
        self::ROL_ADMINISTRADOR => 'Administrador',
    ];

    // Value del App role en Entra => rol del sistema (sin App role asignado: Administrador)
    public const ROLES_ENTRA = [
        'superadmin' => self::ROL_SUPERADMIN,
        'administrador' => self::ROL_ADMINISTRADOR,
    ];

    /**
     * Busca o crea al usuario que inició sesión con Microsoft.
     * 1) Por entra_oid (ID fijo de Entra).  2) Primer inicio: por correo, si esa cuenta aún no está ligada.
     * 3) Si no existe, lo crea (ya pasó el filtro de Azure: solo llegan los asignados a la app).
     * Regresa null si el correo ya está ligado a otra cuenta de Microsoft.
     *
     * @param array $cuenta ['oid', 'nombre', 'correo', 'roles' => [...]]
     */
    public static function desdeEntra(array $cuenta): ?self
    {
        $user = static::where('entra_oid', $cuenta['oid'])->first()
            ?? static::whereRaw('LOWER(email) = ?', [$cuenta['correo']])->first();

        if ($user && $user->entra_oid !== null && $user->entra_oid !== $cuenta['oid']) {
            return null; // El correo pertenece a otra cuenta de Microsoft
        }

        if (!$user) {
            $user = new static();
            $user->password = Str::random(64); // No se usa: la contraseña la maneja Microsoft
        }

        // Si cambió el correo en Microsoft, se actualiza (siempre que nadie más lo tenga)
        if ($user->email !== $cuenta['correo'] && !static::where('email', $cuenta['correo'])->whereKeyNot($user->getKey())->exists()) {
            $user->email = $cuenta['correo'];
        }

        $user->entra_oid = $cuenta['oid'];
        $user->name = $user->name ?: $cuenta['nombre'];
        $user->rol = static::rolDesdeEntra($cuenta['roles'] ?? []);
        $user->save();

        return $user;
    }

    // El rol más alto que tenga asignado en Entra; sin App role, Administrador
    public static function rolDesdeEntra(array $roles): int
    {
        $roles = array_map(fn ($r) => mb_strtolower(trim((string) $r)), $roles);

        foreach (self::ROLES_ENTRA as $valor => $rol) {
            if (in_array($valor, $roles, true)) {
                return $rol;
            }
        }

        return self::ROL_ADMINISTRADOR;
    }

    public function esSuperAdmin(): bool
    {
        return (int) $this->rol === self::ROL_SUPERADMIN;
    }

    // Uno o varios roles: $user->tieneRol(User::ROL_SUPERADMIN, User::ROL_ADMINISTRADOR)
    public function tieneRol(int ...$roles): bool
    {
        return in_array((int) $this->rol, $roles, true);
    }

    public function nombreRol(): string
    {
        return self::ROLES[(int) $this->rol] ?? 'Sin rol';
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
            'password' => 'hashed',
            'rol' => 'integer',
        ];
    }
}
