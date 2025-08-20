<?php
include('db.php'); // Conexão com o banco

// ============================
// Lista de anos (fixo do início até o atual)
// ============================
$anoAtual = date('Y');
$anoInicial = 2020; // <<-- Mude para o primeiro ano do sistema
$anosDisponiveis = range($anoInicial, $anoAtual);

// Ano selecionado
$anoSelecionado = $_GET['ano'] ?? $anoAtual;

// Consulta total de empréstimos por ano (para gráfico de barras)
$stmtTabela = $pdo->query("
    SELECT YEAR(data_emprestimo) AS ano, COUNT(*) AS total
    FROM emprestimos
    GROUP BY ano
    ORDER BY ano ASC
");
$dadosTabela = $stmtTabela->fetchAll(PDO::FETCH_KEY_PAIR); // [ano => total]

// Consulta os 5 alunos que mais pegaram livros no ano
$stmtAlunos = $pdo->prepare("
    SELECT a.nome AS aluno, COUNT(*) AS total
    FROM emprestimos e
    JOIN alunos a ON e.id_aluno = a.id
    WHERE YEAR(e.data_emprestimo) = :ano
    GROUP BY e.id_aluno
    ORDER BY total DESC
    LIMIT 5
");
$stmtAlunos->execute(['ano' => $anoSelecionado]);
$alunos = $stmtAlunos->fetchAll(PDO::FETCH_ASSOC);

// Consulta os 5 livros mais emprestados no ano
$stmtLivros = $pdo->prepare("
    SELECT l.nome_livro AS livro, COUNT(*) AS total
    FROM emprestimos e
    JOIN livros l ON e.id_livro = l.id
    WHERE YEAR(e.data_emprestimo) = :ano
    GROUP BY e.id_livro
    ORDER BY total DESC
    LIMIT 5
");
$stmtLivros->execute(['ano' => $anoSelecionado]);
$livros = $stmtLivros->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="pt-br">
<head>
  <meta charset="UTF-8">
  <title>Relatório</title>
  <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
  <style>
    body {
      background-color: #ffbee0;
      font-family: Arial, sans-serif;
      text-align: center;
      margin: 0;
      padding-bottom: 70px;
    }

    h1 {
      font-size: 56px;
      font-weight: 600;
      color: #000000;
      text-align: center;
      text-shadow: 1px 1px 4px #00000046;
      margin-bottom: 10px;
    }

    .filtro-ano {
      margin: 20px 0 30px;
    }
    .filtro-ano select {
      font-size: 18px;
      padding: 5px 12px;
      border-radius: 10px;
      border: 1px solid #aaa;
    }

    .grafico-container {
      display: flex;
      justify-content: center;
      gap: 40px;
      flex-wrap: wrap;
      margin-top: 30px;
    }

    .grafico-box {
      background: white;
      padding: 20px;
      border-radius: 12px;
      box-shadow: 0 0 10px #ccc;
      width: 500px;
      display: flex;
      flex-direction: column;
      align-items: center;
    }

    .mensagem {
      margin-top: 30px;
      font-size: 20px;
      color: #a10063;
      font-weight: bold;
    }

    .btn-voltar {
      position: fixed;
      bottom: 20px;
      right: 20px;
      background-color: rgb(255, 150, 216);
      color: black;
      text-decoration: none;
      padding: 12px 22px;
      border-radius: 30px;
      cursor: pointer;
      font-size: 20px;
      box-shadow: 0 3px 6px rgba(0, 0, 0, 0.3);
      transition: background-color 0.3s ease;
      z-index: 1000;
    }
    .btn-voltar:hover {
      background-color: #a10063;
      color: white;
    }

    /* Caixa para o gráfico de barras */
    .grafico-barras {
      margin: 50px auto;
      width: 90%;
      max-width: 900px;
      background: white;
      padding: 20px;
      border-radius: 12px;
      box-shadow: 0 0 10px #ccc;
    }
  </style>
</head>
<body>

  <h1>📈 Gráficos</h1>

  <!-- Filtro de Ano -->
  <div class="filtro-ano">
    <form method="GET">
      <label for="ano">Selecionar Ano:</label>
      <select name="ano" id="ano" onchange="this.form.submit()">
        <?php foreach ($anosDisponiveis as $ano): ?>
          <option value="<?= $ano ?>" <?= $ano == $anoSelecionado ? 'selected' : '' ?>><?= $ano ?></option>
        <?php endforeach; ?>
      </select>
    </form>
  </div>

  <?php if (empty($alunos) && empty($livros)): ?>
    <p class="mensagem">⚠ Não existem empréstimos registrados em <?= $anoSelecionado ?>.</p>
  <?php else: ?>
    <div class="grafico-container">
      <!-- Gráfico dos alunos -->
      <div class="grafico-box">
        <h4>Alunos que mais pegaram livros (<?= $anoSelecionado ?>)</h4>
        <canvas id="graficoAlunos"></canvas>
      </div>

      <!-- Gráfico dos livros -->
      <div class="grafico-box">
        <h4>Livros mais emprestados (<?= $anoSelecionado ?>)</h4>
        <canvas id="graficoLivros"></canvas>
      </div>
    </div>
  <?php endif; ?>

  <!-- Gráfico de barras de movimentação anual -->
  <div class="grafico-barras">
    <h2>📊 Movimentação Anual de Empréstimos</h2>
    <canvas id="graficoBarras"></canvas>
  </div>

  <a href="painel.php" class="btn-voltar">← Voltar</a>

  <script>
    <?php if (!empty($alunos) || !empty($livros)): ?>
    const nomesAlunos = <?= json_encode(array_column($alunos, 'aluno')) ?>;
    const totalAlunos = <?= json_encode(array_column($alunos, 'total')) ?>;

    const nomesLivros = <?= json_encode(array_column($livros, 'livro')) ?>;
    const totalLivros = <?= json_encode(array_column($livros, 'total')) ?>;

    const opcoesGrafico = {
      type: 'pie',
      options: {
        responsive: true,
        plugins: {
          legend: {
            position: 'right',
            labels: { font: { size: 14 } }
          },
          tooltip: {
            callbacks: {
              label: function(context) {
                const label = context.label || '';
                const value = context.formattedValue || '';
                return `${label}: ${value}`;
              }
            }
          }
        }
      }
    };

    new Chart(document.getElementById('graficoAlunos'), {
      ...opcoesGrafico,
      data: {
        labels: nomesAlunos,
        datasets: [{
          label: 'Empréstimos',
          data: totalAlunos,
          backgroundColor: ['#4285F4', '#FBBC05', '#34A853', '#EA4335', '#9b59b6'],
        }]
      }
    });

    new Chart(document.getElementById('graficoLivros'), {
      ...opcoesGrafico,
      data: {
        labels: nomesLivros,
        datasets: [{
          label: 'Empréstimos',
          data: totalLivros,
          backgroundColor: ['#3498db', '#e67e22', '#1abc9c', '#e74c3c', '#8e44ad'],
        }]
      }
    });
    <?php endif; ?>

    // Gráfico de barras (movimentação anual)
    const anosTabela = <?= json_encode(array_values($anosDisponiveis)) ?>;
    const totaisTabela = <?= json_encode(array_map(fn($ano) => $dadosTabela[$ano] ?? 0, $anosDisponiveis)) ?>;

    new Chart(document.getElementById('graficoBarras'), {
      type: 'bar',
      data: {
        labels: anosTabela,
        datasets: [{
          label: 'Total de Empréstimos',
          data: totaisTabela,
          backgroundColor: '#a10063'
        }]
      },
      options: {
        responsive: true,
        plugins: {
          legend: { display: false },
          tooltip: {
            callbacks: {
              label: function(context) {
                return ` ${context.formattedValue} empréstimos`;
              }
            }
          }
        },
        scales: {
          x: {
            title: {
              display: true,
              text: 'Ano',  // Eixo horizontal
              font: { size: 16, weight: 'bold' },
              color: '#000'
            }
          },
          y: {
            beginAtZero: true,
            ticks: { stepSize: 1 },
            title: {
              display: true,
              text: 'Quantidade de Empréstimos',  // Eixo vertical
              font: { size: 16, weight: 'bold' },
              color: '#000'
            }
          }
        }
      }
    });
  </script>

</body>
</html>
