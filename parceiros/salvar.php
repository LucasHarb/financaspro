<?php
    require_once("../includes/funcoes.php");
    exige_nivel([ADMIN, FINANCEIRO]);
    require_once("../conecta.php");

    if ($_SERVER["REQUEST_METHOD"] != "POST") {
        header("Location: lista.php");
        exit;
    }

    $id        = (int)($_POST["id"] ?? 0);
    $nome      = limpa($_POST["txtnome"] ?? "");
    $tipo      = $_POST["radtipo"] ?? "";
    $documento = limpa($_POST["txtdocumento"] ?? "");
    $telefone  = limpa($_POST["txttelefone"] ?? "");
    $email     = limpa($_POST["txtemail"] ?? "");

    // Campos opcionais vazios viram NULL no banco
    $documento = $documento != "" ? $documento : null;
    $telefone  = $telefone  != "" ? $telefone  : null;
    $email     = $email     != "" ? $email     : null;

    $erro = "";
    if ($nome == "" || mb_strlen($nome) > 100) {
        $erro = "Informe um nome de até 100 caracteres.";
    } else if (!in_array($tipo, ["cliente", "fornecedor"])) {
        $erro = "Escolha se é cliente ou fornecedor.";
    } else if ($documento !== null && !preg_match("/^[0-9.\/-]{11,18}$/", $documento)) {
        $erro = "CPF/CNPJ inválido. Use só números, pontos, barra e traço.";
    } else if ($telefone !== null && !preg_match("/^[0-9 ()+-]{8,20}$/", $telefone)) {
        $erro = "Telefone inválido.";
    } else if ($email !== null && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $erro = "E-mail inválido.";
    }

    if ($erro != "") {
        avisa($erro, "danger");
        $_SESSION["form"] = ["nome" => $nome, "tipo" => $tipo, "documento" => $documento,
                             "telefone" => $telefone, "email" => $email];
        header("Location: " . ($id > 0 ? "form.php?id=$id" : "form.php"));
        exit;
    }

    $stmt = mysqli_stmt_init($con);
    if ($id == 0) {
        mysqli_stmt_prepare($stmt, "INSERT INTO tb_parceiros (nome, tipo, documento, telefone, email) VALUES (?, ?, ?, ?, ?)");
        mysqli_stmt_bind_param($stmt, "sssss", $nome, $tipo, $documento, $telefone, $email);
        mysqli_stmt_execute($stmt);
        avisa("\"$nome\" cadastrado com sucesso");
    } else {
        mysqli_stmt_prepare($stmt, "UPDATE tb_parceiros SET nome = ?, tipo = ?, documento = ?, telefone = ?, email = ?
                                    WHERE id_parceiro = ?");
        mysqli_stmt_bind_param($stmt, "sssssi", $nome, $tipo, $documento, $telefone, $email, $id);
        mysqli_stmt_execute($stmt);
        avisa("\"$nome\" alterado com sucesso");
    }
    header("Location: lista.php");
    exit;
?>
