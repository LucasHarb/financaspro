<?php
    $titulo = "Clientes e Fornecedores";
    require_once("../includes/funcoes.php");
    exige_nivel([ADMIN, FINANCEIRO]);
    require_once("../conecta.php");

    $f_tipo  = $_GET["tipo"] ?? "";
    $f_busca = limpa($_GET["busca"] ?? "");

    $where  = [];
    $tipos  = "";
    $params = [];
    if (in_array($f_tipo, ["cliente", "fornecedor"])) {
        $where[] = "p.tipo = ?";
        $tipos  .= "s";
        $params[] = $f_tipo;
    }
    if ($f_busca != "") {
        $where[] = "(p.nome LIKE ? OR p.documento LIKE ?)";
        $tipos  .= "ss";
        $params[] = "%$f_busca%";
        $params[] = "%$f_busca%";
    }

    $ordem = ordem_segura([
        "nome"  => "p.nome",
        "tipo"  => "p.tipo",
        "qtd"   => "qtd",
        "total" => "total",
    ], "nome");

    // LEFT JOIN: mostra também quem ainda não tem nenhum lançamento
    $sql = "SELECT p.*, COUNT(l.id_lancamento) AS qtd, COALESCE(SUM(l.valor), 0) AS total
            FROM tb_parceiros p
            LEFT JOIN tb_lancamentos l ON l.id_parceiro = p.id_parceiro";
    if (count($where) > 0) {
        $sql .= " WHERE " . implode(" AND ", $where);
    }
    $sql .= " GROUP BY p.id_parceiro ORDER BY $ordem";

    $stmt = mysqli_stmt_init($con);
    mysqli_stmt_prepare($stmt, $sql);
    if (count($params) > 0) {
        mysqli_stmt_bind_param($stmt, $tipos, ...$params);
    }
    mysqli_stmt_execute($stmt);
    $parceiros = mysqli_fetch_all(mysqli_stmt_get_result($stmt), MYSQLI_ASSOC);

    require_once("../includes/cabecalho.php");
?>
<div class="cabecalho-pagina">
    <div>
        <h1>Clientes e fornecedores</h1>
        <div class="sub">Com quem a empresa compra e para quem vende</div>
    </div>
    <a href="form.php" class="btn btn-success"><i class="bi bi-plus-lg" aria-hidden="true"></i> Novo cadastro</a>
</div>

<form method="get" class="card filtros mb-3">
    <div class="row g-2">
        <div class="col-md-6">
            <input type="text" name="busca" class="form-control" placeholder="Buscar por nome ou CPF/CNPJ" aria-label="Buscar"
                   value="<?php echo e($f_busca); ?>">
        </div>
        <div class="col-md-4">
            <select name="tipo" class="form-select">
                <option value="">Clientes e fornecedores</option>
                <option value="cliente" <?php if ($f_tipo == "cliente") echo "selected"; ?>>Só clientes</option>
                <option value="fornecedor" <?php if ($f_tipo == "fornecedor") echo "selected"; ?>>Só fornecedores</option>
            </select>
        </div>
        <div class="col-md-2 d-flex gap-2">
            <button class="btn btn-outline-secondary flex-fill">Filtrar</button>
            <a href="lista.php" class="btn-acao" style="height:38px;width:38px" title="Limpar filtros" aria-label="Limpar filtros"><i class="bi bi-x-lg"></i></a>
        </div>
    </div>
</form>

<div class="card shadow-sm">
    <div class="table-responsive">
        <table class="table table-hover align-middle">
            <thead>
                <tr>
                    <th><?php echo link_ordem("nome", "Nome"); ?></th>
                    <th><?php echo link_ordem("tipo", "Tipo"); ?></th>
                    <th>CPF/CNPJ</th>
                    <th>Contato</th>
                    <th class="text-center"><?php echo link_ordem("qtd", "Lançamentos"); ?></th>
                    <th class="text-end"><?php echo link_ordem("total", "Movimentado"); ?></th>
                    <th class="text-end"><span class="visually-hidden">Ações</span></th>
                </tr>
            </thead>
            <tbody>
            <?php if (count($parceiros) == 0) { ?>
                <tr><td colspan="7" class="vazio">Nenhum cadastro encontrado</td></tr>
            <?php } ?>
            <?php foreach ($parceiros as $p) { $id = (int)$p["id_parceiro"]; ?>
                <tr>
                    <td class="fw-medium"><?php echo e($p["nome"]); ?></td>
                    <td>
                        <span class="text-muted"><?php echo e(ucfirst($p["tipo"])); ?></span>
                    </td>
                    <td class="mono text-muted"><?php echo e($p["documento"] ?: "—"); ?></td>
                    <td class="small">
                        <?php if ($p["telefone"]) echo "<span class='mono'>" . e($p["telefone"]) . "</span><br>"; ?>
                        <?php if ($p["email"]) echo "<span class='text-muted'>" . e($p["email"]) . "</span>"; ?>
                        <?php if (!$p["telefone"] && !$p["email"]) echo "<span class='text-muted'>—</span>"; ?>
                    </td>
                    <td class="text-center mono"><?php echo (int)$p["qtd"]; ?></td>
                    <td class="text-end mono"><?php echo moeda($p["total"]); ?></td>
                    <td class="text-end text-nowrap"><div class="acoes">
                        <a href="form.php?id=<?php echo $id; ?>" class="btn-acao" title="Editar" aria-label="Editar"><i class="bi bi-pencil"></i></a>
                        <form action="excluir.php" method="post" class="d-inline"
                              onsubmit="return confirm('Excluir este cadastro? Os lançamentos ligados a ele continuam existindo, mas ficam sem cliente/fornecedor.');">
                            <input type="hidden" name="id" value="<?php echo $id; ?>">
                            <button class="btn-acao perigo" title="Excluir" aria-label="Excluir"><i class="bi bi-trash3"></i></button>
                        </form>
                    </div></td>
                </tr>
            <?php } ?>
            </tbody>
        </table>
    </div>
</div>
<p class="nota"><?php echo count($parceiros); ?> cadastro(s) · clique no título de uma coluna para ordenar</p>

<?php require_once("../includes/rodape.php"); ?>
