<?php
    require_once("../includes/funcoes.php");
    exige_nivel([ADMIN, FINANCEIRO]);
    require_once("../conecta.php");

    if ($_SERVER["REQUEST_METHOD"] != "POST") {
        header("Location: lista.php");
        exit;
    }

    // Marca como pago HOJE (só se ainda não estava pago)
    $id = (int)($_POST["id"] ?? 0);
    $stmt = mysqli_stmt_init($con);
    mysqli_stmt_prepare($stmt, "UPDATE tb_lancamentos SET data_pagamento = CURDATE()
                                WHERE id_lancamento = ? AND data_pagamento IS NULL");
    mysqli_stmt_bind_param($stmt, "i", $id);
    mysqli_stmt_execute($stmt);

    if (mysqli_stmt_affected_rows($stmt) > 0) {
        avisa("Lançamento nº $id marcado como pago");
    } else {
        avisa("Não foi possível marcar como pago.", "warning");
    }
    header("Location: lista.php");
    exit;
?>
