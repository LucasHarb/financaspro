<?php
    // Funções usadas em todas as páginas do sistema
    if (session_status() == PHP_SESSION_NONE) {
        session_start();
    }

    // Fuso horário do Brasil (o XAMPP costuma vir com fuso da Europa)
    date_default_timezone_set("America/Sao_Paulo");

    // Endereço da pasta do projeto no servidor (htdocs/financeiro)
    define("BASE", "/financeiro/");

    // Níveis de acesso
    define("ADMIN", 1);
    define("FINANCEIRO", 2);
    define("OPERADOR", 3);

    // Prevenção de XSS: todo dado exibido na tela passa por aqui
    function e($texto) {
        return htmlspecialchars((string)$texto, ENT_QUOTES, "UTF-8");
    }

    // Sanitização básica de texto vindo de formulário
    function limpa($texto) {
        return trim(strip_tags((string)$texto));
    }

    // Hash da senha: SHA-256 com o login como salt
    function hash_senha($senha, $login) {
        return hash("sha256", $senha . $login);
    }

    function nome_nivel($nivel) {
        $nomes = [ADMIN => "Administrador", FINANCEIRO => "Financeiro", OPERADOR => "Operador"];
        return $nomes[$nivel] ?? "Desconhecido";
    }

    // Formas de pagamento aceitas (valor gravado no banco => texto mostrado na tela)
    const FORMAS_PAGAMENTO = ["pix" => "Pix", "credito" => "Crédito", "debito" => "Débito"];

    function nome_forma($forma) {
        return FORMAS_PAGAMENTO[$forma] ?? "—";   // NULL = não informada
    }

    function esta_logado() {
        return isset($_SESSION["id_usuario"]);
    }

    function tem_nivel($niveis) {
        return esta_logado() && in_array($_SESSION["nivel"], $niveis);
    }

    // Coloque no topo de cada página protegida, informando quem pode acessar.
    // Ex.: exige_nivel([ADMIN, FINANCEIRO]);
    function exige_nivel($niveis) {
        if (!esta_logado()) {
            $_SESSION["msg"] = "Faça login para continuar.";
            $_SESSION["msg_tipo"] = "warning";
            header("Location: " . BASE . "index.php");
            exit;
        }
        if (!in_array($_SESSION["nivel"], $niveis)) {
            $_SESSION["msg"] = "Você não tem permissão para acessar essa página.";
            $_SESSION["msg_tipo"] = "danger";
            header("Location: " . BASE . "index.php");
            exit;
        }
    }

    // Mensagem que aparece uma vez na próxima página (padrão $_SESSION['msg'] das aulas)
    function avisa($msg, $tipo = "success") {
        $_SESSION["msg"] = $msg;
        $_SESSION["msg_tipo"] = $tipo;
    }

    function moeda($valor) {
        return "R$ " . number_format((float)$valor, 2, ",", ".");
    }

    // Upload de imagem (comprovantes e fotos de usuário)
    // Retorna ["ok" => true, "nome" => arquivo] ou ["ok" => false, "erro" => mensagem]
    // Se nenhum arquivo foi enviado, retorna ["ok" => true, "nome" => null]
    function salva_imagem($campo, $pasta) {
        if (!isset($_FILES[$campo]) || $_FILES[$campo]["error"] == UPLOAD_ERR_NO_FILE) {
            return ["ok" => true, "nome" => null];
        }
        $arq = $_FILES[$campo];
        if ($arq["error"] != UPLOAD_ERR_OK) {
            return ["ok" => false, "erro" => "Falha no envio do arquivo."];
        }
        if ($arq["size"] > 2 * 1024 * 1024) {
            return ["ok" => false, "erro" => "Imagem muito grande (máximo 2 MB)."];
        }
        // Não confia no ['type'] enviado pelo navegador (pode ser falsificado):
        // getimagesize() lê o conteúdo do arquivo e diz se é imagem de verdade
        $info = @getimagesize($arq["tmp_name"]);
        $permitidos = ["image/jpeg" => "jpg", "image/png" => "png", "image/webp" => "webp"];
        if ($info === false || !isset($permitidos[$info["mime"]])) {
            return ["ok" => false, "erro" => "Formato inválido. Envie JPG, PNG ou WEBP."];
        }
        // Nome novo e aleatório: o nome original nunca é usado
        $nome = date("YmdHis") . "_" . bin2hex(random_bytes(4)) . "." . $permitidos[$info["mime"]];
        if (!move_uploaded_file($arq["tmp_name"], $pasta . $nome)) {
            return ["ok" => false, "erro" => "Não foi possível salvar a imagem."];
        }
        return ["ok" => true, "nome" => $nome];
    }

    // Apaga um arquivo de imagem da pasta (basename impede "../" no nome)
    function apaga_imagem($nome, $pasta) {
        if ($nome && file_exists($pasta . basename($nome))) {
            unlink($pasta . basename($nome));
        }
    }

    // Cabeçalho de coluna clicável para ordenar tabelas.
    // Mantém os filtros atuais da URL e alterna entre crescente/decrescente.
    function link_ordem($campo, $rotulo) {
        $atual = $_GET["ordem"] ?? "";
        $dir   = $_GET["dir"] ?? "asc";
        $novo  = ($atual == $campo && $dir == "asc") ? "desc" : "asc";
        $params = array_merge($_GET, ["ordem" => $campo, "dir" => $novo]);
        $seta = "";
        if ($atual == $campo) {
            $seta = $dir == "asc" ? " <i class='bi bi-caret-up-fill'></i>" : " <i class='bi bi-caret-down-fill'></i>";
        }
        return "<a href='?" . e(http_build_query($params)) . "'>" . e($rotulo) . $seta . "</a>";
    }

    // Escolhe a coluna de ORDER BY com segurança (lista branca).
    // Prepared statement não aceita nome de coluna, então NUNCA use $_GET direto no ORDER BY.
    function ordem_segura($permitidas, $padrao, $dir_padrao = "asc") {
        $campo = $_GET["ordem"] ?? "";
        $coluna = $permitidas[$campo] ?? $permitidas[$padrao];
        $dir = (($_GET["dir"] ?? $dir_padrao) == "desc") ? "DESC" : "ASC";
        return "$coluna $dir";
    }

    // Valida data no formato AAAA-MM-DD (o que o <input type="date"> envia)
    function data_valida($d) {
        if (!preg_match("/^(\d{4})-(\d{2})-(\d{2})$/", (string)$d, $p)) return false;
        return checkdate((int)$p[2], (int)$p[3], (int)$p[1]);
    }

    function data_br($data) {
        return $data ? date("d/m/Y", strtotime($data)) : "-";
    }

    // ---------- Componentes visuais reaproveitados nas telas ----------

    // Item do menu: marca como ativo quando a página atual está naquela pasta
    function link_menu($caminho, $rotulo) {
        $atual = $_SERVER["SCRIPT_NAME"] ?? "";
        $pasta = dirname($caminho);
        if ($pasta == ".") {
            $ativo = basename($atual) == $caminho && dirname($atual) . "/" == rtrim(BASE, "/") . "/";
        } else {
            $ativo = strpos($atual, BASE . $pasta . "/") === 0 && basename($atual) != "conta.php";
        }
        $classe = $ativo ? "nav-link ativo" : "nav-link";
        $aria   = $ativo ? " aria-current='page'" : "";
        return "<a class='$classe' href='" . BASE . e($caminho) . "'$aria>" . e($rotulo) . "</a>";
    }

    // Carimbo de situação: a assinatura visual do sistema (pago · 05/10)
    function carimbo($situacao, $data_pagamento = null) {
        if ($situacao == "Pago") {
            $texto = "pago" . ($data_pagamento ? " · " . date("d/m", strtotime($data_pagamento)) : "");
            return "<span class='carimbo carimbo-pago'>" . e($texto) . "</span>";
        }
        if ($situacao == "Vencido") {
            return "<span class='carimbo carimbo-vencido'>vencido</span>";
        }
        return "<span class='carimbo carimbo-pendente'>a vencer</span>";
    }

    // Valor com sinal: entrada (+) em verde, saída (−) na cor do texto
    function valor_lanc($tipo, $valor) {
        $sinal  = $tipo == "receita" ? "+" : "−";
        $classe = $tipo == "receita" ? "v-receita" : "v-despesa";
        return "<span class='mono $classe'>$sinal " . moeda($valor) . "</span>";
    }

    // Foto do usuário ou, sem foto, as iniciais do nome
    function avatar($nome, $foto, $classe = "") {
        if ($foto) {
            return "<img src='" . BASE . "uploads/fotos/" . e($foto) . "' class='avatar $classe' alt=''>";
        }
        $partes = preg_split("/\s+/", trim((string)$nome));
        $ini = mb_strtoupper(mb_substr($partes[0] ?? "?", 0, 1));
        if (count($partes) > 1) {
            $ini .= mb_strtoupper(mb_substr(end($partes), 0, 1));
        }
        return "<span class='avatar $classe' aria-hidden='true'>" . e($ini) . "</span>";
    }

    // "dezembro de 2026"
    function mes_extenso($data = null) {
        $meses = ["", "janeiro", "fevereiro", "março", "abril", "maio", "junho", "julho",
                  "agosto", "setembro", "outubro", "novembro", "dezembro"];
        $t = $data ? strtotime($data) : time();
        return $meses[(int)date("n", $t)] . " de " . date("Y", $t);
    }
?>
