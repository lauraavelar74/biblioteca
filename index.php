<?php
// *** Atenção: não deixe linhas em branco antes desta tag PHP ***
include 'db.php';

session_start();

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $cpf = $_POST['cpf'];
    $senha = $_POST['senha'];

    $stmt = $pdo->prepare("SELECT id, nome, senha FROM professores WHERE cpf = :cpf");
    $stmt->execute(['cpf' => $cpf]);

    $professor = $stmt->fetch();

    if ($professor && password_verify($senha, $professor['senha'])) {
        $_SESSION['professor_id'] = $professor['id'];
        $_SESSION['professor_nome'] = $professor['nome'];

        header("Location: painel.php");
        exit;
    } else {
        $erro = "CPF ou senha inválidos!";
    }
}
?>

<!DOCTYPE html>
<html lang="pt-br">
<head>
  <meta charset="UTF-8" />
  <title>Login Professor - Biblioteca MVC</title>

  <style>
    * {
      box-sizing: border-box;
    }
    body, html {
      margin: 0; padding: 0; height: 100%;
      font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
      background: url('./img/hello.jpg') center/cover no-repeat;
      color: #fff;
    }
    .main-container {
      min-height: 100vh;
      display: flex;
      background: rgb(255, 255, 255);
      flex-wrap: nowrap;
    }
    .sidebar {
      width: 600px;
      background-color: rgb(255, 117, 144);
      padding: 30px 20px;
      display: flex;
      flex-direction: column;
      align-items: center;
      box-shadow: 3px 0 15px rgb(255, 117, 144);
      user-select: none;
    }
    .mensagem-bemvindo {
      font-size: 80px;
      font-weight: 700;
      color:  #ffffff;
      text-align: center;
      line-height: 2.0;
      margin-bottom: 40px;
      letter-spacing: 5px;
      font-style: italic;
      font-family: 'Arial', sans-serif;
    }
    .right-side {
      flex: 1;
      background: rgba(255,255,255,0.95);
      color: rgb(255, 150, 187);
      display: flex;
      justify-content: center;
      align-items: center;
      padding: 40px;
    }
    .login-container {
      width: 100%;
      max-width: 380px;
      text-align: center;
    }
    .login-container h2 {
      margin-bottom: 20px;
      font-weight: 700;
      color: rgb(255, 117, 144);
      text-shadow: 1px 1px 4px #f8bbd0;
      font-size: 2rem;
    }
    .login-container input, .login-container button {
      width: 100%;
      padding: 12px;
      margin: 12px 0;
      font-size: 16px;
      border-radius: 6px;
      border: 3px solid rgb(255, 117, 144);
      outline: none; 
      font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
    }
    .login-container button {
      background: rgb(255, 117, 144);
      color: #fff;
      border: none;
      cursor: pointer;
      transition: background-color 0.3s ease;
      font-weight: 700;
    }
    .login-container button:hover {
      background: #ff66b2;
    }
    .erro-msg {
      color: red;
      margin-top: 10px;
      font-weight: 600;
    }
    @media (max-width: 900px) {
      .main-container {
        flex-direction: column;
      }
      .sidebar {
        width: 100%;
        padding: 20px;
        box-shadow: none;
      }
      .mensagem-bemvindo {
        font-size: 20px;
        margin-bottom: 20px;
      }
      .right-side {
        padding: 20px;
      }
      .login-container {
        max-width: 100%;
      }
    }
  </style>

</head>
<body>

<div class="main-container">

  <aside class="sidebar">
    <div class="mensagem-bemvindo">
      bem vindo a<br>
      biblioteca<br>
      m v c
    </div>
  </aside>

  <div class="right-side">
    <div class="login-container">
      <h2>Login de Professor</h2>
      <form method="post" action="index.php">
        <input type="text" name="cpf" placeholder="CPF" required autocomplete="off" />
        <input type="password" name="senha" placeholder="Senha" required autocomplete="off" />
        <button type="submit">Login</button>
      </form>
      <?php if (isset($erro)): ?>
        <p class="erro-msg"><?= htmlspecialchars($erro) ?></p>
      <?php endif; ?>
    </div>
  </div>

</div>

</body>
</html>
