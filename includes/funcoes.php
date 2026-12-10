<?php
declare(strict_types=1);

/**
 * Funções pequenas e reutilizáveis.
 */

/** Escapa texto para exibição segura em HTML. */
function e($valor): string
{
    return htmlspecialchars((string) $valor, ENT_QUOTES, 'UTF-8');
}

/** Valida um endereço de e-mail. */
function validar_email(string $email): bool
{
    return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
}

/** Lê um campo de POST já sem espaços nas extremidades. */
function campo_post(string $nome): string
{
    return trim((string) ($_POST[$nome] ?? ''));
}

/** Gera um token aleatório para recuperação de senha. */
function gerar_token(int $bytes = 32): string
{
    return bin2hex(random_bytes($bytes));
}

/** Redireciona e encerra a execução. */
function redirecionar(string $url): void
{
    header('Location: ' . $url);
    exit;
}

/** Retorna a URL pública do projeto, sem barra no final. */
function url_app(string $caminho = ''): string
{
    return APP_URL . ($caminho !== '' ? '/' . ltrim($caminho, '/') : '');
}
