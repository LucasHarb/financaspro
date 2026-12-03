<?php
    require_once("../includes/funcoes.php");
    exige_nivel([ADMIN, FINANCEIRO, OPERADOR]);
    require_once("../conecta.php");

    $id = (int)($_GET["id"] ?? 0);
    $editando = $id > 0;

    // Valores padrão de um lançamento novo
    $l = [
        "id_lancamento" => 0, "descricao" => "", "valor" => "", "id_categoria" => 0,
        "id_parceiro" => 0, "data_vencimento" => date("Y-m-d"), "data_pagamento" => "",
        "forma_pagamento" => null, "comprovante" => null,
    ];

    if ($editando) {
        // Só Administrador e Financeiro podem editar
        exige_nivel([ADMIN, FINANCEIRO]);
        $stmt = mysqli_stmt_init($con);
        mysqli_stmt_prepare($stmt, "SELECT * FROM tb_lancamentos WHERE id_lancamento = ? LIMIT 1");
        mysqli_stmt_bind_param($stmt, "i", $id);
        mysqli_stmt_execute($stmt);
        $l = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
        if (!$l) {
            avisa("Lançamento não encontrado.", "danger");
            header("Location: lista.php");
            exit;
        }
    }

    // Se voltou de um erro de validação, reaproveita o que o usuário digitou
    if (isset($_SESSION["form"])) {
        $l = array_merge($l, $_SESSION["form"]);
        unset($_SESSION["form"]);
    }

    // Opções dos <select>: sem parâmetro, mas no padrão prepare/execute
    $stmt = mysqli_stmt_init($con);
    mysqli_stmt_prepare($stmt, "SELECT id_categoria, nome, tipo FROM tb_categorias ORDER BY tipo DESC, nome ASC");
    mysqli_stmt_execute($stmt);
    $categorias = mysqli_fetch_all(mysqli_stmt_get_result($stmt), MYSQLI_ASSOC);

    $stmt = mysqli_stmt_init($con);
    mysqli_stmt_prepare($stmt, "SELECT id_parceiro, nome, tipo FROM tb_parceiros ORDER BY nome ASC");
    mysqli_stmt_execute($stmt);
    $parceiros = mysqli_fetch_all(mysqli_stmt_get_result($stmt), MYSQLI_ASSOC);

    $titulo = $editando ? "Editar lançamento" : "Novo lançamento";
    require_once("../includes/cabecalho.php");
?>
<div class="row justify-content-center">
<div class="col-lg-8">
    <h1 class="h3 mb-4"><?php echo e($titulo); ?></h1>

    <?php if (count($categorias) == 0) { ?>
        <div class="alert alert-warning"><i class="bi bi-exclamation-circle" aria-hidden="true"></i>
            Nenhuma categoria cadastrada ainda. Peça ao administrador para cadastrar as categorias antes de lançar.
        </div>
    <?php } ?>

    <!-- enctype obrigatório para enviar arquivo ($_FILES) -->
    <form action="salvar.php" method="post" enctype="multipart/form-data" class="card card-body p-4">
        <input type="hidden" name="id" value="<?php echo (int)$l["id_lancamento"]; ?>">

        <div class="mb-3">
            <label class="form-label">Descrição <span class="obrig">*</span></label>
            <input type="text" name="txtdescricao" class="form-control" required maxlength="150"
                   value="<?php echo e($l["descricao"]); ?>" placeholder="Ex.: Vendas do dia, Conta de luz...">
        </div>

        <div class="row">
            <div class="col-md-6 mb-3">
                <label class="form-label">Categoria <span class="obrig">*</span></label>
                <select name="selcategoria" class="form-select" required>
                    <option value="">Selecione</option>
                    <?php
                        // Agrupa as categorias em Receitas / Despesas
                        $grupo = "";
                        foreach ($categorias as $c) {
                            if ($c["tipo"] != $grupo) {
                                if ($grupo != "") echo "</optgroup>";
                                $grupo = $c["tipo"];
                                echo "<optgroup label='" . ($grupo == "receita" ? "Receitas (entradas)" : "Despesas (saídas)") . "'>";
                            }
                            $sel = $c["id_categoria"] == $l["id_categoria"] ? "selected" : "";
                            echo "<option value='" . (int)$c["id_categoria"] . "' $sel>" . e($c["nome"]) . "</option>";
                        }
                        if ($grupo != "") echo "</optgroup>";
                    ?>
                </select>
            </div>
            <div class="col-md-6 mb-3">
                <label class="form-label">Valor (R$) <span class="obrig">*</span></label>
                <input type="number" name="numvalor" class="form-control" required min="0.01" step="0.01"
                       value="<?php echo e($l["valor"]); ?>" placeholder="0,00">
            </div>
        </div>

        <div class="mb-3">
            <label class="form-label">Cliente ou fornecedor</label>
            <select name="selparceiro" class="form-select">
                <option value="0">Nenhum</option>
                <?php foreach ($parceiros as $p) {
                    $sel = $p["id_parceiro"] == $l["id_parceiro"] ? "selected" : "";
                ?>
                    <option value="<?php echo (int)$p["id_parceiro"]; ?>" <?php echo $sel; ?>>
                        <?php echo e($p["nome"]) . " (" . e($p["tipo"]) . ")"; ?>
                    </option>
                <?php } ?>
            </select>
        </div>

        <div class="row">
            <div class="col-md-6 mb-3">
                <label class="form-label">Data de vencimento <span class="obrig">*</span></label>
                <input type="date" name="dtvencimento" class="form-control" required
                       value="<?php echo e($l["data_vencimento"]); ?>">
            </div>
            <div class="col-md-6 mb-3">
                <label class="form-label">Data de pagamento</label>
                <input type="date" name="dtpagamento" class="form-control"
                       value="<?php echo e($l["data_pagamento"]); ?>">
                <div class="form-text">Deixe em branco se ainda não foi pago ou recebido</div>
            </div>
        </div>

        <div class="mb-3">
            <label class="form-label" for="selforma">Forma de pagamento</label>
            <select name="selforma" id="selforma" class="form-select">
                <option value="">Não informada</option>
                <?php foreach (FORMAS_PAGAMENTO as $valor => $rotulo) { ?>
                    <option value="<?php echo e($valor); ?>" <?php if ($l["forma_pagamento"] == $valor) echo "selected"; ?>><?php echo e($rotulo); ?></option>
                <?php } ?>
            </select>
        </div>

        <div class="mb-3">
            <label class="form-label">Comprovante (imagem)</label>
            <?php if ($l["comprovante"]) { ?>
                <div class="d-flex align-items-center gap-3 mb-2">
                    <a href="../uploads/comprovantes/<?php echo e($l["comprovante"]); ?>" target="_blank">
                        <img src="../uploads/comprovantes/<?php echo e($l["comprovante"]); ?>" class="miniatura rounded border" alt="Comprovante atual">
                    </a>
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" name="chkremover" value="1" id="chkremover">
                        <label class="form-check-label text-danger" for="chkremover">Remover comprovante atual</label>
                    </div>
                </div>
                <div class="form-text mb-1">Envie outra imagem abaixo para substituir</div>
            <?php } ?>
            <input type="file" name="uplcomprovante" class="form-control" accept=".jpg,.jpeg,.png,.webp">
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
