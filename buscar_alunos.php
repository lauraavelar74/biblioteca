<?php
session_start();

if (!isset($_SESSION['professor_id'])) {
    http_response_code(403);
    exit;
}

$q = $_POST['q'] ?? '';
$q = trim($q);

if ($q === '') {
    echo ''; // Nenhuma sugestão se vazio
    exit;
}

try {
    $pdo = new PDO("mysql:host=localhost;dbname=biblioteca_mvc;charset=utf8mb4", 'root', '', [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
    ]);
} catch (PDOException $e) {
    echo 'Erro na conexão';
    exit;
}

$stmt = $pdo->prepare("SELECT nome FROM alunos WHERE nome LIKE :nome LIMIT 10");
$stmt->execute([':nome' => "%$q%"]);

$alunos = $stmt->fetchAll();

if (!$alunos) {
    echo '<div class="sugestao-item">Nenhum aluno encontrado</div>';
    exit;
}

foreach ($alunos as $aluno) {
    $nome = htmlspecialchars($aluno['nome']);
    echo "<div class='sugestao-item' data-nome='{$nome}'>{$nome}</div>";
}
