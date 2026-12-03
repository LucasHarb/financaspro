<?php
    require_once("../includes/funcoes.php");
    exige_nivel([ADMIN]);
    require_once("../conecta.php");

    if ($_SERVER["REQUEST_METHOD"] != "POST") {
        header("Location: lista.php");
        exit;
    }

    $id = (int)($_POST["id"] ?? 0);

    if ($id == $_SESSION["id_usuario"]) {
        avisa("Você não pode excluir o seu próprio usuário.", "danger");
        header("Location: lista.php");
        exit;
    }

    $stmt = mysqli_stmt_init($con);
    mysqli_stmt_prepare($stmt, "SELECT foto FROM tb_usuarios WHERE id_usuario = ?");
    mysqli_stmt_bind_param($stmt, "i", $id);
    mysqli_stmt_execute($stmt);
    $u = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

    if (!$u) {
        avisa("Usuário não encontrado.", "warning");
    } else {
        // ON DELETE RESTRICT: quem tem lançamentos não pode ser excluído
        try {
            $stmt = mysqli_stmt_init($con);
            mysqli_stmt_prepare($stmt, "DELETE FROM tb_usuarios WHERE id_usuario = ?");
            mysqli_stmt_bind_param($stmt, "i", $id);
            mysqli_stmt_execute($stmt);
            apaga_imagem($u["foto"], "../uploads/fotos/");
            avisa("Usuário excluído com sucesso");
        } catch (mysqli_sql_exception $erro) {
            avisa("Esse usuário tem lançamentos e não pode ser excluído. Desative-o em vez disso.", "danger");
        }
    }
    header("Location: lista.php");
    exit;
?>
