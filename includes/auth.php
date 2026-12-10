<?php
declare(strict_types=1);

/**
 * Sessão, login, logout, controle de acesso e mensagens flash.
 */

require_once __DIR__ . '/funcoes.php';

if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'httponly' => true,
        'samesite' => 'Lax',
        'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
    ]);
    session_start();
}

/** Indica se existe um usuário autenticado. */
function usuario_logado(): bool
{
    return isset($_SESSION['usuario']['id']);
}

/** Retorna os dados do usuário autenticado ou null. */
function usuario_atual(): ?array
{
    return $_SESSION['usuario'] ?? null;
}

/** Registra o usuário na sessão após login bem-sucedido. */
function login_usuario(array $usuario): void
{
    session_regenerate_id(true);

    $_SESSION['usuario'] = [
        'id' => (int) $usuario['id'],
        'nome' => (string) $usuario['nome'],
        'email' => (string) $usuario['email'],
        'perfil' => (string) $usuario['perfil'],
    ];
}

/** Encerra a sessão atual. */
function logout_usuario(): void
{
    $_SESSION = [];

    if (ini_get('session.use_cookies')) {
        $parametros = session_get_cookie_params();
        setcookie(
            session_name(),
            '',
            time() - 42000,
            $parametros['path'],
            $parametros['domain'],
            (bool) $parametros['secure'],
            (bool) $parametros['httponly']
        );
    }

    session_destroy();
}

/** Grava uma mensagem para ser exibida na próxima página. */
function definir_flash(string $tipo, string $mensagem): void
{
    $_SESSION['flash'] = [
        'tipo' => $tipo,
        'mensagem' => $mensagem,
    ];
}

/** Lê e apaga a mensagem flash. */
function obter_flash(): ?array
{
    if (!isset($_SESSION['flash'])) {
        return null;
    }

    $flash = $_SESSION['flash'];
    unset($_SESSION['flash']);

    return $flash;
}

/**
 * Exige usuário autenticado.
 * $urlLogin deve ser o caminho relativo até login.php a partir da página atual.
 */
function exigir_login(string $urlLogin = 'login.php'): void
{
    if (!usuario_logado()) {
        definir_flash('erro', 'Faça login para continuar.');
        redirecionar($urlLogin);
    }
}

/**
 * Exige usuário autenticado com perfil admin.
 * $urlLogin deve ser o caminho relativo até login.php a partir da página atual.
 */
function exigir_admin(string $urlLogin = 'login.php'): void
{
    exigir_login($urlLogin);

    $usuario = usuario_atual();
    if (($usuario['perfil'] ?? '') !== 'admin') {
        definir_flash('erro', 'Acesso restrito ao administrador.');
        redirecionar(defined('APP_URL') ? APP_URL . '/index.php' : 'index.php');
    }
}

/**
 * Exige usuário autenticado com perfil viajante (quem faz reservas).
 * Administradores são enviados ao painel.
 */
function exigir_viajante(string $urlLogin = 'login.php'): void
{
    exigir_login($urlLogin);

    $usuario = usuario_atual();
    if (($usuario['perfil'] ?? '') !== 'viajante') {
        definir_flash('erro', 'Apenas viajantes podem fazer reservas.');
        redirecionar(defined('APP_URL') ? APP_URL . '/admin/index.php' : 'admin/index.php');
    }
}
