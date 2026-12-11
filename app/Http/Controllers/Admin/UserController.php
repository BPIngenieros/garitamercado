<?php

namespace App\Http\Controllers\Admin;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\SaveUserRequest;
use App\Models\CashRegister;
use App\Models\MarketSettings;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class UserController extends Controller
{
    public function index(): View
    {
        return view('admin.users', ['accounts' => User::orderBy('name')->orderBy('id')->paginate(25)]);
    }

    public function edit(?User $account = null): View
    {
        return view('admin.user-edit', ['account' => $account ?? new User]);
    }

    public function save(SaveUserRequest $request, ?User $account = null): RedirectResponse
    {
        $data = $request->validated();
        $actorId = $request->user()->id;
        $role = UserRole::from($data['role']);
        $active = $request->boolean('is_active');
        $password = $data['password'] ?? null;

        try {
            $saved = DB::transaction(function () use ($account, $actorId, $data, $role, $active, $password): User {
                // Serializa los cambios de rol y estado hechos por administradores.
                MarketSettings::lockForUpdate()->findOrFail(MarketSettings::ID);
                $actor = User::findOrFail($actorId);
                abort_unless($actor->is_active && $actor->role === UserRole::Admin, 403);
                $user = $account ? User::lockForUpdate()->findOrFail($account->id) : new User;

                if ($user->id === $actorId && (! $active || $role !== UserRole::Admin)) {
                    throw ValidationException::withMessages(['role' => 'No puedes quitarte el acceso de administrador.']);
                }
                if ($user->exists && $role !== $user->role && CashRegister::openFor($user->id)) {
                    throw ValidationException::withMessages(['role' => 'Cierra la caja de este usuario antes de cambiar su rol.']);
                }
                if ($role === UserRole::Admin && $user->role !== UserRole::Admin && mb_strlen($password ?? '') < 12) {
                    throw ValidationException::withMessages(['password' => 'Para asignar el rol de administrador, crea una contraseña de al menos 12 caracteres.']);
                }

                $user->fill(Arr::only($data, ['name', 'username', 'email']));
                $user->role = $role;
                $user->is_active = $active;
                if ($password !== null) {
                    $user->password = $password;
                    $user->remember_token = null;
                }
                $user->save();

                return $user;
            }, attempts: 3);
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['username' => 'El usuario o correo ya está en uso.']);
        }

        if ($saved->id === $actorId) {
            Auth::setUser($saved);
        }

        return to_route('admin.users')->with('status', 'Usuario guardado.');
    }
}
