<?php
// Conexão com o banco de dados usando PDO
$pdo = new PDO("mysql:host=localhost;dbname=biblioteca_mvc;charset=utf8mb4", 'root', '', [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,       // Ativa mensagens de erro
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,  // Retorna arrays associativos
]);

// Variável para mensagens de sucesso ou erro
$msg = '';

// Verifica se o formulário foi enviado por método POST
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $nome  = trim($_POST["nome"] ?? '');
    $serie = trim($_POST["serie"] ?? '');
    $email = trim($_POST["email"] ?? '');

    if ($nome && $serie && $email) {
        try {
            $stmt = $pdo->prepare("INSERT INTO alunos (nome, serie, email) VALUES (:nome, :serie, :email)");
            $stmt->execute([
                ':nome'  => $nome,
                ':serie' => $serie,
                ':email' => $email
            ]);
            $msg = "Aluno cadastrado com sucesso!";
        } catch (PDOException $e) {
            $msg = "Erro ao cadastrar: " . $e->getMessage();
        }
    } else {
        $msg = "Preencha todos os campos.";
    }
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Registrar Aluno</title>
    <link rel="stylesheet" href="styles.css" />
</head>
<body>
    <!-- Sidebar -->
    <div class="sidebar">
        <h2>Menu</h2>
        <form action="painel.php"><button type="submit">🏠︎Casa</button></form>
        <form action="buscar_livros.php"><button type="submit">🕮Buscar Livros</button></form>
        <form action="registrar_emprestimo.php"><button type="submit">✓Registrar Empréstimo</button></form>
        <form action="registrar_aluno.php"><button type="submit">🎓Registrar Aluno</button></form>
        <form action="registrar_professor.php"><button type="submit">🗣️Registrar Professor</button></form>
        <form action="ver_emprestimos.php"><button type="submit">👀Ver Empréstimos</button></form>
        <form action="ver_livro.php"><button type="submit">📚Ver Livros</button></form>
        <form action="relatorio.php"><button type="submit">🌐Relatório</button></form>
    </div>

    <!-- Conteúdo principal -->
    <div class="main-content">
        <h1>Registrar Aluno</h1>

        <?php if ($msg): ?>
            <div class="message"><?= htmlspecialchars($msg) ?></div>
        <?php endif; ?>

        <form method="post" class="cadastro-aluno">
            <label for="nome">Nome do aluno:</label>
            <input type="text" id="nome" name="nome" required>

            <label for="serie">Série:</label>
            <input type="text" id="serie" name="serie" required>

            <label for="email">Email:</label>
            <input type="email" id="email" name="email" required>

            <button type="submit">registrar</button>
            <a class="voltar" href="painel.php">Voltar</a>
        </form>
    </div>
</body>
</html>
