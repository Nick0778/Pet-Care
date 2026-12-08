<?php
// =====================================================================
// LOGIN (RF01): autentica o usuário e envia para o painel do seu perfil
// =====================================================================
require_once __DIR__ . '/../includes/funcoes.php';

// Quem já está logado vai direto para o seu painel
if (usuario_logado()) {
    redirecionar(pagina_inicial(usuario_logado()['perfil']));
}

// Contas de demonstração criadas pelo script database/petcare.sql (senha 123456)
$demos = [
    'tutor'         => 'tutor@petcare.com',
    'recepcionista' => 'recepcao@petcare.com',
    'veterinario'   => 'vet@petcare.com',
    'administrador' => 'admin@petcare.com',
];

$email = $demos[$_GET['demo'] ?? ''] ?? '';
$senha_demo = $email ? '123456' : '';
$erro = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $consulta = db()->prepare('SELECT u.*, t.id AS tutor_id FROM usuarios u LEFT JOIN tutores t ON t.usuario_id = u.id WHERE u.email = ?');
    $consulta->execute([$email]);
    $usuario = $consulta->fetch();

    if (!$usuario || !password_verify($_POST['senha'] ?? '', $usuario['senha'])) {
        $erro = 'E-mail ou senha incorretos.';
    } elseif (!$usuario['ativo']) {
        $erro = 'Este usuário está inativo. Procure a administração da clínica.';
    } else {
        session_regenerate_id(true);
        $_SESSION['usuario'] = [
            'id'       => $usuario['id'],
            'nome'     => $usuario['nome'],
            'perfil'   => $usuario['perfil'],
            'tutor_id' => $usuario['tutor_id'],
        ];
        redirecionar(pagina_inicial($usuario['perfil']));
    }
}
?>
<!DOCTYPE html>
<html lang="pt-BR">

<head>
  <meta charset="UTF-8">

  <link rel = "stylesheet" href="../css/style-login.css"> 

  <!-- TÍTULO DA ABA DO NAVEGADOR -->
  <title>PetCare - Login</title>

   <!-- ÍCONE DA ABA DO NAVEGADOR -->
   <link rel="icon" type="image/png" href="../images/logopet.png">
</head>


<body>
  <?php mostrar_flash(); ?>

  <!-- CABEÇALHO DA PÁGINA -->
  
  <!--MENU DE NAVEGAÇÃO SUPERIOR (FUTURAMENTE, MOVER PARA UM ARQUIVO `.html` SEPARADO PARA ORGANIZAR MELHOR)-->
  <nav class="navbar">
    <!-- Logótipo à esquerda -->
    <a style="text-decoration: none" href="../primeirapagina.html" class="nav-logo">
      <!-- Substitua 'images/logo.png' pelo caminho e nome correto da sua imagem -->
      <img src="../images/logo.png" alt="Logótipo PetCare">
      <span class="logo-text">PetCare</span>
    </a>

    <!-- Botões à direita -->
    <div class="nav-auth">
      <a href="login.php" class="nav-login">Entrar</a>
      <a href="cadastrar-tutor.php" class="nav-btn-cadastrar">Cadastrar</a>
    </div>
  </nav>


  <!-- CONTEÚDO PRINCIPAL -->

  <main class="principal-foco">
    <div class="card-mae">
      
      <!-- LADO ESQUERDO (CAIXA ROXA) -->

      <div class="part-esquerda">
        <a href="../primeirapagina.html" class="botao-logob">
          <img src="../images/logobranca.png">  
          <span>PetCare</span> 
        </a>
        
        <div class="part-esquerda-cabecalho">
          <h2>Seja bem-vindo de volta!</h2>
          <p>Acesse sua conta para gerenciar os agendamentos e cuidados do seu pet.</p>
        </div>
     

        <ul class="card-listagem">
          <li>✓ Agendamento online e fácil</li>
          <li>✓ Histórico clínico</li>
          <li>✓ Lembretes automáticos</li>
          <li>✓ Chat com a clínica</li>
        </ul>


        <footer class="card-rodape">
          © 2026 PetCare. Todos os direitos reservados.
        </footer>
      </div>


      <!-- LADO DIREITO (CAIXA BRANCA) -->

      <div class="card-direito">
        
        <div class="part-direita-cabecalho">
          <h2>Entrar na conta</h2>
          <p>Preencha seus dados de acesso para entrar na conta.</p>
        </div>

        <!-- FORMULÁRIO -->

        <form method="post" action="login.php">
          <?php if ($erro): ?>
            <p style="color:#b42318;background:#fdecec;padding:10px 12px;border-radius:8px;margin-bottom:12px;font-size:14px;"><?= e($erro) ?></p>
          <?php endif; ?>

          <div class="campo-form">
            <label for="email">E-mail</label>
            <input type="email" id="email" name="email" placeholder="coloqueseu@email.com" value="<?= e($email) ?>" required>
          </div>

          <div class="campo-form">
            <label for="senha">Senha</label>
            <input type="password" id="senha" name="senha" placeholder="••••••••" value="<?= e($senha_demo) ?>" required>
          </div>

          <button type="submit" class="botao-submit">Entrar</button>
        </form>

        <!-- ACESSOS DEMOS -->

        <div class="divisor">
          <span>acesse como demonstração</span>
        </div>

        <!-- Os botões preenchem o formulário com a conta de demonstração (senha 123456) -->
        <div class="acesso-demo">
          <a href="login.php?demo=tutor" class="botao-demo">Tutor</a>
          <a href="login.php?demo=recepcionista" class="botao-demo">Recepcionista</a>
          <a href="login.php?demo=veterinario" class="botao-demo">Veterinário</a>
          <a href="login.php?demo=administrador" class="botao-demo">Administradora</a>
        </div>

        <div>
          <p class="link-cadastro">
            Ainda não tem conta?
            <a href="cadastrar-tutor.php">Cadastre-se</a>
          </p>
        </div>

      </div>

    </div>
  </main>

</body>
</html>

















