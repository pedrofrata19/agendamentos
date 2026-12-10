<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';

exigir_admin('../login.php');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $acao = (string) ($_POST['acao'] ?? '');
    $quartoId = (int) ($_POST['quarto_id'] ?? 0);

    if (in_array($acao, ['ativar', 'desativar'], true) && $quartoId > 0) {
        $existe = $pdo->prepare('SELECT id FROM quartos WHERE id = :id LIMIT 1');
        $existe->execute(['id' => $quartoId]);

        if ($existe->fetch()) {
            $stmt = $pdo->prepare('UPDATE quartos SET ativo = :ativo WHERE id = :id');
            $stmt->execute([
                'ativo' => $acao === 'ativar' ? 1 : 0,
                'id' => $quartoId,
            ]);

            definir_flash('sucesso', 'Quarto ' . ($acao === 'ativar' ? 'ativado' : 'desativado') . ' com sucesso.');
        } else {
            definir_flash('erro', 'Quarto não encontrado.');
        }
    }

    redirecionar('quartos.php');
}

$usuario = usuario_atual();
$flash = obter_flash();

$quartos = $pdo->query('SELECT * FROM quartos ORDER BY ativo DESC, nome')->fetchAll();
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Administração de quartos — HotelReserva</title>
  <link href="https://cdn.jsdelivr.net/npm/daisyui@4.12.14/dist/full.min.css" rel="stylesheet" type="text/css" />
  <script src="https://cdn.tailwindcss.com"></script>
  <script src="https://cdn.jsdelivr.net/npm/flyonui@1.3.0/flyonui.js"></script>
  <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
  <a class="skip-link" href="#conteudo-principal">Pular para o conteúdo principal</a>
  <header class="bg-white border-b border-gray-200">
    <div class="container-hr">
      <nav class="navbar px-0 min-h-[64px]" aria-label="Navegação do administrador">
        <div class="navbar-start"><a href="../index.php" class="text-xl font-bold text-gray-900 no-underline"><span class="text-blue-600">Hotel</span>Reserva</a></div>
        <div class="navbar-end gap-2 hidden md:flex items-center">
          <a href="index.php" class="text-gray-700 hover:text-blue-600">Painel</a>
          <a href="quartos.php" class="text-blue-600 font-medium" aria-current="page">Quartos</a>
          <a href="reservas.php" class="text-gray-700 hover:text-blue-600">Reservas</a>
          <a href="../logout.php" class="btn btn-sm btn-outline btn-primary">Sair</a>
        </div>
        <div class="navbar-end md:hidden"><a href="index.php" class="btn btn-ghost btn-sm">Painel</a></div>
      </nav>
    </div>
  </header>
  <main id="conteudo-principal" class="container-hr">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-6">
      <h1 class="text-2xl md:text-3xl font-bold text-gray-900">Administração de quartos</h1>
      <a href="quarto-novo.php" class="btn btn-primary text-white w-full sm:w-auto">+ Novo quarto</a>
    </div>

    <?php if ($flash): ?>
      <div class="alert alert-<?= $flash['tipo'] === 'sucesso' ? 'success' : 'error' ?> mb-6" role="status">
        <span><?= e($flash['mensagem']) ?></span>
      </div>
    <?php endif; ?>

    <?php if (!$quartos): ?>
      <div class="alert alert-info" role="status">
        <span>Nenhum quarto cadastrado. <a href="quarto-novo.php" class="link link-primary">Cadastrar o primeiro quarto</a>.</span>
      </div>
    <?php else: ?>
      <div class="bg-white rounded-lg border border-gray-200 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
          <table class="table">
            <thead>
              <tr class="bg-gray-50">
                <th class="text-gray-700">Nome</th>
                <th class="text-gray-700">Capacidade</th>
                <th class="text-gray-700">Preço/noite</th>
                <th class="text-gray-700">Qtd.</th>
                <th class="text-gray-700">Status</th>
                <th class="text-gray-700">Ações</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($quartos as $quarto): ?>
                <?php $ativo = (int) $quarto['ativo'] === 1; ?>
                <tr<?= $ativo ? '' : ' class="opacity-70"' ?>>
                  <td>
                    <div class="font-medium text-gray-900"><?= e($quarto['nome']) ?></div>
                    <?php if (!empty($quarto['descricao'])): ?>
                      <div class="text-sm text-gray-500 max-w-xs truncate"><?= e($quarto['descricao']) ?></div>
                    <?php endif; ?>
                  </td>
                  <td><?= (int) $quarto['capacidade'] ?></td>
                  <td><?= e(formatar_moeda($quarto['preco'])) ?></td>
                  <td><?= (int) $quarto['quantidade'] ?></td>
                  <td>
                    <?php if ($ativo): ?>
                      <span class="badge badge-success text-white">Ativo</span>
                    <?php else: ?>
                      <span class="badge bg-gray-500 text-white border-gray-500">Inativo</span>
                    <?php endif; ?>
                  </td>
                  <td class="space-x-2 whitespace-nowrap">
                    <a href="quarto-editar.php?id=<?= (int) $quarto['id'] ?>" class="btn btn-xs btn-outline">Editar</a>
                    <form action="quartos.php" method="post" class="inline">
                      <input type="hidden" name="quarto_id" value="<?= (int) $quarto['id'] ?>" />
                      <input type="hidden" name="acao" value="<?= $ativo ? 'desativar' : 'ativar' ?>" />
                      <button type="submit" class="btn btn-xs btn-outline <?= $ativo ? 'btn-error' : 'btn-success' ?>">
                        <?= $ativo ? 'Desativar' : 'Ativar' ?>
                      </button>
                    </form>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </div>
    <?php endif; ?>
  </main>
  <footer class="mt-10 border-t border-gray-200 bg-white">
    <div class="container-hr py-6 text-center text-sm text-gray-500"><p>&copy; 2026 HotelReserva. Todos os direitos reservados.</p></div>
  </footer>
</body>
</html>
