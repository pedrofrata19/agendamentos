-- HotelReserva — estrutura do banco de dados (versão 2 — modelagem)
-- Banco: MySQL/MariaDB (XAMPP)
--
-- Instalação nova: execute este arquivo.
-- Banco já existente criado com a versão anterior: execute
-- sql/migracao-2026-12-09.sql (uma única vez) em vez deste arquivo.

CREATE DATABASE IF NOT EXISTS controle
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE controle;

-- ---------------------------------------------------------------------------
-- Usuários: viajantes e administradores.
-- O cadastro público cria apenas "viajante". Administradores são criados
-- manualmente (seed ou inserção no banco).
-- ---------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS usuarios (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  nome VARCHAR(100) NOT NULL,
  email VARCHAR(190) NOT NULL,
  senha_hash VARCHAR(255) NOT NULL,
  perfil ENUM('viajante', 'admin') NOT NULL DEFAULT 'viajante',
  criado_em TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  atualizado_em TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uk_usuarios_email (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------------
-- Quartos: cada registro é um TIPO de acomodação com "quantidade" unidades.
-- preco = valor da diária por unidade.
-- ativo = 0 esconde o quarto do cliente e impede novas reservas, mas preserva
--         as reservas já existentes.
-- ---------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS quartos (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  nome VARCHAR(100) NOT NULL,
  descricao TEXT NULL,
  capacidade INT UNSIGNED NOT NULL,
  preco DECIMAL(10, 2) NOT NULL,
  quantidade INT UNSIGNED NOT NULL,
  imagem VARCHAR(255) NULL,
  ativo TINYINT(1) NOT NULL DEFAULT 1,
  criado_em TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  atualizado_em TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_quartos_ativo_nome (ativo, nome),
  CONSTRAINT chk_quartos_capacidade CHECK (capacidade >= 1),
  CONSTRAINT chk_quartos_preco CHECK (preco > 0),
  CONSTRAINT chk_quartos_quantidade CHECK (quantidade >= 1)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------------
-- Reservas: uma reserva consome 1 unidade de 1 tipo de quarto.
-- preco_noite guarda o preço no momento da reserva (histórico).
-- status: confirmada | cancelada.
-- "Concluída" NÃO é um status do banco: é derivada quando status = confirmada
-- e checkout < data atual. Isso evita estados desatualizados.
-- ---------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS reservas (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  usuario_id INT UNSIGNED NOT NULL,
  quarto_id INT UNSIGNED NOT NULL,
  preco_noite DECIMAL(10, 2) NOT NULL,
  checkin DATE NOT NULL,
  checkout DATE NOT NULL,
  hospedes INT UNSIGNED NOT NULL,
  valor_total DECIMAL(10, 2) NOT NULL,
  status ENUM('confirmada', 'cancelada') NOT NULL DEFAULT 'confirmada',
  cancelada_em DATETIME NULL,
  cancelada_por ENUM('cliente', 'admin') NULL,
  motivo_cancelamento VARCHAR(255) NULL,
  criado_em TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  atualizado_em TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_reservas_usuario_status (usuario_id, status, checkin),
  KEY idx_reservas_disponibilidade (quarto_id, status, checkin, checkout),
  KEY idx_reservas_criado (criado_em),
  CONSTRAINT fk_reservas_usuario
    FOREIGN KEY (usuario_id) REFERENCES usuarios (id)
    ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT fk_reservas_quarto
    FOREIGN KEY (quarto_id) REFERENCES quartos (id)
    ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT chk_reservas_datas CHECK (checkout > checkin),
  CONSTRAINT chk_reservas_hospedes CHECK (hospedes >= 1),
  CONSTRAINT chk_reservas_valor CHECK (valor_total >= 0),
  CONSTRAINT chk_reservas_preco CHECK (preco_noite > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------------
-- Tokens de recuperação de senha. O token enviado ao usuário não é
-- armazenado em texto puro: guardamos apenas o hash SHA-256.
-- ---------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS recuperacao_senha (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  usuario_id INT UNSIGNED NOT NULL,
  token_hash CHAR(64) NOT NULL,
  expira_em DATETIME NOT NULL,
  usado_em DATETIME NULL,
  criado_em TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_recuperacao_token (token_hash),
  KEY idx_recuperacao_usuario (usuario_id),
  CONSTRAINT fk_recuperacao_usuario
    FOREIGN KEY (usuario_id) REFERENCES usuarios (id)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------------
-- Dados de exemplo para teste local.
-- Admin:    admin@hotelreserva.local    / admin123
-- Viajante: viajante@hotelreserva.local / viajante123
-- ---------------------------------------------------------------------------
INSERT IGNORE INTO usuarios (nome, email, senha_hash, perfil) VALUES
  ('Administrador', 'admin@hotelreserva.local', '$2y$10$LS17JpOCaIGezVmLYHZTluJvJzl8NWspNgC0W67UhnI1xqim5E3LC', 'admin'),
  ('Viajante Exemplo', 'viajante@hotelreserva.local', '$2y$10$G59qWVLf77.EbwiD8/uctO6VjpDYO9nosttzcZ8iHzgXFARIIyYp6', 'viajante');

INSERT IGNORE INTO quartos (id, nome, descricao, capacidade, preco, quantidade, ativo) VALUES
  (1, 'Quarto Standard', 'Aconchegante, cama de casal, ar-condicionado e Wi-Fi.', 2, 200.00, 3, 1),
  (2, 'Suíte Família', 'Espaço amplo, duas camas, sala de estar e vista interna.', 4, 350.00, 1, 1),
  (3, 'Quarto Deluxe', 'Cama queen, acabamento moderno, bancada de trabalho e café da manhã incluso.', 2, 280.00, 2, 1);
