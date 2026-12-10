<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';

exigir_admin('../login.php');

$quartoId = (int) ($_POST['id'] ?? $_GET['id'] ?? 0);

$stmt = $pdo->prepare('SELECT * FROM quartos WHERE id = :id LIMIT 1');
$stmt->execute(['id' => $quartoId]);
$quarto = $stmt->fetch();

if (!$quarto) {
    definir_flash('erro', 'Quarto não encontrado.');
    redirecionar('quartos.php');
}

$dados = [
    'nome' => (string) $quarto['nome'],
    'descricao' => (string) ($quarto['descricao'] ?? ''),
    'capacidade' => (int) $quarto['capacidade'],
    'preco' => (string) $quarto['preco'],
    'quantidade' => (int) $quarto['quantidade'],
    'ativo' => (int) $quarto['ativo'],
];
$erros = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $resultado = validar_dados_quarto($_POST);
    $dados = $resultado['dados'];
    $erros = $resultado['erros'];

    if (!$erros) {
        try {
            $stmt = $pdo->prepare(
                'UPDATE quartos
                    SET nome = :nome,
                        descricao = :descricao,
                        capacidade = :capacidade,
                        preco = :preco,
                        quantidade = :quantidade,
                        ativo = :ativo
                  WHERE id = :id'
            );
            $stmt->execute([
                'nome' => $dados['nome'],
                'descricao' => $dados['descricao'] !== '' ? $dados['descricao'] : null,
                'capacidade' => $dados['capacidade'],
                'preco' => $dados['preco'],
                'quantidade' => $dados['quantidade'],
                'ativo' => $dados['ativo'],
                'id' => $quartoId,
            ]);

            definir_flash('sucesso', 'Quarto atualizado com sucesso.');
            redirecionar('quartos.php');
        } catch (PDOException $erro) {
            error_log('Erro ao atualizar quarto: ' . $erro->getMessage());
            $erros['geral'] = 'Não foi possível atualizar o quarto. Tente novamente.';
        }
    }
}

$usuario = usuario_atual();
$flash = obter_flash();
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Editar quarto — HotelReserva (Admin)</title>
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
        <div class="navbar-end md:hidden"><a href="quartos.php" class="btn btn-ghost btn-sm">Quartos</a></div>
      </nav>
    </div>
  </header>
  <main id="conteudo-principal" class="container-hr">
    <div class="max-w-3xl mx-auto">
      <a href="quartos.php" class="text-blue-600 hover:underline text-sm mb-4 inline-block">&larr; Voltar para quartos</a>
      <div class="bg-white rounded-lg border border-gray-200 shadow-sm p-6 md:p-8">
        <h1 class="text-2xl font-bold text-gray-900 mb-2">Editar quarto</h1>
        <p class="text-gray-600 mb-6">As reservas já feitas mantêm o preço registrado no momento da reserva.</p>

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

        <form action="quarto-editar.php" method="post" novalidate>
          <input type="hidden" name="id" value="<?= $quartoId ?>" />
          <div class="grid grid-cols-1 md:grid-cols-2 gap-4 md:gap-6">
            <div class="form-control w-full md:col-span-2">
              <label for="nome" class="label"><span class="label-text font-medium text-gray-700">Nome do quarto <span class="text-red-600">*</span></span></label>
              <input type="text" id="nome" name="nome" class="input input-bordered w-full bg-white text-gray-900<?= isset($erros['nome']) ? ' input-error' : '' ?>" placeholder="Ex.: Quarto Deluxe" maxlength="100" required value="<?= e($dados['nome']) ?>"<?= isset($erros['nome']) ? ' aria-invalid="true"' : '' ?> />
              <label class="<?= isset($erros['nome']) ? 'label' : 'label hidden' ?>"><span class="label-text-alt text-red-600"><?= e($erros['nome'] ?? '') ?></span></label>
            </div>
            <div class="form-control w-full md:col-span-2">
              <label for="descricao" class="label"><span class="label-text font-medium text-gray-700">Descrição</span></label>
              <textarea id="descricao" name="descricao" class="textarea textarea-bordered w-full bg-white text-gray-900<?= isset($erros['descricao']) ? ' textarea-error' : '' ?>" rows="3" placeholder="Breve descrição do quarto, comodidades, etc."><?= e($dados['descricao']) ?></textarea>
              <label class="<?= isset($erros['descricao']) ? 'label' : 'label hidden' ?>"><span class="label-text-alt text-red-600"><?= e($erros['descricao'] ?? '') ?></span></label>
            </div>
            <div class="form-control w-full">
              <label for="capacidade" class="label"><span class="label-text font-medium text-gray-700">Capacidade (hóspedes) <span class="text-red-600">*</span></span></label>
              <input type="number" id="capacidade" name="capacidade" class="input input-bordered w-full bg-white text-gray-900<?= isset($erros['capacidade']) ? ' input-error' : '' ?>" min="1" required value="<?= (int) $dados['capacidade'] ?>"<?= isset($erros['capacidade']) ? ' aria-invalid="true"' : '' ?> />
              <label class="<?= isset($erros['capacidade']) ? 'label' : 'label hidden' ?>"><span class="label-text-alt text-red-600"><?= e($erros['capacidade'] ?? '') ?></span></label>
            </div>
            <div class="form-control w-full">
              <label for="preco" class="label"><span class="label-text font-medium text-gray-700">Preço por noite (R$) <span class="text-red-600">*</span></span></label>
              <input type="number" id="preco" name="preco" class="input input-bordered w-full bg-white text-gray-900<?= isset($erros['preco']) ? ' input-error' : '' ?>" min="0.01" step="0.01" placeholder="200.00" required value="<?= e($dados['preco']) ?>"<?= isset($erros['preco']) ? ' aria-invalid="true"' : '' ?> />
              <label class="<?= isset($erros['preco']) ? 'label' : 'label hidden' ?>"><span class="label-text-alt text-red-600"><?= e($erros['preco'] ?? '') ?></span></label>
            </div>
            <div class="form-control w-full">
              <label for="quantidade" class="label"><span class="label-text font-medium text-gray-700">Quantidade de unidades <span class="text-red-600">*</span></span></label>
              <input type="number" id="quantidade" name="quantidade" class="input input-bordered w-full bg-white text-gray-900<?= isset($erros['quantidade']) ? ' input-error' : '' ?>" min="1" required value="<?= (int) $dados['quantidade'] ?>"<?= isset($erros['quantidade']) ? ' aria-invalid="true"' : '' ?> />
              <label class="<?= isset($erros['quantidade']) ? 'label' : 'label hidden' ?>"><span class="label-text-alt text-red-600"><?= e($erros['quantidade'] ?? '') ?></span></label>
            </div>
            <div class="form-control w-full md:col-span-2">
              <label class="label cursor-pointer justify-start gap-3">
                <input type="checkbox" name="ativo" value="1" class="checkbox checkbox-primary"<?= !empty($dados['ativo']) ? ' checked' : '' ?> />
                <span class="label-text font-medium text-gray-700">Quarto ativo (disponível para reserva)</span>
              </label>
            </div>
          </div>
          <div class="mt-8 flex flex-col sm:flex-row gap-3">
            <button type="submit" class="btn btn-primary text-white">Salvar alterações</button>
            <a href="quartos.php" class="btn btn-outline">Cancelar</a>
          </div>
        </form>
      </div>
    </div>
  </main>
  <footer class="mt-10 border-t border-gray-200 bg-white">
    <div class="container-hr py-6 text-center text-sm text-gray-500"><p>&copy; 2026 HotelReserva. Todos os direitos reservados.</p></div>
  </footer>
</body>
</html>
