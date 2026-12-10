-- HotelReserva — estrutura mínima do banco de dados
-- Execute este arquivo no MySQL/MariaDB local (XAMPP).
-- Exemplo: C:\xampp\mysql\bin\mysql.exe -u root < sql\schema.sql

CREATE DATABASE IF NOT EXISTS controle
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE controle;

-- Usuários do sistema (viajantes e administradores).
CREATE TABLE IF NOT EXISTS usuarios (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  nome VARCHAR(100) NOT NULL,
  email VARCHAR(190) NOT NULL,
  senha_hash VARCHAR(255) NOT NULL,
  perfil ENUM('viajante', 'admin') NOT NULL DEFAULT 'viajante',
  criado_em TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uk_usuarios_email (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Quartos disponíveis para reserva.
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
  PRIMARY KEY (id),
  KEY idx_quartos_ativo (ativo)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Reservas feitas pelos viajantes.
CREATE TABLE IF NOT EXISTS reservas (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  usuario_id INT UNSIGNED NOT NULL,
  quarto_id INT UNSIGNED NOT NULL,
  checkin DATE NOT NULL,
  checkout DATE NOT NULL,
  hospedes INT UNSIGNED NOT NULL,
  valor_total DECIMAL(10, 2) NOT NULL,
  status ENUM('confirmada', 'cancelada') NOT NULL DEFAULT 'confirmada',
  criado_em TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_reservas_usuario (usuario_id),
  KEY idx_reservas_periodo (quarto_id, status, checkin, checkout),
  CONSTRAINT fk_reservas_usuario
    FOREIGN KEY (usuario_id) REFERENCES usuarios (id)
    ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT fk_reservas_quarto
    FOREIGN KEY (quarto_id) REFERENCES quartos (id)
    ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tokens de recuperação de senha. O token enviado ao usuário não é
-- armazenado em texto puro: guardamos apenas o hash SHA-256.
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

-- Usuários de exemplo para teste local.
-- Admin: admin@hotelreserva.local / admin123
-- Viajante: viajante@hotelreserva.local / viajante123
INSERT IGNORE INTO usuarios (nome, email, senha_hash, perfil) VALUES
  ('Administrador', 'admin@hotelreserva.local', '$2y$10$LS17JpOCaIGezVmLYHZTluJvJzl8NWspNgC0W67UhnI1xqim5E3LC', 'admin'),
  ('Viajante Exemplo', 'viajante@hotelreserva.local', '$2y$10$G59qWVLf77.EbwiD8/uctO6VjpDYO9nosttzcZ8iHzgXFARIIyYp6', 'viajante');

-- Quartos de exemplo.
INSERT IGNORE INTO quartos (id, nome, descricao, capacidade, preco, quantidade, ativo) VALUES
  (1, 'Quarto Standard', 'Aconchegante, cama de casal, ar-condicionado e Wi-Fi.', 2, 200.00, 3, 1),
  (2, 'Suíte Família', 'Espaço amplo, duas camas, sala de estar e vista interna.', 4, 350.00, 1, 1),
  (3, 'Quarto Deluxe', 'Cama queen, acabamento moderno, bancada de trabalho e café da manhã incluso.', 2, 280.00, 2, 1);
