<?php
    $titulo = "Categorias";
    require_once("../includes/funcoes.php");
    exige_nivel([ADMIN]);
    require_once("../conecta.php");

    $ordem = ordem_segura([
        "nome"  => "c.nome",
        "tipo"  => "c.tipo",
        "qtd"   => "qtd",
        "total" => "total",
    ], "tipo");

    // Sem dado do usuário no SQL (a ordem vem da lista branca), mas mantemos o padrão
    $sql = "SELECT c.*, COUNT(l.id_lancamento) AS qtd, COALESCE(SUM(l.valor), 0) AS total
            FROM tb_categorias c
            LEFT JOIN tb_lancamentos l ON l.id_categoria = c.id_categoria
            GROUP BY c.id_categoria
            ORDER BY $ordem, c.nome";
    $stmt = mysqli_stmt_init($con);
    mysqli_stmt_prepare($stmt, $sql);
    mysqli_stmt_execute($stmt);
    $categorias = mysqli_fetch_all(mysqli_stmt_get_result($stmt), MYSQLI_ASSOC);

    require_once("../includes/cabecalho.php");
?>
<div class="cabecalho-pagina">
    <div>
        <h1>Categorias</h1>
        <div class="sub">Como cada entrada e saída é classificada nos relatórios</div>
    </div>
    <a href="form.php" class="btn btn-success"><i class="bi bi-plus-lg" aria-hidden="true"></i> Nova categoria</a>
</div>

<div class="card">
    <div class="table-responsive">
        <table class="table table-hover align-middle">
            <thead>
                <tr>
                    <th><?php echo link_ordem("nome", "Nome"); ?></th>
                    <th><?php echo link_ordem("tipo", "Tipo"); ?></th>
                    <th class="text-center"><?php echo link_ordem("qtd", "Lançamentos"); ?></th>
                    <th class="text-end"><?php echo link_ordem("total", "Total movimentado"); ?></th>
                    <th class="text-end"><span class="visually-hidden">Ações</span></th>
                </tr>
            </thead>
            <tbody>
            <?php if (count($categorias) == 0) { ?>
                <tr><td colspan="5" class="vazio">Nenhuma categoria ainda · comece por Vendas, Aluguel e Fornecedores</td></tr>
            <?php } ?>
            <?php foreach ($categorias as $c) { $id = (int)$c["id_categoria"]; ?>
                <tr>
                    <td class="fw-medium"><?php echo e($c["nome"]); ?></td>
                    <td>
                        <?php echo $c["tipo"] == "receita" ? "<span class='v-receita'>Entrada</span>" : "<span class='text-muted'>Saída</span>"; ?>
                    </td>
                    <td class="text-center mono"><?php echo (int)$c["qtd"]; ?></td>
                    <td class="text-end mono"><?php echo moeda($c["total"]); ?></td>
                    <td class="text-end text-nowrap"><div class="acoes">
                        <a href="form.php?id=<?php echo $id; ?>" class="btn-acao" title="Editar" aria-label="Editar"><i class="bi bi-pencil"></i></a>
                        <?php if ($c["qtd"] == 0) { ?>
                            <form action="excluir.php" method="post" class="d-inline" onsubmit="return confirm('Excluir esta categoria?');">
                                <input type="hidden" name="id" value="<?php echo $id; ?>">
                                <button class="btn-acao perigo" title="Excluir" aria-label="Excluir"><i class="bi bi-trash3"></i></button>
                            </form>
                        <?php } else { ?>
                            <button class="btn-acao" disabled title="Tem lançamentos: não pode ser excluída" aria-label="Exclusão bloqueada"><i class="bi bi-lock"></i></button>
                        <?php } ?>
                    </div></td>
                </tr>
            <?php } ?>
            </tbody>
        </table>
    </div>
</div>
<p class="nota">
    Categorias com lançamentos não podem ser excluídas, senão o histórico ficaria sem categoria
</p>

<?php require_once("../includes/rodape.php"); ?>
