<?php
    $titulo = "Lançamentos";
    require_once("../includes/funcoes.php");
    exige_nivel([ADMIN, FINANCEIRO, OPERADOR]);
    require_once("../conecta.php");

    // ---------- Filtros ----------
    $f_situacao = $_GET["situacao"] ?? "";
    $f_tipo     = $_GET["tipo"] ?? "";
    $f_busca    = limpa($_GET["busca"] ?? "");

    // Monta o WHERE aos poucos, sempre com "?" e guardando os valores à parte
    $where  = [];
    $tipos  = "";
    $params = [];

    if (in_array($f_situacao, ["Pago", "Pendente", "Vencido"])) {
        $where[] = "situacao = ?";
        $tipos  .= "s";
        $params[] = $f_situacao;
    }
    if (in_array($f_tipo, ["receita", "despesa"])) {
        $where[] = "tipo = ?";
        $tipos  .= "s";
        $params[] = $f_tipo;
    }
    if ($f_busca != "") {
        $where[] = "(descricao LIKE ? OR parceiro LIKE ?)";
        $tipos  .= "ss";
        $params[] = "%$f_busca%";
        $params[] = "%$f_busca%";
    }
    // Operador só enxerga o que ele mesmo lançou
    if ($_SESSION["nivel"] == OPERADOR) {
        $where[] = "id_usuario = ?";
        $tipos  .= "i";
        $params[] = $_SESSION["id_usuario"];
    }

    $ordem = ordem_segura([
        "vencimento" => "data_vencimento",
        "descricao"  => "descricao",
        "categoria"  => "categoria",
        "parceiro"   => "parceiro",
        "valor"      => "valor",
        "situacao"   => "situacao",
        "forma"      => "forma_pagamento",
        "usuario"    => "usuario",
    ], "vencimento");

    $sql = "SELECT * FROM vw_lancamentos";
    if (count($where) > 0) {
        $sql .= " WHERE " . implode(" AND ", $where);
    }
    $sql .= " ORDER BY $ordem";

    $stmt = mysqli_stmt_init($con);
    mysqli_stmt_prepare($stmt, $sql);
    if (count($params) > 0) {
        mysqli_stmt_bind_param($stmt, $tipos, ...$params);
    }
    mysqli_stmt_execute($stmt);
    $lancamentos = mysqli_fetch_all(mysqli_stmt_get_result($stmt), MYSQLI_ASSOC);

    $pode_gerenciar = tem_nivel([ADMIN, FINANCEIRO]);

    require_once("../includes/cabecalho.php");
?>
<div class="cabecalho-pagina">
    <div>
        <h1>Lançamentos</h1>
        <div class="sub"><?php echo $_SESSION["nivel"] == OPERADOR ? "Entradas e saídas que você registrou" : "Todas as entradas e saídas da empresa"; ?></div>
    </div>
    <a href="form.php" class="btn btn-success"><i class="bi bi-plus-lg" aria-hidden="true"></i> Novo lançamento</a>
</div>

<form method="get" class="card filtros mb-3">
    <div class="row g-2">
        <div class="col-md-5">
            <label class="visually-hidden" for="busca">Buscar</label>
            <input type="search" id="busca" name="busca" class="form-control" placeholder="Buscar"
                   value="<?php echo e($f_busca); ?>">
        </div>
        <div class="col-md-3">
            <label class="visually-hidden" for="tipo">Tipo</label>
            <select id="tipo" name="tipo" class="form-select">
                <option value="">Entradas e saídas</option>
                <option value="receita" <?php if ($f_tipo == "receita") echo "selected"; ?>>Só entradas</option>
                <option value="despesa" <?php if ($f_tipo == "despesa") echo "selected"; ?>>Só saídas</option>
            </select>
        </div>
        <div class="col-md-2">
            <label class="visually-hidden" for="situacao">Situação</label>
            <select id="situacao" name="situacao" class="form-select">
                <option value="">Toda situação</option>
                <?php foreach (["Pago", "Pendente", "Vencido"] as $s) { ?>
                    <option value="<?php echo $s; ?>" <?php if ($f_situacao == $s) echo "selected"; ?>><?php echo $s == "Pendente" ? "A vencer" : $s; ?></option>
                <?php } ?>
            </select>
        </div>
        <div class="col-md-2 d-flex gap-2">
            <button class="btn btn-outline-secondary flex-fill">Filtrar</button>
            <a href="lista.php" class="btn-acao" style="height:38px;width:38px" title="Limpar filtros" aria-label="Limpar filtros"><i class="bi bi-x-lg"></i></a>
        </div>
    </div>
</form>

<div class="card">
    <div class="table-responsive">
        <table class="table table-hover align-middle">
            <thead>
                <tr>
                    <th><?php echo link_ordem("vencimento", "Vencimento"); ?></th>
                    <th><?php echo link_ordem("descricao", "Descrição"); ?></th>
                    <th class="d-none d-lg-table-cell"><?php echo link_ordem("categoria", "Categoria"); ?></th>
                    <th class="d-none d-lg-table-cell"><?php echo link_ordem("parceiro", "Cliente ou fornecedor"); ?></th>
                    <th class="text-end"><?php echo link_ordem("valor", "Valor"); ?></th>
                    <th><?php echo link_ordem("situacao", "Situação"); ?></th>
                    <th class="d-none d-md-table-cell"><?php echo link_ordem("forma", "Forma"); ?></th>
                    <th class="d-none d-lg-table-cell"><?php echo link_ordem("usuario", "Lançado por"); ?></th>
                    <th class="d-none d-lg-table-cell">Comprovante</th>
                    <?php if ($pode_gerenciar) { ?><th class="text-end"><span class="visually-hidden">Ações</span></th><?php } ?>
                </tr>
            </thead>
            <tbody>
            <?php if (count($lancamentos) == 0) { ?>
                <tr><td colspan="10" class="vazio">Nenhum lançamento encontrado</td></tr>
            <?php } ?>
            <?php foreach ($lancamentos as $l) { $id = (int)$l["id_lancamento"]; ?>
                <tr>
                    <td class="mono"><?php echo data_br($l["data_vencimento"]); ?></td>
                    <td><?php echo e($l["descricao"]); ?></td>
                    <td class="text-muted d-none d-lg-table-cell"><?php echo e($l["categoria"]); ?></td>
                    <td class="text-muted d-none d-lg-table-cell"><?php echo e($l["parceiro"] ?? "—"); ?></td>
                    <td class="text-end text-nowrap"><?php echo valor_lanc($l["tipo"], $l["valor"]); ?></td>
                    <td><?php echo carimbo($l["situacao"], $l["data_pagamento"]); ?></td>
                    <td class="text-muted d-none d-md-table-cell"><?php echo e(nome_forma($l["forma_pagamento"])); ?></td>
                    <td class="text-muted d-none d-lg-table-cell"><?php echo e($l["usuario"]); ?></td>
                    <td class="d-none d-lg-table-cell">
                        <?php if ($l["comprovante"]) { ?>
                            <a href="../uploads/comprovantes/<?php echo e($l["comprovante"]); ?>" target="_blank" title="Abrir comprovante">
                                <img src="../uploads/comprovantes/<?php echo e($l["comprovante"]); ?>" class="miniatura" alt="Comprovante">
                            </a>
                        <?php } else { echo "<span class='text-muted'>—</span>"; } ?>
                    </td>
                    <?php if ($pode_gerenciar) { ?>
                    <td class="text-end">
                        <div class="acoes">
                            <?php if (!$l["data_pagamento"]) { ?>
                                <form action="pagar.php" method="post">
                                    <input type="hidden" name="id" value="<?php echo $id; ?>">
                                    <button class="btn-acao ok" title="Marcar como pago" aria-label="Marcar como pago"><i class="bi bi-check2-circle"></i></button>
                                </form>
                            <?php } ?>
                            <a href="form.php?id=<?php echo $id; ?>" class="btn-acao" title="Editar" aria-label="Editar"><i class="bi bi-pencil"></i></a>
                            <form action="excluir.php" method="post"
                                  onsubmit="return confirm('Excluir este lançamento? Essa ação não pode ser desfeita.');">
                                <input type="hidden" name="id" value="<?php echo $id; ?>">
                                <button class="btn-acao perigo" title="Excluir" aria-label="Excluir"><i class="bi bi-trash3"></i></button>
                            </form>
                        </div>
                    </td>
                    <?php } ?>
                </tr>
            <?php } ?>
            </tbody>
        </table>
    </div>
</div>
<p class="nota"><?php echo count($lancamentos); ?> lançamento(s) · clique no título de uma coluna para ordenar</p>

<?php require_once("../includes/rodape.php"); ?>
