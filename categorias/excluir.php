<?php
    require_once("../includes/funcoes.php");
    exige_nivel([ADMIN]);
    require_once("../conecta.php");

    if ($_SERVER["REQUEST_METHOD"] != "POST") {
        header("Location: lista.php");
        exit;
    }

    $id = (int)($_POST["id"] ?? 0);

    // A FK tem ON DELETE RESTRICT: o banco recusa excluir categoria com lançamentos.
    // No PHP 8.1+ essa recusa vira exceção, então tratamos com try/catch
    // para mostrar uma mensagem amigável em vez de "Erro fatal".
    try {
        $stmt = mysqli_stmt_init($con);
        mysqli_stmt_prepare($stmt, "DELETE FROM tb_categorias WHERE id_categoria = ?");
        mysqli_stmt_bind_param($stmt, "i", $id);
        mysqli_stmt_execute($stmt);
        if (mysqli_stmt_affected_rows($stmt) > 0) {
            avisa("Categoria excluída com sucesso");
        } else {
            avisa("Categoria não encontrada.", "warning");
        }
    } catch (mysqli_sql_exception $erro) {
        avisa("Essa categoria tem lançamentos e não pode ser excluída.", "danger");
    }
    header("Location: lista.php");
    exit;
?>
