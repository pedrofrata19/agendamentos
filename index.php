<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';

$usuario = usuario_atual();
$flash = obter_flash();

$checkin = trim((string) ($_GET['checkin'] ?? ''));
$checkout = trim((string) ($_GET['checkout'] ?? ''));
$hospedesTexto = trim((string) ($_GET['hospedes'] ?? ''));
$hospedes = (int) $hospedesTexto;

$buscaRealizada = isset($_GET['checkin']) || isset($_GET['checkout']) || isset($_GET['hospedes']);
$mostrarDisponibilidade = false;
$errosBusca = [];
$quartos = [];

if ($buscaRealizada) {
    if ($hospedesTexto === '' || $hospedes < 1) {
        $errosBusca['hospedes'] = 'Informe um número de hóspedes maior que zero.';
    }

    $errosBusca = array_merge($errosBusca, validar_periodo($checkin, $checkout));

    if (!$errosBusca) {
        $quartos = buscar_quartos($pdo, $checkin, $checkout, $hospedes);
        $mostrarDisponibilidade = true;
    }
} else {
    $quartos = buscar_quartos($pdo);
}

$hospedesReserva = $hospedes >= 1 ? $hospedes : 2;
$valorHospedes = $hospedesTexto !== '' ? $hospedesTexto : '2';

$infoResultados = 'Mostrando todos os quartos ativos. Informe as datas para ver a disponibilidade.';

if ($errosBusca) {
    $infoResultados = 'Corrija os dados da busca para ver os resultados.';
} elseif ($buscaRealizada) {
    $quantidade = count($quartos);
    $infoResultados = $quantidade . ' ' . ($quantidade === 1 ? 'quarto encontrado' : 'quartos encontrados')
        . ' para ' . formatar_data($checkin) . ' a ' . formatar_data($checkout)
        . ' • ' . $hospedes . ' ' . ($hospedes === 1 ? 'hóspede' : 'hóspedes');
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>HotelReserva — Buscar quartos</title>
  <!-- Tailwind CSS + FlyonUI (CDN) -->
  <link href="https://cdn.jsdelivr.net/npm/daisyui@4.12.14/dist/full.min.css" rel="stylesheet" type="text/css" />
  <script src="https://cdn.tailwindcss.com"></script>
  <script src="https://cdn.jsdelivr.net/npm/flyonui@1.3.0/flyonui.js"></script>
  <link rel="stylesheet" href="assets/css/style.css">
  <script src="assets/js/app.js" defer></script>
</head>
<body>
  <a class="skip-link" href="#conteudo-principal">Pular para o conteúdo principal</a>

  <!-- Header -->
  <header class="bg-white border-b border-gray-200">
    <div class="container-hr">
      <nav class="navbar px-0 min-h-[64px]" aria-label="Navegação principal">
        <div class="navbar-start">
          <a href="index.php" class="text-xl font-bold text-gray-900 no-underline" aria-label="HotelReserva - Ir para a página inicial">
            <span class="text-blue-600">Hotel</span>Reserva
          </a>
        </div>
        <div class="navbar-end gap-2">
          <!-- Desktop links -->
          <div class="hidden md:flex items-center gap-4">
            <a href="index.php" class="text-blue-600 font-medium" aria-current="page">Buscar</a>
            <?php if ($usuario): ?>
              <span class="text-sm text-gray-600">Olá, <?= e($usuario['nome']) ?></span>
              <?php if ($usuario['perfil'] === 'admin'): ?>
                <a href="admin/index.php" class="text-gray-700 hover:text-blue-600">Painel</a>
                <a href="admin/quartos.php" class="text-gray-700 hover:text-blue-600">Quartos</a>
                <a href="admin/reservas.php" class="text-gray-700 hover:text-blue-600">Reservas</a>
              <?php else: ?>
                <a href="minhas-reservas.php" class="text-gray-700 hover:text-blue-600">Minhas reservas</a>
              <?php endif; ?>
              <a href="logout.php" class="btn btn-sm btn-outline btn-primary">Sair</a>
            <?php else: ?>
              <a href="login.php" class="btn btn-sm btn-outline btn-primary">Entrar</a>
              <a href="cadastro.php" class="btn btn-sm btn-primary text-white">Criar conta</a>
            <?php endif; ?>
          </div>
          <!-- Mobile menu -->
          <div class="dropdown dropdown-end md:hidden">
            <button type="button" tabindex="0" class="btn btn-ghost btn-square" aria-label="Abrir menu" aria-expanded="false" id="btnMenuMobile">
              <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
              </svg>
            </button>
            <ul tabindex="0" class="dropdown-content menu bg-white rounded-box z-[10] w-56 p-2 shadow-lg border border-gray-200 mt-2">
              <li><a href="index.php" aria-current="page">Buscar</a></li>
              <?php if ($usuario): ?>
                <?php if ($usuario['perfil'] === 'admin'): ?>
                  <li><a href="admin/index.php">Painel</a></li>
                  <li><a href="admin/quartos.php">Quartos</a></li>
                  <li><a href="admin/reservas.php">Reservas</a></li>
                <?php else: ?>
                  <li><a href="minhas-reservas.php">Minhas reservas</a></li>
                <?php endif; ?>
                <li><a href="logout.php">Sair</a></li>
              <?php else: ?>
                <li><a href="login.php">Entrar</a></li>
                <li><a href="cadastro.php">Criar conta</a></li>
              <?php endif; ?>
            </ul>
          </div>
        </div>
      </nav>
    </div>
  </header>

  <main id="conteudo-principal" class="container-hr">
    <!-- Alerts area -->
    <div class="mb-4 space-y-2" aria-live="polite" aria-atomic="true">
      <?php if ($flash): ?>
        <div class="alert alert-<?= $flash['tipo'] === 'sucesso' ? 'success' : 'error' ?> shadow-sm" role="status">
          <span><?= e($flash['mensagem']) ?></span>
        </div>
      <?php endif; ?>
      <?php if ($errosBusca): ?>
        <div class="alert alert-error shadow-sm" role="alert">
          <ul class="list-disc list-inside text-sm space-y-1">
            <?php foreach ($errosBusca as $mensagem): ?>
              <li><?= e($mensagem) ?></li>
            <?php endforeach; ?>
          </ul>
        </div>
      <?php endif; ?>
    </div>

    <!-- Page title -->
    <section class="mb-6">
      <h1 class="text-2xl md:text-3xl font-bold text-gray-900">Buscar quartos</h1>
      <p class="mt-2 text-gray-600">Informe as datas e o número de hóspedes para ver os quartos disponíveis.</p>
    </section>

    <!-- Search form -->
    <section class="bg-white rounded-lg border border-gray-200 shadow-sm p-4 md:p-6 mb-8" aria-labelledby="titulo-busca">
      <h2 id="titulo-busca" class="sr-only">Formulário de busca de quartos</h2>
      <form id="form-busca" action="index.php" method="get" novalidate>
        <div class="grid grid-cols-1 md:grid-cols-4 gap-4 md:gap-6 items-end">
          <div class="form-control w-full">
            <label for="checkin" class="label">
              <span class="label-text font-medium text-gray-700">Check-in <span class="text-red-600" aria-hidden="true">*</span></span>
            </label>
            <input type="date" id="checkin" name="checkin" class="input input-bordered w-full bg-white text-gray-900<?= isset($errosBusca['checkin']) ? ' input-error' : '' ?>" required autocomplete="off" aria-describedby="help-checkin" value="<?= e($checkin) ?>"<?= isset($errosBusca['checkin']) ? ' aria-invalid="true"' : '' ?> />
            <label class="<?= isset($errosBusca['checkin']) ? 'label' : 'label hidden' ?>" id="help-checkin"><span class="label-text-alt text-red-600" id="err-checkin"><?= e($errosBusca['checkin'] ?? '') ?></span></label>
          </div>
          <div class="form-control w-full">
            <label for="checkout" class="label">
              <span class="label-text font-medium text-gray-700">Check-out <span class="text-red-600" aria-hidden="true">*</span></span>
            </label>
            <input type="date" id="checkout" name="checkout" class="input input-bordered w-full bg-white text-gray-900<?= isset($errosBusca['checkout']) ? ' input-error' : '' ?>" required autocomplete="off" aria-describedby="help-checkout" value="<?= e($checkout) ?>"<?= isset($errosBusca['checkout']) ? ' aria-invalid="true"' : '' ?> />
            <label class="<?= isset($errosBusca['checkout']) ? 'label' : 'label hidden' ?>" id="help-checkout"><span class="label-text-alt text-red-600" id="err-checkout"><?= e($errosBusca['checkout'] ?? '') ?></span></label>
          </div>
          <div class="form-control w-full">
            <label for="hospedes" class="label">
              <span class="label-text font-medium text-gray-700">Nº de hóspedes <span class="text-red-600" aria-hidden="true">*</span></span>
            </label>
            <input type="number" id="hospedes" name="hospedes" class="input input-bordered w-full bg-white text-gray-900<?= isset($errosBusca['hospedes']) ? ' input-error' : '' ?>" min="1" value="<?= e($valorHospedes) ?>" required autocomplete="off" aria-describedby="help-hospedes"<?= isset($errosBusca['hospedes']) ? ' aria-invalid="true"' : '' ?> />
            <label class="<?= isset($errosBusca['hospedes']) ? 'label' : 'label hidden' ?>" id="help-hospedes"><span class="label-text-alt text-red-600" id="err-hospedes"><?= e($errosBusca['hospedes'] ?? '') ?></span></label>
          </div>
          <div class="form-control w-full">
            <button type="submit" id="btn-buscar" class="btn btn-primary w-full text-white">
              <span id="btn-buscar-text">Buscar</span>
            </button>
          </div>
        </div>
      </form>
    </section>

    <!-- Results area -->
    <section aria-labelledby="titulo-resultados">
      <div class="flex items-center justify-between mb-4 flex-wrap gap-2">
        <h2 id="titulo-resultados" class="text-xl font-semibold text-gray-900">Resultados</h2>
        <p class="text-sm text-gray-500" id="info-resultados"><?= e($infoResultados) ?></p>
      </div>

      <?php if (!$quartos): ?>
        <div class="alert alert-info" role="status">
          <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" class="stroke-current shrink-0 w-6 h-6" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
          <span><?= $errosBusca ? 'Corrija os dados da busca para ver os quartos disponíveis.' : 'Nenhum quarto encontrado para os critérios informados.' ?></span>
        </div>
      <?php else: ?>
        <div id="lista-resultados" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4 md:gap-6">
          <?php foreach ($quartos as $quarto): ?>
            <?php
              $disponivel = true;
              if ($mostrarDisponibilidade) {
                  $disponivel = (int) ($quarto['unidades_livres'] ?? 0) > 0;
              }

              $linkReserva = 'reserva.php?' . http_build_query([
                  'quarto' => (int) $quarto['id'],
                  'checkin' => $checkin,
                  'checkout' => $checkout,
                  'hospedes' => min($hospedesReserva, (int) $quarto['capacidade']),
              ]);
            ?>
            <article class="card bg-white border border-gray-200 shadow-sm">
              <figure class="h-44 overflow-hidden bg-gray-200">
                <img src="<?= e(imagem_quarto($quarto)) ?>" alt="<?= e($quarto['nome']) ?>" class="w-full h-full object-cover" loading="lazy" />
              </figure>
              <div class="card-body p-4 md:p-5">
                <h3 class="card-title text-lg text-gray-900"><?= e($quarto['nome']) ?></h3>
                <p class="text-sm text-gray-600"><?= e($quarto['descricao'] ?: 'Acomodação confortável para sua estadia.') ?></p>
                <div class="mt-2 space-y-1 text-sm text-gray-700">
                  <p><span class="font-medium">Capacidade:</span> <?= (int) $quarto['capacidade'] ?> <?= (int) $quarto['capacidade'] === 1 ? 'hóspede' : 'hóspedes' ?></p>
                  <p><span class="font-medium">Preço:</span> <?= e(formatar_moeda($quarto['preco'])) ?> / noite</p>
                </div>
                <?php if ($mostrarDisponibilidade): ?>
                  <div class="mt-3">
                    <?php if ($disponivel): ?>
                      <span class="badge badge-success gap-1 text-white">
                        <span aria-hidden="true">●</span> Disponível
                      </span>
                    <?php else: ?>
                      <span class="badge badge-error gap-1 text-white">
                        <span aria-hidden="true">○</span> Esgotado no período
                      </span>
                    <?php endif; ?>
                  </div>
                <?php endif; ?>
                <div class="card-actions mt-4">
                  <?php if ($disponivel): ?>
                    <a href="<?= e($linkReserva) ?>" class="btn btn-primary btn-sm w-full text-white" id="btn-reservar-<?= (int) $quarto['id'] ?>">Reservar</a>
                  <?php else: ?>
                    <button type="button" class="btn btn-sm w-full font-semibold cursor-not-allowed" disabled aria-disabled="true" title="Indisponível para o período selecionado" style="background-color:#374151 !important; color:#ffffff !important; border:2px solid #374151 !important; opacity:1 !important;">
                      Reservar (indisponível)
                    </button>
                  <?php endif; ?>
                </div>
              </div>
            </article>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </section>
  </main>

  <footer class="mt-10 border-t border-gray-200 bg-white">
    <div class="container-hr py-6 text-center text-sm text-gray-500">
      <p>&copy; 2026 HotelReserva. Todos os direitos reservados.</p>
    </div>
  </footer>
</body>
</html>
