<?php
    require_once("../includes/funcoes.php");
    // Operador NÃO pode excluir (controle interno: quem registra não apaga)
    exige_nivel([ADMIN, FINANCEIRO]);
    require_once("../conecta.php");

    // Exclusão só por POST: um link GET poderia ser disparado sem querer
    // (ou por uma imagem maliciosa apontando para excluir.php?id=...)
    if ($_SERVER["REQUEST_METHOD"] != "POST") {
        header("Location: lista.php");
        exit;
    }

    $id = (int)($_POST["id"] ?? 0);
    if ($id < 1) {
        avisa("ID inválido.", "danger");
        header("Location: lista.php");
        exit;
    }

    // Pega o nome do comprovante antes de apagar o registro
    $stmt = mysqli_stmt_init($con);
    mysqli_stmt_prepare($stmt, "SELECT comprovante FROM tb_lancamentos WHERE id_lancamento = ?");
    mysqli_stmt_bind_param($stmt, "i", $id);
    mysqli_stmt_execute($stmt);
    $l = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

    if (!$l) {
        avisa("Lançamento não encontrado.", "danger");
    } else {
        $stmt = mysqli_stmt_init($con);
        mysqli_stmt_prepare($stmt, "DELETE FROM tb_lancamentos WHERE id_lancamento = ?");
        mysqli_stmt_bind_param($stmt, "i", $id);
        mysqli_stmt_execute($stmt);
        if (mysqli_stmt_affected_rows($stmt) > 0) {
            // Remove também o arquivo de imagem do servidor
            apaga_imagem($l["comprovante"], "../uploads/comprovantes/");
            avisa("Lançamento nº $id excluído com sucesso");
        }
    }
    header("Location: lista.php");
    exit;
?>
