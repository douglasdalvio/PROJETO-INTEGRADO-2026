<?php
session_start();

header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Cache-Control: post-check=0, pre-check=0", false);
header("Pragma: no-cache");
header("Expires: 0");

if (!isset($_SESSION['perfil']) || $_SESSION['perfil'] != 'admin') {
  header("Location: login.php");
  exit();
}
include "conexao.php";
include "log.php";


$msg = "";



// Criar user
if (isset($_POST['criar_user'])) {
  $unome  = $_POST['user_nome'];
  $usenha = $_POST['user_senha'];
  $uperfil = $_POST['user_perfil'];
  
//um check para nao repetir o user com mesmo nome
  $chk = mysqli_query($conn, "SELECT id FROM usuarios WHERE nome='$unome'");
  if (mysqli_num_rows($chk) > 0) {
    $msg = "Já existe um utilizador com esse nome.";
  } else {
    mysqli_query($conn, "INSERT INTO usuarios (nome,senha,perfil,empresa_id) VALUES ('$unome','$usenha','$uperfil',NULL)");
    log_acao($conn, "Criou utilizador: $unome ($uperfil)");
    $msg = "Utilizador criado.";
  }
}

// Apagar user
if (isset($_GET['del_user'])) {
  $id = $_GET['del_user'];
  mysqli_query($conn, "DELETE FROM usuarios WHERE id='$id'");
  log_acao($conn, "Removeu utilizador ID: $id");
  $msg = "Utilizador removido.";
}

// Atualizar user
if (isset($_POST['atualizar_user'])) {
  $id = $_POST['edit_user_id'];
  $unome  = $_POST['edit_user_nome'];
  $usenha = $_POST['edit_user_senha'];
  $uperfil = $_POST['edit_user_perfil'];


  if ($usenha == "") {
    mysqli_query($conn, "UPDATE usuarios SET nome='$unome', perfil='$uperfil' WHERE id='$id'");
  } else {
    mysqli_query($conn, "UPDATE usuarios SET nome='$unome', senha='$usenha', perfil='$uperfil' WHERE id='$id'");
  }
  log_acao($conn, "Atualizou utilizador ID: $id");
  $msg = "Utilizador atualizado.";
}


$editUser = null;
if (isset($_GET['edit_user'])) {
  $id = $_GET['edit_user'];
  $r = mysqli_query($conn, "SELECT id,nome,perfil FROM usuarios WHERE id='$id'");
  $editUser = mysqli_fetch_assoc($r);
}


if (isset($_POST['criar_empresa'])) {
  $nome  = $_POST['empresa_nome'];
  $andar = $_POST['empresa_andar'];
  $email = $_POST['empresa_email'];

  mysqli_query($conn, "INSERT INTO empresas (nome,andar,email) VALUES ('$nome','$andar','$email')");
 log_acao($conn, "Criou empresa: $nome (andar $andar)");
  $msg = "Empresa criada.";
}

if (isset($_GET['del_emp'])) {
  $id = $_GET['del_emp'];
  mysqli_query($conn, "DELETE FROM empresas WHERE id='$id'");
  log_acao($conn, "Removeu empresa ID: $id");
  $msg = "Empresa removida.";
}


if (isset($_POST['atualizar_empresa'])) {
  $id = $_POST['edit_emp_id'];
  $nome  = $_POST['edit_emp_nome'];
  $andar = $_POST['edit_emp_andar'];
  $email = $_POST['edit_emp_email'];

  mysqli_query($conn, "UPDATE empresas SET nome='$nome', andar='$andar', email='$email' WHERE id='$id'");
  log_acao($conn, "Atualizou empresa ID: $id");
  $msg = "Empresa atualizada.";
}

$editEmp = null;
if (isset($_GET['edit_emp'])) {
  $id = $_GET['edit_emp'];
  $r = mysqli_query($conn, "SELECT id,nome,andar,email FROM empresas WHERE id='$id'");
  $editEmp = mysqli_fetch_assoc($r);
}

if (isset($_POST['guardar_visita'])) {
  $visitante = $_POST['visitante'];
  $documento = $_POST['documento'];
  $empresa = $_POST['empresa'];
  $motivo = $_POST['motivo'];

  mysqli_query($conn, "INSERT INTO visitas (visitante,documento,empresa,motivo,entrada,status)
                       VALUES ('$visitante','$documento','$empresa','$motivo',NOW(),'ativa')");
  mysqli_query($conn, "INSERT INTO historico (visitante,empresa,acao,data_hora)
                       VALUES ('$visitante','$empresa','ENTRADA',NOW())");
  log_acao($conn, "Registou entrada: $visitante -> $empresa");
  $msg = "Entrada registada.";
}

if (isset($_GET['saida'])) {
  $id = $_GET['saida'];
  $r = mysqli_query($conn, "SELECT visitante,empresa FROM visitas WHERE id='$id'");
  if ($v = mysqli_fetch_assoc($r)) {
    mysqli_query($conn, "UPDATE visitas SET saida=NOW(), status='concluida' WHERE id='$id'");
    mysqli_query($conn, "INSERT INTO historico (visitante,empresa,acao,data_hora)
                         VALUES ('{$v['visitante']}','{$v['empresa']}','SAIDA',NOW())");
    log_acao($conn, "Confirmou saída: {$v['visitante']} -> {$v['empresa']}");
    $msg = "Saída confirmada.";
  }
}

$hoje = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS n FROM visitas WHERE DATE(entrada)=CURDATE() AND status='ativa'"))['n'];
$total = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS n FROM visitas"))['n'];
$pend = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS n FROM visitas WHERE status='ativa'"))['n'];

$users  = mysqli_query($conn, "SELECT id,nome,perfil FROM usuarios ORDER BY id DESC");
$emps   = mysqli_query($conn, "SELECT id,nome,andar,email FROM empresas ORDER BY id DESC");
$ativas = mysqli_query($conn, "SELECT id, visitante, empresa, TIME(entrada) AS h FROM visitas WHERE status='ativa' ORDER BY id DESC");

$logs = mysqli_query($conn,
  "SELECT usuario, acao, data_hora FROM logs ORDER BY id DESC LIMIT 50"
);
?>
<!doctype html>
<html lang="pt">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title>Admin • VisitorAccess</title>
  <link rel="stylesheet" href="styles.css" />
  <style>
    .btnline{ display:flex; gap:8px; flex-wrap:wrap; }
    .btn.small{ padding:8px 10px; border-radius:12px; font-size:.9rem; }
    .btn.danger{ border:none; background: linear-gradient(135deg, #b42318, #ffb4a8); color:#2a0610; }
  </style>
</head>
<body>
  <div class="app">
    <aside class="sidebar">
      <div class="brand">
        <div class="avatar"><img class="navico" src="Qlogo.jfif" alt=""></div>
        <div class="brand-text">
          <strong>VisitorAccess</strong>
          <span>Gestão de Acesso</span>
        </div>
      </div>

      <nav class="nav">
        <a class="nav-item active" href="admin.php">
          <span class="dot"></span> Dashboard
        </a>
        <a class="nav-item" href="#users">
          <img class="navico" src="Qusers.png" alt=""> Gerir Users
        </a>
        <a class="nav-item" href="#empresas">
          <img class="navico" src="Qempresa.png" alt=""> Gerir Empresas
        </a>
        <a class="nav-item" href="#visitas">
          <img class="navico" src="Qvisita.png" alt=""> Gerir Visitas
        </a>
      </nav>

      <div class="sidebar-foot">
        <div class="userchip">
          <div class="avatar"><img class="navico" src="Qadmin.png" alt=""></div>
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
          <h1>Dashboard do Admin</h1>
          <?php if($msg!=""){ ?><p class="small"><strong><?php echo $msg; ?></strong></p><?php } ?>
        </div>

        <div class="topbar-actions">
        </div>
      </header>

      <section class="grid-3">
        <article class="stat">
          <div class="stat-head">
            <span class="pill">Hoje</span>
            <span class="muted">Visitas activas</span>
          </div>
          <div class="stat-value"><?php echo $hoje; ?></div>
          <div class="stat-foot">Entradas activas de hoje</div>
        </article>

        <article class="stat">
          <div class="stat-head">
            <span class="pill ok">Sistema</span>
            <span class="muted">Registos</span>
          </div>
          <div class="stat-value"><?php echo $total; ?></div>
          <div class="stat-foot">Total de visitas</div>
        </article>

        <article class="stat">
          <div class="stat-head">
            <span class="pill warn">Atenção</span>
            <span class="muted">Pendências</span>
          </div>
          <div class="stat-value"><?php echo $pend; ?></div>
          <div class="stat-foot">Saídas por confirmar</div>
        </article>
      </section>

      <section class="cards">

        <article class="card" id="users">
          <div class="card-head">
            <div><h2>Gerir Users</h2></div>
          </div>

          <div class="two-col">
            <div class="mini">
              <h3><?php echo $editUser ? "Atualizar utilizador" : "Cadastrar utilizador"; ?></h3>

              <?php if($editUser){ ?>
                <form class="form" method="post">
                  <input type="hidden" name="edit_user_id" value="<?php echo $editUser['id']; ?>">

                  <div class="row">
                    <label>Nome</label>
                    <input name="edit_user_nome" value="<?php echo $editUser['nome']; ?>" required>
                  </div>

                  <div class="row">
                    <label>Senha (deixe vazio para não mudar)</label>
                    <input name="edit_user_senha" type="password" placeholder="Nova senha...">
                  </div>

                  <div class="row">
                    <label>Perfil</label>
                    <select name="edit_user_perfil" required>
                      <option <?php if($editUser['perfil']=="admin") echo "selected"; ?>>admin</option>
                      <option <?php if($editUser['perfil']=="seguranca") echo "selected"; ?>>seguranca</option>
                      <option <?php if($editUser['perfil']=="empresa") echo "selected"; ?>>empresa</option>
                      <option <?php if($editUser['perfil']=="usuario") echo "selected"; ?>>usuario</option>
                    </select>
                  </div>

                  <button class="btn primary full" name="atualizar_user" type="submit">Atualizar</button>
                  <a class="btn full" href="admin.php#users" style="text-align:center;">Cancelar</a>
                </form>
              <?php } else { ?>
                <form class="form" method="post">
                  <div class="row">
                    <label>Nome</label>
                    <input name="user_nome" required>
                  </div>

                  <div class="row">
                    <label>Senha</label>
                    <input name="user_senha" type="password" required>
                  </div>

                  <div class="row">
                    <label>Perfil</label>
                    <select name="user_perfil" required>
                      <option>usuario</option>
                      <option>seguranca</option>
                      <option>empresa</option>
                      <option>admin</option>
                    </select>
                  </div>

                  <button class="btn primary full" name="criar_user" type="submit">Criar utilizador</button>
                </form>
              <?php } ?>
            </div>

            <div class="mini">
              <h3>Utilizadores registados</h3>

              <div class="table-wrap">
                <table>
                  <thead>
                    <tr>
                      <th>Nome</th>
                      <th>Perfil</th>
                      <th>Ações</th>
                    </tr>
                  </thead>
                  <tbody>
                    <?php while($u = mysqli_fetch_assoc($users)){ ?>
                      <tr>
                        <td><strong><?php echo $u['nome']; ?></strong></td>
                        <td><?php echo $u['perfil']; ?></td>
                        <td>
                          <div class="btnline">
                            <a class="btn small" href="admin.php?edit_user=<?php echo $u['id']; ?>#users">Editar</a>
                            <a class="btn small danger" href="admin.php?del_user=<?php echo $u['id']; ?>#users"
                               onclick="return confirm('Remover este utilizador?');">Remover</a>
                          </div>
                        </td>
                      </tr>
                    <?php } ?>
                  </tbody>
                </table>
              </div>
            </div>
          </div>
        </article>

        <article class="card" id="empresas">
          <div class="card-head">
            <div><h2>Gerir Empresas</h2></div>
          </div>

          <div class="two-col">
            <div class="mini">
              <h3><?php echo $editEmp ? "Atualizar empresa" : "Adicionar empresa"; ?></h3>

              <?php if($editEmp){ ?>
                <form class="form" method="post">
                  <input type="hidden" name="edit_emp_id" value="<?php echo $editEmp['id']; ?>">

                  <div class="row">
                    <label>Nome</label>
                    <input name="edit_emp_nome" value="<?php echo $editEmp['nome']; ?>" required>
                  </div>

                  <div class="row">
                    <label>Andar</label>
                    <input name="edit_emp_andar" value="<?php echo $editEmp['andar']; ?>" required>
                  </div>

                  <div class="row">
                    <label>Email (opcional)</label>
                    <input name="edit_emp_email" value="<?php echo $editEmp['email']; ?>">
                  </div>

                  <button class="btn primary full" name="atualizar_empresa" type="submit">Atualizar</button>
                  <a class="btn full" href="admin.php#empresas" style="text-align:center;">Cancelar</a>
                </form>
              <?php } else { ?>
                <form class="form" method="post">
                  <div class="row">
                    <label>Nome da empresa</label>
                    <input name="empresa_nome" required />
                  </div>
                  <div class="row">
                    <label>Andar</label>
                    <input name="empresa_andar" required />
                  </div>
                  <div class="row">
                    <label>Email (opcional)</label>
                    <input name="empresa_email" />
                  </div>
                  <button class="btn primary full" name="criar_empresa" type="submit">Criar empresa</button>
                </form>
              <?php } ?>
            </div>

            <div class="mini">
              <h3>Empresas registadas</h3>

              <div class="table-wrap">
                <table>
                  <thead>
                    <tr>
                      <th>Empresa</th>
                      <th>Andar</th>
                      <th>Email</th>
                      <th>Ações</th>
                    </tr>
                  </thead>
                  <tbody>
                    <?php while($e = mysqli_fetch_assoc($emps)){ ?>
                      <tr>
                        <td><strong><?php echo $e['nome']; ?></strong></td>
                        <td><?php echo $e['andar']; ?></td>
                        <td><?php echo $e['email']; ?></td>
                        <td>
                          <div class="btnline">
                            <a class="btn small" href="admin.php?edit_emp=<?php echo $e['id']; ?>#empresas">Editar</a>
                            <a class="btn small danger" href="admin.php?del_emp=<?php echo $e['id']; ?>#empresas"
                               onclick="return confirm('Remover esta empresa?');">Remover</a>
                          </div>
                        </td>
                      </tr>
                    <?php } ?>
                  </tbody>
                </table>
              </div>
            </div>
          </div>
        </article>

        <article class="card" id="visitas">
          <div class="card-head">
            <div>
              <h2>Gerir Visitas</h2>
              <p class="muted">Registar entrada e confirmar saída.</p>
            </div>
          </div>

          <div class="two-col">
            <div class="mini">
              <h3>Registar visitante (Entrada)</h3>
              <form class="form" method="post">
                <div class="row">
                  <label>Nome do visitante</label>
                  <input name="visitante" required/>
                </div>

                <div class="row">
                  <label>Documento</label>
                  <input name="documento" required/>
                </div>

                <div class="row">
                  <label>Empresa a visitar</label>
                  <select name="empresa" required>
                    <?php
                      $qe = mysqli_query($conn, "SELECT nome FROM empresas ORDER BY nome");
                      while($x = mysqli_fetch_assoc($qe)){
                        echo "<option>{$x['nome']}</option>";
                      }
                    ?>
                  </select>
                </div>

                <div class="row">
                  <label>Motivo</label>
                  <input name="motivo"/>
                </div>

                <button class="btn primary full" name="guardar_visita" type="submit">Guardar registo</button>
              </form>
            </div>

            <div class="mini">
              <h3>Visitas activas</h3>
              <div class="list">
                <?php while($v = mysqli_fetch_assoc($ativas)){ ?>
                  <div class="list-item">
                    <div class="ic"><img class="navico" src="Qentrar.png" alt=""></div>
                    <div>
                      <strong><?php echo $v['visitante']; ?></strong>
                      <div class="muted"><?php echo $v['empresa']; ?> • <?php echo $v['h']; ?></div>
                    </div>
                    <a class="btn small" href="admin.php?saida=<?php echo $v['id']; ?>#visitas">Confirmar saída</a>
                  </div>
                <?php } ?>
              </div>
            </div>
          </div>
        </article>

<article class="card" id="logs">
  <div class="card-head">
    <h2>Atividade dos Utilizadores</h2>
  </div>

  <div class="table-wrap">
    <table>
      <thead>
        <tr>
          <th>Data/Hora</th>
          <th>Utilizador</th>
          <th>Ação</th>
        </tr>
      </thead>
      <tbody>
        <?php while($l = mysqli_fetch_assoc($logs)){ ?>
          <tr>
            <td><?php echo $l['data_hora']; ?></td>
            <td><strong><?php echo $l['usuario']; ?></strong></td>
            <td><?php echo $l['acao']; ?></td>
          </tr>
        <?php } ?>
      </tbody>
    </table>
  </div>
</article>

      </section>
    </main>
  </div>
</body>
</html>
