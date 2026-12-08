-- =====================================================================
-- PetCare - Clínica Veterinária
-- Script de criação do banco de dados (MySQL / MariaDB)
-- Importe este arquivo no phpMyAdmin ou rode: mysql -u root < petcare.sql
-- =====================================================================

DROP DATABASE IF EXISTS petcare;
CREATE DATABASE petcare CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE petcare;

-- ---------------------------------------------------------------------
-- USUÁRIOS: todos os perfis que acessam o sistema (RF01 / RF02)
-- A senha é guardada criptografada com password_hash (RNF02)
-- ---------------------------------------------------------------------
CREATE TABLE usuarios (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    nome        VARCHAR(120) NOT NULL,
    email       VARCHAR(120) NOT NULL UNIQUE,
    senha       VARCHAR(255) NOT NULL,
    telefone    VARCHAR(20)  NULL,
    perfil      ENUM('tutor', 'recepcionista', 'veterinario', 'administrador') NOT NULL,
    ativo       TINYINT(1)   NOT NULL DEFAULT 1,
    criado_em   DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- TUTORES: dados complementares do usuário com perfil "tutor" (1:1)
-- ---------------------------------------------------------------------
CREATE TABLE tutores (
    id               INT AUTO_INCREMENT PRIMARY KEY,
    usuario_id       INT NOT NULL UNIQUE,
    cpf              VARCHAR(14)  NULL UNIQUE,
    data_nascimento  DATE         NULL,
    endereco         VARCHAR(200) NULL,
    CONSTRAINT fk_tutor_usuario FOREIGN KEY (usuario_id)
        REFERENCES usuarios (id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- PETS: cada pet pertence a um tutor (1:N). Só cães e gatos (RN10)
-- ---------------------------------------------------------------------
CREATE TABLE pets (
    id               INT AUTO_INCREMENT PRIMARY KEY,
    tutor_id         INT NOT NULL,
    nome             VARCHAR(80)  NOT NULL,
    especie          ENUM('cao', 'gato') NOT NULL,
    raca             VARCHAR(80)  NOT NULL,
    sexo             ENUM('macho', 'femea') NULL,
    data_nascimento  DATE         NOT NULL,
    peso             DECIMAL(5,2) NOT NULL,
    pelagem          VARCHAR(80)  NOT NULL,
    criado_em        DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_pet_tutor FOREIGN KEY (tutor_id)
        REFERENCES tutores (id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- AGENDAMENTOS: consulta, exame, banho/tosa ou vacinação (RF06)
-- Pedidos feitos pelo tutor nascem "pendente" e precisam ser
-- aprovados por um funcionário (RN08 / RF09)
-- ---------------------------------------------------------------------
CREATE TABLE agendamentos (
    id              INT AUTO_INCREMENT PRIMARY KEY,
    pet_id          INT NOT NULL,
    servico         ENUM('consulta', 'exame', 'banho_tosa', 'vacina') NOT NULL,
    data            DATE NOT NULL,
    horario         TIME NOT NULL,
    unidade         VARCHAR(60) NOT NULL DEFAULT 'PetCare Madureira',
    observacoes     TEXT NULL,
    encaminhamento  VARCHAR(120) NULL,  -- arquivo PDF/JPG/PNG obrigatório para exames (RF07 / RN05)
    status          ENUM('pendente', 'confirmado', 'cancelado', 'concluido') NOT NULL DEFAULT 'pendente',
    criado_por      INT NULL,
    criado_em       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_agend_pet FOREIGN KEY (pet_id)
        REFERENCES pets (id) ON DELETE CASCADE,
    CONSTRAINT fk_agend_usuario FOREIGN KEY (criado_por)
        REFERENCES usuarios (id) ON DELETE SET NULL,
    INDEX idx_agenda (data, horario)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- PRONTUÁRIOS: registros clínicos feitos pelo veterinário (RF12 / RN07)
-- ---------------------------------------------------------------------
CREATE TABLE prontuarios (
    id                INT AUTO_INCREMENT PRIMARY KEY,
    pet_id            INT NOT NULL,
    veterinario_id    INT NULL,
    data_atendimento  DATE NOT NULL,
    peso              DECIMAL(5,2) NULL,
    tipo              ENUM('normal', 'revisao') NOT NULL DEFAULT 'normal',
    sintomas          TEXT NULL,
    diagnostico       TEXT NULL,
    exames            TEXT NULL,
    tratamento        TEXT NULL,
    criado_em         DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_pront_pet FOREIGN KEY (pet_id)
        REFERENCES pets (id) ON DELETE CASCADE,
    CONSTRAINT fk_pront_vet FOREIGN KEY (veterinario_id)
        REFERENCES usuarios (id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- VACINAS: registro de vacinação feito pelo veterinário
-- ---------------------------------------------------------------------
CREATE TABLE vacinas (
    id              INT AUTO_INCREMENT PRIMARY KEY,
    pet_id          INT NOT NULL,
    veterinario_id  INT NULL,
    tipo            VARCHAR(100) NOT NULL,
    fabricante      VARCHAR(100) NULL,
    lote            VARCHAR(40)  NULL,
    data_aplicacao  DATE NOT NULL,
    data_retorno    DATE NULL,
    responsavel     VARCHAR(120) NULL,
    observacoes     TEXT NULL,
    criado_em       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_vac_pet FOREIGN KEY (pet_id)
        REFERENCES pets (id) ON DELETE CASCADE,
    CONSTRAINT fk_vac_vet FOREIGN KEY (veterinario_id)
        REFERENCES usuarios (id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- MENSAGENS: chat entre o tutor e a clínica (RF08)
-- ---------------------------------------------------------------------
CREATE TABLE mensagens (
    id            INT AUTO_INCREMENT PRIMARY KEY,
    tutor_id      INT NOT NULL,
    remetente_id  INT NULL,
    da_clinica    TINYINT(1) NOT NULL DEFAULT 0,  -- 1 = enviada pela clínica, 0 = enviada pelo tutor
    texto         TEXT NOT NULL,
    enviado_em    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_msg_tutor FOREIGN KEY (tutor_id)
        REFERENCES tutores (id) ON DELETE CASCADE,
    CONSTRAINT fk_msg_remetente FOREIGN KEY (remetente_id)
        REFERENCES usuarios (id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- NOTIFICAÇÕES: e-mails de confirmação (RF10) e lembretes (RF13 / RN04)
-- ---------------------------------------------------------------------
CREATE TABLE notificacoes (
    id         INT AUTO_INCREMENT PRIMARY KEY,
    tutor_id   INT NOT NULL,
    tipo       ENUM('confirmacao', 'lembrete') NOT NULL,
    assunto    VARCHAR(150) NOT NULL,
    mensagem   TEXT NOT NULL,
    enviado    TINYINT(1) NOT NULL DEFAULT 0,  -- 1 = o servidor conseguiu enviar o e-mail
    criado_em  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_notif_tutor FOREIGN KEY (tutor_id)
        REFERENCES tutores (id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- =====================================================================
-- DADOS DE DEMONSTRAÇÃO
-- Senha de todos os usuários abaixo: 123456
-- =====================================================================
SET @senha = '$2y$10$JE/B3DMFiHUfcD8PoIBwdOcm6K6paSGg7zOnEDB.vtlYq2LJrWDha';

INSERT INTO usuarios (id, nome, email, senha, telefone, perfil, ativo) VALUES
(1, 'Marina Souza',         'admin@petcare.com',     @senha, '(21) 99999-0001', 'administrador', 1),
(2, 'Juliana Costa',        'recepcao@petcare.com',  @senha, '(21) 99999-0002', 'recepcionista', 1),
(3, 'Dr. Carlos Moura',     'vet@petcare.com',       @senha, '(21) 99999-0003', 'veterinario',   1),
(4, 'Ana Paula Ferreira',   'tutor@petcare.com',     @senha, '(11) 98765-4321', 'tutor',         1),
(5, 'Carlos Mendes',        'carlos@email.com',      @senha, '(11) 91234-5678', 'tutor',         1),
(6, 'Fernanda Oliveira',    'fernanda@email.com',    @senha, '(11) 97654-3210', 'tutor',         1),
(7, 'Dr. Marcos André',     'marcos@petcare.com',    @senha, '(21) 99999-0007', 'veterinario',   0);

INSERT INTO tutores (id, usuario_id, cpf, data_nascimento, endereco) VALUES
(1, 4, '111.111.111-11', '1988-04-12', 'Rua das Flores, 120, Madureira - Rio de Janeiro, RJ'),
(2, 5, '222.222.222-22', '1979-09-30', 'Av. Brasil, 2000, Centro - Rio de Janeiro, RJ'),
(3, 6, '333.333.333-33', '1995-01-22', 'Rua Dr. Arnaldo, 455 - São Paulo, SP');

INSERT INTO pets (id, tutor_id, nome, especie, raca, sexo, data_nascimento, peso, pelagem) VALUES
(1, 1, 'Bolinha', 'cao',  'Labrador Retriever', 'macho', '2020-03-10', 28.50, 'Amarelo'),
(2, 1, 'Mimi',    'gato', 'Persa',              'femea', '2021-07-02',  4.20, 'Branco'),
(3, 2, 'Rex',     'cao',  'Pastor Alemão',      'macho', '2022-11-15', 35.00, 'Preto e marrom'),
(4, 3, 'Luna',    'gato', 'Siamês',             'femea', '2024-02-14',  3.80, 'Creme');

INSERT INTO agendamentos (pet_id, servico, data, horario, unidade, observacoes, status, criado_por) VALUES
(2, 'banho_tosa', CURDATE() + INTERVAL 3 DAY, '14:30', 'PetCare Madureira', 'Pacote completo com hidratação', 'pendente',   4),
(4, 'banho_tosa', CURDATE() + INTERVAL 4 DAY, '08:00', 'PetCare Centro',    NULL,                             'pendente',   6),
(1, 'consulta',   CURDATE(),                  '09:00', 'PetCare Madureira', 'Consulta de rotina',             'confirmado', 2),
(3, 'consulta',   CURDATE(),                  '13:30', 'PetCare Centro',    'Está mancando da pata traseira', 'confirmado', 2),
(1, 'consulta',   CURDATE() + INTERVAL 2 DAY, '10:00', 'PetCare Madureira', NULL,                             'confirmado', 2),
(1, 'exame',      CURDATE() - INTERVAL 20 DAY,'09:00', 'PetCare Centro',    'Hemograma completo',             'concluido',  2);

INSERT INTO prontuarios (pet_id, veterinario_id, data_atendimento, peso, tipo, sintomas, diagnostico, exames, tratamento) VALUES
(4, 3, CURDATE() - INTERVAL 60 DAY, 3.60, 'normal',
 'Consulta de rotina e avaliação vacinal. Animal ativo, comendo bem.',
 'Bom estado geral, mucosas normocoradas, hidratada.',
 'Nenhum.',
 'Manter alimentação e vermifugação em dia.'),
(1, 3, CURDATE() - INTERVAL 20 DAY, 28.10, 'normal',
 'Coceira intensa nas orelhas e cabeça sacudindo.',
 'Otite externa.',
 'Hemograma completo.',
 'Limpeza auricular 1x ao dia e Otomax 5 gotas 2x ao dia por 7 dias. Retorno em 15 dias.');

INSERT INTO vacinas (pet_id, veterinario_id, tipo, fabricante, lote, data_aplicacao, data_retorno, responsavel, observacoes) VALUES
(1, 3, 'V10 (Polivalente)', 'Zoetis',  '9942-AB', CURDATE() - INTERVAL 30 DAY, CURDATE() + INTERVAL 335 DAY, 'Dr. Carlos Moura', 'Aplicação sem intercorrências.'),
(1, 3, 'Antirrábica',       'Zoetis',  'L-89301', CURDATE() - INTERVAL 30 DAY, CURDATE() + INTERVAL 335 DAY, 'Dr. Carlos Moura', NULL),
(2, 3, 'V4 (Polivalente)',  'MSD',     'F4-1029', CURDATE() - INTERVAL 45 DAY, CURDATE() + INTERVAL 320 DAY, 'Dr. Carlos Moura', NULL);

INSERT INTO mensagens (tutor_id, remetente_id, da_clinica, texto, enviado_em) VALUES
(1, 2, 1, 'Olá! Como podemos ajudar você e seus pets hoje?', NOW() - INTERVAL 2 HOUR),
(1, 4, 0, 'Oi! Queria saber se a Mimi pode tomar banho antes da vacina.', NOW() - INTERVAL 110 MINUTE),
(1, 2, 1, 'Pode sim. Só recomendamos esperar 48 horas depois da vacina para o próximo banho.', NOW() - INTERVAL 100 MINUTE);
