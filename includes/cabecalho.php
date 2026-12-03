<?php
    // Cabeçalho idêntico em todas as páginas.
    // Antes de incluir, a página pode definir $titulo.
    require_once(__DIR__ . "/funcoes.php");
    $titulo = $titulo ?? "Controle Financeiro";
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo e($titulo); ?> · FinançasPro</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Mono:wght@400;500&family=IBM+Plex+Sans:wght@400;500;600&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <!-- ?v= muda sempre que o arquivo é salvo: obriga o navegador a baixar o CSS novo
         em vez de usar a cópia antiga guardada em cache -->
    <link href="<?php echo BASE; ?>assets/estilo.css?v=<?php echo filemtime(__DIR__ . "/../assets/estilo.css"); ?>" rel="stylesheet">
</head>
<body class="d-flex flex-column min-vh-100">
<header class="topo">
    <nav class="navbar navbar-expand-lg navbar-light">
        <div class="container">
            <a class="navbar-brand" href="<?php echo BASE; ?>index.php">
                <span class="marca" aria-hidden="true">R$</span> FinançasPro
            </a>
            <?php if (esta_logado()) { ?>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#menu"
                    aria-controls="menu" aria-expanded="false" aria-label="Abrir menu">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="menu">
                <div class="navbar-nav me-auto">
                    <?php
                        echo link_menu("index.php", "Painel");
                        echo link_menu("lancamentos/lista.php", "Lançamentos");
                        if (tem_nivel([ADMIN, FINANCEIRO])) {
                            echo link_menu("parceiros/lista.php", "Clientes e fornecedores");
                            echo link_menu("relatorios/index.php", "Relatórios");
                        }
                        if (tem_nivel([ADMIN])) {
                            echo link_menu("categorias/lista.php", "Categorias");
                            echo link_menu("usuarios/lista.php", "Usuários");
                        }
                    ?>
                </div>
                <div class="d-lg-flex align-items-center">
                    <a class="usuario" href="<?php echo BASE; ?>usuarios/conta.php" title="Minha conta">
                        <?php echo avatar($_SESSION["nome"], $_SESSION["foto"] ?? null); ?>
                        <span><?php echo e($_SESSION["nome"]); ?></span>
                        <?php if (nome_nivel($_SESSION["nivel"]) != $_SESSION["nome"]) { ?>
                            <span class="nivel"><?php echo e(nome_nivel($_SESSION["nivel"])); ?></span>
                        <?php } ?>
                    </a>
                    <a class="sair" href="<?php echo BASE; ?>logout.php">Sair</a>
                </div>
            </div>
            <?php } ?>
        </div>
    </nav>
</header>
<main class="container my-4 flex-grow-1">
<?php
    // Mensagem de aviso (sucesso, erro...) vinda da página anterior
    if (isset($_SESSION["msg"])) {
        $tipo  = $_SESSION["msg_tipo"] ?? "info";
        $icone = ["success" => "check-circle", "danger" => "x-circle", "warning" => "exclamation-circle"][$tipo] ?? "info-circle";
        // Mensagem curta (uma frase só) aparece sem ponto final, como os rótulos
        $texto = $_SESSION["msg"];
        if (strpos($texto, ". ") === false) {
            $texto = rtrim($texto, ".");
        }
        echo "<div class='alert alert-" . e($tipo) . " alert-dismissible fade show' role='status'>"
            . "<i class='bi bi-$icone' aria-hidden='true'></i><span>" . e($texto) . "</span>"
            . "<button type='button' class='btn-close' data-bs-dismiss='alert' aria-label='Fechar'></button></div>";
        unset($_SESSION["msg"], $_SESSION["msg_tipo"]);
    }
?>
