<?php
    $titulo = "Usuários";
    require_once("../includes/funcoes.php");
    exige_nivel([ADMIN]);
    require_once("../conecta.php");

    $ordem = ordem_segura([
        "nome"   => "u.nome",
        "login"  => "u.login",
        "nivel"  => "u.nivel",
        "ativo"  => "u.ativo",
        "qtd"    => "qtd",
        "criado" => "u.criado_em",
    ], "nome");

    $sql = "SELECT u.id_usuario, u.nome, u.login, u.nivel, u.foto, u.ativo, u.criado_em,
                   COUNT(l.id_lancamento) AS qtd
            FROM tb_usuarios u
            LEFT JOIN tb_lancamentos l ON l.id_usuario = u.id_usuario
            GROUP BY u.id_usuario
            ORDER BY $ordem";
    $stmt = mysqli_stmt_init($con);
    mysqli_stmt_prepare($stmt, $sql);
    mysqli_stmt_execute($stmt);
    $usuarios = mysqli_fetch_all(mysqli_stmt_get_result($stmt), MYSQLI_ASSOC);

    require_once("../includes/cabecalho.php");
?>
<div class="cabecalho-pagina">
    <div>
        <h1>Usuários</h1>
        <div class="sub">Quem acessa o sistema e o que cada um pode fazer</div>
    </div>
    <a href="form.php" class="btn btn-success"><i class="bi bi-plus-lg" aria-hidden="true"></i> Novo usuário</a>
</div>

<div class="card">
    <div class="table-responsive">
        <table class="table table-hover align-middle">
            <thead>
                <tr>
                    <th><?php echo link_ordem("nome", "Nome"); ?></th>
                    <th><?php echo link_ordem("login", "Login"); ?></th>
                    <th><?php echo link_ordem("nivel", "Nível"); ?></th>
                    <th><?php echo link_ordem("ativo", "Situação"); ?></th>
                    <th class="text-center"><?php echo link_ordem("qtd", "Lançamentos"); ?></th>
                    <th><?php echo link_ordem("criado", "Desde"); ?></th>
                    <th class="text-end"><span class="visually-hidden">Ações</span></th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($usuarios as $u) {
                $id = (int)$u["id_usuario"];
                $eu = $id == $_SESSION["id_usuario"];
            ?>
                <tr class="<?php echo $u["ativo"] ? "" : "text-muted"; ?>">
                    <td>
                        <div class="d-flex align-items-center gap-3">
                            <?php echo avatar($u["nome"], $u["foto"]); ?>
                            <span class="fw-medium"><?php echo e($u["nome"]); ?></span>
                            <?php if ($eu) echo "<span class='text-muted small'>você</span>"; ?>
                        </div>
                    </td>
                    <td class="mono"><?php echo e($u["login"]); ?></td>
                    <td><?php echo e(nome_nivel($u["nivel"])); ?></td>
                    <td><?php echo $u["ativo"] ? "<span class='ponto ponto-ok'>Ativo</span>" : "<span class='ponto'>Inativo</span>"; ?></td>
                    <td class="text-center mono"><?php echo (int)$u["qtd"]; ?></td>
                    <td class="mono text-muted"><?php echo data_br($u["criado_em"]); ?></td>
                    <td class="text-end text-nowrap"><div class="acoes">
                        <a href="form.php?id=<?php echo $id; ?>" class="btn-acao" title="Editar" aria-label="Editar"><i class="bi bi-pencil"></i></a>
                        <?php if (!$eu && $u["qtd"] == 0) { ?>
                            <form action="excluir.php" method="post" class="d-inline" onsubmit="return confirm('Excluir este usuário?');">
                                <input type="hidden" name="id" value="<?php echo $id; ?>">
                                <button class="btn-acao perigo" title="Excluir" aria-label="Excluir"><i class="bi bi-trash3"></i></button>
                            </form>
                        <?php } else { ?>
                            <button class="btn-acao" disabled
                                    title="<?php echo $eu ? "Você não pode excluir a si mesmo" : "Tem lançamentos: desative em vez de excluir"; ?>" aria-label="Exclusão bloqueada">
                                <i class="bi bi-lock"></i>
                            </button>
                        <?php } ?>
                    </div></td>
                </tr>
            <?php } ?>
            </tbody>
        </table>
    </div>
</div>
<p class="nota">
    Quem já fez lançamentos não pode ser excluído, porque o histórico mostra quem lançou cada registro.
    Para tirar o acesso, edite o usuário e desmarque "ativo".
</p>

<?php require_once("../includes/rodape.php"); ?>
