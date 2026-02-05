<?php
session_start();

header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Cache-Control: post-check=0, pre-check=0", false);
header("Pragma: no-cache");
header("Expires: 0");

if (!isset($_SESSION['perfil']) || $_SESSION['perfil'] != 'seguranca') {
  header("Location: login.php");
  exit();
}
include "conexao.php";
include "log.php";


$msg = "";

// Aprovar pedido e tornar visita ativa
if (isset($_GET['aprovar'])) {
  $idp = $_GET['aprovar'];

  $r = mysqli_query($conn, "SELECT * FROM pedidos_entrada WHERE id='$idp' AND estado='pendente'");
  if ($p = mysqli_fetch_assoc($r)) {

    mysqli_query($conn, "INSERT INTO visitas (visitante,documento,empresa,entrada,status)
                         VALUES ('{$p['nome_visitante']}','{$p['documento']}','{$p['empresa']}',NOW(),'ativa')");

    mysqli_query($conn, "UPDATE pedidos_entrada SET estado='aprovado' WHERE id='$idp'");

    mysqli_query($conn, "INSERT INTO historico (visitante,empresa,acao,data_hora)
                         VALUES ('{$p['nome_visitante']}','{$p['empresa']}','ENTRADA',NOW())");
 log_acao($conn, "Aprovou pedido ID {$p['nome_visitante']} -> {$p['empresa']}");
    $msg = "Pedido aprovado e entrada registada.";
  } else {
    $msg = "Pedido não encontrado ou já tratado.";
  }
}

// Recusar pedido
if (isset($_GET['recusar'])) {
  $idp = $_GET['recusar'];
  mysqli_query($conn, "UPDATE pedidos_entrada SET estado='recusado' WHERE id='$idp' AND estado='pendente'");
  $msg = "Pedido recusado.";
}

// Entrada manual
if (isset($_POST['confirmar_entrada'])) {
  $visitante = $_POST['visitante'];
  $documento = $_POST['documento'];
  $empresa = $_POST['empresa'];

  mysqli_query($conn, "INSERT INTO visitas (visitante,documento,empresa,entrada,status)
                       VALUES ('$visitante','$documento','$empresa',NOW(),'ativa')");

  mysqli_query($conn, "INSERT INTO historico (visitante,empresa,acao,data_hora)
                       VALUES ('$visitante','$empresa','ENTRADA',NOW())");
log_acao($conn, "Confirmou entrada manual $visitante $empresa");

  $msg = "Entrada confirmada.";
}

// Saída
if (isset($_GET['saida'])) {
  $id = $_GET['saida'];
  $r = mysqli_query($conn, "SELECT visitante,empresa FROM visitas WHERE id='$id'");
  if ($v = mysqli_fetch_assoc($r)) {
    mysqli_query($conn, "UPDATE visitas SET saida=NOW(), status='concluida' WHERE id='$id'");

    mysqli_query($conn, "INSERT INTO historico (visitante,empresa,acao,data_hora)
                         VALUES ('{$v['visitante']}','{$v['empresa']}','SAIDA',NOW())");
    log_acao($conn, "Confirmou Saida manual $visitante  $empresa");

    $msg = "Saída Confirmada.";
  }
}

// pedidos pendentes
$pedidos = mysqli_query($conn, "SELECT id, nome_visitante, documento, empresa, motivo, data_pedido, bi_imagem
                                FROM pedidos_entrada
                                WHERE estado='pendente'
                                ORDER BY id DESC");

// visitas ativas
$ativas = mysqli_query($conn, "SELECT id, visitante, documento, empresa, TIME(entrada) AS h
                               FROM visitas
                               WHERE status='ativa'
                               ORDER BY id DESC");

// visitas concluídas
$terminadas = mysqli_query($conn, "SELECT visitante, documento, empresa,
                                  DATE_FORMAT(entrada,'%Y-%m-%d %H:%i') AS ent,
                                  DATE_FORMAT(saida,'%Y-%m-%d %H:%i') AS sai,
                                  TIMESTAMPDIFF(MINUTE, entrada, saida) AS duracao_min
                                  FROM visitas
                                  WHERE status='concluida'
                                  ORDER BY id DESC
                                  LIMIT 20");

if (!isset($_GET['aprovar']) && !isset($_GET['recusar']) && !isset($_GET['saida']) && !isset($_POST['confirmar_entrada'])) {
  if (!isset($_GET['tab'])) {
    header("Location: seguranca.php?tab=1#confirmar");
    exit();
  }
}
?>
<!doctype html>
<html lang="pt">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title>Segurança • VisitorAccess</title>
  <link rel="stylesheet" href="styles.css" />
  <style>
    .page{ display:none; }
    .page:target{ display:block; }
    #confirmar{ display:block; }
  </style>
</head>

<body>
  <div class="app">
    <aside class="sidebar">
      <div class="brand">
        <div class="avatar"><img class="navico" src="Qlogo.jfif" alt=""></div>
        <div class="brand-text">
          <strong>VisitorAccess</strong>
          <span>Recepção</span>
        </div>
      </div>

      <nav class="nav">
        <a class="nav-item" href="#confirmar"><span class="dot"></span> Visitas por confirmar</a>
        <a class="nav-item" href="#correntes"><span class="dot"></span> Visitas correntes</a>
        <a class="nav-item" href="#terminadas"><span class="dot"></span> Visitas terminadas</a>
      </nav>

      <div class="sidebar-foot">
        <div class="userchip">
          <div class="avatar"><img class="navico" src="Qguarda.png" alt=""></div>
          <div>
            <div class="u-name"><?php echo $_SESSION['nome']; ?></div>
            <div class="u-meta">Acesso limitado</div>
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
          <h1>Gerir Visitas</h1>
        </div>
      </header>

      <section class="cards">

        <article class="card page" id="confirmar">
          <div class="card-head">
            <div>
              <h2>Visitas por confirmar</h2>
              <p class="muted">Pedidos pendentes (usuário/visitante).</p>
            </div>
          </div>

          <div class="table-wrap">
            <table>
              <thead>
                <tr>
                  <th>Visitante</th>
                  <th>Documento</th>
                  <th>BI</th>
                  <th>Empresa</th>
                  <th>Motivo</th>
                  <th>Data</th>
                  <th>Ação</th>
                </tr>
              </thead>
              <tbody>
                <?php
                if (mysqli_num_rows($pedidos) == 0) {
                  echo "<tr><td colspan='7' class='muted'>Sem pedidos pendentes.</td></tr>";
                } else {
                  while($p = mysqli_fetch_assoc($pedidos)){
                    $bi = $p['bi_imagem'] ?? '';
                ?>
                  <tr>
                    <td><strong><?php echo $p['nome_visitante']; ?></strong></td>
                    <td><?php echo $p['documento']; ?></td>

                    <td>
                      <?php if(!empty($bi) && file_exists(__DIR__ . "/" . $bi)){ ?>
                        <a class="btn small" href="<?php echo $bi; ?>" target="_blank" rel="noopener">Ver BI</a>
                      <?php } else { ?>
                        <span class="muted small">Sem BI</span>
                      <?php } ?>
                    </td>

                    <td><?php echo $p['empresa']; ?></td>
                    <td><?php echo $p['motivo']; ?></td>
                    <td><?php echo $p['data_pedido']; ?></td>
                    <td>
                      <a class="btn small"
                         href="seguranca.php?aprovar=<?php echo $p['id']; ?>#confirmar"
                         onclick="return confirm('Aprovar este pedido e registar entrada?');">
                         Aprovar
                      </a>

                      <a class="btn small danger"
                         href="seguranca.php?recusar=<?php echo $p['id']; ?>#confirmar"
                         onclick="return confirm('Recusar este pedido?');">
                         Recusar
                      </a>
                    </td>
                  </tr>
                <?php
                  }
                }
                ?>
              </tbody>
            </table>
          </div>
        </article>

        <article class="card page" id="correntes">
          <div class="card-head">
            <div>
              <h2>Visitas correntes</h2>
              <p class="muted">Entrada manual + visitas ativas.</p>
            </div>
          </div>

          <div class="two-col">
            <div class="mini">
              <h3>Entrada manual</h3>
              <form class="form" method="post" onsubmit="return confirm('Confirmar entrada deste visitante?');">
                <div class="row">
                  <label>Nome do visitante</label>
                  <input name="visitante" required />
                </div>

                <div class="row">
                  <label>Documento</label>
                  <input name="documento" required placeholder="BI" />
                </div>

                <div class="row">
                  <label>Empresa</label>
                  <select name="empresa" required>
                    <?php
                      $qe = mysqli_query($conn, "SELECT nome FROM empresas ORDER BY nome");
                      while($x = mysqli_fetch_assoc($qe)){
                        echo "<option>{$x['nome']}</option>";
                      }
                    ?>
                  </select>
                </div>

                <button class="btn primary full" name="confirmar_entrada" type="submit">
                  Confirmar entrada
                </button>
              </form>
            </div>

            <div class="mini">
              <h3>Visitas activas</h3>

              <div class="list">
                <?php
                if (mysqli_num_rows($ativas) == 0) {
                  echo "<p class='muted small'>Sem visitas ativas.</p>";
                } else {
                  while($v = mysqli_fetch_assoc($ativas)){
                ?>
                  <div class="list-item">
                    <div class="ic"><img class="navico" src="Qentrar.png" alt=""></div>
                    <div>
                      <strong><?php echo $v['visitante']; ?></strong>
                      <div class="muted"><?php echo $v['empresa']; ?> • <?php echo $v['h']; ?></div>
                    </div>
                    <a class="btn small"
                       href="seguranca.php?saida=<?php echo $v['id']; ?>#correntes"
                       onclick="return confirm('Confirmar saída desta visita?');">
                      Confirmar saída
                    </a>
                  </div>
                <?php
                  }
                }
                ?>
              </div>
            </div>
          </div>
        </article>

        <article class="card page" id="terminadas">
          <div class="card-head">
            <div>
              <h2>Visitas terminadas</h2>
              <p class="muted">Últimas 20 concluídas.</p>
            </div>
          </div>

          <div class="table-wrap">
            <table>
              <thead>
                <tr>
                  <th>Visitante</th>
                  <th>Documento</th>
                  <th>Empresa</th>
                  <th>Entrada</th>
                  <th>Saída</th>
                  <th>Duração</th>
                </tr>
              </thead>
              <tbody>
                <?php
                if (mysqli_num_rows($terminadas) == 0) {
                  echo "<tr><td colspan='6' class='muted'>Ainda não há visitas terminadas.</td></tr>";
                } else {
                  while($t = mysqli_fetch_assoc($terminadas)){

                    $min = (int)$t['duracao_min'];

                    if ($min <= 30) {
                      $dur = "30 min";
                    } elseif ($min <= 60) {
                      $dur = "1 hora";
                    } elseif ($min <= 90) {
                      $dur = "1:30";
                    } elseif ($min <= 120) {
                      $dur = "2 horas";
                    } elseif ($min <= 600) { // até 10h
                      $dur = "+2 horas";
                    } else {
                      $dur = "+10 horas";
                    }
                ?>
                  <tr>
                    <td><strong><?php echo $t['visitante']; ?></strong></td>
                    <td><?php echo $t['documento']; ?></td>
                    <td><?php echo $t['empresa']; ?></td>
                    <td><?php echo $t['ent']; ?></td>
                    <td><?php echo $t['sai']; ?></td>
                    <td><strong><?php echo $dur; ?></strong></td>
                  </tr>
                <?php
                  }
                }
                ?>
              </tbody>
            </table>
          </div>
        </article>

      </section>
    </main>
  </div>
</body>
</html>
