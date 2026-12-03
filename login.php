<?php
    require_once("includes/funcoes.php");
    require_once("conecta.php");

    if ($_SERVER["REQUEST_METHOD"] != "POST") {
        header("Location: index.php");
        exit;
    }

    $login = limpa($_POST["txtlogin"] ?? "");
    $senha = $_POST["txtsenha"] ?? "";   // senha não é "limpa": qualquer caractere é válido
    $hash  = hash_senha($senha, $login);

    // Prepared statement: o login digitado nunca entra direto no SQL
    $sql = "SELECT id_usuario, nome, nivel, foto FROM tb_usuarios
            WHERE login = ? AND senha = ? AND ativo = 1 LIMIT 1";
    $stmt = mysqli_stmt_init($con);
    mysqli_stmt_prepare($stmt, $sql);
    mysqli_stmt_bind_param($stmt, "ss", $login, $hash);
    mysqli_stmt_execute($stmt);
    $usuario = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

    if ($usuario) {
        // Gera um novo ID de sessão ao logar (evita "sequestro de sessão")
        session_regenerate_id(true);
        $_SESSION["id_usuario"] = $usuario["id_usuario"];
        $_SESSION["nome"]       = $usuario["nome"];
        $_SESSION["nivel"]      = (int)$usuario["nivel"];
        $_SESSION["foto"]       = $usuario["foto"];
    } else {
        // Mensagem genérica: não revela se o erro foi no login ou na senha
        avisa("Login ou senha inválidos.", "danger");
    }
    header("Location: index.php");
    exit;
?>
