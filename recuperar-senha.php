<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';

if (usuario_logado()) {
    redirecionar('index.php');
}

$email = '';
$erro = '';
$mensagem = '';
$linkRedefinicao = '';
$flash = obter_flash();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = campo_post('email');

    if ($email === '') {
        $erro = 'Informe seu e-mail.';
    } elseif (!validar_email($email)) {
        $erro = 'Informe um e-mail válido.';
    } else {
        $stmt = $pdo->prepare('SELECT id, nome, email FROM usuarios WHERE email = :email LIMIT 1');
        $stmt->execute(['email' => $email]);
        $usuario = $stmt->fetch();

        if ($usuario) {
            // Invalida pedidos anteriores ainda não usados.
            $stmt = $pdo->prepare(
                'UPDATE recuperacao_senha
                 SET usado_em = NOW()
                 WHERE usuario_id = :usuario_id AND usado_em IS NULL'
            );
            $stmt->execute(['usuario_id' => $usuario['id']]);

            $token = gerar_token(32);
            $tokenHash = hash('sha256', $token);
            $expiraEm = date('Y-m-d H:i:s', time() + 3600);

            $stmt = $pdo->prepare(
                'INSERT INTO recuperacao_senha (usuario_id, token_hash, expira_em)
                 VALUES (:usuario_id, :token_hash, :expira_em)'
            );
            $stmt->execute([
                'usuario_id' => $usuario['id'],
                'token_hash' => $tokenHash,
                'expira_em' => $expiraEm,
            ]);

            $linkRedefinicao = url_app('redefinir-senha.php?token=' . urlencode($token));

            // Em produção, envia o link por e-mail. No ambiente local,
            // o link é exibido na tela para facilitar os testes.
            if (APP_AMBIENTE !== 'local') {
                $assunto = 'Recuperação de senha — HotelReserva';
                $corpo = "Olá, {$usuario['nome']}.\n\n"
                    . "Recebemos um pedido para redefinir sua senha.\n"
                    . "Acesse o link abaixo (válido por 1 hora):\n\n"
                    . $linkRedefinicao . "\n\n"
                    . "Se você não fez esse pedido, ignore esta mensagem.";
                $cabecalhos = ['From' => 'nao-responda@hotelreserva.local'];
                @mail($usuario['email'], $assunto, $corpo, $cabecalhos);
            }
        }

        // Mensagem genérica para não revelar se o e-mail está cadastrado.
        $mensagem = 'Se este e-mail estiver cadastrado, enviaremos as instruções para redefinir sua senha.';
    }
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Recuperar senha — HotelReserva</title>
  <link href="https://cdn.jsdelivr.net/npm/daisyui@4.12.14/dist/full.min.css" rel="stylesheet" type="text/css" />
  <script src="https://cdn.tailwindcss.com"></script>
  <script src="https://cdn.jsdelivr.net/npm/flyonui@1.3.0/flyonui.js"></script>
  <link rel="stylesheet" href="assets/css/style.css">
  <script src="assets/js/app.js" defer></script>
</head>
<body>
  <a class="skip-link" href="#conteudo-principal">Pular para o conteúdo principal</a>
  <header class="bg-white border-b border-gray-200">
    <div class="container-hr">
      <nav class="navbar px-0 min-h-[64px]" aria-label="Navegação principal">
        <div class="navbar-start">
          <a href="index.php" class="text-xl font-bold text-gray-900 no-underline" aria-label="HotelReserva - Ir para a página inicial"><span class="text-blue-600">Hotel</span>Reserva</a>
        </div>
        <div class="navbar-end gap-2 hidden md:flex items-center">
          <a href="login.php" class="btn btn-sm btn-outline btn-primary">Entrar</a>
          <a href="cadastro.php" class="btn btn-sm btn-primary text-white">Criar conta</a>
        </div>
        <div class="navbar-end md:hidden"><a href="login.php" class="btn btn-ghost btn-sm">Entrar</a></div>
      </nav>
    </div>
  </header>
  <main id="conteudo-principal" class="container-hr">
    <div class="max-w-md mx-auto mt-4 md:mt-8">
      <div class="bg-white rounded-lg border border-gray-200 shadow-sm p-6 md:p-8">
        <h1 class="text-2xl font-bold text-gray-900 mb-2">Recuperar senha</h1>
        <p class="text-gray-600 mb-6">Informe o e-mail da sua conta para receber as instruções de redefinição.</p>

        <?php if ($flash): ?>
          <div class="alert alert-<?= $flash['tipo'] === 'sucesso' ? 'success' : 'error' ?> mb-6" role="status">
            <span class="text-sm"><?= e($flash['mensagem']) ?></span>
          </div>
        <?php endif; ?>

        <?php if ($erro !== ''): ?>
          <div class="alert alert-error mb-6" role="alert">
            <span class="text-sm"><?= e($erro) ?></span>
          </div>
        <?php endif; ?>

        <?php if ($mensagem !== ''): ?>
          <div class="alert alert-success mb-6" role="status">
            <span class="text-sm"><?= e($mensagem) ?></span>
          </div>
        <?php endif; ?>

        <?php if ($linkRedefinicao !== '' && APP_AMBIENTE === 'local'): ?>
          <div class="alert alert-info mb-6" role="status">
            <div class="text-sm space-y-2">
              <p><strong>Ambiente local:</strong> o link abaixo substitui o envio de e-mail.</p>
              <p><a href="<?= e($linkRedefinicao) ?>" class="text-blue-700 underline break-all"><?= e($linkRedefinicao) ?></a></p>
              <p>O link expira em 1 hora.</p>
            </div>
          </div>
        <?php endif; ?>

        <form action="recuperar-senha.php" method="post" novalidate id="form-recuperar">
          <div class="form-control w-full mb-6">
            <label for="email" class="label"><span class="label-text font-medium text-gray-700">E-mail <span class="text-red-600">*</span></span></label>
            <input type="email" id="email" name="email" class="input input-bordered w-full bg-white text-gray-900" autocomplete="email" required aria-describedby="help-email" value="<?= e($email) ?>" />
            <div class="label hidden" id="help-email" aria-live="polite"><span class="label-text-alt text-red-600" id="err-email"></span></div>
          </div>
          <button type="submit" class="btn btn-primary w-full text-white">Enviar instruções</button>
        </form>

        <div class="mt-6 text-center text-sm text-gray-600 space-y-2">
          <p><a href="login.php" class="text-blue-600 hover:underline font-medium">Voltar para o login</a></p>
          <p>Não tem conta? <a href="cadastro.php" class="text-blue-600 hover:underline">Criar conta</a></p>
        </div>
      </div>
    </div>
  </main>
  <footer class="mt-10 border-t border-gray-200 bg-white">
    <div class="container-hr py-6 text-center text-sm text-gray-500"><p>&copy; 2026 HotelReserva. Todos os direitos reservados.</p></div>
  </footer>
</body>
</html>
