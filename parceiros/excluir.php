<?php
    require_once("../includes/funcoes.php");
    exige_nivel([ADMIN, FINANCEIRO]);
    require_once("../conecta.php");

    if ($_SERVER["REQUEST_METHOD"] != "POST") {
        header("Location: lista.php");
        exit;
    }

    $id = (int)($_POST["id"] ?? 0);

    // A FK foi criada com ON DELETE SET NULL:
    // os lançamentos desse parceiro continuam, só ficam sem cliente/fornecedor
    $stmt = mysqli_stmt_init($con);
    mysqli_stmt_prepare($stmt, "DELETE FROM tb_parceiros WHERE id_parceiro = ?");
    mysqli_stmt_bind_param($stmt, "i", $id);
    mysqli_stmt_execute($stmt);

    if (mysqli_stmt_affected_rows($stmt) > 0) {
        avisa("Cadastro excluído com sucesso");
    } else {
        avisa("Cadastro não encontrado.", "warning");
    }
    header("Location: lista.php");
    exit;
?>
