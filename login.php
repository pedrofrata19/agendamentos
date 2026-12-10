<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';

// Quem já está autenticado não precisa ver a tela de login.
if (usuario_logado()) {
    redirecionar('index.php');
}

$email = '';
$erro = '';
$flash = obter_flash();
$saiu = isset($_GET['saiu']) && $_GET['saiu'] === '1';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = campo_post('email');
    $senha = (string) ($_POST['senha'] ?? '');

    if ($email === '' || $senha === '') {
        $erro = 'Informe seu e-mail e sua senha.';
    } elseif (!validar_email($email)) {
        $erro = 'Informe um e-mail válido.';
    } else {
        $stmt = $pdo->prepare(
            'SELECT id, nome, email, senha_hash, perfil
             FROM usuarios
             WHERE email = :email
             LIMIT 1'
        );
        $stmt->execute(['email' => $email]);
        $usuario = $stmt->fetch();

        if ($usuario && password_verify($senha, $usuario['senha_hash'])) {
            // Atualiza o hash se o algoritmo padrão tiver mudado.
            if (password_needs_rehash($usuario['senha_hash'], PASSWORD_DEFAULT)) {
                $novoHash = password_hash($senha, PASSWORD_DEFAULT);
                $atualizar = $pdo->prepare('UPDATE usuarios SET senha_hash = :hash WHERE id = :id');
                $atualizar->execute(['hash' => $novoHash, 'id' => $usuario['id']]);
            }

            login_usuario($usuario);
            definir_flash('sucesso', 'Login realizado com sucesso. Bem-vindo(a), ' . $usuario['nome'] . '!');
            redirecionar('index.php');
        }

        // Mensagem genérica para não revelar se o e-mail existe.
        $erro = 'E-mail ou senha inválidos.';
    }
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Entrar — HotelReserva</title>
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
          <a href="index.php" class="text-gray-700 hover:text-blue-600">Buscar</a>
          <a href="cadastro.php" class="btn btn-sm btn-primary text-white">Criar conta</a>
        </div>
        <div class="navbar-end md:hidden">
          <a href="index.php" class="btn btn-ghost btn-sm">Buscar</a>
        </div>
      </nav>
    </div>
  </header>
  <main id="conteudo-principal" class="container-hr">
    <div class="max-w-md mx-auto mt-4 md:mt-8">
      <div class="bg-white rounded-lg border border-gray-200 shadow-sm p-6 md:p-8">
        <h1 class="text-2xl font-bold text-gray-900 mb-2">Entrar</h1>
        <p class="text-gray-600 mb-6">Acesse sua conta para reservar e gerenciar suas estadias.</p>

        <?php if ($flash): ?>
          <div class="alert alert-<?= $flash['tipo'] === 'sucesso' ? 'success' : 'error' ?> mb-6" role="status">
            <span class="text-sm"><?= e($flash['mensagem']) ?></span>
          </div>
        <?php endif; ?>

        <?php if ($saiu): ?>
          <div class="alert alert-info mb-6" role="status">
            <span class="text-sm">Você saiu da sua conta. Sua sessão foi encerrada.</span>
          </div>
        <?php endif; ?>

        <?php if ($erro !== ''): ?>
          <div class="alert alert-error mb-6" role="alert" id="login-erro">
            <span class="text-sm"><?= e($erro) ?></span>
          </div>
        <?php else: ?>
          <div class="alert alert-error mb-6 hidden" role="alert" id="login-erro">
            <span class="text-sm">E-mail ou senha inválidos.</span>
          </div>
        <?php endif; ?>

        <form action="login.php" method="post" novalidate id="form-login">
          <div class="form-control w-full mb-4">
            <label for="email" class="label"><span class="label-text font-medium text-gray-700">E-mail <span class="text-red-600">*</span></span></label>
            <input type="email" id="email" name="email" class="input input-bordered w-full bg-white text-gray-900" autocomplete="username" required aria-describedby="help-email" value="<?= e($email) ?>" />
            <div class="label hidden" id="help-email" aria-live="polite"><span class="label-text-alt text-red-600" id="err-email"></span></div>
          </div>
          <div class="form-control w-full mb-2">
            <label for="senha" class="label"><span class="label-text font-medium text-gray-700">Senha <span class="text-red-600">*</span></span></label>
            <input type="password" id="senha" name="senha" class="input input-bordered w-full bg-white text-gray-900" autocomplete="current-password" required aria-describedby="help-senha" />
            <div class="label hidden" id="help-senha" aria-live="polite"><span class="label-text-alt text-red-600" id="err-senha"></span></div>
            <label class="label cursor-pointer justify-start gap-2 mt-1 mb-0">
              <input type="checkbox" class="checkbox checkbox-sm" data-mostrar-senha="senha" aria-controls="senha" />
              <span class="label-text-alt text-gray-600">Mostrar senha</span>
            </label>
          </div>
          <div class="text-right mb-6">
            <a href="recuperar-senha.php" class="text-sm text-blue-600 hover:underline">Esqueci minha senha</a>
          </div>
          <button type="submit" class="btn btn-primary w-full text-white">Entrar</button>
        </form>
        <div class="mt-6 text-center text-sm text-gray-600 space-y-2">
          <p>Não tem conta? <a href="cadastro.php" class="text-blue-600 hover:underline font-medium">Criar conta</a></p>
          <p><a href="index.php" class="text-gray-600 hover:underline">Voltar para a busca</a></p>
        </div>
      </div>
      <script>
        (function () {
          var form = document.getElementById('form-login');
          var erro = document.getElementById('login-erro');
          if (!form || !erro) return;

          // Ao corrigir um campo, esconde o erro geral de autenticação.
          form.addEventListener('input', function () {
            erro.classList.add('hidden');
          });
        })();
      </script>
    </div>
  </main>
  <footer class="mt-10 border-t border-gray-200 bg-white">
    <div class="container-hr py-6 text-center text-sm text-gray-500"><p>&copy; 2026 HotelReserva. Todos os direitos reservados.</p></div>
  </footer>
</body>
</html>
