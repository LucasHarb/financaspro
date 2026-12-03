<?php
    // "Minha conta": qualquer usuário logado troca a PRÓPRIA senha e foto
    $titulo = "Minha conta";
    require_once("../includes/funcoes.php");
    exige_nivel([ADMIN, FINANCEIRO, OPERADOR]);
    require_once("../conecta.php");

    $pasta = "../uploads/fotos/";
    $id = (int)$_SESSION["id_usuario"];   // sempre o próprio usuário, nunca vem do formulário

    $stmt = mysqli_stmt_init($con);
    mysqli_stmt_prepare($stmt, "SELECT nome, login, senha, nivel, foto FROM tb_usuarios WHERE id_usuario = ?");
    mysqli_stmt_bind_param($stmt, "i", $id);
    mysqli_stmt_execute($stmt);
    $u = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

    if ($_SERVER["REQUEST_METHOD"] == "POST") {
        $atual   = $_POST["txtatual"] ?? "";
        $nova    = $_POST["txtnova"] ?? "";
        $nova2   = $_POST["txtnova2"] ?? "";
        $remover = isset($_POST["chkremover"]);
        $erro = "";

        // Troca de senha (opcional): exige a senha atual
        if ($nova != "" || $atual != "") {
            if (hash_senha($atual, $u["login"]) !== $u["senha"]) {
                $erro = "Senha atual incorreta.";
            } else if (mb_strlen($nova) < 6) {
                $erro = "A nova senha deve ter pelo menos 6 caracteres.";
            } else if ($nova !== $nova2) {
                $erro = "As novas senhas não conferem.";
            } else {
                $hash = hash_senha($nova, $u["login"]);
                $stmt = mysqli_stmt_init($con);
                mysqli_stmt_prepare($stmt, "UPDATE tb_usuarios SET senha = ? WHERE id_usuario = ?");
                mysqli_stmt_bind_param($stmt, "si", $hash, $id);
                mysqli_stmt_execute($stmt);
            }
        }

        // Foto
        if ($erro == "") {
            $up = salva_imagem("uplfoto", $pasta);
            if (!$up["ok"]) {
                $erro = $up["erro"];
            } else if ($up["nome"] || $remover) {
                apaga_imagem($u["foto"], $pasta);
                $foto = $up["nome"];   // null quando só removeu
                $stmt = mysqli_stmt_init($con);
                mysqli_stmt_prepare($stmt, "UPDATE tb_usuarios SET foto = ? WHERE id_usuario = ?");
                mysqli_stmt_bind_param($stmt, "si", $foto, $id);
                mysqli_stmt_execute($stmt);
                $_SESSION["foto"] = $foto;
            }
        }

        if ($erro != "") {
            avisa($erro, "danger");
        } else {
            avisa("Dados atualizados com sucesso");
        }
        header("Location: conta.php");
        exit;
    }

    require_once("../includes/cabecalho.php");
?>
<div class="row justify-content-center">
<div class="col-lg-6">
    <h1 class="h3 mb-4">Minha conta</h1>

    <div class="card shadow-sm mb-3">
        <div class="card-body d-flex align-items-center gap-3">
            <?php echo avatar($u["nome"], $u["foto"], "avatar-lg"); ?>
            <div>
                <div class="h5 mb-0"><?php echo e($u["nome"]); ?></div>
                <div class="text-muted small">Login <span class="mono"><?php echo e($u["login"]); ?></span></div>
                <div class="text-muted small"><?php echo e(nome_nivel($u["nivel"])); ?></div>
            </div>
        </div>
    </div>

    <form method="post" enctype="multipart/form-data" class="card card-body p-4">
        <h2 class="h6">Foto</h2>
        <?php if ($u["foto"]) { ?>
            <div class="form-check mb-2">
                <input class="form-check-input" type="checkbox" name="chkremover" value="1" id="chkremover">
                <label class="form-check-label text-danger" for="chkremover">Remover foto atual</label>
            </div>
        <?php } ?>
        <input type="file" name="uplfoto" class="form-control mb-3" accept=".jpg,.jpeg,.png,.webp">

        <h2 class="h6">Trocar senha <small class="text-muted fw-normal">(deixe em branco para manter)</small></h2>
        <input type="password" name="txtatual" class="form-control mb-2" placeholder="Senha atual" autocomplete="current-password">
        <div class="row g-2 mb-3">
            <div class="col"><input type="password" name="txtnova" class="form-control" placeholder="Nova senha" minlength="6" autocomplete="new-password"></div>
            <div class="col"><input type="password" name="txtnova2" class="form-control" placeholder="Confirmar nova senha" minlength="6" autocomplete="new-password"></div>
        </div>

        <button type="submit" class="btn btn-success">Salvar alterações</button>
    </form>
</div>
</div>
<?php require_once("../includes/rodape.php"); ?>
