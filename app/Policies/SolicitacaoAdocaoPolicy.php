<?php

namespace App\Policies;

use App\Models\SolicitacaoAdocao;
use App\Models\User;

class SolicitacaoAdocaoPolicy
{
    public function viewAny(User $user): bool
    {
        return in_array($user->tipo, ['admin', 'adotante'], true);
    }

    public function create(User $user): bool
    {
        return $this->viewAny($user);
    }

    public function view(User $user, SolicitacaoAdocao $solicitacao): bool
    {
        return $user->tipo === 'admin'
            || ($user->tipo === 'adotante' && $user->id === $solicitacao->adotante->usuario_id);
    }

    public function update(User $user): bool
    {
        return $user->tipo === 'admin';
    }

    public function delete(User $user, SolicitacaoAdocao $solicitacao): bool
    {
        return $this->view($user, $solicitacao);
    }
}
