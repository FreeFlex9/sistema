<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use App\Support\Areas;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Fortify\TwoFactorAuthenticatable;
use Laravel\Jetstream\HasProfilePhoto;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens;

    /** @use HasFactory<UserFactory> */
    use HasFactory;

    use HasProfilePhoto;
    use Notifiable;
    use TwoFactorAuthenticatable;

    public const MENSAGEM_DESATIVADO = 'Seu acesso está desativado. Fale com o administrador do sistema.';

    /** @var array<string, mixed> */
    protected $attributes = [
        'admin' => false,
        'ativo' => true,
    ];

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var array<int, string>
     */
    protected $hidden = [
        'password',
        'remember_token',
        'two_factor_recovery_codes',
        'two_factor_secret',
    ];

    /**
     * The accessors to append to the model's array form.
     *
     * @var array<int, string>
     */
    protected $appends = [
        'profile_photo_url',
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
            'admin' => 'boolean',
            'areas' => 'array',
            'ativo' => 'boolean',
        ];
    }

    /**
     * Áreas que a pessoa pode abrir, na ordem do sistema. O administrador vê todas.
     *
     * @return list<string>
     */
    public function areasPermitidas(): array
    {
        return $this->admin ? Areas::chaves() : array_values(array_intersect(Areas::chaves(), $this->areas ?? []));
    }

    public function podeVerArea(string $area): bool
    {
        return in_array($area, $this->areasPermitidas(), true);
    }
}
