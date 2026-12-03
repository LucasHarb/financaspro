<?php
    require_once("../includes/funcoes.php");
    exige_nivel([ADMIN, FINANCEIRO, OPERADOR]);
    require_once("../conecta.php");

    if ($_SERVER["REQUEST_METHOD"] != "POST") {
        header("Location: lista.php");
        exit;
    }

    $pasta = "../uploads/comprovantes/";

    // ---------- Leitura e sanitização dos campos ----------
    $id          = (int)($_POST["id"] ?? 0);
    $descricao   = limpa($_POST["txtdescricao"] ?? "");
    $valor       = (float)str_replace(",", ".", $_POST["numvalor"] ?? "0");
    $categoria   = (int)($_POST["selcategoria"] ?? 0);
    $parceiro    = (int)($_POST["selparceiro"] ?? 0);
    $vencimento  = $_POST["dtvencimento"] ?? "";
    $pagamento   = $_POST["dtpagamento"] ?? "";
    $forma       = $_POST["selforma"] ?? "";
    $remover     = isset($_POST["chkremover"]);

    $parceiro  = $parceiro > 0 ? $parceiro : null;   // 0 = "Nenhum" -> NULL no banco
    $pagamento = $pagamento != "" ? $pagamento : null;
    // Lista branca: só aceita pix, credito ou debito; qualquer outra coisa vira "não informada"
    $forma = array_key_exists($forma, FORMAS_PAGAMENTO) ? $forma : null;

    // ---------- Validação ----------
    $erro = "";
    if ($descricao == "" || mb_strlen($descricao) > 150) {
        $erro = "Informe uma descrição de até 150 caracteres.";
    } else if ($valor <= 0 || $valor > 99999999.99) {
        $erro = "Informe um valor maior que zero.";
    } else if ($categoria < 1) {
        $erro = "Selecione uma categoria.";
    } else if (!data_valida($vencimento)) {
        $erro = "Data de vencimento inválida.";
    } else if ($pagamento !== null && !data_valida($pagamento)) {
        $erro = "Data de pagamento inválida.";
    }

    $voltar = $id > 0 ? "form.php?id=$id" : "form.php";

    if ($erro != "") {
        avisa($erro, "danger");
        $_SESSION["form"] = [
            "descricao" => $descricao, "valor" => $_POST["numvalor"] ?? "", "id_categoria" => $categoria,
            "id_parceiro" => $parceiro, "data_vencimento" => $vencimento, "data_pagamento" => $pagamento,
            "forma_pagamento" => $forma,
        ];
        header("Location: $voltar");
        exit;
    }

    // ---------- Upload do comprovante (se enviado) ----------
    $up = salva_imagem("uplcomprovante", $pasta);
    if (!$up["ok"]) {
        avisa($up["erro"], "danger");
        header("Location: $voltar");
        exit;
    }
    $novo_arquivo = $up["nome"];   // null se não enviou nada

    if ($id == 0) {
        // ================= INSERIR =================
        $sql = "INSERT INTO tb_lancamentos
                (descricao, valor, data_vencimento, data_pagamento, forma_pagamento, comprovante, id_categoria, id_parceiro, id_usuario)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)";
        $stmt = mysqli_stmt_init($con);
        mysqli_stmt_prepare($stmt, $sql);
        mysqli_stmt_bind_param($stmt, "sdssssiii", $descricao, $valor, $vencimento, $pagamento,
                               $forma, $novo_arquivo, $categoria, $parceiro, $_SESSION["id_usuario"]);
        mysqli_stmt_execute($stmt);
        $novo_id = mysqli_insert_id($con);
        avisa("Lançamento nº $novo_id cadastrado com sucesso");
    } else {
        // ================= ALTERAR =================
        exige_nivel([ADMIN, FINANCEIRO]);

        // Busca o comprovante atual para saber se precisa apagar o arquivo antigo
        $stmt = mysqli_stmt_init($con);
        mysqli_stmt_prepare($stmt, "SELECT comprovante FROM tb_lancamentos WHERE id_lancamento = ?");
        mysqli_stmt_bind_param($stmt, "i", $id);
        mysqli_stmt_execute($stmt);
        $atual = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
        if (!$atual) {
            apaga_imagem($novo_arquivo, $pasta);
            avisa("Lançamento não encontrado.", "danger");
            header("Location: lista.php");
            exit;
        }

        $comprovante = $atual["comprovante"];
        if ($novo_arquivo) {
            // Enviou imagem nova: substitui e apaga a antiga do servidor
            apaga_imagem($comprovante, $pasta);
            $comprovante = $novo_arquivo;
        } else if ($remover) {
            apaga_imagem($comprovante, $pasta);
            $comprovante = null;
        }

        $sql = "UPDATE tb_lancamentos SET descricao = ?, valor = ?, data_vencimento = ?, data_pagamento = ?,
                forma_pagamento = ?, comprovante = ?, id_categoria = ?, id_parceiro = ? WHERE id_lancamento = ?";
        $stmt = mysqli_stmt_init($con);
        mysqli_stmt_prepare($stmt, $sql);
        mysqli_stmt_bind_param($stmt, "sdssssiii", $descricao, $valor, $vencimento, $pagamento,
                               $forma, $comprovante, $categoria, $parceiro, $id);
        mysqli_stmt_execute($stmt);
        avisa("Lançamento nº $id alterado com sucesso");
    }

    header("Location: lista.php");
    exit;
?>
