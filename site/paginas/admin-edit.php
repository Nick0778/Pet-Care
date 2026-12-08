<?php
// =====================================================================
// EDITAR USUÁRIO (UPDATE) - exclusivo do Administrador (RF02)
// Também permite inativar/reativar o acesso e redefinir a senha.
// =====================================================================
require_once __DIR__ . '/../includes/funcoes.php';

$usuario = exigir_perfil(['administrador']);
$id = (int) ($_GET['id'] ?? 0);

$consulta = db()->prepare('SELECT * FROM usuarios WHERE id = ?');
$consulta->execute([$id]);
$editado = $consulta->fetch();

if (!$editado) {
    flash('Usuário não encontrado.', 'erro');
    redirecionar('admin.php#page-usuarios');
}

$proprio = $id === (int) $usuario['id'];
$erro = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $editado = array_merge($editado, [
        'nome'     => trim($_POST['nome'] ?? ''),
        'email'    => trim($_POST['email'] ?? ''),
        'telefone' => trim($_POST['telefone'] ?? ''),
        'perfil'   => $proprio ? 'administrador' : ($_POST['perfil'] ?? ''),
        'ativo'    => $proprio ? 1 : (($_POST['ativo'] ?? '1') === '1' ? 1 : 0),
    ]);

    $repetido = db()->prepare('SELECT id FROM usuarios WHERE email = ? AND id <> ?');
    $repetido->execute([$editado['email'], $id]);
    $nova_senha = $_POST['senha'] ?? '';

    if ($editado['nome'] === '' || !filter_var($editado['email'], FILTER_VALIDATE_EMAIL)) {
        $erro = 'Informe o nome e um e-mail válido.';
    } elseif (!isset(PERFIS[$editado['perfil']])) {
        $erro = 'Selecione um perfil válido.';
    } elseif ($repetido->fetch()) {
        $erro = 'Já existe outro usuário com este e-mail.';
    } elseif ($nova_senha !== '' && strlen($nova_senha) < 6) {
        $erro = 'A nova senha deve ter pelo menos 6 caracteres.';
    } else {
        db()->prepare('UPDATE usuarios SET nome = ?, email = ?, telefone = ?, perfil = ?, ativo = ? WHERE id = ?')
            ->execute([$editado['nome'], $editado['email'], $editado['telefone'] ?: null, $editado['perfil'], $editado['ativo'], $id]);

        if ($nova_senha !== '') {
            db()->prepare('UPDATE usuarios SET senha = ? WHERE id = ?')->execute([password_hash($nova_senha, PASSWORD_DEFAULT), $id]);
        }

        // Garante o registro na tabela tutores quando o perfil passa a ser "tutor"
        if ($editado['perfil'] === 'tutor') {
            db()->prepare('INSERT IGNORE INTO tutores (usuario_id) VALUES (?)')->execute([$id]);
        }

        if ($proprio) {
            $_SESSION['usuario']['nome'] = $editado['nome'];
        }

        flash('Usuário atualizado com sucesso.');
        redirecionar('admin.php#page-usuarios');
    }
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Editar Usuário</title>
  <style>
    * {
      box-sizing: border-box;
      margin: 0;
      padding: 0;
      font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Oxygen, Ubuntu, Cantarell, "Open Sans", "Helvetica Neue", sans-serif;
    }

    body {
      background-color: #6b7280;
      display: flex;
      justify-content: center;
      align-items: center;
      min-height: 100vh;
      padding: 20px;
    }

    .bg-dashboard-mock {
      position: fixed;
      inset: 0;
      background: #e5e7eb;
      filter: blur(5px) brightness(0.7);
      z-index: 1;
      display: flex;
      flex-direction: column;
    }

    .mock-row {
      height: 48px;
      margin: 12px 24px;
      background: #ffffff;
      border-radius: 8px;
      opacity: 0.6;
    }

    .modal {
      position: relative;
      z-index: 10;
      background-color: #ffffff;
      width: 100%;
      max-width: 480px;
      border-radius: 20px;
      padding: 32px 28px;
      box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.15), 0 8px 10px -6px rgba(0, 0, 0, 0.1);
    }

    .modal-title {
      font-size: 1.35rem;
      font-weight: 800;
      color: #1e1b2e;
      margin-bottom: 24px;
      letter-spacing: -0.02em;
    }

    .form-group {
      margin-bottom: 18px;
    }

    .form-label {
      display: block;
      font-size: 0.825rem;
      font-weight: 700;
      color: #1e1b2e;
      margin-bottom: 8px;
    }

    .form-input,
    .form-select {
      width: 100%;
      padding: 12px 16px;
      font-size: 0.95rem;
      color: #2d3748;
      background-color: #ffffff;
      border: 1px solid #e9d8fd;
      border-radius: 12px;
      outline: none;
      transition: all 0.2s ease-in-out;
    }

    .form-input:focus,
    .form-select:focus {
      border-color: #8b5cf6;
      box-shadow: 0 0 0 3px rgba(139, 92, 246, 0.15);
    }

    .form-select {
      appearance: none;
      background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' fill='none' viewBox='0 0 24 24' stroke='%3C1e1b2e' stroke-width='2.5'%3E%3Cpath stroke-linecap='round' stroke-linejoin='round' d='M19 9l-7 7-7-7'%3E%3C/path%3E%3C/svg%3E");
      background-repeat: no-repeat;
      background-position: right 14px center;
      background-size: 16px;
      cursor: pointer;
    }

    .button-group {
      display: flex;
      gap: 12px;
      margin-top: 28px;
    }

    .btn {
      flex: 1;
      padding: 14px 20px;
      font-size: 0.9rem;
      font-weight: 700;
      border-radius: 12px;
      cursor: pointer;
      text-align: center;
      transition: all 0.2s ease-in-out;
    }

    .btn-cancel {
      background-color: #ffffff;
      border: 1px solid #e9d8fd;
      color: #6b46c1;
    }

    .btn-cancel:hover {
      background-color: #f7fafc;
      border-color: #d6bcfa;
    }

    .btn-save {
      background-color: #1e2532;
      border: none;
      color: #ffffff;
    }

    .btn-save:hover {
      background-color: #0f172a;
    }
  </style>
  <link rel="icon" type="image/png" href="../images/logopet.png">
</head>
<body>

  <div class="bg-dashboard-mock">
    <div class="mock-row"></div>
    <div class="mock-row"></div>
    <div class="mock-row"></div>
    <div class="mock-row"></div>
  </div>

  <div class="modal">
    <h1 class="modal-title">Editar Usuário</h1>

    <form action="admin-edit.php?id=<?= $id ?>" method="post">
      <?php if ($erro): ?>
        <p style="color:#b42318;background:#fdecec;padding:10px 12px;border-radius:8px;margin-bottom:16px;font-size:14px;"><?= e($erro) ?></p>
      <?php endif; ?>

      <!-- Nome completo -->
      <div class="form-group">
        <label class="form-label" for="nome">Nome completo *</label>
        <input class="form-input" type="text" id="nome" name="nome" value="<?= e($editado['nome']) ?>" required>
      </div>

      <!-- E-mail -->
      <div class="form-group">
        <label class="form-label" for="email">E-mail *</label>
        <input class="form-input" type="email" id="email" name="email" value="<?= e($editado['email']) ?>" required>
      </div>

      <!-- Telefone -->
      <div class="form-group">
        <label class="form-label" for="telefone">Telefone</label>
        <input class="form-input" type="tel" id="telefone" name="telefone" value="<?= e($editado['telefone']) ?>">
      </div>

      <!-- Perfil (o administrador logado não pode alterar o próprio perfil) -->
      <div class="form-group">
        <label class="form-label" for="perfil">Perfil *</label>
        <select class="form-select" id="perfil" name="perfil" required <?= $proprio ? 'disabled' : '' ?>>
          <?php foreach (PERFIS as $valor => $rotulo): ?>
            <option value="<?= $valor ?>" <?= $editado['perfil'] === $valor ? 'selected' : '' ?>><?= $rotulo ?></option>
          <?php endforeach; ?>
        </select>
      </div>

      <!-- Status: inativar bloqueia o login sem apagar o histórico (RF02) -->
      <div class="form-group">
        <label class="form-label" for="ativo">Status *</label>
        <select class="form-select" id="ativo" name="ativo" <?= $proprio ? 'disabled' : '' ?>>
          <option value="1" <?= $editado['ativo'] ? 'selected' : '' ?>>Ativo</option>
          <option value="0" <?= !$editado['ativo'] ? 'selected' : '' ?>>Inativo</option>
        </select>
      </div>

      <!-- Nova senha (opcional) -->
      <div class="form-group">
        <label class="form-label" for="senha">Nova senha (deixe em branco para manter)</label>
        <input class="form-input" type="password" id="senha" name="senha" minlength="6" placeholder="••••••••">
      </div>

      <!-- Botões de Ação -->
      <div class="button-group">
        <a href="admin.php" class="btn btn-cancel">Cancelar</a>
        <button type="submit" class="btn btn-save">Salvar</button>
      </div>
    </form>
  </div>

</body>
</html>
