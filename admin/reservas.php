<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';

exigir_admin('../login.php');

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['acao'] ?? '') === 'cancelar') {
    $reservaId = (int) ($_POST['reserva_id'] ?? 0);
    $motivo = trim((string) ($_POST['motivo'] ?? ''));

    $resultado = cancelar_reserva($pdo, $reservaId, 0, true, $motivo);

    definir_flash(
        $resultado['ok'] ? 'sucesso' : 'erro',
        $resultado['ok'] ? 'Reserva cancelada com sucesso.' : (string) $resultado['erro']
    );
    redirecionar('reservas.php');
}

$usuario = usuario_atual();
$flash = obter_flash();

$reservas = $pdo->query(
    'SELECT r.*,
            u.nome AS usuario_nome,
            u.email AS usuario_email,
            q.nome AS quarto_nome
       FROM reservas r
      INNER JOIN usuarios u ON u.id = r.usuario_id
      INNER JOIN quartos q ON q.id = r.quarto_id
      ORDER BY r.checkin DESC, r.id DESC'
)->fetchAll();
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Administração de reservas — HotelReserva</title>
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
          <a href="quartos.php" class="text-gray-700 hover:text-blue-600">Quartos</a>
          <a href="reservas.php" class="text-blue-600 font-medium" aria-current="page">Reservas</a>
          <a href="../logout.php" class="btn btn-sm btn-outline btn-primary">Sair</a>
        </div>
        <div class="navbar-end md:hidden"><a href="index.php" class="btn btn-ghost btn-sm">Painel</a></div>
      </nav>
    </div>
  </header>
  <main id="conteudo-principal" class="container-hr">
    <h1 class="text-2xl md:text-3xl font-bold text-gray-900 mb-6">Administração de reservas</h1>

    <?php if ($flash): ?>
      <div class="alert alert-<?= $flash['tipo'] === 'sucesso' ? 'success' : 'error' ?> mb-6" role="status">
        <span><?= e($flash['mensagem']) ?></span>
      </div>
    <?php endif; ?>

    <?php if (!$reservas): ?>
      <div class="alert alert-info" role="status">
        <span>Nenhuma reserva cadastrada até o momento.</span>
      </div>
    <?php else: ?>
      <div class="bg-white rounded-lg border border-gray-200 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
          <table class="table">
            <thead>
              <tr class="bg-gray-50">
                <th class="text-gray-700">Viajante</th>
                <th class="text-gray-700">Quarto</th>
                <th class="text-gray-700">Período</th>
                <th class="text-gray-700">Valor</th>
                <th class="text-gray-700">Status</th>
                <th class="text-gray-700">Ações</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($reservas as $reserva): ?>
                <?php
                  $situacao = situacao_reserva($reserva);
                  $noites = calcular_noites((string) $reserva['checkin'], (string) $reserva['checkout']);
                  $cancelada = $reserva['status'] === 'cancelada';
                ?>
                <tr<?= $cancelada ? ' class="opacity-70"' : '' ?>>
                  <td>
                    <div class="font-medium text-gray-900"><?= e($reserva['usuario_nome']) ?></div>
                    <div class="text-sm text-gray-500"><?= e($reserva['usuario_email']) ?></div>
                  </td>
                  <td><?= e($reserva['quarto_nome']) ?></td>
                  <td>
                    <div><?= e(formatar_data($reserva['checkin'])) ?> – <?= e(formatar_data($reserva['checkout'])) ?></div>
                    <div class="text-sm text-gray-500"><?= $noites ?> <?= $noites === 1 ? 'noite' : 'noites' ?> • <?= (int) $reserva['hospedes'] ?> <?= (int) $reserva['hospedes'] === 1 ? 'hóspede' : 'hóspedes' ?></div>
                  </td>
                  <td><?= e(formatar_moeda($reserva['valor_total'])) ?></td>
                  <td><span class="<?= e($situacao['classe']) ?>"><?= e($situacao['rotulo']) ?></span></td>
                  <td>
                    <?php if (pode_cancelar_admin($reserva)): ?>
                      <form action="reservas.php" method="post" class="inline" onsubmit="return confirm('Cancelar esta reserva?');">
                        <input type="hidden" name="acao" value="cancelar" />
                        <input type="hidden" name="reserva_id" value="<?= (int) $reserva['id'] ?>" />
                        <button type="submit" class="btn btn-xs btn-outline btn-error">Cancelar</button>
                      </form>
                    <?php else: ?>
                      <span class="text-sm text-gray-400">—</span>
                    <?php endif; ?>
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
