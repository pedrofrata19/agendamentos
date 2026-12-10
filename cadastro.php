<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';

if (usuario_logado()) {
    redirecionar('index.php');
}

$nome = '';
$email = '';
$erros = [];
$flash = obter_flash();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nome = campo_post('nome');
    $email = campo_post('email');
    $senha = (string) ($_POST['senha'] ?? '');
    $confirmarSenha = (string) ($_POST['confirmar_senha'] ?? '');

    if ($nome === '') {
        $erros['nome'] = 'Informe seu nome.';
    } elseif (mb_strlen($nome) > 100) {
        $erros['nome'] = 'O nome deve ter no máximo 100 caracteres.';
    }

    if ($email === '') {
        $erros['email'] = 'Informe seu e-mail.';
    } elseif (!validar_email($email)) {
        $erros['email'] = 'Informe um e-mail válido.';
    } elseif (mb_strlen($email) > 190) {
        $erros['email'] = 'O e-mail deve ter no máximo 190 caracteres.';
    }

    if ($senha === '') {
        $erros['senha'] = 'Informe sua senha.';
    }

    if ($confirmarSenha === '') {
        $erros['confirmar_senha'] = 'Confirme sua senha.';
    } elseif ($senha !== $confirmarSenha) {
        $erros['confirmar_senha'] = 'As senhas não coincidem.';
    }

    // Só consulta o banco quando os dados básicos estão válidos.
    if (!$erros) {
        $stmt = $pdo->prepare('SELECT id FROM usuarios WHERE email = :email LIMIT 1');
        $stmt->execute(['email' => $email]);

        if ($stmt->fetch()) {
            $erros['email'] = 'Este e-mail já está cadastrado.';
        }
    }

    if (!$erros) {
        try {
            $stmt = $pdo->prepare(
                'INSERT INTO usuarios (nome, email, senha_hash, perfil)
                 VALUES (:nome, :email, :senha_hash, :perfil)'
            );
            $stmt->execute([
                'nome' => $nome,
                'email' => $email,
                'senha_hash' => password_hash($senha, PASSWORD_DEFAULT),
                'perfil' => 'viajante',
            ]);

            definir_flash('sucesso', 'Cadastro realizado com sucesso. Faça login para continuar.');
            redirecionar('login.php');
        } catch (PDOException $erro) {
            // Protege contra dois cadastros simultâneos com o mesmo e-mail.
            if ((string) $erro->getCode() === '23000') {
                $erros['email'] = 'Este e-mail já está cadastrado.';
            } else {
                error_log('Erro ao cadastrar usuário: ' . $erro->getMessage());
                $erros['geral'] = 'Não foi possível concluir o cadastro. Tente novamente.';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Criar conta — HotelReserva</title>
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
          <a href="login.php" class="btn btn-sm btn-outline btn-primary">Entrar</a>
        </div>
        <div class="navbar-end md:hidden"><a href="index.php" class="btn btn-ghost btn-sm">Buscar</a></div>
      </nav>
    </div>
  </header>
  <main id="conteudo-principal" class="container-hr">
    <div class="max-w-md mx-auto mt-4 md:mt-8">
      <div class="bg-white rounded-lg border border-gray-200 shadow-sm p-6 md:p-8">
        <h1 class="text-2xl font-bold text-gray-900 mb-2">Criar conta</h1>
        <p class="text-gray-600 mb-6">Cadastre-se para reservar quartos e acompanhar suas reservas.</p>

        <?php if ($flash): ?>
          <div class="alert alert-<?= $flash['tipo'] === 'sucesso' ? 'success' : 'error' ?> mb-6" role="status">
            <span class="text-sm"><?= e($flash['mensagem']) ?></span>
          </div>
        <?php endif; ?>

        <?php if ($erros): ?>
          <div class="alert alert-error mb-6" role="alert">
            <ul class="list-disc list-inside text-sm space-y-1">
              <?php foreach ($erros as $mensagem): ?>
                <li><?= e($mensagem) ?></li>
              <?php endforeach; ?>
            </ul>
          </div>
        <?php endif; ?>

        <form action="cadastro.php" method="post" novalidate id="form-cadastro">
          <div class="form-control w-full mb-4">
            <label for="nome" class="label"><span class="label-text font-medium text-gray-700">Nome <span class="text-red-600">*</span></span></label>
            <input type="text" id="nome" name="nome" class="input input-bordered w-full bg-white text-gray-900<?= isset($erros['nome']) ? ' input-error' : '' ?>" autocomplete="name" required aria-describedby="help-nome" value="<?= e($nome) ?>"<?= isset($erros['nome']) ? ' aria-invalid="true"' : '' ?> />
            <div class="<?= isset($erros['nome']) ? 'label' : 'label hidden' ?>" id="help-nome" aria-live="polite"><span class="label-text-alt text-red-600" id="err-nome"><?= e($erros['nome'] ?? '') ?></span></div>
          </div>
          <div class="form-control w-full mb-4">
            <label for="email" class="label"><span class="label-text font-medium text-gray-700">E-mail <span class="text-red-600">*</span></span></label>
            <input type="email" id="email" name="email" class="input input-bordered w-full bg-white text-gray-900<?= isset($erros['email']) ? ' input-error' : '' ?>" autocomplete="email" required aria-describedby="help-email" value="<?= e($email) ?>"<?= isset($erros['email']) ? ' aria-invalid="true"' : '' ?> />
            <div class="<?= isset($erros['email']) ? 'label' : 'label hidden' ?>" id="help-email" aria-live="polite"><span class="label-text-alt text-red-600" id="err-email"><?= e($erros['email'] ?? '') ?></span></div>
          </div>
          <div class="form-control w-full mb-4">
            <label for="senha" class="label"><span class="label-text font-medium text-gray-700">Senha <span class="text-red-600">*</span></span></label>
            <input type="password" id="senha" name="senha" class="input input-bordered w-full bg-white text-gray-900<?= isset($erros['senha']) ? ' input-error' : '' ?>" autocomplete="new-password" required aria-describedby="help-senha"<?= isset($erros['senha']) ? ' aria-invalid="true"' : '' ?> />
            <div class="<?= isset($erros['senha']) ? 'label' : 'label hidden' ?>" id="help-senha" aria-live="polite"><span class="label-text-alt text-red-600" id="err-senha"><?= e($erros['senha'] ?? '') ?></span></div>
          </div>
          <div class="form-control w-full mb-6">
            <label for="confirmar_senha" class="label"><span class="label-text font-medium text-gray-700">Confirmar senha <span class="text-red-600">*</span></span></label>
            <input type="password" id="confirmar_senha" name="confirmar_senha" class="input input-bordered w-full bg-white text-gray-900<?= isset($erros['confirmar_senha']) ? ' input-error' : '' ?>" autocomplete="new-password" required aria-describedby="help-confirmar_senha"<?= isset($erros['confirmar_senha']) ? ' aria-invalid="true"' : '' ?> />
            <div class="<?= isset($erros['confirmar_senha']) ? 'label' : 'label hidden' ?>" id="help-confirmar_senha" aria-live="polite"><span class="label-text-alt text-red-600" id="err-confirmar_senha"><?= e($erros['confirmar_senha'] ?? '') ?></span></div>
            <label class="label cursor-pointer justify-start gap-2 mt-1 mb-0">
              <input type="checkbox" class="checkbox checkbox-sm" data-mostrar-senha="senha,confirmar_senha" aria-controls="senha confirmar_senha" />
              <span class="label-text-alt text-gray-600">Mostrar senhas</span>
            </label>
          </div>
          <button type="submit" class="btn btn-primary w-full text-white">Cadastrar</button>
        </form>
        <div class="mt-6 text-center text-sm text-gray-600">
          <p>Já tem conta? <a href="login.php" class="text-blue-600 hover:underline font-medium">Entrar</a></p>
        </div>
      </div>
    </div>
  </main>
  <footer class="mt-10 border-t border-gray-200 bg-white">
    <div class="container-hr py-6 text-center text-sm text-gray-500"><p>&copy; 2026 HotelReserva. Todos os direitos reservados.</p></div>
  </footer>
</body>
</html>
