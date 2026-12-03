<?php

namespace App\Policies;

use App\Models\Adotante;
use App\Models\User;

class AdotantePolicy
{
    public function viewAny(User $user): bool
    {
        return in_array($user->tipo, ['admin', 'adotante'], true);
    }

    public function create(User $user): bool
    {
        return $this->viewAny($user);
    }

    public function view(User $user, Adotante $adotante): bool
    {
        return $user->tipo === 'admin'
            || ($user->tipo === 'adotante' && $user->id === $adotante->usuario_id);
    }

    public function update(User $user, Adotante $adotante): bool
    {
        return $this->view($user, $adotante);
    }

    public function delete(User $user, Adotante $adotante): bool
    {
        return $this->view($user, $adotante);
    }
}
