<?php
function log_acao($conn, $acao){
  $usuario = $_SESSION['nome'] ?? 'desconhecido';
  mysqli_query($conn,
    "INSERT INTO logs (usuario, acao) VALUES ('$usuario', '$acao')"
  );
}
