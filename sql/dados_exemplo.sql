-- =====================================================================
-- DADOS DE EXEMPLO (OPCIONAL) - apenas para testes e para o vídeo
-- Rode DEPOIS do banco.sql. No sistema real, tudo entra pelas telas.
-- =====================================================================
USE db_financeiro;

-- financeiro / fin123   |   operador / op123
INSERT INTO tb_usuarios (nome, login, senha, nivel) VALUES
('Maria Financeiro', 'financeiro', '4d2e8fdf875dee66c826d85a84a56180d9537d9fd08f1c518aaf7b3541dd9349', 2),
('João Operador',    'operador',   '8cd8697af7280ec97e79b9be1922dc0b955944e38f890070f5a69697d2d71f62', 3);

INSERT INTO tb_categorias (nome, tipo) VALUES
('Vendas',          'receita'),
('Serviços',        'receita'),
('Aluguel',         'despesa'),
('Fornecedores',    'despesa'),
('Salários',        'despesa'),
('Energia e Água',  'despesa');

INSERT INTO tb_parceiros (nome, tipo, documento, telefone, email) VALUES
('Distribuidora Central', 'fornecedor', '12.345.678/0001-90', '(16) 3333-1111', 'contato@central.com'),
('Imobiliária Santos',    'fornecedor', '98.765.432/0001-10', '(16) 3333-2222', NULL),
('Carlos Pereira',        'cliente',    '123.456.789-00',     '(16) 99999-0000', NULL);

-- Datas RELATIVAS ao dia da importação (CURDATE), para o painel
-- e os relatórios sempre terem movimento no mês atual
INSERT INTO tb_lancamentos
(descricao, valor, data_vencimento, data_pagamento, id_categoria, id_parceiro, id_usuario) VALUES
('Vendas da semana',       3250.00, DATE_SUB(CURDATE(), INTERVAL 75 DAY), DATE_SUB(CURDATE(), INTERVAL 75 DAY), 1, NULL, 3),
('Aluguel da loja',        1800.00, DATE_SUB(CURDATE(), INTERVAL 70 DAY), DATE_SUB(CURDATE(), INTERVAL 71 DAY), 3, 2,    2),
('Compra de mercadorias',   950.40, DATE_SUB(CURDATE(), INTERVAL 62 DAY), DATE_SUB(CURDATE(), INTERVAL 62 DAY), 4, 1,    2),
('Salário funcionário',    2100.00, DATE_SUB(CURDATE(), INTERVAL 55 DAY), DATE_SUB(CURDATE(), INTERVAL 55 DAY), 5, NULL, 1),
('Vendas da semana',       4120.00, DATE_SUB(CURDATE(), INTERVAL 45 DAY), DATE_SUB(CURDATE(), INTERVAL 45 DAY), 1, NULL, 3),
('Serviço de entrega',      600.00, DATE_SUB(CURDATE(), INTERVAL 40 DAY), DATE_SUB(CURDATE(), INTERVAL 38 DAY), 2, 3,    3),
('Aluguel da loja',        1800.00, DATE_SUB(CURDATE(), INTERVAL 40 DAY), DATE_SUB(CURDATE(), INTERVAL 41 DAY), 3, 2,    2),
('Salário funcionário',    2100.00, DATE_SUB(CURDATE(), INTERVAL 25 DAY), DATE_SUB(CURDATE(), INTERVAL 25 DAY), 5, NULL, 1),
('Compra de mercadorias',  1280.90, DATE_SUB(CURDATE(), INTERVAL 20 DAY), DATE_SUB(CURDATE(), INTERVAL 20 DAY), 4, 1,    2),
('Vendas da semana',       3870.50, DATE_SUB(CURDATE(), INTERVAL 15 DAY), DATE_SUB(CURDATE(), INTERVAL 15 DAY), 1, NULL, 3),
('Vendas da semana',       2940.00, CURDATE(),                            CURDATE(),                            1, NULL, 3),
('Serviço de entrega',      450.00, DATE_SUB(CURDATE(), INTERVAL 1 DAY),  CURDATE(),                            2, 3,    3),
('Compra de embalagens',    385.20, CURDATE(),                            CURDATE(),                            4, 1,    2),
('Aluguel da loja',        1800.00, DATE_SUB(CURDATE(), INTERVAL 12 DAY), NULL,                                 3, 2,    2),
('Conta de energia',        320.75, DATE_SUB(CURDATE(), INTERVAL 4 DAY),  NULL,                                 6, NULL, 2),
('Compra de mercadorias',  1100.00, DATE_ADD(CURDATE(), INTERVAL 6 DAY),  NULL,                                 4, 1,    2),
('Salário funcionário',    2100.00, DATE_ADD(CURDATE(), INTERVAL 9 DAY),  NULL,                                 5, NULL, 1),
('Serviço para cliente',    780.00, DATE_ADD(CURDATE(), INTERVAL 14 DAY), NULL,                                 2, 3,    3);

-- Forma de pagamento dos lançamentos já pagos (os em aberto ficam como "não informada")
UPDATE tb_lancamentos SET forma_pagamento = 'pix'     WHERE id_lancamento IN (1, 3, 6, 9, 11);
UPDATE tb_lancamentos SET forma_pagamento = 'debito'  WHERE id_lancamento IN (2, 4, 7, 8, 13);
UPDATE tb_lancamentos SET forma_pagamento = 'credito' WHERE id_lancamento IN (5, 10, 12);
