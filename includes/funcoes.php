<?php
declare(strict_types=1);

/**
 * Funções pequenas e reutilizáveis.
 */

/** Escapa texto para exibição segura em HTML. */
function e($valor): string
{
    return htmlspecialchars((string) $valor, ENT_QUOTES, 'UTF-8');
}

/** Valida um endereço de e-mail. */
function validar_email(string $email): bool
{
    return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
}

/** Lê um campo de POST já sem espaços nas extremidades. */
function campo_post(string $nome): string
{
    return trim((string) ($_POST[$nome] ?? ''));
}

/** Gera um token aleatório para recuperação de senha. */
function gerar_token(int $bytes = 32): string
{
    return bin2hex(random_bytes($bytes));
}

/** Redireciona e encerra a execução. */
function redirecionar(string $url): void
{
    header('Location: ' . $url);
    exit;
}

/** Retorna a URL pública do projeto, sem barra no final. */
function url_app(string $caminho = ''): string
{
    return APP_URL . ($caminho !== '' ? '/' . ltrim($caminho, '/') : '');
}

/* -------------------------------------------------------------------------
 * Datas
 * ---------------------------------------------------------------------- */

/** Converte uma data no formato Y-m-d em DateTimeImmutable, ou null se inválida. */
function data_valida(?string $data): ?DateTimeImmutable
{
    if (!is_string($data) || $data === '') {
        return null;
    }

    $dt = DateTimeImmutable::createFromFormat('!Y-m-d', $data);

    if (!$dt || $dt->format('Y-m-d') !== $data) {
        return null;
    }

    return $dt;
}

/** Data de hoje (meia-noite). */
function hoje(): DateTimeImmutable
{
    return new DateTimeImmutable('today');
}

/** Formata uma data Y-m-d para o padrão brasileiro d/m/Y. */
function formatar_data(?string $data): string
{
    $dt = data_valida($data);

    return $dt ? $dt->format('d/m/Y') : '—';
}

/** Formata um valor numérico como moeda brasileira. */
function formatar_moeda($valor): string
{
    return 'R$ ' . number_format((float) $valor, 2, ',', '.');
}

/** Calcula a quantidade de noites entre duas datas Y-m-d. */
function calcular_noites(string $checkin, string $checkout): int
{
    $entrada = data_valida($checkin);
    $saida = data_valida($checkout);

    if (!$entrada || !$saida) {
        return 0;
    }

    return (int) $entrada->diff($saida)->days;
}

/**
 * Valida um período de check-in/check-out.
 * Retorna um array de erros por campo (vazio quando está tudo certo).
 */
function validar_periodo(?string $checkin, ?string $checkout, bool $exigirFuturo = true): array
{
    $erros = [];
    $entrada = data_valida($checkin);
    $saida = data_valida($checkout);

    if (!$entrada) {
        $erros['checkin'] = 'Informe uma data de check-in válida.';
    } elseif ($exigirFuturo && $entrada < hoje()) {
        $erros['checkin'] = 'O check-in não pode ser no passado.';
    }

    if (!$saida) {
        $erros['checkout'] = 'Informe uma data de check-out válida.';
    } elseif ($entrada && $saida <= $entrada) {
        $erros['checkout'] = 'O check-out deve ser depois do check-in.';
    }

    return $erros;
}

/* -------------------------------------------------------------------------
 * Quartos e disponibilidade
 * ---------------------------------------------------------------------- */

/** Imagem de exibição do quarto (usa um padrão quando não há imagem cadastrada). */
function imagem_quarto(array $quarto): string
{
    $imagem = trim((string) ($quarto['imagem'] ?? ''));

    if ($imagem !== '') {
        return $imagem;
    }

    $padroes = [
        'https://images.unsplash.com/photo-1631049307264-da0ec9d70304?auto=format&fit=crop&w=800&q=80',
        'https://images.unsplash.com/photo-1590490360182-c33d57733427?auto=format&fit=crop&w=800&q=80',
        'https://images.unsplash.com/photo-1611892440504-42a792e24d32?auto=format&fit=crop&w=800&q=80',
    ];

    return $padroes[((int) ($quarto['id'] ?? 0)) % count($padroes)];
}

/** Conta as reservas confirmadas que se sobrepõem ao período informado. */
function reservas_sobrepostas(PDO $pdo, int $quartoId, string $checkin, string $checkout): int
{
    $stmt = $pdo->prepare(
        "SELECT COUNT(*)
           FROM reservas
          WHERE quarto_id = :quarto_id
            AND status = 'confirmada'
            AND checkin < :checkout
            AND checkout > :checkin"
    );
    $stmt->execute([
        'quarto_id' => $quartoId,
        'checkin' => $checkin,
        'checkout' => $checkout,
    ]);

    return (int) $stmt->fetchColumn();
}

/** Lista quartos ativos. Com período, inclui a quantidade de unidades livres. */
function buscar_quartos(PDO $pdo, ?string $checkin = null, ?string $checkout = null, int $hospedes = 0): array
{
    $comPeriodo = $checkin !== null && $checkout !== null;
    $parametros = [];

    $sql = 'SELECT q.*';

    if ($comPeriodo) {
        $sql .= ', q.quantidade - COALESCE(r.reservadas, 0) AS unidades_livres';
    }

    $sql .= ' FROM quartos q';

    if ($comPeriodo) {
        $sql .= " LEFT JOIN (
                    SELECT quarto_id, COUNT(*) AS reservadas
                      FROM reservas
                     WHERE status = 'confirmada'
                       AND checkin < :checkout
                       AND checkout > :checkin
                     GROUP BY quarto_id
                  ) r ON r.quarto_id = q.id";
        $parametros['checkin'] = $checkin;
        $parametros['checkout'] = $checkout;
    }

    $sql .= ' WHERE q.ativo = 1';

    if ($hospedes > 0) {
        $sql .= ' AND q.capacidade >= :hospedes';
        $parametros['hospedes'] = $hospedes;
    }

    $sql .= ' ORDER BY q.nome';

    $stmt = $pdo->prepare($sql);
    $stmt->execute($parametros);

    return $stmt->fetchAll();
}

/** Indica se o quarto ainda tem unidade livre no período. */
function quarto_disponivel(PDO $pdo, array $quarto, string $checkin, string $checkout): bool
{
    $ocupadas = reservas_sobrepostas($pdo, (int) $quarto['id'], $checkin, $checkout);

    return $ocupadas < (int) $quarto['quantidade'];
}

/* -------------------------------------------------------------------------
 * Reservas
 * ---------------------------------------------------------------------- */

/** Rótulo e classe do badge de situação da reserva (derivados das datas). */
function situacao_reserva(array $reserva): array
{
    if (($reserva['status'] ?? '') === 'cancelada') {
        return ['rotulo' => 'Cancelada', 'classe' => 'badge bg-gray-500 text-white border-gray-500'];
    }

    $entrada = data_valida((string) ($reserva['checkin'] ?? ''));
    $saida = data_valida((string) ($reserva['checkout'] ?? ''));
    $hoje = hoje();

    if ($saida && $saida < $hoje) {
        return ['rotulo' => 'Concluída', 'classe' => 'badge bg-gray-500 text-white border-gray-500'];
    }

    if ($entrada && $saida && $entrada <= $hoje && $hoje < $saida) {
        return ['rotulo' => 'Em andamento', 'classe' => 'badge badge-info text-white'];
    }

    return ['rotulo' => 'Confirmada', 'classe' => 'badge badge-success text-white'];
}

/** O cliente pode cancelar a própria reserva? */
function pode_cancelar_cliente(array $reserva): bool
{
    $entrada = data_valida((string) ($reserva['checkin'] ?? ''));

    return ($reserva['status'] ?? '') === 'confirmada'
        && $entrada !== null
        && $entrada >= hoje();
}

/** O administrador pode cancelar a reserva? */
function pode_cancelar_admin(array $reserva): bool
{
    $saida = data_valida((string) ($reserva['checkout'] ?? ''));

    return ($reserva['status'] ?? '') === 'confirmada'
        && $saida !== null
        && $saida >= hoje();
}

/**
 * Cancela uma reserva respeitando as regras de negócio.
 * $admin = false exige que a reserva seja do usuário e antes do check-in.
 * Retorna ['ok' => bool, 'erro' => string|null].
 */
function cancelar_reserva(PDO $pdo, int $reservaId, int $usuarioId, bool $admin, ?string $motivo = null): array
{
    $stmt = $pdo->prepare('SELECT * FROM reservas WHERE id = :id LIMIT 1');
    $stmt->execute(['id' => $reservaId]);
    $reserva = $stmt->fetch();

    if (!$reserva) {
        return ['ok' => false, 'erro' => 'Reserva não encontrada.'];
    }

    if (!$admin && (int) $reserva['usuario_id'] !== $usuarioId) {
        return ['ok' => false, 'erro' => 'Você não pode cancelar esta reserva.'];
    }

    if (($reserva['status'] ?? '') !== 'confirmada') {
        return ['ok' => false, 'erro' => 'Somente reservas confirmadas podem ser canceladas.'];
    }

    $hoje = hoje();
    $entrada = data_valida((string) $reserva['checkin']);
    $saida = data_valida((string) $reserva['checkout']);

    if ($admin) {
        if (!$saida || $saida < $hoje) {
            return ['ok' => false, 'erro' => 'Reservas concluídas não podem ser canceladas.'];
        }
    } elseif (!$entrada || $entrada < $hoje) {
        return ['ok' => false, 'erro' => 'O prazo para cancelar esta reserva já passou.'];
    }

    $motivo = trim((string) $motivo);

    if ($motivo !== '' && mb_strlen($motivo) > 255) {
        $motivo = mb_substr($motivo, 0, 255);
    }

    $sql = "UPDATE reservas
               SET status = 'cancelada',
                   cancelada_em = NOW(),
                   cancelada_por = :por,
                   motivo_cancelamento = :motivo
             WHERE id = :id
               AND status = 'confirmada'";

    $parametros = [
        'id' => $reservaId,
        'por' => $admin ? 'admin' : 'cliente',
        'motivo' => $motivo !== '' ? $motivo : null,
    ];

    if ($admin) {
        $sql .= ' AND checkout >= CURDATE()';
    } else {
        $sql .= ' AND usuario_id = :usuario_id AND checkin >= CURDATE()';
        $parametros['usuario_id'] = $usuarioId;
    }

    $stmt = $pdo->prepare($sql);
    $stmt->execute($parametros);

    if ($stmt->rowCount() < 1) {
        return ['ok' => false, 'erro' => 'Não foi possível cancelar a reserva. Atualize a página e tente novamente.'];
    }

    return ['ok' => true, 'erro' => null];
}

/* -------------------------------------------------------------------------
 * Administração de quartos
 * ---------------------------------------------------------------------- */

/**
 * Valida os dados do formulário de quarto.
 * Retorna ['dados' => array, 'erros' => array].
 */
function validar_dados_quarto(array $post): array
{
    $dados = [
        'nome' => trim((string) ($post['nome'] ?? '')),
        'descricao' => trim((string) ($post['descricao'] ?? '')),
        'capacidade' => (int) ($post['capacidade'] ?? 0),
        'preco' => str_replace(',', '.', trim((string) ($post['preco'] ?? ''))),
        'quantidade' => (int) ($post['quantidade'] ?? 0),
        'ativo' => !empty($post['ativo']) ? 1 : 0,
    ];

    $erros = [];

    if ($dados['nome'] === '') {
        $erros['nome'] = 'Informe o nome do quarto.';
    } elseif (mb_strlen($dados['nome']) > 100) {
        $erros['nome'] = 'O nome deve ter no máximo 100 caracteres.';
    }

    if ($dados['descricao'] !== '' && mb_strlen($dados['descricao']) > 5000) {
        $erros['descricao'] = 'A descrição é muito longa.';
    }

    if ($dados['capacidade'] < 1) {
        $erros['capacidade'] = 'A capacidade deve ser pelo menos 1 hóspede.';
    }

    if ($dados['preco'] === '' || !is_numeric($dados['preco']) || (float) $dados['preco'] <= 0) {
        $erros['preco'] = 'Informe um preço por noite maior que zero.';
    }

    if ($dados['quantidade'] < 1) {
        $erros['quantidade'] = 'Informe ao menos 1 unidade.';
    }

    return ['dados' => $dados, 'erros' => $erros];
}
