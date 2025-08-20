<?php
// ==========================================
// Conexão PDO com banco MySQL 'biblioteca_mvc'
// ==========================================
$pdo = new PDO(
    "mysql:host=localhost;dbname=biblioteca_mvc;charset=utf8mb4",
    'root',
    '',
    [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]
);

$msg = ''; // Mensagem de feedback

// ==========================================
// Inserção de livro no banco via POST
// ==========================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['titulo'], $_POST['isbn'], $_POST['autor'])) {
    $t = trim($_POST['titulo']);
    $i = trim($_POST['isbn']);
    $a = trim($_POST['autor']);

    if ($t && $i && $a) {
        // Verifica se já existe livro com mesmo ISBN
        $c = $pdo->prepare("SELECT COUNT(*) FROM livros WHERE isbn = :isbn");
        $c->execute([':isbn' => $i]);

        if (!$c->fetchColumn()) {
            $s = $pdo->prepare("INSERT INTO livros (nome_livro, isbn, nome_autor) VALUES (:t, :i, :a)");
            $s->execute([':t' => $t, ':i' => $i, ':a' => $a]);
            $msg = "Livro registrado: " . htmlspecialchars($t);
        } else {
            $msg = "Livro com esse ISBN já existe.";
        }
    } else {
        $msg = "Preencha todos os campos obrigatórios.";
    }
}

// ==========================================
// Requisição GET para buscar na API Google Books
// ==========================================
if (isset($_GET['busca'])) {
    $url = "https://www.googleapis.com/books/v1/volumes?q=" . urlencode($_GET['busca']) .
           "&startIndex=" . ($_GET['startIndex'] ?? 0) .
           "&maxResults=40" .
           "&langRestrict=pt";

    header('Content-Type: application/json');
    echo file_get_contents($url);
    exit;
}

// ==========================================
// Requisição GET para busca local no banco
// ==========================================
if (isset($_GET['busca_local'])) {
    $q = trim($_GET['busca_local']);
    $campo = $_GET['campo'] ?? 'titulo';

    if (!$q) {
        echo json_encode([]);
        exit;
    }

    // Mapeia campo para coluna
    $map = ['titulo' => 'nome_livro', 'author' => 'nome_autor', 'isbn' => 'isbn'];
    $col = $map[$campo] ?? 'nome_livro';

    // Monta SQL
    if ($campo === 'isbn') {
        $sql = "$col = :v";
        $params = [':v' => $q];
    } else {
        $palavras = preg_split('/\s+/', $q);
        $clausulas = [];
        $params = [];
        foreach ($palavras as $idx => $palavra) {
            $clausulas[] = "LOWER($col) LIKE LOWER(:v$idx)";
            $params[":v$idx"] = "%$palavra%";
        }
        $sql = implode(' AND ', $clausulas);
    }

    $r = $pdo->prepare("SELECT * FROM livros WHERE $sql");
    $r->execute($params);

    header('Content-Type: application/json');
    echo json_encode($r->fetchAll());
    exit;
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Buscar Livros</title>
    <link rel="stylesheet" href="styles.css" />
    <style>
        body { font-family: sans-serif; background: #ffc9df; margin: 0; }
        h1 { text-align: center; }

        .search-box { 
            display: flex; 
            justify-content: center; 
            gap: 10px; 
            margin-bottom: 20px; 
        }
        input, select, button { padding: 10px; font-size: 1rem; }
        button { background: #06c; color: #fff; border: none; cursor: pointer; transition: background 0.3s; }
        button:hover { background: #049; }

        /* Agora usando flexbox para deixar os livros lado a lado */
        .results { 
            display: flex;
            flex-wrap: wrap;
            gap: 20px;
            padding: 0 20px 40px;
            justify-content: center;
        }
        .book-card { 
            background: #fff; 
            padding: 15px; 
            text-align: center; 
            border-radius: 6px; 
            box-shadow: 0 2px 6px rgb(0 0 0 / 0.1);
            flex: 1 1 250px;
            max-width: 280px;
        }
        .book-card img { 
            max-width: 128px; 
            height: auto; 
            margin-bottom: 10px; 
        }
        .register-btn { 
            margin-top: 10px; 
            background: #28a745; 
            color: #fff; 
            border: none; 
            padding: 10px 15px; 
            cursor: pointer; 
            border-radius: 4px; 
            font-size: 1rem; 
            transition: background 0.3s; 
        }
        .register-btn:hover { background: #218838; }
        .message { text-align: center; color: green; margin-bottom: 20px; font-weight: bold; }
        .error { text-align: center; color: red; margin-bottom: 20px; font-weight: bold; }
        #loadMoreBtn { 
            display: block; 
            margin: 0 auto 40px; 
            padding: 10px 20px; 
            font-size: 1rem; 
            background: #06c; 
            color: white; 
            border: none; 
            cursor: pointer; 
            border-radius: 4px; 
            transition: background 0.3s; 
        }
        #loadMoreBtn:hover { background: #049; }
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

    <!-- Conteúdo principal -->
    <div class="main-content">
        <h1>Buscador de Livros</h1>
        <?php if ($msg): ?>
            <div class="message"><?= $msg ?></div>
        <?php endif; ?>

        <div class="search-box">
            <input id="query" placeholder="Título, autor ou ISBN" autocomplete="off" />
            <select id="searchType">
                <option value="title">Título</option>
                <option value="author">Autor</option>
                <option value="isbn">ISBN</option>
            </select>
            <button onclick="buscarLivro(true)">Buscar</button>
        </div>

        <div id="resultado" class="results"></div>
        <div id="erro" class="error"></div>
        <button id="loadMoreBtn" style="display:none" onclick="buscarLivro(false)">Carregar mais</button>
    </div>

<script>
let startIndex = 0;
let currentQuery = '';
let currentSearchType = '';
const maxResults = 40;

async function buscarLivro(nova) {
    const qEl = document.getElementById('query');
    const tEl = document.getElementById('searchType');
    const resEl = document.getElementById('resultado');
    const errEl = document.getElementById('erro');
    const btn = document.getElementById('loadMoreBtn');

    if (nova) {
        startIndex = 0;
        currentQuery = qEl.value.trim();
        currentSearchType = tEl.value;
        resEl.innerHTML = '';
        btn.style.display = 'none';
    }

    errEl.innerText = '';
    if (!currentQuery) {
        errEl.innerText = 'Digite algo.';
        return;
    }

    let q = '';
    const val = currentQuery;

    if (currentSearchType === 'isbn') {
        q = 'isbn:' + val.replace(/[\s\-]/g, '');
    } else if (currentSearchType === 'author') {
        q = 'inauthor:' + val;
    } else if (currentSearchType === 'title') {
        q = 'intitle:' + val;
    }

    try {
        const res = await fetch(`?busca=${encodeURIComponent(q)}&startIndex=${startIndex}`);
        const data = await res.json();

        if (!data.items) {
            errEl.innerText = 'Nenhum livro encontrado.';
            return;
        }

        const exibidos = new Set();
        document.querySelectorAll('.book-card p strong').forEach(e => {
            if (e.innerText === 'ISBN:') {
                exibidos.add(e.parentNode.innerText.replace('ISBN: ', '').trim());
            }
        });

        for (let item of data.items) {
            const v = item.volumeInfo;
            let isbn = 'ISBN não disponível';
            if (v.industryIdentifiers) {
                const id13 = v.industryIdentifiers.find(i => i.type === 'ISBN_13');
                const id10 = v.industryIdentifiers.find(i => i.type === 'ISBN_10');
                isbn = id13?.identifier || id10?.identifier || 'Sem ISBN';
            }

            if (isbn !== 'Sem ISBN' && exibidos.has(isbn)) continue;
            if (isbn !== 'Sem ISBN') exibidos.add(isbn);

            const form = document.createElement('form');
            form.method = 'POST';
            ['titulo', 'isbn', 'autor'].forEach(f => {
                const i = document.createElement('input');
                i.type = 'hidden';
                i.name = f;
                if (f === 'titulo') i.value = v.title || '';
                else if (f === 'isbn') i.value = isbn;
                else i.value = (v.authors || []).join(', ');
                form.appendChild(i);
            });

            const btnForm = document.createElement('button');
            btnForm.type = 'submit';
            btnForm.className = 'register-btn';
            btnForm.textContent = 'Registrar';
            form.appendChild(btnForm);

            const card = document.createElement('div');
            card.className = 'book-card';
            card.innerHTML = `
                <img src="${v.imageLinks?.thumbnail || 'https://via.placeholder.com/128x180'}" alt="Capa do livro" />
                <h3>${v.title || 'Sem título'}</h3>
                <p><strong>Autor:</strong> ${(v.authors || ['?']).join(', ')}</p>
                <p><strong>ISBN:</strong> ${isbn}</p>
            `;
            card.appendChild(form);
            resEl.appendChild(card);
        }

        startIndex += maxResults;
        btn.style.display = (data.totalItems > startIndex) ? 'block' : 'none';

        // Busca local
        const locais = await (await fetch(`?busca_local=${encodeURIComponent(currentQuery)}&campo=${currentSearchType}`)).json();
        for (let livro of locais) {
            if (exibidos.has(livro.isbn)) continue;
            const card = document.createElement('div');
            card.className = 'book-card';
            card.innerHTML = `
                <img src="${livro.imagem || 'https://via.placeholder.com/128x180'}" alt="Capa do livro" />
                <h3>${livro.nome_livro}</h3>
                <p><strong>Autor:</strong> ${livro.nome_autor}</p>
                <p><strong>ISBN:</strong> ${livro.isbn}</p>
            `;
            resEl.appendChild(card);
            exibidos.add(livro.isbn);
        }
    } catch (e) {
        console.error(e);
        errEl.innerText = 'Erro ao buscar.';
    }
}
</script>
</body>
</html>