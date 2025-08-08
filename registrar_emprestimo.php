<?php
session_start();

if (!isset($_SESSION['professor_id'])) {
    header("Location: login.php");
    exit;
}

$professor_id = $_SESSION['professor_id'];

try {
    $pdo = new PDO("mysql:host=localhost;dbname=biblioteca_mvc;charset=utf8mb4", 'root', '', [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
    ]);
} catch (PDOException $e) {
    die("Erro ao conectar ao banco: " . $e->getMessage());
}

$msg = '';

$stmtProf = $pdo->prepare("SELECT nome FROM professores WHERE id = :id");
$stmtProf->execute([':id' => $professor_id]);
$professor = $stmtProf->fetch();

if (!$professor) {
    die("Professor não encontrado.");
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $aluno_nome = trim($_POST['aluno'] ?? '');
    $livro_id = $_POST['livro_id'] ?? '';
    $data_emprestimo = $_POST['data_emprestimo'] ?? '';
    $data_devolucao = $_POST['data_devolucao'] ?? '';

    if ($aluno_nome && $livro_id && $data_emprestimo && $data_devolucao) {
        // Buscar id do aluno pelo nome
        $stmtAluno = $pdo->prepare("SELECT id FROM alunos WHERE nome = :nome");
        $stmtAluno->execute([':nome' => $aluno_nome]);
        $aluno = $stmtAluno->fetch();

        if (!$aluno) {
            $msg = "Aluno não encontrado. Por favor, verifique o nome.";
        } else {
            $aluno_id = $aluno['id'];

            try {
                $stmt = $pdo->prepare("INSERT INTO emprestimos (id_professor, id_aluno, id_livro, data_emprestimo, data_devolucao) VALUES (:professor_id, :aluno_id, :livro_id, :data_emprestimo, :data_devolucao)");
                $stmt->execute([
                    ':professor_id' => $professor_id,
                    ':aluno_id' => $aluno_id,
                    ':livro_id' => $livro_id,
                    ':data_emprestimo' => $data_emprestimo,
                    ':data_devolucao' => $data_devolucao,
                ]);
                $msg = "Empréstimo registrado com sucesso!";
            } catch (PDOException $e) {
                $msg = "Erro ao registrar empréstimo: " . $e->getMessage();
            }
        }
    } else {
        $msg = "Por favor, preencha todos os campos.";
    }
}
?>

<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Registrar Empréstimo</title>
    <link rel="stylesheet" href="styles.css" />
    <style>
        /* Estilo básico para sugestões */
        .sugestoes {
            border: 1px solid #ffa6d9;
            max-height: 150px;
            overflow-y: auto;
            position: absolute;
            background: white;
            width: 300px;
            z-index: 1000;
        }
        .sugestao-item {
            padding: 5px 10px;
            cursor: pointer;
        }
        .sugestao-item:hover {
            background-color: #eee;
        }
        /* Container do input para posicionar as sugestões */
        .input-container {
            position: relative;
            width: 300px;
        }
        /* Mensagem de retorno */
        .message {
            margin-bottom: 15px;
            padding: 10px;
            border-radius: 5px;
            background-color: #f0f4f8;
            border: 1px solid #ccc;
            color: #333;
        }
    </style>
</head>
<body>

<div class="sidebar">
    <h2>Menu</h2>
    <form action="painel.php" method="get"><button type="submit">🏠︎Casa</button></form>
    <form action="buscar_livros.php" method="get"><button type="submit">🕮Buscar Livros</button></form>
    <form action="registrar_emprestimo.php" method="get"><button type="submit">✓Registrar Empréstimo</button></form>
    <form action="registrar_aluno.php" method="get"><button type="submit">🎓Registrar Aluno</button></form>
    <form action="registrar_professor.php" method="get"><button type="submit">🗣️Registrar Professor</button></form>
    <form action="ver_emprestimos.php" method="get"><button type="submit">👀Ver Empréstimos</button></form>
    <form action="ver_livro.php" method="get"><button type="submit">📚Ver Livros</button></form>
    <form action="relatorio.php" method="get"><button type="submit">🌐Relatório</button></form>
</div>

<div class="main-content">
    <h1>Registrar Empréstimo</h1>

    <?php if ($msg): ?>
        <div class="message"><?= htmlspecialchars($msg) ?></div>
    <?php endif; ?>

    <form method="post" class="cadastro-emprestimo" autocomplete="off">
        <label>Professor:</label>
        <input type="text" value="<?= htmlspecialchars($professor['nome']) ?>" disabled>

        <label for="aluno">Aluno:</label>
        <div class="input-container">
            <input type="text" id="aluno" name="aluno" autocomplete="off" required>
            <div id="sugestoes-aluno" class="sugestoes"></div>
        </div>

        <label for="livro_input">Livro:</label>
        <div class="input-container">
            <input type="text" id="livro_input" name="livro_nome" autocomplete="off" required placeholder="Digite o nome do livro">
            <input type="hidden" id="livro_id" name="livro_id" required>
            <div id="sugestoes-livro" class="sugestoes"></div>
        </div>

        <label for="data_emprestimo">Data do Empréstimo:</label>
        <input type="date" id="data_emprestimo" name="data_emprestimo" required>

        <label for="data_devolucao">Data da Devolução:</label>
        <input type="date" id="data_devolucao" name="data_devolucao" required>

        <button type="submit" style="background-color:rgb(255, 255, 255);">Salvar</button>
    </form>
</div>

<script>
    // Autocomplete para Aluno
    const inputAluno = document.getElementById('aluno');
    const sugestoesDiv = document.getElementById('sugestoes-aluno');

    inputAluno.addEventListener('input', () => {
        const termo = inputAluno.value.trim();
        if (termo.length < 2) {
            sugestoesDiv.innerHTML = '';
            return;
        }
        fetch('buscar_alunos.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: 'q=' + encodeURIComponent(termo)
        })
        .then(response => response.text())
        .then(html => {
            sugestoesDiv.innerHTML = html;
            document.querySelectorAll('#sugestoes-aluno .sugestao-item').forEach(item => {
                item.addEventListener('click', () => {
                    inputAluno.value = item.dataset.nome;
                    sugestoesDiv.innerHTML = '';
                });
            });
        })
        .catch(() => {
            sugestoesDiv.innerHTML = '';
        });
    });

    document.addEventListener('click', e => {
        if (!sugestoesDiv.contains(e.target) && e.target !== inputAluno) {
            sugestoesDiv.innerHTML = '';
        }
    });

    // Autocomplete para Livro (usando autocomplete_livro.php)
    const inputLivro = document.getElementById('livro_input');
    const inputLivroId = document.getElementById('livro_id');
    const sugestoesLivroDiv = document.getElementById('sugestoes-livro');

    inputLivro.addEventListener('input', () => {
        const termo = inputLivro.value.trim();
        inputLivroId.value = ''; // limpa id ao digitar
        if (termo.length < 2) {
            sugestoesLivroDiv.innerHTML = '';
            return;
        }
        fetch('autocomplete_livro.php?q=' + encodeURIComponent(termo))
        .then(response => response.text())
        .then(html => {
            sugestoesLivroDiv.innerHTML = html;
            document.querySelectorAll('#sugestoes-livro .sugestao-item').forEach(item => {
                item.addEventListener('click', () => {
                    inputLivro.value = item.dataset.nome;
                    inputLivroId.value = item.dataset.id;
                    sugestoesLivroDiv.innerHTML = '';
                });
            });
        })
        .catch(() => {
            sugestoesLivroDiv.innerHTML = '';
        });
    });

    document.addEventListener('click', e => {
        if (!sugestoesLivroDiv.contains(e.target) && e.target !== inputLivro) {
            sugestoesLivroDiv.innerHTML = '';
        }
    });
</script>

</body>
</html>
