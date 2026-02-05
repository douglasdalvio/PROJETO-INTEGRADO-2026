<?php
session_start();

header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Cache-Control: post-check=0, pre-check=0", false);
header("Pragma: no-cache");
header("Expires: 0");

if (!isset($_SESSION['perfil']) || $_SESSION['perfil'] !== 'usuario') {
  header("Location: login.php");
  exit();
}


include "conexao.php";
include "log.php";


$msg = "";

// send
if (isset($_POST['pedir_entrada'])) {
  $nome_visitante = $_POST['nome_visitante'];
  $documento = $_POST['documento'];
  $empresa = $_POST['empresa'];
  $motivo = $_POST['motivo'];
  $usuario_id = $_SESSION['id'];

  // ========= UPLOAD DA IMAGEM DO BI =========
  if (!isset($_FILES['bi_imagem']) || $_FILES['bi_imagem']['error'] !== UPLOAD_ERR_OK) {
    $msg = "Erro: Anexe a imagem do seu BI (JPG/PNG).";
  } else {

    $tmp  = $_FILES['bi_imagem']['tmp_name'];
    $size = (int)$_FILES['bi_imagem']['size'];

    // validar mime real
    $mime = mime_content_type($tmp);
    $allowed = [
      'image/jpeg' => 'jpg',
      'image/png'  => 'png'
    ];

    if (!isset($allowed[$mime])) {
      $msg = "Formato inválido. Use apenas JPG ou PNG.";
    } elseif ($size > 3 * 1024 * 1024) {
      $msg = "Ficheiro muito grande. Máximo: 3MB.";
    } else {

      // criar pasta
      $dirAbs = __DIR__ . "/uploads/bi/";
      if (!is_dir($dirAbs)) {
        mkdir($dirAbs, 0755, true);
      }

      $ext = $allowed[$mime];
      $novoNome = "bi_" . $usuario_id . "_" . time() . "." . $ext;

      $destAbs = $dirAbs . $novoNome;
      $destRel = "uploads/bi/" . $novoNome; // caminho para BD

      if (!move_uploaded_file($tmp, $destAbs)) {
        $msg = "Não foi possível guardar a imagem. Tente novamente.";
      } else {

        // inserir pedido com caminho da imagem
        mysqli_query($conn, "INSERT INTO pedidos_entrada (usuario_id,nome_visitante,documento,empresa,motivo,estado,bi_imagem)
                             VALUES ('$usuario_id','$nome_visitante','$documento','$empresa','$motivo','pendente','$destRel')");
      }
    }
  }
}

// list
$meus = mysqli_query($conn, "SELECT id, empresa, motivo, data_pedido, estado
                             FROM pedidos_entrada
                             WHERE usuario_id='{$_SESSION['id']}'
                             ORDER BY id DESC
                             LIMIT 10");
?>
<!doctype html>
<html lang="pt">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title>Usuário  Requisitar Entrada</title>
  <link rel="stylesheet" href="styles.css" />
</head>
<body>
  <div class="app">
    <aside class="sidebar">
      <div class="brand">
        <div class="avatar"><img class="navico" src="Qlogo.jfif" alt=""></div>
        <div class="brand-text">
          <strong>VisitorAccess</strong>
          <span>Pedido de Entrada</span>
        </div>
      </div>

      <nav class="nav">
        <a class="nav-item active" href="usuario.php">
          <span class="dot"></span> Requisitar Entrada
        </a>
      </nav>

      <div class="sidebar-foot">
        <div class="userchip">
          <div class="avatar"><img class="navico" src="Qvisitantes.png" alt=""></div>
          <div>
            <div class="u-name"><?php echo $_SESSION['nome']; ?></div>
            <div class="u-meta">Visitante/Usuário</div>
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
          <h1>Requisitar Entrada</h1>
        </div>
      </header>

      <section class="cards">
        <article class="card">
          <div class="card-head">
            <div>
              <h2>Formulário do Pedido</h2>
            </div>
          </div>

          <div class="two-col">
            <div class="mini">
              <h3>Novo pedido</h3>

              <!-- tag parra upload-->
              <form class="form" method="post" enctype="multipart/form-data">
                <div class="row">
                  <label>Nome do visitante</label>
                  <input name="nome_visitante" required/>
                </div>

                <div class="row">
                  <label>Documento</label>
                  <input name="documento" required placeholder="BI"/>
                </div>

                <div class="row">
                  <label>Anexar imagem do BI</label>
                  <input type="file" name="bi_imagem" accept="image/png,image/jpeg,image/jpg" required />
                  <small class="small">Formatos: JPG/PNG/3MB</small>
                </div>

                <div class="row">
                  <label>Empresa a visitar</label>
                  <select name="empresa" required>
                    <?php
                      $qe = mysqli_query($conn, "SELECT nome FROM empresas ORDER BY nome");
                      while($e = mysqli_fetch_assoc($qe)){
                        echo "<option>{$e['nome']}</option>";
                      }
                    ?>
                  </select>
                </div>

                <div class="row">
                  <label>Motivo</label>
                  <input name="motivo" required/>
                </div>

                <button class="btn primary full" name="pedir_entrada" type="submit">Enviar pedido</button>
              </form>
            </div>

            <div class="mini">
              <h3>Meus últimos pedidos</h3>

              <div class="table-wrap">
                <table>
                  <thead>
                    <tr>
                      <th>Data</th>
                      <th>Empresa</th>
                      <th>Estado</th>
                    </tr>
                  </thead>
                  <tbody>
                    <?php while($p = mysqli_fetch_assoc($meus)){ ?>
                      <tr>
                        <td><?php echo $p['data_pedido']; ?></td>
                        <td><strong><?php echo $p['empresa']; ?></strong></td>
                        <td>
                          <?php if($p['estado']=='pendente'){ ?>
                            <span class="chip">Pendente</span>
                          <?php } elseif($p['estado']=='aprovado'){ ?>
                            <span class="chip ok">Aprovado</span>
                          <?php } else { ?>
                            <span class="chip">Recusado</span>
                          <?php } ?>
                        </td>
                      </tr>
                    <?php } ?>
                  </tbody>
                </table>
              </div>

            </div>
          </div>
        </article>
      </section>
    </main>
  </div>
</body>
</html>
