<?php
    $titulo = "Relatórios";
    require_once("../includes/funcoes.php");
    exige_nivel([ADMIN, FINANCEIRO]);
    require_once("../conecta.php");

    // ---------- Qual relatório e qual período ----------
    $relatorios = [
        "fluxo"      => ["Fluxo de caixa",   "Entradas e saídas pagas, mês a mês"],
        "categorias" => ["Por categoria",    "Para onde o dinheiro foi e de onde veio"],
        "contas"     => ["Contas em aberto", "O que ainda falta pagar e receber"],
        "formas"     => ["Por forma de pagamento", "Quanto entrou e saiu por Pix, crédito e débito"],
        "usuarios"   => ["Por usuário",      "Quem registrou o quê no período"],
    ];
    $r = $_GET["r"] ?? "fluxo";
    if (!isset($relatorios[$r])) {
        $r = "fluxo";
    }

    // Período padrão: do início do ano até hoje
    $de  = $_GET["de"]  ?? date("Y-01-01");
    $ate = $_GET["ate"] ?? date("Y-m-d");
    if (!data_valida($de))  $de  = date("Y-01-01");
    if (!data_valida($ate)) $ate = date("Y-m-d");
    if ($de > $ate) {
        $tmp = $de; $de = $ate; $ate = $tmp;
    }

    // Função local: executa um SELECT com parâmetros e devolve todas as linhas
    function consulta($con, $sql, $tipos = "", $params = []) {
        $stmt = mysqli_stmt_init($con);
        mysqli_stmt_prepare($stmt, $sql);
        if ($tipos != "") {
            mysqli_stmt_bind_param($stmt, $tipos, ...$params);
        }
        mysqli_stmt_execute($stmt);
        return mysqli_fetch_all(mysqli_stmt_get_result($stmt), MYSQLI_ASSOC);
    }

    $linhas = [];
    $totais = [];

    if ($r == "fluxo") {
        // Considera o que foi efetivamente PAGO/RECEBIDO no período (regime de caixa)
        $ordem = ordem_segura(["mes" => "mes", "receitas" => "receitas", "despesas" => "despesas", "saldo" => "saldo"], "mes");
        $linhas = consulta($con,
            "SELECT DATE_FORMAT(data_pagamento, '%Y-%m') AS mes,
                    SUM(CASE WHEN tipo = 'receita' THEN valor ELSE 0 END) AS receitas,
                    SUM(CASE WHEN tipo = 'despesa' THEN valor ELSE 0 END) AS despesas,
                    SUM(CASE WHEN tipo = 'receita' THEN valor ELSE -valor END) AS saldo
             FROM vw_lancamentos
             WHERE data_pagamento BETWEEN ? AND ?
             GROUP BY mes
             ORDER BY $ordem", "ss", [$de, $ate]);
        $totais = ["receitas" => 0, "despesas" => 0, "saldo" => 0];
        foreach ($linhas as $l) {
            $totais["receitas"] += $l["receitas"];
            $totais["despesas"] += $l["despesas"];
            $totais["saldo"]    += $l["saldo"];
        }

    } else if ($r == "categorias") {
        $ordem = ordem_segura(["categoria" => "categoria", "tipo" => "tipo", "qtd" => "qtd", "total" => "total"], "total", "desc");
        $linhas = consulta($con,
            "SELECT categoria, tipo, COUNT(*) AS qtd, SUM(valor) AS total
             FROM vw_lancamentos
             WHERE data_pagamento BETWEEN ? AND ?
             GROUP BY id_categoria, categoria, tipo
             ORDER BY $ordem", "ss", [$de, $ate]);
        // Total de cada tipo, para calcular a porcentagem de cada categoria
        $totais = ["receita" => 0, "despesa" => 0];
        foreach ($linhas as $l) {
            $totais[$l["tipo"]] += $l["total"];
        }

    } else if ($r == "contas") {
        // Tudo que ainda NÃO foi pago, independente do período
        $f_tipo = $_GET["tipo"] ?? "";
        $ordem = ordem_segura([
            "vencimento" => "data_vencimento", "descricao" => "descricao", "parceiro" => "parceiro",
            "valor" => "valor", "atraso" => "atraso", "tipo" => "tipo",
        ], "vencimento");
        $sql = "SELECT *, DATEDIFF(CURDATE(), data_vencimento) AS atraso
                FROM vw_lancamentos WHERE data_pagamento IS NULL";
        $tipos = "";
        $params = [];
        if (in_array($f_tipo, ["receita", "despesa"])) {
            $sql .= " AND tipo = ?";
            $tipos = "s";
            $params[] = $f_tipo;
        }
        $linhas = consulta($con, "$sql ORDER BY $ordem", $tipos, $params);
        $totais = ["receber" => 0, "pagar" => 0, "vencido" => 0];
        foreach ($linhas as $l) {
            if ($l["tipo"] == "receita") $totais["receber"] += $l["valor"];
            else                         $totais["pagar"]   += $l["valor"];
            if ($l["situacao"] == "Vencido") $totais["vencido"] += $l["valor"];
        }

    } else if ($r == "formas") {
        // Só o que foi pago no período; NULL aparece como "não informada"
        $ordem = ordem_segura(["forma" => "forma_pagamento", "qtd" => "qtd", "receitas" => "receitas", "despesas" => "despesas"], "qtd", "desc");
        $linhas = consulta($con,
            "SELECT forma_pagamento, COUNT(*) AS qtd,
                    SUM(CASE WHEN tipo = 'receita' THEN valor ELSE 0 END) AS receitas,
                    SUM(CASE WHEN tipo = 'despesa' THEN valor ELSE 0 END) AS despesas
             FROM vw_lancamentos
             WHERE data_pagamento BETWEEN ? AND ?
             GROUP BY forma_pagamento
             ORDER BY $ordem", "ss", [$de, $ate]);

    } else if ($r == "usuarios") {
        // Por data de vencimento: mostra o que cada um registrou no período
        $ordem = ordem_segura(["usuario" => "u.nome", "qtd" => "qtd", "receitas" => "receitas", "despesas" => "despesas"], "qtd", "desc");
        $linhas = consulta($con,
            "SELECT u.nome AS usuario, u.nivel, COUNT(v.id_lancamento) AS qtd,
                    COALESCE(SUM(CASE WHEN v.tipo = 'receita' THEN v.valor END), 0) AS receitas,
                    COALESCE(SUM(CASE WHEN v.tipo = 'despesa' THEN v.valor END), 0) AS despesas
             FROM tb_usuarios u
             LEFT JOIN vw_lancamentos v ON v.id_usuario = u.id_usuario AND v.data_vencimento BETWEEN ? AND ?
             GROUP BY u.id_usuario, u.nome, u.nivel
             ORDER BY $ordem", "ss", [$de, $ate]);
    }

    function mes_br($ym) {
        $meses = ["", "Jan", "Fev", "Mar", "Abr", "Mai", "Jun", "Jul", "Ago", "Set", "Out", "Nov", "Dez"];
        $p = explode("-", $ym);
        return $meses[(int)$p[1]] . "/" . $p[0];
    }

    // Gráfico do fluxo: sempre em ordem cronológica, independente da ordenação da tabela
    $grafico = [];
    $maior = 0;
    if ($r == "fluxo") {
        $grafico = $linhas;
        usort($grafico, function ($a, $b) { return strcmp($a["mes"], $b["mes"]); });
        foreach ($grafico as $g) {
            $maior = max($maior, (float)$g["receitas"], (float)$g["despesas"]);
        }
    }

    require_once("../includes/cabecalho.php");
?>
<div class="cabecalho-pagina">
    <div>
        <h1>Relatórios</h1>
        <div class="sub">
            <?php echo e($relatorios[$r][1]); ?> ·
            <span class="mono"><?php echo $r == "contas" ? "em " . date("d/m/Y") : data_br($de) . " a " . data_br($ate); ?></span>
        </div>
    </div>
    <button onclick="window.print()" class="btn btn-outline-secondary"><i class="bi bi-printer" aria-hidden="true"></i> Imprimir</button>
</div>

<nav class="abas no-print" aria-label="Relatórios">
    <?php foreach ($relatorios as $chave => $info) { ?>
        <a class="<?php if ($r == $chave) echo "ativo"; ?>" <?php if ($r == $chave) echo "aria-current='page'"; ?>
           href="?r=<?php echo $chave; ?>&de=<?php echo e($de); ?>&ate=<?php echo e($ate); ?>"><?php echo e($info[0]); ?></a>
    <?php } ?>
</nav>

<form method="get" class="card filtros mb-4">
    <input type="hidden" name="r" value="<?php echo e($r); ?>">
    <div class="row g-2 align-items-end">
        <?php if ($r == "contas") { $f_tipo = $_GET["tipo"] ?? ""; ?>
            <div class="col-md-4">
                <label class="form-label" for="tipo">Mostrar</label>
                <select id="tipo" name="tipo" class="form-select">
                    <option value="">A pagar e a receber</option>
                    <option value="despesa" <?php if ($f_tipo == "despesa") echo "selected"; ?>>Só a pagar</option>
                    <option value="receita" <?php if ($f_tipo == "receita") echo "selected"; ?>>Só a receber</option>
                </select>
            </div>
        <?php } else { ?>
            <div class="col-md-3">
                <label class="form-label" for="de"><?php echo $r == "usuarios" ? "Vencimento de" : "Pago ou recebido de"; ?></label>
                <input type="date" id="de" name="de" class="form-control" value="<?php echo e($de); ?>">
            </div>
            <div class="col-md-3">
                <label class="form-label" for="ate">Até</label>
                <input type="date" id="ate" name="ate" class="form-control" value="<?php echo e($ate); ?>">
            </div>
        <?php } ?>
        <div class="col-md-2">
            <button class="btn btn-outline-secondary w-100">Aplicar</button>
        </div>
    </div>
</form>

<?php if ($r == "fluxo") { ?>
    <div class="row g-4 mb-4">
        <!-- Momento: entradas sobem, saídas descem, o eixo é o zero do caixa -->
        <div class="col-lg-8">
            <div class="card fluxo h-100">
                <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
                    <h2 class="h6 m-0">Entradas e saídas por mês</h2>
                    <div class="legenda"><span>Entradas</span><span class="saida">Saídas</span></div>
                </div>
                <?php if (count($grafico) == 0) { ?>
                    <div class="vazio">Nenhum pagamento no período</div>
                <?php } else { ?>
                <div class="grafico" role="img" aria-label="Gráfico de entradas e saídas por mês">
                    <div class="eixo"></div>
                    <?php foreach ($grafico as $g) {
                        $hr = $maior > 0 ? round($g["receitas"] / $maior * 100, 1) : 0;
                        $hd = $maior > 0 ? round($g["despesas"] / $maior * 100, 1) : 0;
                    ?>
                        <div class="mes" title="<?php echo e(mes_br($g["mes"])); ?>: entradas <?php echo e(moeda($g["receitas"])); ?>, saídas <?php echo e(moeda($g["despesas"])); ?>">
                            <div class="metade cima"><div class="barra-v" style="height: <?php echo $hr; ?>%"></div></div>
                            <div class="metade baixo"><div class="barra-v" style="height: <?php echo $hd; ?>%"></div></div>
                            <div class="rotulo-mes"><?php echo e(mes_br($g["mes"])); ?></div>
                        </div>
                    <?php } ?>
                </div>
                <?php } ?>
            </div>
        </div>
        <div class="col-lg-4">
            <div class="card livro h-100">
                <div class="titulo"><h2>Resultado do período</h2></div>
                <div class="linha-livro"><span>Entradas</span><?php echo valor_lanc("receita", $totais["receitas"]); ?></div>
                <div class="linha-livro"><span>Saídas</span><?php echo valor_lanc("despesa", $totais["despesas"]); ?></div>
                <div class="linha-livro total">
                    <span>Saldo</span>
                    <span class="mono <?php echo $totais["saldo"] < 0 ? "v-negativo" : ""; ?>" style="font-size:28px"><?php echo ($totais["saldo"] < 0 ? "− " : "") . moeda(abs($totais["saldo"])); ?></span>
                </div>
            </div>
        </div>
    </div>
    <div class="card"><div class="table-responsive">
        <table class="table table-hover">
            <thead><tr>
                <th><?php echo link_ordem("mes", "Mês"); ?></th>
                <th class="text-end"><?php echo link_ordem("receitas", "Entradas"); ?></th>
                <th class="text-end"><?php echo link_ordem("despesas", "Saídas"); ?></th>
                <th class="text-end"><?php echo link_ordem("saldo", "Saldo"); ?></th>
            </tr></thead>
            <tbody>
            <?php if (count($linhas) == 0) { ?>
                <tr><td colspan="4" class="vazio">Nenhum pagamento no período</td></tr>
            <?php } ?>
            <?php foreach ($linhas as $l) { ?>
                <tr>
                    <td class="mono"><?php echo e(mes_br($l["mes"])); ?></td>
                    <td class="text-end"><?php echo valor_lanc("receita", $l["receitas"]); ?></td>
                    <td class="text-end"><?php echo valor_lanc("despesa", $l["despesas"]); ?></td>
                    <td class="text-end mono fw-medium <?php echo $l["saldo"] < 0 ? "v-negativo" : ""; ?>"><?php echo ($l["saldo"] < 0 ? "− " : "") . moeda(abs($l["saldo"])); ?></td>
                </tr>
            <?php } ?>
            </tbody>
        </table>
    </div></div>

<?php } else if ($r == "categorias") { ?>
    <div class="card"><div class="table-responsive">
        <table class="table table-hover align-middle">
            <thead><tr>
                <th><?php echo link_ordem("categoria", "Categoria"); ?></th>
                <th><?php echo link_ordem("tipo", "Tipo"); ?></th>
                <th class="text-center"><?php echo link_ordem("qtd", "Qtd."); ?></th>
                <th class="text-end"><?php echo link_ordem("total", "Total"); ?></th>
                <th style="width:32%">Parte do total</th>
            </tr></thead>
            <tbody>
            <?php if (count($linhas) == 0) { ?>
                <tr><td colspan="5" class="vazio">Nenhum pagamento no período</td></tr>
            <?php } ?>
            <?php foreach ($linhas as $l) {
                $pct = $totais[$l["tipo"]] > 0 ? $l["total"] / $totais[$l["tipo"]] * 100 : 0;
            ?>
                <tr>
                    <td class="fw-medium"><?php echo e($l["categoria"]); ?></td>
                    <td><?php echo $l["tipo"] == "receita" ? "<span class='v-receita'>Entrada</span>" : "<span class='text-muted'>Saída</span>"; ?></td>
                    <td class="text-center mono"><?php echo (int)$l["qtd"]; ?></td>
                    <td class="text-end mono"><?php echo moeda($l["total"]); ?></td>
                    <td>
                        <div class="d-flex align-items-center gap-3">
                            <div class="barra <?php echo e($l["tipo"]); ?>"><span style="width:<?php echo round($pct, 1); ?>%"></span></div>
                            <span class="mono text-muted small" style="min-width:48px;text-align:right"><?php echo number_format($pct, 1, ",", "."); ?>%</span>
                        </div>
                    </td>
                </tr>
            <?php } ?>
            </tbody>
        </table>
    </div></div>

<?php } else if ($r == "contas") { ?>
    <div class="row g-4 mb-4">
        <div class="col-md-4"><div class="card h-100"><div class="card-body">
            <div class="cifra-rotulo">A receber</div><div class="cifra v-receita"><?php echo moeda($totais["receber"]); ?></div>
        </div></div></div>
        <div class="col-md-4"><div class="card h-100"><div class="card-body">
            <div class="cifra-rotulo">A pagar</div><div class="cifra"><?php echo moeda($totais["pagar"]); ?></div>
        </div></div></div>
        <div class="col-md-4"><div class="card h-100"><div class="card-body">
            <div class="cifra-rotulo">Já vencido</div><div class="cifra <?php echo $totais["vencido"] > 0 ? "v-negativo" : ""; ?>"><?php echo moeda($totais["vencido"]); ?></div>
        </div></div></div>
    </div>
    <div class="card"><div class="table-responsive">
        <table class="table table-hover align-middle">
            <thead><tr>
                <th><?php echo link_ordem("vencimento", "Vencimento"); ?></th>
                <th><?php echo link_ordem("descricao", "Descrição"); ?></th>
                <th><?php echo link_ordem("parceiro", "Cliente ou fornecedor"); ?></th>
                <th><?php echo link_ordem("tipo", "Tipo"); ?></th>
                <th class="text-end"><?php echo link_ordem("valor", "Valor"); ?></th>
                <th class="text-end"><?php echo link_ordem("atraso", "Prazo"); ?></th>
            </tr></thead>
            <tbody>
            <?php if (count($linhas) == 0) { ?>
                <tr><td colspan="6" class="vazio">Nenhuma conta em aberto</td></tr>
            <?php } ?>
            <?php foreach ($linhas as $l) { $vencido = $l["situacao"] == "Vencido"; $dias = abs((int)$l["atraso"]); ?>
                <tr>
                    <td class="mono"><?php echo data_br($l["data_vencimento"]); ?></td>
                    <td><?php echo e($l["descricao"]); ?></td>
                    <td class="text-muted"><?php echo e($l["parceiro"] ?? "—"); ?></td>
                    <td class="text-muted"><?php echo $l["tipo"] == "receita" ? "A receber" : "A pagar"; ?></td>
                    <td class="text-end"><?php echo valor_lanc($l["tipo"], $l["valor"]); ?></td>
                    <td class="text-end">
                        <?php if ($vencido) { ?>
                            <span class="carimbo carimbo-vencido"><?php echo $dias; ?> dia<?php echo $dias == 1 ? "" : "s"; ?> de atraso</span>
                        <?php } else if ($dias == 0) { ?>
                            <span class="carimbo carimbo-pendente">vence hoje</span>
                        <?php } else { ?>
                            <span class="mono text-muted small">em <?php echo $dias; ?> dia<?php echo $dias == 1 ? "" : "s"; ?></span>
                        <?php } ?>
                    </td>
                </tr>
            <?php } ?>
            </tbody>
        </table>
    </div></div>

<?php } else if ($r == "formas") { ?>
    <div class="card"><div class="table-responsive">
        <table class="table table-hover align-middle">
            <thead><tr>
                <th><?php echo link_ordem("forma", "Forma de pagamento"); ?></th>
                <th class="text-center"><?php echo link_ordem("qtd", "Qtd."); ?></th>
                <th class="text-end"><?php echo link_ordem("receitas", "Entradas"); ?></th>
                <th class="text-end"><?php echo link_ordem("despesas", "Saídas"); ?></th>
            </tr></thead>
            <tbody>
            <?php if (count($linhas) == 0) { ?>
                <tr><td colspan="4" class="vazio">Nenhum pagamento no período</td></tr>
            <?php } ?>
            <?php foreach ($linhas as $l) { ?>
                <tr>
                    <td class="fw-medium"><?php echo $l["forma_pagamento"] ? e(nome_forma($l["forma_pagamento"])) : "<span class='text-muted'>Não informada</span>"; ?></td>
                    <td class="text-center mono"><?php echo (int)$l["qtd"]; ?></td>
                    <td class="text-end"><?php echo valor_lanc("receita", $l["receitas"]); ?></td>
                    <td class="text-end"><?php echo valor_lanc("despesa", $l["despesas"]); ?></td>
                </tr>
            <?php } ?>
            </tbody>
        </table>
    </div></div>

<?php } else if ($r == "usuarios") { ?>
    <div class="card"><div class="table-responsive">
        <table class="table table-hover align-middle">
            <thead><tr>
                <th><?php echo link_ordem("usuario", "Usuário"); ?></th>
                <th>Nível</th>
                <th class="text-center"><?php echo link_ordem("qtd", "Lançamentos"); ?></th>
                <th class="text-end"><?php echo link_ordem("receitas", "Entradas lançadas"); ?></th>
                <th class="text-end"><?php echo link_ordem("despesas", "Saídas lançadas"); ?></th>
            </tr></thead>
            <tbody>
            <?php foreach ($linhas as $l) { ?>
                <tr>
                    <td class="fw-medium"><?php echo e($l["usuario"]); ?></td>
                    <td class="text-muted"><?php echo e(nome_nivel($l["nivel"])); ?></td>
                    <td class="text-center mono"><?php echo (int)$l["qtd"]; ?></td>
                    <td class="text-end"><?php echo valor_lanc("receita", $l["receitas"]); ?></td>
                    <td class="text-end"><?php echo valor_lanc("despesa", $l["despesas"]); ?></td>
                </tr>
            <?php } ?>
            </tbody>
        </table>
    </div></div>
<?php } ?>

<p class="nota no-print">Clique no título de uma coluna para ordenar · "Imprimir" também salva em PDF</p>

<?php require_once("../includes/rodape.php"); ?>
