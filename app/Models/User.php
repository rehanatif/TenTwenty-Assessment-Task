<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\DB;
use Laravel\Passport\HasApiTokens;
use Illuminate\Support\Facades\Hash;

class User extends Authenticatable
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasFactory, Notifiable, HasApiTokens;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'role'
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
        ];
    }

    public function getUserByEmail(string $email)
    {
        return self::where('email', $email)->first();
    }

    public function createUser(array $form_collect)
    {
        return DB::transaction(function () use ($form_collect) {

            $user = self::create([
                'name'      => $form_collect['name'],
                'email'     => $form_collect['email'],
                'password'  => Hash::make($form_collect['password']),
                'role'      => $form_collect['role'] ?? 'user',
            ]);

            return with($user);
        });
    }

    // role helper
    public function isAdmin()
    {
        return $this->role === 'admin';
    }
    public function isVip()
    {
        return $this->role === 'vip';
    }
    public function isUser()
    {
        return $this->role === 'user';
    }

    public function submissions()
    {
        return $this->hasMany(Submission::class);
    }

    public function prizes()
    {
        return $this->hasMany(Prize::class);
    }
}