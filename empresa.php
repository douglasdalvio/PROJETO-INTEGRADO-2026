<?php
session_start();

header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Cache-Control: post-check=0, pre-check=0", false);
header("Pragma: no-cache");
header("Expires: 0");

if (!isset($_SESSION['perfil']) || $_SESSION['perfil'] != 'empresa') {
  header("Location: login.php");
  exit();
}
include "conexao.php";
include "log.php";


$empresa_nome = "";

if (!empty($_SESSION['empresa_id'])) {
  $id = $_SESSION['empresa_id'];
  $r = mysqli_query($conn, "SELECT nome FROM empresas WHERE id='$id'");
  if ($e = mysqli_fetch_assoc($r)) $empresa_nome = $e['nome'];
}

if ($empresa_nome == "") $empresa_nome = $_SESSION['nome'];

$hist = mysqli_query($conn, "SELECT visitante, documento, entrada, saida, status
                             FROM visitas
                             WHERE empresa='$empresa_nome'
                             ORDER BY id DESC");
?>
<!doctype html>
<html lang="pt">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title>Empresa • Histórico</title>
  <link rel="stylesheet" href="styles.css" />
</head>
<body>
  <div class="app">
    <aside class="sidebar">
      <div class="brand">
        <div class="avatar"><img class="navico" src="Qlogo.jfif" alt=""></div>
        <div class="brand-text">
          <strong>VisitorAccess</strong>
          <span>Portal da Empresa</span>
        </div>
      </div>

      <nav class="nav">
        <a class="nav-item active" href="empresa.php">
          <span class="dot"></span> Consultar Histórico
        </a>
      </nav>

      <div class="sidebar-foot">
        <div class="userchip">
          <div class="avatar"><img class="navico" src="Qempresa.png" alt=""></div>
          <div>
            <div class="u-name"><?php echo $_SESSION['nome']; ?></div>
          </div>
        </div>
<a class="btn ghost full" href="sair.php"
   onclick="return confirm('Tem certeza que deseja terminar a sessão?');">
   Terminar sessão
</a>

      </div>
    </aside>

    <main class="main">
      <header class="topbar">
        <div>
          <h1>Histórico de Visitas</h1>
        </div>
      </header>

      <section class="cards">
        <article class="card">
          <div class="card-head">
            <div>
              <h2>Registos</h2>
            </div>
          </div>

          <div class="table-wrap">
            <table>
              <thead>
                <tr>
                  <th>Visitante</th>
                  <th>Documento</th>
                  <th>Entrada</th>
                  <th>Saída</th>
                  <th>Estado</th>
                </tr>
              </thead>
              <tbody>
                <?php while($h = mysqli_fetch_assoc($hist)){ ?>
                  <tr>
                    <td><strong><?php echo $h['visitante']; ?></strong></td>
                    <td><?php echo $h['documento']; ?></td>
                    <td><?php echo $h['entrada']; ?></td>
                    <td><?php echo ($h['saida'] ? $h['saida'] : "—"); ?></td>
                    <td>
                      <?php if($h['status']=="ativa"){ ?>
                        <span class="chip ok">No prédio</span>
                      <?php } else { ?>
                        <span class="chip">Concluída</span>
                      <?php } ?>
                    </td>
                  </tr>
                <?php } ?>
              </tbody>
            </table>
          </div>

          </div>
        </article>
      </section>

    </main>
  </div>
</body>
</html>
