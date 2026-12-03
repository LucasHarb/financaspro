-- =====================================================================
-- Sistema de Controle Financeiro para Microempresas
-- Script de geração do banco de dados (MySQL / MariaDB)
-- =====================================================================

-- Fixa o charset/collation da conexão durante a importação.
-- Sem isso, o phpMyAdmin pode criar a VIEW com outra collation
-- (utf8mb4_unicode_ci) e o PHP dá erro "Illegal mix of collations".
SET NAMES utf8mb4 COLLATE utf8mb4_general_ci;

DROP DATABASE IF EXISTS db_financeiro;
CREATE DATABASE db_financeiro CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
USE db_financeiro;

-- ---------------------------------------------------------------------
-- Usuários do sistema
-- nivel: 1 = Administrador | 2 = Financeiro | 3 = Operador
-- senha: SHA-256 de (senha + login)  -> o login funciona como salt
-- ---------------------------------------------------------------------
CREATE TABLE tb_usuarios (
    id_usuario  INT AUTO_INCREMENT PRIMARY KEY,
    nome        VARCHAR(100) NOT NULL,
    login       VARCHAR(50)  NOT NULL UNIQUE,
    senha       CHAR(64)     NOT NULL,
    nivel       TINYINT      NOT NULL DEFAULT 3,
    foto        VARCHAR(255) NULL,
    ativo       TINYINT      NOT NULL DEFAULT 1,
    criado_em   DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT ck_nivel CHECK (nivel IN (1, 2, 3))
);

-- ---------------------------------------------------------------------
-- Categorias (Vendas, Aluguel, Salários...)
-- O tipo (receita/despesa) fica AQUI e não no lançamento:
-- o lançamento herda o tipo da categoria (evita redundância - 3FN)
-- ---------------------------------------------------------------------
CREATE TABLE tb_categorias (
    id_categoria INT AUTO_INCREMENT PRIMARY KEY,
    nome         VARCHAR(60) NOT NULL,
    tipo         ENUM('receita', 'despesa') NOT NULL
);

-- ---------------------------------------------------------------------
-- Parceiros: clientes e fornecedores numa única tabela
-- (mesmos atributos, só muda o tipo)
-- ---------------------------------------------------------------------
CREATE TABLE tb_parceiros (
    id_parceiro INT AUTO_INCREMENT PRIMARY KEY,
    nome        VARCHAR(100) NOT NULL,
    tipo        ENUM('cliente', 'fornecedor') NOT NULL,
    documento   VARCHAR(18)  NULL,   -- CPF ou CNPJ
    telefone    VARCHAR(20)  NULL,
    email       VARCHAR(100) NULL
);

-- ---------------------------------------------------------------------
-- Lançamentos financeiros (entradas e saídas)
-- data_pagamento NULL = ainda não foi pago/recebido
-- comprovante = nome do arquivo de imagem em /uploads/comprovantes
-- forma_pagamento NULL = não informada (por exemplo, conta ainda em aberto)
-- ---------------------------------------------------------------------
CREATE TABLE tb_lancamentos (
    id_lancamento   INT AUTO_INCREMENT PRIMARY KEY,
    descricao       VARCHAR(150)  NOT NULL,
    valor           DECIMAL(10,2) NOT NULL,
    data_vencimento DATE          NOT NULL,
    data_pagamento  DATE          NULL,
    forma_pagamento ENUM('pix', 'credito', 'debito') NULL,
    comprovante     VARCHAR(255)  NULL,
    id_categoria    INT           NOT NULL,
    id_parceiro     INT           NULL,
    id_usuario      INT           NOT NULL,
    criado_em       DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT ck_valor CHECK (valor > 0),
    -- RESTRICT: não deixa excluir categoria/usuário que já tem lançamentos
    CONSTRAINT fk_lanc_categoria FOREIGN KEY (id_categoria)
        REFERENCES tb_categorias (id_categoria) ON DELETE RESTRICT,
    CONSTRAINT fk_lanc_usuario FOREIGN KEY (id_usuario)
        REFERENCES tb_usuarios (id_usuario) ON DELETE RESTRICT,
    -- SET NULL: se o parceiro for excluído, o lançamento continua existindo
    CONSTRAINT fk_lanc_parceiro FOREIGN KEY (id_parceiro)
        REFERENCES tb_parceiros (id_parceiro) ON DELETE SET NULL
);

-- ---------------------------------------------------------------------
-- VIEW usada pelas listagens e relatórios
-- Junta as tabelas e CALCULA a situação (não é armazenada):
--   Pago     -> tem data de pagamento
--   Vencido  -> não pago e vencimento já passou
--   Pendente -> não pago e ainda dentro do prazo
-- ---------------------------------------------------------------------
CREATE VIEW vw_lancamentos AS
SELECT
    l.id_lancamento,
    l.descricao,
    l.valor,
    l.data_vencimento,
    l.data_pagamento,
    l.forma_pagamento,
    l.comprovante,
    c.id_categoria,
    c.nome  AS categoria,
    c.tipo,
    p.id_parceiro,
    p.nome  AS parceiro,
    u.id_usuario,
    u.nome  AS usuario,
    -- COLLATE explícito: a coluna calculada fica com a mesma collation
    -- do banco, não importa qual programa criou a VIEW
    CASE
        WHEN l.data_pagamento IS NOT NULL      THEN 'Pago'
        WHEN l.data_vencimento < CURDATE()     THEN 'Vencido'
        ELSE 'Pendente'
    END COLLATE utf8mb4_general_ci AS situacao
FROM tb_lancamentos l
INNER JOIN tb_categorias c ON c.id_categoria = l.id_categoria
INNER JOIN tb_usuarios   u ON u.id_usuario   = l.id_usuario
LEFT  JOIN tb_parceiros  p ON p.id_parceiro  = l.id_parceiro;

-- ---------------------------------------------------------------------
-- Credencial de primeiro acesso
-- login: admin   senha: admin123
-- (troque a senha após o primeiro acesso)
-- ---------------------------------------------------------------------
INSERT INTO tb_usuarios (nome, login, senha, nivel) VALUES
('Administrador', 'admin', '057d6ab44a20179a4bb213682beff1ddb9e60f4413e03f0e0df4d84b7b057459', 1);
