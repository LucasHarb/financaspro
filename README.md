# FinançasPro

Sistema web de controle financeiro para microempresas e MEIs: contas a pagar e a receber,
clientes e fornecedores, comprovantes em imagem e relatórios de fluxo de caixa.

Trabalho da disciplina **Programação Web** com **Banco de Dados**, 4º semestre de
Análise e Desenvolvimento de Sistemas, Fatec. Prof. Leonardo Ferrucci.
Projeto de Curricularização da Extensão.

**Autores:**
- Lucas Harb de Farias ([@LucasHarb](https://github.com/LucasHarb))
- Luiz Gustavo Fernandes Ferreira ([@luizgustavoff](https://github.com/luizgustavoff))

**Repositório:** <https://github.com/LucasHarb/financaspro>

**Vídeo de apresentação:** <https://youtu.be/Ht03IR6Vi3s>

**Documentação:** [Relatório](docs/Relatorio-FinancasPro.pdf) · [Manual do usuário](docs/Manual-FinancasPro.pdf) ·
[Diagrama do banco](docs/diagrama-banco.png)

---

## O que o sistema faz

- **Lançamentos**: cada entrada ou saída de dinheiro, com valor, vencimento, categoria,
  cliente ou fornecedor e imagem do comprovante. Um lançamento sem data de pagamento
  é uma conta em aberto; o sistema calcula sozinho se ela está **pendente** ou **vencida**.
- **Marcar como pago**: registra a data em que a conta foi paga ou recebida.
- **Forma de pagamento**: Pix, crédito ou débito, escolhida no formulário do lançamento (opcional).
- **Clientes e fornecedores**: cadastro único, separado por tipo.
- **Categorias**: Vendas, Aluguel, Salários etc. A categoria define se o lançamento é receita ou despesa.
- **Usuários** com foto e três níveis de acesso.
- **Painel** com o fechamento do mês atual, as contas vencidas e os próximos vencimentos.
  Para o operador, o painel mostra só os últimos lançamentos dele.
- **Relatórios** ordenáveis e imprimíveis: fluxo de caixa mensal, totais por categoria,
  contas a pagar e a receber com dias de atraso, totais por forma de pagamento, lançamentos por usuário.

## Níveis de acesso

| Nível | Quem é | O que pode fazer |
|---|---|---|
| 1 · Administrador | o dono da empresa | tudo, inclusive usuários e categorias |
| 2 · Financeiro | quem cuida das contas | lançar, editar, excluir, marcar pago, cadastrar parceiros, ver relatórios |
| 3 · Operador | funcionário | só **criar** lançamentos e ver **os próprios**; não edita nem exclui |

A regra do operador é um controle interno: quem registra a despesa não é quem pode apagá-la.
Cada página verifica o nível no próprio arquivo, então digitar o endereço de uma página
proibida na barra do navegador não adianta.

## Tecnologias

- PHP 8 **procedural** (sem orientação a objetos), extensão `mysqli`
- MySQL / MariaDB
- Bootstrap 5 (via CDN) e fontes IBM Plex (Google Fonts)
- Testado no XAMPP 8.2 (Apache + MariaDB + PHP 8.2.12) no Windows

## Instalação

1. Instale o [XAMPP](https://www.apachefriends.org/) e inicie **Apache** e **MySQL** no painel de controle.
2. Copie a pasta do projeto para `C:\xampp\htdocs\` com o nome **`financeiro`**.
   O nome importa: os links do sistema usam o caminho `/financeiro/`
   (constante `BASE` em `includes/funcoes.php`).
3. Abra o phpMyAdmin em <http://localhost/phpmyadmin>, vá na aba **Importar** e importe
   `sql/banco.sql`. O script cria o banco `db_financeiro`, as tabelas, a VIEW e o usuário administrador.
   > Atenção: o script começa com `DROP DATABASE IF EXISTS db_financeiro`, ou seja,
   > reimportar apaga todos os dados.
4. _(Opcional)_ Importe também `sql/dados_exemplo.sql` para ter categorias, parceiros,
   lançamentos e mais dois usuários de teste. As datas são relativas ao dia da importação,
   então o painel sempre mostra movimento no mês atual.
5. Acesse <http://localhost/financeiro/>.

Se o MySQL estiver com outro usuário ou senha, ajuste `conecta.php`.

## Primeiro acesso

| Login | Senha | Nível | Origem |
|---|---|---|---|
| `admin` | `admin123` | Administrador | `banco.sql` |
| `financeiro` | `fin123` | Financeiro | `dados_exemplo.sql` |
| `operador` | `op123` | Operador | `dados_exemplo.sql` |

Troque a senha do administrador depois de entrar: clique no seu nome no topo da página (Minha conta).

## Estrutura de pastas

```
financeiro/
├── index.php            tela de login e painel (conteúdo muda conforme o nível)
├── login.php            valida login e senha
├── logout.php
├── conecta.php          conexão com o banco
├── includes/
│   ├── funcoes.php      funções auxiliares (segurança, formatação, upload, ordenação)
│   ├── cabecalho.php    cabeçalho e menu, iguais em todas as páginas
│   └── rodape.php
├── lancamentos/         lista com filtros, formulário, salvar, excluir, pagar
├── parceiros/           clientes e fornecedores
├── categorias/
├── usuarios/            cadastro de usuários e "Minha conta" (conta.php)
├── relatorios/          relatórios em abas
├── uploads/
│   ├── comprovantes/    imagens dos lançamentos
│   ├── fotos/           fotos dos usuários
│   └── .htaccess        impede a execução de PHP nesta pasta
├── assets/estilo.css
├── sql/
│   ├── banco.sql        criação do banco (obrigatório)
│   └── dados_exemplo.sql
└── docs/                relatório, manual do usuário, diagrama do banco e prints das telas
```

Cada módulo segue o mesmo padrão de arquivos: `lista.php` (relatório ordenável),
`form.php` (cadastro e edição), `salvar.php` (recebe o POST) e `excluir.php`.

## Banco de dados

```mermaid
erDiagram
    tb_usuarios ||--o{ tb_lancamentos : "registra"
    tb_categorias ||--o{ tb_lancamentos : "classifica"
    tb_parceiros |o--o{ tb_lancamentos : "envolve"

    tb_usuarios {
        INT id_usuario PK
        VARCHAR nome
        VARCHAR login UK
        CHAR senha "SHA-256, 64 caracteres"
        TINYINT nivel "1, 2 ou 3"
        VARCHAR foto "nulo"
        TINYINT ativo
        DATETIME criado_em
    }
    tb_categorias {
        INT id_categoria PK
        VARCHAR nome
        ENUM tipo "receita ou despesa"
    }
    tb_parceiros {
        INT id_parceiro PK
        VARCHAR nome
        ENUM tipo "cliente ou fornecedor"
        VARCHAR documento "CPF ou CNPJ"
        VARCHAR telefone
        VARCHAR email
    }
    tb_lancamentos {
        INT id_lancamento PK
        VARCHAR descricao
        DECIMAL valor "maior que zero"
        DATE data_vencimento
        DATE data_pagamento "nulo = em aberto"
        ENUM forma_pagamento "pix, credito ou debito; nulo"
        VARCHAR comprovante "nulo"
        INT id_categoria FK
        INT id_parceiro FK "nulo"
        INT id_usuario FK
        DATETIME criado_em
    }
```

Decisões de modelagem:

- **O tipo (receita ou despesa) fica só na categoria.** O lançamento herda o tipo pela chave
  estrangeira. Guardar o tipo nas duas tabelas permitiria uma "venda" do tipo despesa (3ª forma normal).
- **Clientes e fornecedores numa tabela só**, porque têm os mesmos atributos; muda apenas o campo `tipo`.
- **A situação (Pago, Vencido, Pendente) não é gravada, é calculada** pela VIEW `vw_lancamentos`
  a partir das datas. Se fosse uma coluna, uma conta pendente "viraria" vencida à meia-noite sem
  ninguém atualizar o registro.
- **Exclusões com regra:** categoria e usuário que já têm lançamentos não podem ser excluídos
  (`ON DELETE RESTRICT`). Se um parceiro for excluído, os lançamentos continuam e só perdem o vínculo
  (`ON DELETE SET NULL`).

## Segurança

| Requisito | Como foi feito |
|---|---|
| Senha com hash e salt | `hash("sha256", $senha . $login)`: o login funciona como salt. Por isso, trocar o login de um usuário exige cadastrar uma senha nova |
| SQL Injection | toda consulta com dado do usuário usa prepared statement (`mysqli_stmt_prepare` + `mysqli_stmt_bind_param`). Colunas de `ORDER BY` passam por lista branca (`ordem_segura()`) |
| XSS | todo dado exibido passa por `e()`, que usa `htmlspecialchars` |
| Controle de acesso | `exige_nivel([...])` no início de cada página protegida |
| Exclusão | só por formulário POST, nunca por link |
| Upload de imagens | tipo verificado pelo conteúdo do arquivo (`getimagesize`), não pela extensão; JPG, PNG ou WEBP de até 2 MB; o arquivo é salvo com nome aleatório; a pasta `uploads/` não executa PHP |
| Erros do banco | a mensagem técnica não aparece para o usuário |


