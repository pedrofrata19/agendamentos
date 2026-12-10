<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';

exigir_login();

$usuario = usuario_atual();

if (($usuario['perfil'] ?? '') === 'admin') {
    redirecionar('admin/reservas.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['acao'] ?? '') === 'cancelar') {
    $reservaId = (int) ($_POST['reserva_id'] ?? 0);
    $motivo = trim((string) ($_POST['motivo'] ?? ''));

    $resultado = cancelar_reserva($pdo, $reservaId, (int) $usuario['id'], false, $motivo);

    definir_flash(
        $resultado['ok'] ? 'sucesso' : 'erro',
        $resultado['ok'] ? 'Reserva cancelada com sucesso.' : (string) $resultado['erro']
    );
    redirecionar('minhas-reservas.php');
}

$flash = obter_flash();

$stmt = $pdo->prepare(
    'SELECT r.*, q.nome AS quarto_nome, q.descricao AS quarto_descricao
       FROM reservas r
      INNER JOIN quartos q ON q.id = r.quarto_id
      WHERE r.usuario_id = :usuario_id
      ORDER BY r.checkin DESC, r.id DESC'
);
$stmt->execute(['usuario_id' => (int) $usuario['id']]);
$reservas = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Minhas reservas — HotelReserva</title>
  <link href="https://cdn.jsdelivr.net/npm/daisyui@4.12.14/dist/full.min.css" rel="stylesheet" type="text/css" />
  <script src="https://cdn.tailwindcss.com"></script>
  <script src="https://cdn.jsdelivr.net/npm/flyonui@1.3.0/flyonui.js"></script>
  <link rel="stylesheet" href="assets/css/style.css">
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
          <span class="text-sm text-gray-600">Olá, <?= e($usuario['nome']) ?></span>
          <a href="index.php" class="text-gray-700 hover:text-blue-600">Buscar</a>
          <a href="minhas-reservas.php" class="text-blue-600 font-medium" aria-current="page">Minhas reservas</a>
          <a href="logout.php" class="btn btn-sm btn-outline btn-primary">Sair</a>
        </div>
        <div class="navbar-end md:hidden">
          <div class="dropdown dropdown-end">
            <button type="button" tabindex="0" class="btn btn-ghost btn-sm">Menu</button>
            <ul tabindex="0" class="dropdown-content menu bg-white rounded-box z-[10] w-52 p-2 shadow-lg border border-gray-200 mt-2">
              <li><a href="index.php">Buscar</a></li>
              <li><a href="minhas-reservas.php" aria-current="page">Minhas reservas</a></li>
              <li><a href="logout.php">Sair</a></li>
            </ul>
          </div>
        </div>
      </nav>
    </div>
  </header>
  <main id="conteudo-principal" class="container-hr">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-6">
      <div>
        <h1 class="text-2xl md:text-3xl font-bold text-gray-900">Minhas reservas</h1>
        <p class="text-gray-600 mt-1">Acompanhe e gerencie suas reservas.</p>
      </div>
      <a href="index.php" class="btn btn-primary text-white w-full sm:w-auto">Nova busca</a>
    </div>

    <?php if ($flash): ?>
      <div class="alert alert-<?= $flash['tipo'] === 'sucesso' ? 'success' : 'error' ?> mb-6" role="status">
        <span><?= e($flash['mensagem']) ?></span>
      </div>
    <?php endif; ?>

    <?php if (!$reservas): ?>
      <div class="alert alert-info" role="status">
        <span>Você ainda não tem reservas. <a href="index.php" class="link link-primary">Buscar quartos</a>.</span>
      </div>
    <?php else: ?>
      <div class="space-y-4">
        <?php foreach ($reservas as $reserva): ?>
          <?php
            $situacao = situacao_reserva($reserva);
            $noites = calcular_noites((string) $reserva['checkin'], (string) $reserva['checkout']);
            $cancelada = $reserva['status'] === 'cancelada';
          ?>
          <article class="bg-white rounded-lg border border-gray-200 shadow-sm p-4 md:p-6<?= $cancelada ? ' opacity-75' : '' ?>">
            <div class="flex flex-col md:flex-row md:items-start md:justify-between gap-4">
              <div>
                <div class="flex items-center gap-2 flex-wrap mb-2">
                  <h2 class="text-lg font-semibold text-gray-900"><?= e($reserva['quarto_nome']) ?></h2>
                  <span class="<?= e($situacao['classe']) ?>"><?= e($situacao['rotulo']) ?></span>
                  <span class="text-xs text-gray-500">Reserva #<?= (int) $reserva['id'] ?></span>
                </div>
                <p class="text-sm text-gray-600">
                  <?= e(formatar_data($reserva['checkin'])) ?> a <?= e(formatar_data($reserva['checkout'])) ?>
                  (<?= $noites ?> <?= $noites === 1 ? 'noite' : 'noites' ?>)
                  • <?= (int) $reserva['hospedes'] ?> <?= (int) $reserva['hospedes'] === 1 ? 'hóspede' : 'hóspedes' ?>
                </p>
                <p class="text-lg font-bold text-gray-900 mt-2"><?= e(formatar_moeda($reserva['valor_total'])) ?></p>
                <p class="text-sm text-gray-500"><?= e(formatar_moeda($reserva['preco_noite'])) ?> por noite</p>
                <?php if ($cancelada): ?>
                  <p class="text-sm text-gray-500 mt-2">
                    Cancelada em <?= e(!empty($reserva['cancelada_em']) ? date('d/m/Y H:i', strtotime((string) $reserva['cancelada_em'])) : '—') ?>
                    <?php if (!empty($reserva['motivo_cancelamento'])): ?>
                      — motivo: <?= e($reserva['motivo_cancelamento']) ?>
                    <?php endif; ?>
                  </p>
                <?php endif; ?>
              </div>
              <?php if (pode_cancelar_cliente($reserva)): ?>
                <div class="flex-shrink-0">
                  <form action="minhas-reservas.php" method="post" onsubmit="return confirm('Deseja cancelar esta reserva?');">
                    <input type="hidden" name="acao" value="cancelar" />
                    <input type="hidden" name="reserva_id" value="<?= (int) $reserva['id'] ?>" />
                    <button type="submit" class="btn btn-outline btn-error btn-sm w-full md:w-auto">Cancelar reserva</button>
                  </form>
                </div>
              <?php endif; ?>
            </div>
          </article>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </main>
  <footer class="mt-10 border-t border-gray-200 bg-white">
    <div class="container-hr py-6 text-center text-sm text-gray-500"><p>&copy; 2026 HotelReserva. Todos os direitos reservados.</p></div>
  </footer>
</body>
</html>
