<?php
session_start();


if (!isset($_SESSION['tentativas'])) $_SESSION['tentativas'] = 0;
if (!isset($_SESSION['bloqueado_ate'])) $_SESSION['bloqueado_ate'] = 0;

if (isset($_SESSION['perfil'])) {
  $_SESSION = [];

  if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000,
      $params["path"], $params["domain"],
      $params["secure"], $params["httponly"]
    );
  }

  session_destroy();
  session_start();

  if (!isset($_SESSION['tentativas'])) $_SESSION['tentativas'] = 0;
  if (!isset($_SESSION['bloqueado_ate'])) $_SESSION['bloqueado_ate'] = 0;
}

include "conexao.php";

$msg = "";

if (time() < $_SESSION['bloqueado_ate']) {
  $resta = $_SESSION['bloqueado_ate'] - time();
  $msg = "Bloqueado. Tente novamente em $resta segundos.";
}

if (isset($_POST['entrar']) && time() >= $_SESSION['bloqueado_ate']) {
  $nome  = $_POST['nome'];
  $senha = $_POST['senha'];

  $r = mysqli_query($conn, "SELECT id, nome, perfil FROM usuarios WHERE nome='$nome' AND senha='$senha' LIMIT 1");

  if ($u = mysqli_fetch_assoc($r)) {

    session_regenerate_id(true);

    $_SESSION['tentativas'] = 0;
    $_SESSION['bloqueado_ate'] = 0;

    $_SESSION['id'] = $u['id'];
    $_SESSION['nome'] = $u['nome'];
    $_SESSION['perfil'] = $u['perfil'];

    if ($u['perfil'] == 'admin') header("Location: admin.php");
    else if ($u['perfil'] == 'seguranca') header("Location: seguranca.php");
    else if ($u['perfil'] == 'empresa') header("Location: empresa.php");
    else header("Location: usuario.php");
    exit();

  } else {

    $_SESSION['tentativas']++;

    if ($_SESSION['tentativas'] >= 3) {
      $_SESSION['bloqueado_ate'] = time() + 60; 
      $_SESSION['tentativas'] = 0; 
      $msg = "Muitas tentativas falhadas. Aguarde 1 minuto.";
    } else {
      $faltam = 3 - $_SESSION['tentativas'];
      $msg = "Nome ou senha incorretos. Restam $faltam tentativa(s).";
    }
  }
}
?>
<!DOCTYPE html>
<html lang="pt">
<head>
  <meta charset="utf-8">
  <title>Login</title>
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
    <h2>VisitorAccess</h2>
    <p>SISTEMA DE ACESSO AO 33ANDARES</p>

    <?php if(isset($erro)) echo "<div class='erro'>$erro</div>"; ?>

    <form method="post">
      <label>Nome de utilizador</label>
      <input type="text" name="nome" required>

      <label>Senha</label>
      <input type="password" name="senha" required>

      <button name="entrar">Entrar</button>
      <div style="justif" ></div>
   <a class="link" href="criar_conta.php">Criar conta</a>

    </form>
  </div>

</body>
</html>
