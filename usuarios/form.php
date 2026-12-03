<?php
    require_once("../includes/funcoes.php");
    exige_nivel([ADMIN]);
    require_once("../conecta.php");

    $id = (int)($_GET["id"] ?? 0);
    $editando = $id > 0;
    $u = ["id_usuario" => 0, "nome" => "", "login" => "", "nivel" => OPERADOR, "ativo" => 1, "foto" => null];

    if ($editando) {
        // Nunca buscamos a senha (hash) para exibir na tela
        $stmt = mysqli_stmt_init($con);
        mysqli_stmt_prepare($stmt, "SELECT id_usuario, nome, login, nivel, ativo, foto FROM tb_usuarios WHERE id_usuario = ? LIMIT 1");
        mysqli_stmt_bind_param($stmt, "i", $id);
        mysqli_stmt_execute($stmt);
        $u = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
        if (!$u) {
            avisa("Usuário não encontrado.", "danger");
            header("Location: lista.php");
            exit;
        }
    }
    if (isset($_SESSION["form"])) {
        $u = array_merge($u, $_SESSION["form"]);
        unset($_SESSION["form"]);
    }
    $eu = $editando && $id == $_SESSION["id_usuario"];

    $titulo = $editando ? "Editar usuário" : "Novo usuário";
    require_once("../includes/cabecalho.php");
?>
<div class="row justify-content-center">
<div class="col-lg-7">
    <h1 class="h3 mb-3"><i class="bi bi-person-<?php echo $editando ? "gear" : "plus"; ?>"></i> <?php echo e($titulo); ?></h1>

    <form action="salvar.php" method="post" enctype="multipart/form-data" class="card card-body p-4">
        <input type="hidden" name="id" value="<?php echo (int)$u["id_usuario"]; ?>">

        <div class="mb-3">
            <label class="form-label">Nome completo <span class="obrig">*</span></label>
            <input type="text" name="txtnome" class="form-control" required maxlength="100" value="<?php echo e($u["nome"]); ?>">
        </div>

        <div class="mb-3">
            <label class="form-label">Login <span class="obrig">*</span></label>
            <input type="text" name="txtlogin" class="form-control" required maxlength="50" pattern="[a-zA-Z0-9._]{3,50}"
                   value="<?php echo e($u["login"]); ?>">
            <div class="form-text">De 3 a 50 caracteres: letras, números, ponto e sublinhado (sem espaços)</div>
        </div>

        <div class="row">
            <div class="col-md-6 mb-3">
                <label class="form-label">Senha <?php if (!$editando) echo '<span class="obrig">*</span>'; ?></label>
                <input type="password" name="txtsenha" class="form-control" minlength="6" <?php echo $editando ? "" : "required"; ?> autocomplete="new-password">
            </div>
            <div class="col-md-6 mb-3">
                <label class="form-label">Confirmar senha <?php if (!$editando) echo '<span class="obrig">*</span>'; ?></label>
                <input type="password" name="txtsenha2" class="form-control" minlength="6" <?php echo $editando ? "" : "required"; ?> autocomplete="new-password">
            </div>
            <?php if ($editando) { ?>
            <div class="col-12 mb-3 form-text mt-n2">
                Deixe em branco para manter a senha atual. <strong>Se mudar o login, é obrigatório definir uma senha nova</strong>
                (o login faz parte do hash da senha).
            </div>
            <?php } ?>
        </div>

        <div class="row">
            <div class="col-md-6 mb-3">
                <label class="form-label">Nível de acesso <span class="obrig">*</span></label>
                <?php if ($eu) { ?>
                    <input type="hidden" name="selnivel" value="<?php echo (int)$u["nivel"]; ?>">
                    <input type="text" class="form-control" disabled value="<?php echo e(nome_nivel($u["nivel"])); ?>">
                    <div class="form-text">Você não pode alterar o seu próprio nível</div>
                <?php } else { ?>
                    <select name="selnivel" class="form-select">
                        <?php foreach ([ADMIN, FINANCEIRO, OPERADOR] as $n) { ?>
                            <option value="<?php echo $n; ?>" <?php if ($u["nivel"] == $n) echo "selected"; ?>><?php echo e(nome_nivel($n)); ?></option>
                        <?php } ?>
                    </select>
                <?php } ?>
            </div>
            <div class="col-md-6 mb-3 d-flex align-items-end">
                <div class="form-check form-switch mb-2">
                    <input class="form-check-input" type="checkbox" name="chkativo" value="1" id="chkativo"
                           <?php if ($u["ativo"]) echo "checked"; ?> <?php if ($eu) echo "disabled"; ?>>
                    <label class="form-check-label" for="chkativo">Usuário ativo (pode fazer login)</label>
                    <?php if ($eu) { ?><input type="hidden" name="chkativo" value="1"><?php } ?>
                </div>
            </div>
        </div>

        <div class="nota mt-0 mb-4">
            <strong>Administrador:</strong> tudo, inclusive usuários e categorias ·
            <strong>Financeiro:</strong> lançamentos, clientes/fornecedores e relatórios ·
            <strong>Operador:</strong> só registra lançamentos e vê os próprios
        </div>

        <div class="mb-3">
            <label class="form-label">Foto</label>
            <?php if ($u["foto"]) { ?>
                <div class="d-flex align-items-center gap-3 mb-2">
                    <img src="../uploads/fotos/<?php echo e($u["foto"]); ?>" class="avatar avatar-lg" alt="Foto atual">
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" name="chkremover" value="1" id="chkremover">
                        <label class="form-check-label text-danger" for="chkremover">Remover foto atual</label>
                    </div>
                </div>
            <?php } ?>
            <input type="file" name="uplfoto" class="form-control" accept=".jpg,.jpeg,.png,.webp">
            <div class="form-text">JPG, PNG ou WEBP, até 2 MB</div>
        </div>

        <div class="d-flex gap-2">
            <button type="submit" class="btn btn-success">Salvar</button>
            <a href="lista.php" class="btn btn-outline-secondary">Cancelar</a>
        </div>
    </form>
</div>
</div>
<?php require_once("../includes/rodape.php"); ?>
