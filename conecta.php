<?php
    // Conexão com o banco (mesmo padrão das aulas)
    $comp  = "localhost";
    $user  = "root";
    $senha = "";
    $db    = "db_financeiro";
    try {
        $con = mysqli_connect($comp, $user, $senha, $db);
        mysqli_set_charset($con, "utf8mb4");
        // Garante a mesma collation do banco em todas as comparações de texto
        mysqli_query($con, "SET NAMES utf8mb4 COLLATE utf8mb4_general_ci");
    } catch (mysqli_sql_exception $erro) {
        // Não mostra detalhes técnicos (caminhos, usuário do banco) para o usuário
        die("Erro ao conectar no banco de dados. Verifique se o MySQL está ligado e se o script sql/banco.sql foi importado.");
    }
?>
