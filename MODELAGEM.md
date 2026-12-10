# MODELAGEM.md — HotelReserva

Documento de modelagem de dados do MVP. Registra as decisões tomadas para o banco
`controle` e serve de referência para a implementação das telas de cliente e admin.

- **Versão:** 2026-12-09
- **Banco:** MySQL/MariaDB — `controle`
- **Arquivo de instalação nova:** `sql/schema.sql`
- **Arquivo de migração do banco antigo:** `sql/migracao-2026-12-09.sql`

---

## 1. Escopo

O sistema tem duas áreas:

- **Cliente (viajante):** buscar/filtrar quartos, listar quartos, reservar, ver as
  próprias reservas e cancelar uma reserva.
- **Administrador:** cadastrar, listar, editar e desativar quartos; listar e cancelar
  reservas feitas pelos clientes.

A autenticação já implementada (e-mail/senha, perfis `viajante` e `admin`) faz parte do
modelo. Recuperação de senha também é mantida.

---

## 2. Decisões tomadas

| # | Decisão | Motivo |
|---|---|---|
| D1 | **Quarto = tipo de acomodação com N unidades**, não unidade física individual. | O admin já cadastra "quantidade de unidades"; simplifica busca e reserva. Unidade física fica para o futuro. |
| D2 | **Uma reserva consome 1 unidade de 1 tipo de quarto.** | Fluxo simples e compatível com as telas atuais. Para dois quartos, o cliente faz duas reservas. |
| D3 | **Preço fixo por diária no tipo de quarto.** O valor é copiado para a reserva no momento da compra. | Evita tabela de tarifas sazonais no MVP e preserva o preço histórico se o admin editar o quarto. |
| D4 | **Status da reserva: apenas `confirmada` e `cancelada`.** "Concluída" e "Em andamento" são derivadas das datas. | Menos estados para manter; não há risco de status desatualizado. |
| D5 | **Cancelamento pelo cliente:** somente reserva própria, `confirmada`, antes do check-in. **Admin:** qualquer reserva `confirmada` que ainda não terminou. | Regra simples, sem taxa, e evita cancelar histórico já concluído. |
| D6 | **Cancelamento é auditado:** data, autor (cliente/admin) e motivo opcional. | O admin precisa saber o que aconteceu; o cliente ganha transparência. |
| D7 | **Datas são `DATE` (sem horário).** Check-in não pode ser no passado; checkout deve ser depois do check-in. | Compatível com o formulário atual e com as regras do `PRODUCT.md`. |
| D8 | **Nº de hóspedes só valida a capacidade.** Não altera o preço. | Simples e previsível para o cliente. |
| D9 | **Sem bloqueios de manutenção no MVP.** O admin desativa o quarto inteiro se precisar. | Fora do escopo atual; pode virar tabela própria depois. |
| D10 | **Cliente vê todos os quartos ativos.** Com datas informadas, a busca filtra por capacidade e mostra Disponível/Esgotado. | Agradável para navegar sem obrigar uma busca; atende "exibir todos os quartos". |
| D11 | **Cliente vê apenas as próprias reservas; admin vê todas.** | Privacidade e separação de papéis. |
| D12 | **Cadastro público cria apenas `viajante`.** Administradores são criados manualmente/seed. | Evita escalada de privilégio pelo formulário público. |
| D13 | **Administrador não faz reserva pelo fluxo do cliente.** Ele gerencia. | Separação clara entre operação e uso. |
| D14 | **Quarto é desativado, não excluído.** Reservas antigas continuam válidas. | Preserva histórico e evita perda de dados. |
| D15 | **Sem pagamento no MVP.** Não há campos financeiros. | Escopo confirmado no `PRODUCT.md`. |
| D16 | **Dados pessoais mínimos:** nome e e-mail. Sem CPF, telefone ou endereço. | Menor coleta possível; pode ser ampliado depois. |
| D17 | **Histórico preservado:** usuário ou quarto com reservas não pode ser excluído (`RESTRICT`). | Integridade referencial. |
| D18 | **Toda tabela principal tem `criado_em` e `atualizado_em`.** | Auditoria básica e ordenação. |

---

## 3. Entidades e relacionamentos

```text
usuarios (1) ───< (N) reservas (N) >─── (1) quartos
usuarios (1) ───< (N) recuperacao_senha
```

- Um **usuário** pode ter várias reservas (ou nenhuma).
- Um **quarto** pode aparecer em várias reservas (ou nenhuma).
- Cada reserva pertence a exatamente um usuário e a exatamente um quarto.
- Um usuário pode ter vários tokens de recuperação; cada token é de uso único.

> **Disponibilidade não é uma tabela.** Ela é calculada na consulta:
> `quantidade do quarto − reservas confirmadas que se sobrepõem ao período`.

---

## 4. Dicionário de dados

### 4.1 `usuarios`

| Campo | Tipo | Regra |
|---|---|---|
| `id` | INT UNSIGNED, PK, auto | Identificador. |
| `nome` | VARCHAR(100), obrigatório | Nome exibido. |
| `email` | VARCHAR(190), obrigatório, único | Login do usuário. |
| `senha_hash` | VARCHAR(255), obrigatório | Somente hash (`password_hash`). |
| `perfil` | ENUM('viajante','admin'), padrão `viajante` | Define o acesso. |
| `criado_em` | TIMESTAMP | Data de cadastro. |
| `atualizado_em` | TIMESTAMP | Última alteração. |

### 4.2 `quartos`

| Campo | Tipo | Regra |
|---|---|---|
| `id` | INT UNSIGNED, PK, auto | Identificador. |
| `nome` | VARCHAR(100), obrigatório | Ex.: "Quarto Standard". |
| `descricao` | TEXT, opcional | Texto de apresentação. |
| `capacidade` | INT UNSIGNED, obrigatório | Máximo de hóspedes por unidade. Deve ser ≥ 1. |
| `preco` | DECIMAL(10,2), obrigatório | Valor da diária por unidade. Deve ser > 0. |
| `quantidade` | INT UNSIGNED, obrigatório | Quantas unidades desse tipo existem. Deve ser ≥ 1. |
| `imagem` | VARCHAR(255), opcional | Caminho de imagem (não implementado no MVP). |
| `ativo` | TINYINT(1), padrão 1 | 0 = escondido do cliente e sem novas reservas. |
| `criado_em` | TIMESTAMP | Data de cadastro. |
| `atualizado_em` | TIMESTAMP | Última alteração. |

### 4.3 `reservas`

| Campo | Tipo | Regra |
|---|---|---|
| `id` | INT UNSIGNED, PK, auto | Identificador. |
| `usuario_id` | INT UNSIGNED, FK → `usuarios.id` | Cliente que reservou. |
| `quarto_id` | INT UNSIGNED, FK → `quartos.id` | Tipo de quarto reservado. |
| `preco_noite` | DECIMAL(10,2), obrigatório | Preço da diária no momento da reserva. > 0. |
| `checkin` | DATE, obrigatório | Data de entrada. |
| `checkout` | DATE, obrigatório | Data de saída; deve ser > `checkin`. |
| `hospedes` | INT UNSIGNED, obrigatório | Deve ser ≥ 1 e ≤ `quartos.capacidade`. |
| `valor_total` | DECIMAL(10,2), obrigatório | `noites × preco_noite`. ≥ 0. |
| `status` | ENUM('confirmada','cancelada'), padrão `confirmada` | Situação da reserva. |
| `cancelada_em` | DATETIME, opcional | Preenchido no cancelamento. |
| `cancelada_por` | ENUM('cliente','admin'), opcional | Quem cancelou. |
| `motivo_cancelamento` | VARCHAR(255), opcional | Texto livre. |
| `criado_em` | TIMESTAMP | Data da reserva. |
| `atualizado_em` | TIMESTAMP | Última alteração. |

### 4.4 `recuperacao_senha`

Mantida como já implementada: guarda apenas o hash SHA-256 do token, validade
(`expira_em`) e data de uso (`usado_em`). Não faz parte do fluxo de reservas.

---

## 5. Regras de negócio

### 5.1 Disponibilidade

Um quarto está disponível quando:

```text
reservas confirmadas que se sobrepõem ao período < quantidade do quarto
```

Sobreposição de `[checkin, checkout)`:

```sql
reserva.checkin < :checkout AND reserva.checkout > :checkin
```

Consulta de apoio (busca do cliente):

```sql
SELECT
  q.id,
  q.nome,
  q.descricao,
  q.capacidade,
  q.preco,
  q.quantidade,
  q.quantidade - COALESCE(r.reservadas, 0) AS unidades_livres,
  CASE
    WHEN q.quantidade - COALESCE(r.reservadas, 0) > 0 THEN 'disponivel'
    ELSE 'esgotado'
  END AS situacao
FROM quartos q
LEFT JOIN (
  SELECT quarto_id, COUNT(*) AS reservadas
  FROM reservas
  WHERE status = 'confirmada'
    AND checkin < :checkout
    AND checkout > :checkin
  GROUP BY quarto_id
) r ON r.quarto_id = q.id
WHERE q.ativo = 1
  AND q.capacidade >= :hospedes
ORDER BY q.nome;
```

Sem datas informadas, o cliente vê todos os quartos com `ativo = 1` (D10), sem o
indicador de disponibilidade.

### 5.2 Criação de reserva

1. Exigir sessão com perfil `viajante`.
2. Validar no servidor: quarto existe, está ativo, datas válidas e
   `hospedes <= capacidade`.
3. Abrir transação.
4. Bloquear a linha do quarto (`SELECT ... FOR UPDATE`) para evitar duas reservas
   simultâneas na última unidade.
5. Contar as reservas confirmadas sobrepostas.
6. Se ainda houver unidade livre, inserir a reserva com:
   - `preco_noite` copiado do quarto;
   - `valor_total = DATEDIFF(checkout, checkin) * preco_noite`;
   - `status = 'confirmada'`.
7. Confirmar a transação; em caso de erro, desfazer.

### 5.3 Cancelamento

**Cliente**

```sql
UPDATE reservas
SET status = 'cancelada',
    cancelada_em = NOW(),
    cancelada_por = 'cliente',
    motivo_cancelamento = :motivo
WHERE id = :id
  AND usuario_id = :usuario_id
  AND status = 'confirmada'
  AND checkin >= CURDATE();
```

**Admin**

```sql
UPDATE reservas
SET status = 'cancelada',
    cancelada_em = NOW(),
    cancelada_por = 'admin',
    motivo_cancelamento = :motivo
WHERE id = :id
  AND status = 'confirmada'
  AND checkout >= CURDATE();
```

Cancelar não apaga a reserva: o status muda para `cancelada` e a disponibilidade
volta a contar o período como livre. Reservas concluídas (`checkout < hoje`) não são
canceladas; fazem parte do histórico.

### 5.4 Exibição do status

| Condição | Rótulo exibido |
|---|---|
| `status = 'cancelada'` | Cancelada |
| `status = 'confirmada'` e `checkout < CURDATE()` | Concluída |
| `status = 'confirmada'` e `checkin <= CURDATE() < checkout` | Em andamento |
| `status = 'confirmada'` e `checkin > CURDATE()` | Confirmada |

Esses rótulos são calculados na hora da exibição; o banco guarda apenas
`confirmada`/`cancelada`.

### 5.5 Busca do cliente

- Filtro obrigatório para disponibilidade: check-in, check-out e nº de hóspedes.
- Check-in no passado ou checkout ≤ check-in: mensagem de erro e nenhum resultado.
- Mostrar apenas quartos `ativo = 1` com `capacidade >= hospedes`.
- Quartos sem unidade livre no período aparecem como **"Esgotado no período"**
  (não são escondidos, para o cliente entender a oferta).
- Sem nenhum quarto compatível: "Nenhum quarto encontrado".

### 5.6 Administração

- Criar/editar quarto com nome, descrição, capacidade, preço e quantidade.
- Desativar (`ativo = 0`) em vez de excluir. Quarto inativo:
  - não aparece na busca do cliente;
  - não aceita novas reservas;
  - mantém as reservas existentes.
- Listar todas as reservas com cliente, quarto, datas, valor e status.
- Cancelar reserva conforme a regra 5.3.

---

## 6. Integridade e índices

- `usuarios.email` é único.
- `reservas.usuario_id` e `reservas.quarto_id` são chaves estrangeiras com
  `ON DELETE RESTRICT`: não é possível apagar usuário/quarto com reservas.
- `recuperacao_senha.usuario_id` usa `ON DELETE CASCADE` (tokens descartáveis).
- `CHECK` no banco para:
  - `quartos.capacidade >= 1`, `quartos.preco > 0`, `quartos.quantidade >= 1`;
  - `reservas.checkout > reservas.checkin`, `reservas.hospedes >= 1`,
    `reservas.valor_total >= 0`, `reservas.preco_noite > 0`.
- Índices principais:
  - `quartos (ativo, nome)` — listagem/busca.
  - `reservas (usuario_id, status, checkin)` — "Minhas reservas".
  - `reservas (quarto_id, status, checkin, checkout)` — disponibilidade.
  - `reservas (criado_em)` — ordenação no admin.
  - `recuperacao_senha (token_hash)` e `(usuario_id)`.

---

## 7. O que fica para o futuro

Itens fora do MVP que podem evoluir o modelo sem quebrar o que existe:

1. **Unidades físicas** (Quarto 101, 102...) com tabela própria.
2. **Preços sazonais/pacotes** com tabela de tarifas por período.
3. **Reserva com vários quartos** (cabeçalho + itens).
4. **Bloqueios de manutenção** por data.
5. **Pagamento** e status financeiro.
6. **Fotos e comodidades** dos quartos.
7. **Alteração de datas** de uma reserva (remarcação).
8. **Status persistido** `pendente`/`concluida`, caso o negócio passe a exigir.
9. **Dados adicionais do cliente** (telefone, documento).
10. **Cancelamento com prazo/taxa** configurável.

---

## 8. Como aplicar

### Instalação nova

```powershell
Get-Content -Raw -Encoding UTF8 sql\schema.sql | & C:\xampp\mysql\bin\mysql.exe -u root
```

### Banco já existente (versão anterior)

Execute a migração **uma única vez**:

```powershell
& C:\xampp\mysql\bin\mysql.exe -u root < sql\migracao-2026-12-09.sql
```

A migração preserva usuários, quartos e reservas existentes. Ela apenas adiciona
campos, índices e validações.

---

## 9. Regras técnicas obrigatórias

- PDO com **prepared statements** em todas as consultas.
- Saída sempre escapada com `htmlspecialchars(..., ENT_QUOTES, 'UTF-8')`.
- Sessão nativa do PHP e `password_hash`/`password_verify`.
- Disponibilidade calculada **no servidor** e reutilizada na busca e na reserva.
- Criação de reserva em **transação**, com revalidação da disponibilidade.
- Datas validadas no servidor com `DateTimeImmutable`.

---

## 10. Implementação das telas

As telas do MVP já consultam o banco `controle`:

| Tela | Arquivo | Uso do banco |
|---|---|---|
| Busca | `index.php` | Lista quartos ativos; com datas válidas, calcula unidades livres e mostra Disponível/Esgotado. |
| Confirmação | `reserva.php` | Carrega o quarto, valida capacidade/datas e cria a reserva em transação com `FOR UPDATE`. |
| Minhas reservas | `minhas-reservas.php` | Lista as reservas do usuário e cancela as próprias reservas antes do check-in. |
| Painel | `admin/index.php` | Mostra contadores de quartos e reservas. |
| Quartos | `admin/quartos.php` | Lista quartos e ativa/desativa. |
| Novo/editar quarto | `admin/quarto-novo.php`, `admin/quarto-editar.php` | Insere e atualiza quartos com validação no servidor. |
| Reservas (admin) | `admin/reservas.php` | Lista todas as reservas e cancela as que ainda não terminaram. |

Funções compartilhadas em `includes/funcoes.php`: validação de período, noites, moeda,
disponibilidade, situação da reserva e cancelamento. A regra de disponibilidade é a
mesma na busca e na criação da reserva.

