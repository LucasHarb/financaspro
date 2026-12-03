<?php
    require_once("includes/funcoes.php");
    $titulo = esta_logado() ? "Painel" : "Entrar";
    require_once("conecta.php");

    // ---------- Dados do painel (só se estiver logado) ----------
    if (esta_logado()) {
        $mes = date("Y-m");

        if (tem_nivel([ADMIN, FINANCEIRO])) {
            // Totais PAGOS no mês atual
            $sql = "SELECT
                        COALESCE(SUM(CASE WHEN tipo = 'receita' THEN valor END), 0) AS receitas,
                        COALESCE(SUM(CASE WHEN tipo = 'despesa' THEN valor END), 0) AS despesas
                    FROM vw_lancamentos
                    WHERE situacao = 'Pago' AND DATE_FORMAT(data_pagamento, '%Y-%m') = ?";
            $stmt = mysqli_stmt_init($con);
            mysqli_stmt_prepare($stmt, $sql);
            mysqli_stmt_bind_param($stmt, "s", $mes);
            mysqli_stmt_execute($stmt);
            $totais = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
            $saldo = $totais["receitas"] - $totais["despesas"];

            // Contas vencidas
            // Sem parâmetro (não há bind_param), mas segue o padrão prepare/execute
            $sql = "SELECT COUNT(*) AS qtd, COALESCE(SUM(valor), 0) AS total
                    FROM vw_lancamentos WHERE situacao = 'Vencido'";
            $stmt = mysqli_stmt_init($con);
            mysqli_stmt_prepare($stmt, $sql);
            mysqli_stmt_execute($stmt);
            $vencidos = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

            // Próximos vencimentos
            $sql = "SELECT * FROM vw_lancamentos
                    WHERE situacao IN ('Vencido', 'Pendente')
                    ORDER BY data_vencimento ASC LIMIT 5";
            $stmt = mysqli_stmt_init($con);
            mysqli_stmt_prepare($stmt, $sql);
            mysqli_stmt_execute($stmt);
            $proximos = mysqli_fetch_all(mysqli_stmt_get_result($stmt), MYSQLI_ASSOC);
        } else {
            // Operador: vê apenas os próprios lançamentos recentes
            $sql = "SELECT * FROM vw_lancamentos WHERE id_usuario = ?
                    ORDER BY id_lancamento DESC LIMIT 5";
            $stmt = mysqli_stmt_init($con);
            mysqli_stmt_prepare($stmt, $sql);
            mysqli_stmt_bind_param($stmt, "i", $_SESSION["id_usuario"]);
            mysqli_stmt_execute($stmt);
            $proximos = mysqli_fetch_all(mysqli_stmt_get_result($stmt), MYSQLI_ASSOC);
        }
    }

    require_once("includes/cabecalho.php");
?>

<?php if (!esta_logado()) { ?>
    <!-- ================= TELA DE ENTRADA ================= -->
    <section class="entrada">
        <div class="row w-100 g-5 align-items-center mx-0">
            <div class="col-lg-7 px-0">
                <h1>O livro-caixa do seu comércio, sem caderno</h1>
                <p class="sub">
                    Registre cada entrada e saída com o comprovante, veja quais contas venceram
                    e feche o mês sabendo quanto sobrou.
                </p>

                <!-- Prévia do sistema com dados de exemplo -->
                <div class="card previa d-none d-md-block" aria-hidden="true">
                    <table class="table">
                        <tbody>
                            <tr><td>Vendas do dia</td><td class="text-end"><?php echo valor_lanc("receita", 1430); ?></td><td class="text-end"><?php echo carimbo("Pago", date("Y-m-d")); ?></td></tr>
                            <tr><td>Aluguel da loja</td><td class="text-end"><?php echo valor_lanc("despesa", 1800); ?></td><td class="text-end"><?php echo carimbo("Vencido"); ?></td></tr>
                            <tr><td>Conta de energia</td><td class="text-end"><?php echo valor_lanc("despesa", 320.75); ?></td><td class="text-end"><?php echo carimbo("Pendente"); ?></td></tr>
                        </tbody>
                    </table>
                </div>
            </div>
            <div class="col-lg-5 px-0">
                <div class="card login-box ms-lg-auto">
                    <div class="card-body p-4">
                        <h2 class="h5 mb-1">Entrar</h2>
                        <p class="text-muted small mb-4">Use o login criado pelo administrador</p>
                        <form action="login.php" method="post">
                            <div class="mb-3">
                                <label class="form-label" for="txtlogin">Login</label>
                                <input type="text" id="txtlogin" name="txtlogin" class="form-control" required maxlength="50" autofocus autocomplete="username">
                            </div>
                            <div class="mb-4">
                                <label class="form-label" for="txtsenha">Senha</label>
                                <input type="password" id="txtsenha" name="txtsenha" class="form-control" required autocomplete="current-password">
                            </div>
                            <button type="submit" class="btn btn-success w-100" style="height:44px">Entrar</button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </section>

<?php } else { ?>
    <!-- ================= PAINEL ================= -->
    <div class="cabecalho-pagina">
        <div>
            <h1>Painel</h1>
            <div class="sub">
                <?php echo tem_nivel([ADMIN, FINANCEIRO]) ? "Fechamento de " . e(mes_extenso()) : "Seus últimos lançamentos"; ?>
            </div>
        </div>
        <a href="lancamentos/form.php" class="btn btn-success"><i class="bi bi-plus-lg" aria-hidden="true"></i> Novo lançamento</a>
    </div>

    <?php if (tem_nivel([ADMIN, FINANCEIRO])) { ?>
    <div class="row g-4 mb-4">
        <!-- Momento: o fechamento do mês como uma página de livro-caixa -->
        <div class="col-lg-7">
            <div class="card livro h-100">
                <div class="titulo">
                    <h2>Caixa de <?php echo e(mes_extenso()); ?></h2>
                    <span class="text-muted small">pago e recebido no mês</span>
                </div>
                <div class="linha-livro"><span>Entradas</span><?php echo valor_lanc("receita", $totais["receitas"]); ?></div>
                <div class="linha-livro"><span>Saídas</span><?php echo valor_lanc("despesa", $totais["despesas"]); ?></div>
                <div class="linha-livro total">
                    <span>Saldo</span>
                    <span class="mono <?php echo $saldo < 0 ? "v-negativo" : ""; ?>"><?php echo ($saldo < 0 ? "− " : "") . moeda(abs($saldo)); ?></span>
                </div>
            </div>
        </div>
        <div class="col-lg-5">
            <div class="card h-100">
                <div class="card-body d-flex flex-column">
                    <div class="cifra-rotulo">Contas vencidas</div>
                    <div class="cifra <?php echo $vencidos["qtd"] > 0 ? "v-negativo" : ""; ?>"><?php echo moeda($vencidos["total"]); ?></div>
                    <div class="cifra-meta">
                        <?php echo (int)$vencidos["qtd"] == 0 ? "Nenhuma conta atrasada" : (int)$vencidos["qtd"] . ((int)$vencidos["qtd"] == 1 ? " conta passou" : " contas passaram") . " do vencimento sem pagamento"; ?>
                    </div>
                    <a href="relatorios/index.php?r=contas" class="btn btn-outline-secondary mt-auto align-self-start">Ver contas em aberto</a>
                </div>
            </div>
        </div>
    </div>
    <h2 class="h6 mb-3">Próximos vencimentos</h2>
    <?php } ?>

    <div class="card">
        <div class="table-responsive">
            <table class="table table-hover align-middle">
                <thead>
                    <tr><th>Descrição</th><th class="d-none d-md-table-cell">Categoria</th><th>Vencimento</th><th class="text-end">Valor</th><th class="text-end">Situação</th></tr>
                </thead>
                <tbody>
                <?php if (count($proximos) == 0) { ?>
                    <tr><td colspan="5" class="vazio">Nenhum lançamento por aqui ainda</td></tr>
                <?php } ?>
                <?php foreach ($proximos as $l) { ?>
                    <tr>
                        <td><?php echo e($l["descricao"]); ?></td>
                        <td class="text-muted d-none d-md-table-cell"><?php echo e($l["categoria"]); ?></td>
                        <td class="mono"><?php echo data_br($l["data_vencimento"]); ?></td>
                        <td class="text-end"><?php echo valor_lanc($l["tipo"], $l["valor"]); ?></td>
                        <td class="text-end"><?php echo carimbo($l["situacao"], $l["data_pagamento"]); ?></td>
                    </tr>
                <?php } ?>
                </tbody>
            </table>
        </div>
    </div>
<?php } ?>

<?php require_once("includes/rodape.php"); ?>
