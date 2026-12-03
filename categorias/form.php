<?php
    require_once("../includes/funcoes.php");
    exige_nivel([ADMIN]);
    require_once("../conecta.php");

    $id = (int)($_GET["id"] ?? 0);
    $editando = $id > 0;
    $c = ["id_categoria" => 0, "nome" => "", "tipo" => "despesa"];
    $qtd = 0;

    if ($editando) {
        $stmt = mysqli_stmt_init($con);
        mysqli_stmt_prepare($stmt, "SELECT c.*, (SELECT COUNT(*) FROM tb_lancamentos l WHERE l.id_categoria = c.id_categoria) AS qtd
                                    FROM tb_categorias c WHERE c.id_categoria = ? LIMIT 1");
        mysqli_stmt_bind_param($stmt, "i", $id);
        mysqli_stmt_execute($stmt);
        $c = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
        if (!$c) {
            avisa("Categoria não encontrada.", "danger");
            header("Location: lista.php");
            exit;
        }
        $qtd = (int)$c["qtd"];
    }
    if (isset($_SESSION["form"])) {
        $c = array_merge($c, $_SESSION["form"]);
        unset($_SESSION["form"]);
    }

    $titulo = $editando ? "Editar categoria" : "Nova categoria";
    require_once("../includes/cabecalho.php");
?>
<div class="row justify-content-center">
<div class="col-lg-6">
    <h1 class="h3 mb-4"><?php echo e($titulo); ?></h1>

    <form action="salvar.php" method="post" class="card card-body p-4">
        <input type="hidden" name="id" value="<?php echo (int)$c["id_categoria"]; ?>">

        <div class="mb-3">
            <label class="form-label">Nome <span class="obrig">*</span></label>
            <input type="text" name="txtnome" class="form-control" required maxlength="60" value="<?php echo e($c["nome"]); ?>"
                   placeholder="Ex.: Vendas, Aluguel, Salários">
        </div>

        <div class="mb-3">
            <label class="form-label">Tipo <span class="obrig">*</span></label>
            <?php if ($qtd > 0) { ?>
                <!-- Mudar o tipo de uma categoria já usada inverteria receitas/despesas antigas -->
                <input type="hidden" name="seltipo" value="<?php echo e($c["tipo"]); ?>">
                <input type="text" class="form-control" disabled value="<?php echo $c["tipo"] == "receita" ? "Receita (entrada)" : "Despesa (saída)"; ?>">
                <div class="form-text">O tipo não pode ser alterado porque a categoria já tem <?php echo $qtd; ?> lançamento(s)</div>
            <?php } else { ?>
                <select name="seltipo" class="form-select" required>
                    <option value="receita" <?php if ($c["tipo"] == "receita") echo "selected"; ?>>Receita (entrada de dinheiro)</option>
                    <option value="despesa" <?php if ($c["tipo"] == "despesa") echo "selected"; ?>>Despesa (saída de dinheiro)</option>
                </select>
            <?php } ?>
        </div>

        <div class="d-flex gap-2">
            <button type="submit" class="btn btn-success">Salvar</button>
            <a href="lista.php" class="btn btn-outline-secondary">Cancelar</a>
        </div>
    </form>
</div>
</div>
<?php require_once("../includes/rodape.php"); ?>
