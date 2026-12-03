<?php
    require_once("../includes/funcoes.php");
    exige_nivel([ADMIN]);
    require_once("../conecta.php");

    if ($_SERVER["REQUEST_METHOD"] != "POST") {
        header("Location: lista.php");
        exit;
    }

    $pasta = "../uploads/fotos/";

    $id      = (int)($_POST["id"] ?? 0);
    $nome    = limpa($_POST["txtnome"] ?? "");
    $login   = limpa($_POST["txtlogin"] ?? "");
    $senha   = $_POST["txtsenha"] ?? "";
    $senha2  = $_POST["txtsenha2"] ?? "";
    $nivel   = (int)($_POST["selnivel"] ?? 0);
    $ativo   = isset($_POST["chkativo"]) ? 1 : 0;
    $remover = isset($_POST["chkremover"]);
    $eu      = $id > 0 && $id == $_SESSION["id_usuario"];

    // Dados atuais (para edição)
    $atual = null;
    if ($id > 0) {
        $stmt = mysqli_stmt_init($con);
        mysqli_stmt_prepare($stmt, "SELECT login, nivel, foto FROM tb_usuarios WHERE id_usuario = ?");
        mysqli_stmt_bind_param($stmt, "i", $id);
        mysqli_stmt_execute($stmt);
        $atual = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
        if (!$atual) {
            avisa("Usuário não encontrado.", "danger");
            header("Location: lista.php");
            exit;
        }
    }

    // Proteção no servidor: ninguém tira o próprio acesso de administrador
    // nem se desativa (senão o sistema poderia ficar sem nenhum admin)
    if ($eu) {
        $nivel = (int)$atual["nivel"];
        $ativo = 1;
    }

    $mudou_login = $atual && $atual["login"] !== $login;

    $erro = "";
    if ($nome == "" || mb_strlen($nome) > 100) {
        $erro = "Informe o nome (até 100 caracteres).";
    } else if (!preg_match("/^[a-zA-Z0-9._]{3,50}$/", $login)) {
        $erro = "Login inválido: use de 3 a 50 letras, números, ponto ou sublinhado.";
    } else if (!in_array($nivel, [ADMIN, FINANCEIRO, OPERADOR])) {
        $erro = "Nível de acesso inválido.";
    } else if ($id == 0 && $senha == "") {
        $erro = "Defina uma senha para o novo usuário.";
    } else if ($mudou_login && $senha == "") {
        // O login é o SALT da senha: hash(senha + login).
        // Se o login muda e o hash não é refeito, a senha antiga para de funcionar.
        $erro = "Como o login foi alterado, defina uma senha nova.";
    } else if ($senha != "" && mb_strlen($senha) < 6) {
        $erro = "A senha deve ter pelo menos 6 caracteres.";
    } else if ($senha !== $senha2) {
        $erro = "As senhas não conferem.";
    } else {
        $stmt = mysqli_stmt_init($con);
        mysqli_stmt_prepare($stmt, "SELECT id_usuario FROM tb_usuarios WHERE login = ? AND id_usuario <> ?");
        mysqli_stmt_bind_param($stmt, "si", $login, $id);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_store_result($stmt);
        if (mysqli_stmt_num_rows($stmt) > 0) {
            $erro = "Esse login já está em uso.";
        }
    }

    $voltar = $id > 0 ? "form.php?id=$id" : "form.php";
    if ($erro != "") {
        avisa($erro, "danger");
        $_SESSION["form"] = ["nome" => $nome, "login" => $login, "nivel" => $nivel, "ativo" => $ativo];
        header("Location: $voltar");
        exit;
    }

    // Foto
    $up = salva_imagem("uplfoto", $pasta);
    if (!$up["ok"]) {
        avisa($up["erro"], "danger");
        header("Location: $voltar");
        exit;
    }
    $foto = $atual ? $atual["foto"] : null;
    if ($up["nome"]) {
        apaga_imagem($foto, $pasta);
        $foto = $up["nome"];
    } else if ($remover) {
        apaga_imagem($foto, $pasta);
        $foto = null;
    }

    $stmt = mysqli_stmt_init($con);
    if ($id == 0) {
        $hash = hash_senha($senha, $login);
        mysqli_stmt_prepare($stmt, "INSERT INTO tb_usuarios (nome, login, senha, nivel, foto, ativo) VALUES (?, ?, ?, ?, ?, ?)");
        mysqli_stmt_bind_param($stmt, "sssisi", $nome, $login, $hash, $nivel, $foto, $ativo);
        mysqli_stmt_execute($stmt);
        avisa("Usuário \"$login\" criado com sucesso");
    } else if ($senha != "") {
        $hash = hash_senha($senha, $login);
        mysqli_stmt_prepare($stmt, "UPDATE tb_usuarios SET nome = ?, login = ?, senha = ?, nivel = ?, foto = ?, ativo = ? WHERE id_usuario = ?");
        mysqli_stmt_bind_param($stmt, "sssisii", $nome, $login, $hash, $nivel, $foto, $ativo, $id);
        mysqli_stmt_execute($stmt);
        avisa("Usuário \"$login\" alterado com senha nova");
    } else {
        mysqli_stmt_prepare($stmt, "UPDATE tb_usuarios SET nome = ?, login = ?, nivel = ?, foto = ?, ativo = ? WHERE id_usuario = ?");
        mysqli_stmt_bind_param($stmt, "ssisii", $nome, $login, $nivel, $foto, $ativo, $id);
        mysqli_stmt_execute($stmt);
        avisa("Usuário \"$login\" alterado com sucesso");
    }

    // Se editou a si mesmo, atualiza o nome e a foto que aparecem no cabeçalho
    if ($eu) {
        $_SESSION["nome"] = $nome;
        $_SESSION["foto"] = $foto;
    }
    header("Location: lista.php");
    exit;
?>
