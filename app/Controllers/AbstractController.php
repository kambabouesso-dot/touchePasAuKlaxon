<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Session;
use App\Services\AuthService;

/** Centralise les contrôles d'accès, les redirections et les messages flash. */
abstract class AbstractController
{
    public function __construct(
        protected readonly AuthService $auth,
        protected readonly Session $session
    ) {
    }

    /**
     * @return array{id_utilisateur: int, nom: string, prenom: string, email: string, telephone: string, role: string}|null
     */
    protected function currentUser(): ?array
    {
        return $this->auth->currentUser();
    }

    /** Redirige vers une route locale de l'application. */
    protected function redirect(string $path): void
    {
        header('Location: ' . $path);
    }

    /** Enregistre un message de succès à afficher sur la prochaine page. */
    protected function flashSuccess(string $message): void
    {
        $this->session->set('flash', $message);
    }

    /** Récupère puis efface le message flash. */
    protected function consumeFlash(): ?string
    {
        $message = $this->session->get('flash');
        $this->session->remove('flash');

        return is_string($message) ? $message : null;
    }

    /** Réserve l'accès aux administrateurs et redirige les visiteurs non connectés. */
    protected function requireAdministrator(): bool
    {
        $user = $this->currentUser();

        if ($user === null) {
            $this->redirect('/connexion');
            return false;
        }

        if ($user['role'] !== 'admin') {
            http_response_code(403);
            echo 'Accès réservé aux administrateurs.';
            return false;
        }

        return true;
    }
}
