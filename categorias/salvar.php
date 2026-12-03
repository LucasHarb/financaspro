<?php
    require_once("../includes/funcoes.php");
    exige_nivel([ADMIN]);
    require_once("../conecta.php");

    if ($_SERVER["REQUEST_METHOD"] != "POST") {
        header("Location: lista.php");
        exit;
    }

    $id   = (int)($_POST["id"] ?? 0);
    $nome = limpa($_POST["txtnome"] ?? "");
    $tipo = $_POST["seltipo"] ?? "";

    $erro = "";
    if ($nome == "" || mb_strlen($nome) > 60) {
        $erro = "Informe um nome de até 60 caracteres.";
    } else if (!in_array($tipo, ["receita", "despesa"])) {
        $erro = "Escolha o tipo da categoria.";
    } else {
        // Não deixa repetir nome dentro do mesmo tipo
        $stmt = mysqli_stmt_init($con);
        mysqli_stmt_prepare($stmt, "SELECT id_categoria FROM tb_categorias WHERE nome = ? AND tipo = ? AND id_categoria <> ?");
        mysqli_stmt_bind_param($stmt, "ssi", $nome, $tipo, $id);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_store_result($stmt);
        if (mysqli_stmt_num_rows($stmt) > 0) {
            $erro = "Já existe uma categoria \"$nome\" desse tipo.";
        }
    }

    if ($erro == "" && $id > 0) {
        // Segurança no servidor: o form esconde o select, mas alguém poderia forjar o POST
        $stmt = mysqli_stmt_init($con);
        mysqli_stmt_prepare($stmt, "SELECT c.tipo, (SELECT COUNT(*) FROM tb_lancamentos l WHERE l.id_categoria = c.id_categoria) AS qtd
                                    FROM tb_categorias c WHERE c.id_categoria = ?");
        mysqli_stmt_bind_param($stmt, "i", $id);
        mysqli_stmt_execute($stmt);
        $atual = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
        if (!$atual) {
            $erro = "Categoria não encontrada.";
        } else if ($atual["qtd"] > 0 && $atual["tipo"] != $tipo) {
            $erro = "O tipo não pode ser alterado: a categoria já tem lançamentos.";
        }
    }

    if ($erro != "") {
        avisa($erro, "danger");
        $_SESSION["form"] = ["nome" => $nome, "tipo" => $tipo];
        header("Location: " . ($id > 0 ? "form.php?id=$id" : "form.php"));
        exit;
    }

    $stmt = mysqli_stmt_init($con);
    if ($id == 0) {
        mysqli_stmt_prepare($stmt, "INSERT INTO tb_categorias (nome, tipo) VALUES (?, ?)");
        mysqli_stmt_bind_param($stmt, "ss", $nome, $tipo);
        mysqli_stmt_execute($stmt);
        avisa("Categoria \"$nome\" criada com sucesso");
    } else {
        mysqli_stmt_prepare($stmt, "UPDATE tb_categorias SET nome = ?, tipo = ? WHERE id_categoria = ?");
        mysqli_stmt_bind_param($stmt, "ssi", $nome, $tipo, $id);
        mysqli_stmt_execute($stmt);
        avisa("Categoria \"$nome\" alterada com sucesso");
    }
    header("Location: lista.php");
    exit;
?>
