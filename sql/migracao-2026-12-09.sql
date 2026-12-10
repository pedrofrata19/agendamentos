-- HotelReserva — migração da versão 1 para a versão 2 da modelagem.
--
-- Use este arquivo APENAS em um banco que já foi criado com a versão anterior
-- do schema (tabelas usuarios, quartos, reservas e recuperacao_senha já existem).
--
-- Execute uma única vez:
--   C:\xampp\mysql\bin\mysql.exe -u root < sql\migracao-2026-12-09.sql
--
-- Para uma instalação nova, use sql/schema.sql.

USE controle;

-- ---------------------------------------------------------------------------
-- Usuários: data da última atualização.
-- ---------------------------------------------------------------------------
ALTER TABLE usuarios
  ADD COLUMN atualizado_em TIMESTAMP NOT NULL
    DEFAULT CURRENT_TIMESTAMP
    ON UPDATE CURRENT_TIMESTAMP
    AFTER criado_em;

-- ---------------------------------------------------------------------------
-- Quartos: data da última atualização e validações de integridade.
-- ---------------------------------------------------------------------------
ALTER TABLE quartos
  ADD COLUMN atualizado_em TIMESTAMP NOT NULL
    DEFAULT CURRENT_TIMESTAMP
    ON UPDATE CURRENT_TIMESTAMP
    AFTER criado_em,
  ADD CONSTRAINT chk_quartos_capacidade CHECK (capacidade >= 1),
  ADD CONSTRAINT chk_quartos_preco CHECK (preco > 0),
  ADD CONSTRAINT chk_quartos_quantidade CHECK (quantidade >= 1);

ALTER TABLE quartos
  ADD INDEX idx_quartos_ativo_nome (ativo, nome);

ALTER TABLE quartos
  DROP INDEX idx_quartos_ativo;

-- ---------------------------------------------------------------------------
-- Reservas: preço histórico, dados de cancelamento e validações.
-- ---------------------------------------------------------------------------
ALTER TABLE reservas
  ADD COLUMN preco_noite DECIMAL(10, 2) NOT NULL AFTER quarto_id,
  ADD COLUMN cancelada_em DATETIME NULL AFTER status,
  ADD COLUMN cancelada_por ENUM('cliente', 'admin') NULL AFTER cancelada_em,
  ADD COLUMN motivo_cancelamento VARCHAR(255) NULL AFTER cancelada_por,
  ADD COLUMN atualizado_em TIMESTAMP NOT NULL
    DEFAULT CURRENT_TIMESTAMP
    ON UPDATE CURRENT_TIMESTAMP
    AFTER criado_em,
  ADD INDEX idx_reservas_usuario_status (usuario_id, status, checkin),
  ADD INDEX idx_reservas_criado (criado_em),
  ADD CONSTRAINT chk_reservas_datas CHECK (checkout > checkin),
  ADD CONSTRAINT chk_reservas_hospedes CHECK (hospedes >= 1),
  ADD CONSTRAINT chk_reservas_valor CHECK (valor_total >= 0),
  ADD CONSTRAINT chk_reservas_preco CHECK (preco_noite > 0);

ALTER TABLE reservas
  ADD INDEX idx_reservas_disponibilidade (quarto_id, status, checkin, checkout);

ALTER TABLE reservas
  DROP INDEX idx_reservas_periodo;

-- O índice antigo de usuario_id passa a ser coberto pelo composto
-- idx_reservas_usuario_status. Removemos o antigo para evitar redundância.
ALTER TABLE reservas
  DROP INDEX idx_reservas_usuario;

-- Preserva o histórico: não apaga reservas em cascata se um usuário for
-- removido. A remoção de usuários com reservas fica bloqueada.
ALTER TABLE reservas
  DROP FOREIGN KEY fk_reservas_usuario;

ALTER TABLE reservas
  ADD CONSTRAINT fk_reservas_usuario
    FOREIGN KEY (usuario_id) REFERENCES usuarios (id)
    ON DELETE RESTRICT ON UPDATE CASCADE;
