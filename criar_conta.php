<?php
session_start();
include "conexao.php";

$msg = "";
$erro = "";

if (isset($_POST['criar'])) {
  $nome  = trim($_POST['nome']);
  $senha = $_POST['senha'];

  if ($nome == "" || $senha == "") {
    $erro = "Preencha nome e senha.";
  } else {

    // Verificacao
    $chk = mysqli_query($conn, "SELECT id FROM usuarios WHERE nome='$nome'");
    if (mysqli_num_rows($chk) > 0) {
      $erro = "Este nome já existe. Escolha outro.";
    } else {

      $senha_hash = password_hash($senha, PASSWORD_DEFAULT);

      // Cria conta como usuario
      mysqli_query(
        $conn,
        "INSERT INTO usuarios (nome, senha, perfil, empresa_id)
         VALUES ('$nome', '$senha_hash', 'usuario', NULL)"
      );

      $msg = "Conta criada com sucesso!";
    }
  }
}
?>
<!DOCTYPE html>
<html lang="pt">
<head>
  <meta charset="utf-8">
  <title>Criar Conta</title>
  <link rel="stylesheet" href="styles.css">
  <style>
    body.login{
      min-height:100vh;
      margin:0;
      background-image: url("Q33andares.png");
      background-size: cover;
      background-position: center;
      background-repeat: no-repeat;
      background-attachment: fixed;
      display:flex;
      align-items:center;
      justify-content:center;
      font-family: ui-sans-serif, system-ui, -apple-system, Segoe UI, Roboto, Arial;
    }

    body.login::before{
      content:"";
      position:fixed;
      inset:0;
      background: rgba(20,10,5,.55);
    }

    .login-box{
      position:relative;
      width: min(420px, 92vw);
      padding:22px;
      border-radius:18px;
      background: rgba(255,255,255,.90);
      border:1px solid rgba(231,224,216,1);
      box-shadow: 0 12px 30px rgba(0,0,0,.20);
    }

    .login-box h2{ margin:0; color:#3b2a20; }
    .login-box p{ margin:.35rem 0 1rem; color:#6f6258; }

    .login-box label{
      display:block;
      margin:10px 0 6px;
      color:#6f6258;
      font-size:.9rem;
    }
    .login-box input{
      width:100%;
      padding:10px 12px;
      border-radius:14px;
      border:1px solid #e7e0d8;
      outline:none;
      background:#fbfaf8;
    }
    .login-box input:focus{
      border-color: rgba(139,94,60,.35);
      box-shadow: 0 0 0 3px rgba(139,94,60,.12);
      background:#fff;
    }

    .login-box button{
      width:100%;
      margin-top:14px;
      padding:10px 12px;
      border:none;
      border-radius:14px;
      background: linear-gradient(135deg, #3b2a20, #8b5e3c);
      color:#fff;
      font-weight:700;
      cursor:pointer;
    }

    .erro{
      margin:10px 0 0;
      padding:10px 12px;
      border-radius:14px;
      background: rgba(180,35,24,.10);
      border:1px solid rgba(180,35,24,.20);
      color:#7a1b12;
      font-size:.9rem;
    }

    .ok{
      margin:10px 0 0;
      padding:10px 12px;
      border-radius:14px;
      background: rgba(31,122,74,.10);
      border:1px solid rgba(31,122,74,.20);
      color:#0f4b2c;
      font-size:.9rem;
    }

    .link{
      margin-top:12px;
      font-size:.9rem;
      color:#3b2a20;
      text-decoration: underline;
      display:inline-block;
      text-align:center;
    }
  </style>
</head>

<body class="login">

  <div class="login-box">
    <h2>Criar Conta</h2>

    <?php if($erro!="") echo "<div class='erro'>$erro</div>"; ?>
    <?php if($msg!="") echo "<div class='ok'>$msg</div>"; ?>

    <form method="post">
      <label>Nome de utilizador</label>
      <input type="text" name="nome" required>

      <label>Senha</label>
      <input type="password" name="senha" required>

      <button name="criar">Criar conta</button>
    </form>
    <a class="link" href="login.php">Voltar para Login</a>
  </div>

</body>
</html>
