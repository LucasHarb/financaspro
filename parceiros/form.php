<?php
    require_once("../includes/funcoes.php");
    exige_nivel([ADMIN, FINANCEIRO]);
    require_once("../conecta.php");

    $id = (int)($_GET["id"] ?? 0);
    $editando = $id > 0;

    $p = ["id_parceiro" => 0, "nome" => "", "tipo" => "cliente", "documento" => "", "telefone" => "", "email" => ""];

    if ($editando) {
        $stmt = mysqli_stmt_init($con);
        mysqli_stmt_prepare($stmt, "SELECT * FROM tb_parceiros WHERE id_parceiro = ? LIMIT 1");
        mysqli_stmt_bind_param($stmt, "i", $id);
        mysqli_stmt_execute($stmt);
        $p = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
        if (!$p) {
            avisa("Cadastro não encontrado.", "danger");
            header("Location: lista.php");
            exit;
        }
    }

    // Volta de erro de validação: mantém o que foi digitado
    if (isset($_SESSION["form"])) {
        $p = array_merge($p, $_SESSION["form"]);
        unset($_SESSION["form"]);
    }

    $titulo = $editando ? "Editar cadastro" : "Novo cliente/fornecedor";
    require_once("../includes/cabecalho.php");
?>
<div class="row justify-content-center">
<div class="col-lg-7">
    <h1 class="h3 mb-4"><?php echo e($titulo); ?></h1>

    <form action="salvar.php" method="post" class="card card-body p-4">
        <input type="hidden" name="id" value="<?php echo (int)$p["id_parceiro"]; ?>">

        <div class="mb-3">
            <label class="form-label">Nome / Razão social <span class="obrig">*</span></label>
            <input type="text" name="txtnome" class="form-control" required maxlength="100" value="<?php echo e($p["nome"]); ?>">
        </div>

        <div class="mb-3">
            <label class="form-label d-block">Tipo <span class="obrig">*</span></label>
            <div class="form-check form-check-inline">
                <input class="form-check-input" type="radio" name="radtipo" id="tcli" value="cliente" <?php if ($p["tipo"] == "cliente") echo "checked"; ?>>
                <label class="form-check-label" for="tcli">Cliente</label>
            </div>
            <div class="form-check form-check-inline">
                <input class="form-check-input" type="radio" name="radtipo" id="tfor" value="fornecedor" <?php if ($p["tipo"] == "fornecedor") echo "checked"; ?>>
                <label class="form-check-label" for="tfor">Fornecedor</label>
            </div>
        </div>

        <div class="row">
            <div class="col-md-6 mb-3">
                <label class="form-label">CPF / CNPJ</label>
                <input type="text" name="txtdocumento" class="form-control" maxlength="18" value="<?php echo e($p["documento"]); ?>"
                       placeholder="000.000.000-00">
            </div>
            <div class="col-md-6 mb-3">
                <label class="form-label">Telefone</label>
                <input type="text" name="txttelefone" class="form-control" maxlength="20" value="<?php echo e($p["telefone"]); ?>"
                       placeholder="(16) 99999-0000">
            </div>
        </div>

        <div class="mb-3">
            <label class="form-label">E-mail</label>
            <input type="email" name="txtemail" class="form-control" maxlength="100" value="<?php echo e($p["email"]); ?>">
        </div>

        <div class="d-flex gap-2">
            <button type="submit" class="btn btn-success">Salvar</button>
            <a href="lista.php" class="btn btn-outline-secondary">Cancelar</a>
        </div>
    </form>
</div>
</div>
<?php require_once("../includes/rodape.php"); ?>
