<?php
session_start();
include 'db.php';

// Configurações PDO
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);

// Excluir empréstimo
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['excluir_id'])) {
    $id_excluir = intval($_POST['excluir_id']);
    $stmt = $pdo->prepare("DELETE FROM emprestimos WHERE id = ?");
    $stmt->execute([$id_excluir]);
    header("Location: ver_emprestimos.php");
    exit();
}

// Buscar todos os empréstimos com as datas
$sql = "
    SELECT e.id, a.nome AS nome_aluno, p.nome AS nome_professor, l.nome_livro AS livro,
           e.data_emprestimo, e.data_devolucao
    FROM emprestimos e
    JOIN alunos a ON e.id_aluno = a.id
    JOIN professores p ON e.id_professor = p.id
    JOIN livros l ON e.id_livro = l.id
    ORDER BY e.data_emprestimo DESC
";
$emprestimos = $pdo->query($sql)->fetchAll();
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
<meta charset="UTF-8">
<title>Ver Empréstimos</title>
<link rel="stylesheet" href="styles.css">
<style>
    /* Estilo para o dropdown */
    select.status {
        padding: 5px;
        border-radius: 6px;
        border: 1px solid #ccc;
        font-size: 14px;
        font-weight: bold;
        color: white;
    }
    /* Verde para devolvido */
    .status.devolvido {
        background-color: #4CAF50;
    }
    /* Vermelho para aguardando */
    .status.aguardando {
        background-color: #f44336;
    }
</style>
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

<!-- Conteúdo -->
<div class="main-content">
    <h1>Lista de Empréstimos</h1>
    <?php if (empty($emprestimos)): ?>
        <p>Nenhum empréstimo registrado.</p>
    <?php else: ?>
    <table>
        <thead>
            <tr>
                <th>ID</th>
                <th>Aluno</th>
                <th>Professor</th>
                <th>Livro</th>
                <th>Data de Empréstimo</th>
                <th>Data de Devolução</th>
                <th>Status</th>
                <th>Ações</th>
            </tr>
        </thead>
        <tbody>
        <?php foreach ($emprestimos as $e): ?>
            <tr>
                <td><?= $e['id'] ?></td>
                <td><?= htmlspecialchars($e['nome_aluno']) ?></td>
                <td><?= htmlspecialchars($e['nome_professor']) ?></td>
                <td><?= htmlspecialchars($e['livro']) ?></td>
                <td><?= date('d/m/Y', strtotime($e['data_emprestimo'])) ?></td>
                <td>
                    <?= $e['data_devolucao'] 
                        ? date('d/m/Y', strtotime($e['data_devolucao'])) 
                        : '<em>Não devolvido</em>' ?>
                </td>
                <td>
                    <select class="status aguardando" onchange="mudarCor(this)">
                        <option value="Aguardando">Aguardando</option>
                        <option value="Devolvido">Devolvido</option>
                    </select>
                </td>
                <td>
                    <form method="POST" onsubmit="return confirm('Excluir este empréstimo?');">
                        <input type="hidden" name="excluir_id" value="<?= $e['id'] ?>">
                        <button type="submit" class="botao-excluir">Excluir</button>
                    </form>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    <?php endif; ?>
</div>

<script>
    function mudarCor(select) {
        if (select.value === "Devolvido") {
            select.classList.remove("aguardando");
            select.classList.add("devolvido");
        } else {
            select.classList.remove("devolvido");
            select.classList.add("aguardando");
        }
    }
</script>

</body>
</html>
