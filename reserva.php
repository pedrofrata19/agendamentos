<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';

exigir_viajante();

$usuario = usuario_atual();
$flash = obter_flash();

$quartoId = (int) ($_POST['quarto'] ?? $_GET['quarto'] ?? 0);
$checkin = trim((string) ($_POST['checkin'] ?? $_GET['checkin'] ?? ''));
$checkout = trim((string) ($_POST['checkout'] ?? $_GET['checkout'] ?? ''));
$hospedesTexto = trim((string) ($_POST['hospedes'] ?? $_GET['hospedes'] ?? ''));
$hospedes = (int) $hospedesTexto;
$confirmar = $_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['acao'] ?? '') === 'confirmar';

$stmt = $pdo->prepare('SELECT * FROM quartos WHERE id = :id LIMIT 1');
$stmt->execute(['id' => $quartoId]);
$quarto = $stmt->fetch();

if (!$quarto || !(int) $quarto['ativo']) {
    definir_flash('erro', 'Quarto não encontrado ou indisponível para reserva.');
    redirecionar('index.php');
}

$capacidade = (int) $quarto['capacidade'];
$erros = [];
$validar = $checkin !== '' || $checkout !== '' || $confirmar;

if ($validar) {
    $erros = validar_periodo($checkin, $checkout);

    if ($hospedes < 1) {
        $erros['hospedes'] = 'Informe ao menos 1 hóspede.';
    } elseif ($hospedes > $capacidade) {
        $erros['hospedes'] = 'Este quarto acomoda no máximo ' . $capacidade . ' ' . ($capacidade === 1 ? 'hóspede' : 'hóspedes') . '.';
    }
}

if ($confirmar && !$erros) {
    try {
        $pdo->beginTransaction();

        // Bloqueia o quarto para evitar duas reservas simultâneas na última unidade.
        $stmt = $pdo->prepare(
            'SELECT id, nome, capacidade, preco, quantidade, ativo
               FROM quartos
              WHERE id = :id
              FOR UPDATE'
        );
        $stmt->execute(['id' => $quartoId]);
        $quartoBloqueado = $stmt->fetch();

        if (!$quartoBloqueado || !(int) $quartoBloqueado['ativo']) {
            throw new RuntimeException('Este quarto não está disponível para reserva.');
        }

        if ((int) $quartoBloqueado['capacidade'] < $hospedes) {
            throw new RuntimeException('O número de hóspedes excede a capacidade do quarto.');
        }

        $ocupadas = reservas_sobrepostas($pdo, $quartoId, $checkin, $checkout);

        if ($ocupadas >= (int) $quartoBloqueado['quantidade']) {
            throw new RuntimeException('Este quarto esgotou para o período escolhido. Escolha outras datas.');
        }

        $noites = calcular_noites($checkin, $checkout);
        $precoNoite = (float) $quartoBloqueado['preco'];
        $valorTotal = round($noites * $precoNoite, 2);

        $stmt = $pdo->prepare(
            "INSERT INTO reservas
                (usuario_id, quarto_id, preco_noite, checkin, checkout, hospedes, valor_total, status)
             VALUES
                (:usuario_id, :quarto_id, :preco_noite, :checkin, :checkout, :hospedes, :valor_total, 'confirmada')"
        );
        $stmt->execute([
            'usuario_id' => (int) $usuario['id'],
            'quarto_id' => $quartoId,
            'preco_noite' => number_format($precoNoite, 2, '.', ''),
            'checkin' => $checkin,
            'checkout' => $checkout,
            'hospedes' => $hospedes,
            'valor_total' => number_format($valorTotal, 2, '.', ''),
        ]);

        $pdo->commit();

        definir_flash(
            'sucesso',
            'Reserva confirmada: ' . $quartoBloqueado['nome'] . ' de ' . formatar_data($checkin) . ' a ' . formatar_data($checkout) . '.'
        );
        redirecionar('minhas-reservas.php');
    } catch (RuntimeException $erro) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        definir_flash('erro', $erro->getMessage());
        redirecionar('reserva.php?' . http_build_query([
            'quarto' => $quartoId,
            'checkin' => $checkin,
            'checkout' => $checkout,
            'hospedes' => $hospedes,
        ]));
    } catch (PDOException $erro) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        error_log('Erro ao criar reserva: ' . $erro->getMessage());
        definir_flash('erro', 'Não foi possível concluir a reserva. Tente novamente.');
        redirecionar('reserva.php?' . http_build_query([
            'quarto' => $quartoId,
            'checkin' => $checkin,
            'checkout' => $checkout,
            'hospedes' => $hospedes,
        ]));
    }
}

$mostrarResumo = $validar && !$erros;
$disponivel = null;

if ($mostrarResumo) {
    $disponivel = quarto_disponivel($pdo, $quarto, $checkin, $checkout);
}

$noites = $mostrarResumo ? calcular_noites($checkin, $checkout) : 0;
$valorTotal = $mostrarResumo ? $noites * (float) $quarto['preco'] : 0.0;
$hospedesPadrao = $hospedes >= 1 ? $hospedes : min(2, $capacidade);
$valorHospedes = $hospedesTexto !== '' ? $hospedesTexto : (string) $hospedesPadrao;
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Confirmar reserva — HotelReserva</title>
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
          <a href="index.php" class="text-gray-700 hover:text-blue-600">Buscar</a>
          <a href="minhas-reservas.php" class="text-gray-700 hover:text-blue-600">Minhas reservas</a>
          <a href="logout.php" class="btn btn-sm btn-outline btn-primary">Sair</a>
        </div>
        <div class="navbar-end md:hidden"><a href="minhas-reservas.php" class="btn btn-ghost btn-sm">Reservas</a></div>
      </nav>
    </div>
  </header>
  <main id="conteudo-principal" class="container-hr">
    <div class="max-w-2xl mx-auto mt-4 md:mt-8">
      <a href="index.php" class="text-blue-600 hover:underline text-sm mb-4 inline-block">&larr; Voltar para busca</a>
      <div class="bg-white rounded-lg border border-gray-200 shadow-sm p-6 md:p-8">
        <h1 class="text-2xl font-bold text-gray-900 mb-6">Confirmar reserva</h1>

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

        <div class="p-4 bg-gray-50 rounded-lg border border-gray-200 mb-6">
          <h2 class="font-semibold text-gray-900 text-lg"><?= e($quarto['nome']) ?></h2>
          <p class="text-sm text-gray-600 mt-1"><?= e($quarto['descricao'] ?: 'Acomodação confortável para sua estadia.') ?></p>
          <p class="text-sm text-gray-600 mt-2">Capacidade: <?= $capacidade ?> <?= $capacidade === 1 ? 'hóspede' : 'hóspedes' ?> • <?= e(formatar_moeda($quarto['preco'])) ?> por noite</p>
        </div>

        <?php if ($mostrarResumo): ?>
          <div class="space-y-4 text-gray-700">
            <dl class="grid grid-cols-1 sm:grid-cols-2 gap-4">
              <div><dt class="text-sm text-gray-500">Check-in</dt><dd class="font-medium text-gray-900"><?= e(formatar_data($checkin)) ?></dd></div>
              <div><dt class="text-sm text-gray-500">Check-out</dt><dd class="font-medium text-gray-900"><?= e(formatar_data($checkout)) ?></dd></div>
              <div><dt class="text-sm text-gray-500">Hóspedes</dt><dd class="font-medium text-gray-900"><?= $hospedes ?></dd></div>
              <div><dt class="text-sm text-gray-500">Noites</dt><dd class="font-medium text-gray-900"><?= $noites ?></dd></div>
            </dl>
            <div class="pt-4 border-t border-gray-200">
              <p class="text-sm text-gray-500">Valor total</p>
              <p class="text-3xl font-bold text-gray-900"><?= e(formatar_moeda($valorTotal)) ?></p>
              <p class="text-sm text-gray-500 mt-1"><?= e(formatar_moeda($quarto['preco'])) ?> por noite</p>
            </div>
          </div>

          <?php if ($disponivel): ?>
            <div class="mt-8 flex flex-col sm:flex-row gap-3">
              <form action="reserva.php" method="post" class="flex-1">
                <input type="hidden" name="acao" value="confirmar" />
                <input type="hidden" name="quarto" value="<?= $quartoId ?>" />
                <input type="hidden" name="checkin" value="<?= e($checkin) ?>" />
                <input type="hidden" name="checkout" value="<?= e($checkout) ?>" />
                <input type="hidden" name="hospedes" value="<?= $hospedes ?>" />
                <button type="submit" class="btn btn-primary w-full text-white">Confirmar reserva</button>
              </form>
              <a href="index.php" class="btn btn-outline w-full sm:w-auto">Voltar</a>
            </div>
          <?php else: ?>
            <div class="alert alert-warning mt-6" role="alert">
              <span>Este quarto está esgotado para o período escolhido. Volte à busca e selecione outras datas.</span>
            </div>
            <div class="mt-4">
              <a href="index.php" class="btn btn-outline">Voltar para busca</a>
            </div>
          <?php endif; ?>
        <?php else: ?>
          <p class="text-gray-600 mb-4">Escolha as datas e a quantidade de hóspedes para continuar.</p>
          <form action="reserva.php" method="get" novalidate>
            <input type="hidden" name="quarto" value="<?= $quartoId ?>" />
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4 md:gap-6 items-end">
              <div class="form-control w-full">
                <label for="checkin" class="label">
                  <span class="label-text font-medium text-gray-700">Check-in <span class="text-red-600" aria-hidden="true">*</span></span>
                </label>
                <input type="date" id="checkin" name="checkin" class="input input-bordered w-full bg-white text-gray-900<?= isset($erros['checkin']) ? ' input-error' : '' ?>" required autocomplete="off" aria-describedby="help-checkin" value="<?= e($checkin) ?>"<?= isset($erros['checkin']) ? ' aria-invalid="true"' : '' ?> />
                <label class="<?= isset($erros['checkin']) ? 'label' : 'label hidden' ?>" id="help-checkin"><span class="label-text-alt text-red-600" id="err-checkin"><?= e($erros['checkin'] ?? '') ?></span></label>
              </div>
              <div class="form-control w-full">
                <label for="checkout" class="label">
                  <span class="label-text font-medium text-gray-700">Check-out <span class="text-red-600" aria-hidden="true">*</span></span>
                </label>
                <input type="date" id="checkout" name="checkout" class="input input-bordered w-full bg-white text-gray-900<?= isset($erros['checkout']) ? ' input-error' : '' ?>" required autocomplete="off" aria-describedby="help-checkout" value="<?= e($checkout) ?>"<?= isset($erros['checkout']) ? ' aria-invalid="true"' : '' ?> />
                <label class="<?= isset($erros['checkout']) ? 'label' : 'label hidden' ?>" id="help-checkout"><span class="label-text-alt text-red-600" id="err-checkout"><?= e($erros['checkout'] ?? '') ?></span></label>
              </div>
              <div class="form-control w-full">
                <label for="hospedes" class="label">
                  <span class="label-text font-medium text-gray-700">Hóspedes <span class="text-red-600" aria-hidden="true">*</span></span>
                </label>
                <input type="number" id="hospedes" name="hospedes" class="input input-bordered w-full bg-white text-gray-900<?= isset($erros['hospedes']) ? ' input-error' : '' ?>" min="1" max="<?= $capacidade ?>" value="<?= e($valorHospedes) ?>" required autocomplete="off" aria-describedby="help-hospedes"<?= isset($erros['hospedes']) ? ' aria-invalid="true"' : '' ?> />
                <label class="<?= isset($erros['hospedes']) ? 'label' : 'label hidden' ?>" id="help-hospedes"><span class="label-text-alt text-red-600" id="err-hospedes"><?= e($erros['hospedes'] ?? '') ?></span></label>
              </div>
            </div>
            <div class="mt-6 flex flex-col sm:flex-row gap-3">
              <button type="submit" class="btn btn-primary text-white">Ver valor da reserva</button>
              <a href="index.php" class="btn btn-outline">Cancelar</a>
            </div>
          </form>
        <?php endif; ?>
      </div>
    </div>
  </main>
  <footer class="mt-10 border-t border-gray-200 bg-white">
    <div class="container-hr py-6 text-center text-sm text-gray-500"><p>&copy; 2026 HotelReserva. Todos os direitos reservados.</p></div>
  </footer>
</body>
</html>
