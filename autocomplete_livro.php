<?php
include 'db.php';

$q = trim($_GET['q'] ?? '');

if ($q === '') {
    exit;
}

$stmt = $pdo->prepare("SELECT id, nome_livro FROM livros WHERE nome_livro LIKE :q ORDER BY nome_livro LIMIT 10");
$stmt->execute([':q' => "%$q%"]);
$livros = $stmt->fetchAll();

foreach ($livros as $livro) {
    $nome = htmlspecialchars($livro['nome_livro']);
    $id = (int)$livro['id'];
    echo "<div class='sugestao-item' data-id='$id' data-nome='$nome'>$nome</div>";
}
?>
