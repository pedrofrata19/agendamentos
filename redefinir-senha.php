<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';

if (usuario_logado()) {
    redirecionar('index.php');
}

/**
 * Busca um token válido (não usado e não expirado).
 */
function buscar_recuperacao_valida(PDO $pdo, string $token): ?array
{
    if ($token === '') {
        return null;
    }

    $stmt = $pdo->prepare(
        'SELECT r.id, r.usuario_id, r.expira_em, u.nome, u.email
         FROM recuperacao_senha r
         INNER JOIN usuarios u ON u.id = r.usuario_id
         WHERE r.token_hash = :token_hash
           AND r.usado_em IS NULL
           AND r.expira_em >= NOW()
         LIMIT 1'
    );
    $stmt->execute(['token_hash' => hash('sha256', $token)]);
    $registro = $stmt->fetch();

    return $registro ?: null;
}

$token = trim((string) ($_GET['token'] ?? $_POST['token'] ?? ''));
$registro = buscar_recuperacao_valida($pdo, $token);
$erro = '';
$erros = [];
$flash = obter_flash();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!$registro) {
        $erro = 'Link inválido ou expirado. Solicite uma nova recuperação de senha.';
    } else {
        $senha = (string) ($_POST['senha'] ?? '');
        $confirmarSenha = (string) ($_POST['confirmar_senha'] ?? '');

        if ($senha === '') {
            $erros['senha'] = 'Informe sua nova senha.';
        }

        if ($confirmarSenha === '') {
            $erros['confirmar_senha'] = 'Confirme sua nova senha.';
        } elseif ($senha !== $confirmarSenha) {
            $erros['confirmar_senha'] = 'As senhas não coincidem.';
        }

        if (!$erros) {
            try {
                $pdo->beginTransaction();

                $stmt = $pdo->prepare('UPDATE usuarios SET senha_hash = :hash WHERE id = :id');
                $stmt->execute([
                    'hash' => password_hash($senha, PASSWORD_DEFAULT),
                    'id' => $registro['usuario_id'],
                ]);

                $stmt = $pdo->prepare('UPDATE recuperacao_senha SET usado_em = NOW() WHERE id = :id');
                $stmt->execute(['id' => $registro['id']]);

                // Invalida outros pedidos pendentes do mesmo usuário.
                $stmt = $pdo->prepare(
                    'UPDATE recuperacao_senha
                     SET usado_em = NOW()
                     WHERE usuario_id = :usuario_id AND usado_em IS NULL'
                );
                $stmt->execute(['usuario_id' => $registro['usuario_id']]);

                $pdo->commit();

                definir_flash('sucesso', 'Senha alterada com sucesso. Faça login com a nova senha.');
                redirecionar('login.php');
            } catch (PDOException $erroBanco) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                error_log('Erro ao redefinir senha: ' . $erroBanco->getMessage());
                $erro = 'Não foi possível alterar a senha. Tente novamente.';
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
  <title>Redefinir senha — HotelReserva</title>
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
        </div>
        <div class="navbar-end md:hidden"><a href="login.php" class="btn btn-ghost btn-sm">Entrar</a></div>
      </nav>
    </div>
  </header>
  <main id="conteudo-principal" class="container-hr">
    <div class="max-w-md mx-auto mt-4 md:mt-8">
      <div class="bg-white rounded-lg border border-gray-200 shadow-sm p-6 md:p-8">
        <h1 class="text-2xl font-bold text-gray-900 mb-2">Redefinir senha</h1>
        <p class="text-gray-600 mb-6">Escolha uma nova senha para acessar sua conta.</p>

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

        <?php if ($erros): ?>
          <div class="alert alert-error mb-6" role="alert">
            <ul class="list-disc list-inside text-sm space-y-1">
              <?php foreach ($erros as $mensagem): ?>
                <li><?= e($mensagem) ?></li>
              <?php endforeach; ?>
            </ul>
          </div>
        <?php endif; ?>

        <?php if (!$registro): ?>
          <div class="space-y-4">
            <p class="text-sm text-gray-600">O link de recuperação não é mais válido. Solicite um novo link para continuar.</p>
            <a href="recuperar-senha.php" class="btn btn-primary w-full text-white">Solicitar novo link</a>
            <p class="text-center text-sm"><a href="login.php" class="text-blue-600 hover:underline">Voltar para o login</a></p>
          </div>
        <?php else: ?>
          <form action="redefinir-senha.php" method="post" novalidate id="form-redefinir">
            <input type="hidden" name="token" value="<?= e($token) ?>" />
            <div class="form-control w-full mb-4">
              <label for="senha" class="label"><span class="label-text font-medium text-gray-700">Nova senha <span class="text-red-600">*</span></span></label>
              <input type="password" id="senha" name="senha" class="input input-bordered w-full bg-white text-gray-900<?= isset($erros['senha']) ? ' input-error' : '' ?>" autocomplete="new-password" required aria-describedby="help-senha"<?= isset($erros['senha']) ? ' aria-invalid="true"' : '' ?> />
              <div class="<?= isset($erros['senha']) ? 'label' : 'label hidden' ?>" id="help-senha" aria-live="polite"><span class="label-text-alt text-red-600" id="err-senha"><?= e($erros['senha'] ?? '') ?></span></div>
            </div>
            <div class="form-control w-full mb-6">
              <label for="confirmar_senha" class="label"><span class="label-text font-medium text-gray-700">Confirmar nova senha <span class="text-red-600">*</span></span></label>
              <input type="password" id="confirmar_senha" name="confirmar_senha" class="input input-bordered w-full bg-white text-gray-900<?= isset($erros['confirmar_senha']) ? ' input-error' : '' ?>" autocomplete="new-password" required aria-describedby="help-confirmar_senha"<?= isset($erros['confirmar_senha']) ? ' aria-invalid="true"' : '' ?> />
              <div class="<?= isset($erros['confirmar_senha']) ? 'label' : 'label hidden' ?>" id="help-confirmar_senha" aria-live="polite"><span class="label-text-alt text-red-600" id="err-confirmar_senha"><?= e($erros['confirmar_senha'] ?? '') ?></span></div>
              <label class="label cursor-pointer justify-start gap-2 mt-1 mb-0">
                <input type="checkbox" class="checkbox checkbox-sm" data-mostrar-senha="senha,confirmar_senha" aria-controls="senha confirmar_senha" />
                <span class="label-text-alt text-gray-600">Mostrar senhas</span>
              </label>
            </div>
            <button type="submit" class="btn btn-primary w-full text-white">Alterar senha</button>
          </form>
          <p class="text-center text-sm mt-6"><a href="login.php" class="text-blue-600 hover:underline">Voltar para o login</a></p>
        <?php endif; ?>
      </div>
    </div>
  </main>
  <footer class="mt-10 border-t border-gray-200 bg-white">
    <div class="container-hr py-6 text-center text-sm text-gray-500"><p>&copy; 2026 HotelReserva. Todos os direitos reservados.</p></div>
  </footer>
</body>
</html>
