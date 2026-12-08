<?php
// =====================================================================
// NOVO USUÁRIO (CREATE) - exclusivo do Administrador (RF02)
// =====================================================================
require_once __DIR__ . '/../includes/funcoes.php';

$usuario = exigir_perfil(['administrador']);
$erro = '';
$dados = ['nome' => '', 'email' => '', 'telefone' => '', 'perfil' => 'recepcionista'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $dados = [
        'nome'     => trim($_POST['nome'] ?? ''),
        'email'    => trim($_POST['email'] ?? ''),
        'telefone' => trim($_POST['telefone'] ?? ''),
        'perfil'   => $_POST['perfil'] ?? '',
    ];

    $repetido = db()->prepare('SELECT id FROM usuarios WHERE email = ?');
    $repetido->execute([$dados['email']]);

    if ($dados['nome'] === '' || !filter_var($dados['email'], FILTER_VALIDATE_EMAIL)) {
        $erro = 'Informe o nome e um e-mail válido.';
    } elseif (!isset(PERFIS[$dados['perfil']])) {
        $erro = 'Selecione um perfil válido.';
    } elseif ($repetido->fetch()) {
        $erro = 'Já existe um usuário com este e-mail.';
    } elseif (strlen($_POST['senha'] ?? '') < 6) {
        $erro = 'A senha deve ter pelo menos 6 caracteres.';
    } else {
        db()->prepare('INSERT INTO usuarios (nome, email, senha, telefone, perfil) VALUES (?, ?, ?, ?, ?)')
            ->execute([$dados['nome'], $dados['email'], password_hash($_POST['senha'], PASSWORD_DEFAULT), $dados['telefone'] ?: null, $dados['perfil']]);

        // Tutores também precisam do registro na tabela tutores para ter pets
        if ($dados['perfil'] === 'tutor') {
            db()->prepare('INSERT INTO tutores (usuario_id) VALUES (?)')->execute([db()->lastInsertId()]);
        }

        flash('Usuário cadastrado com sucesso.');
        redirecionar('admin.php#page-usuarios');
    }
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Novo Usuário - PetCare</title>
    <style>
        /* ================= BASE & VARIÁVEIS ================= */
        :root {
            --bg: #f8f1ff;
            --white: #ffffff;
            --purple: #8b35ee;
            --purple-dark: #6820c9;
            --text: #20202b;
            --muted: #8a8795;
            --border: #e8e0ee;
            --dark-btn: #1f2837;
            --dark-btn-hover: #111827;
        }

        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: var(--bg);
            color: var(--text);
            min-height: 100vh;
            display: flex;
            flex-direction: column;
        }

        /* ================= TOPBAR ================= */
        .topbar {
            height: 58px;
            background: var(--white);
            border-bottom: 1px solid var(--border);
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 0 42px 0 55px;
        }

        .brand {
		display: flex;
		align-items: center;
		gap: 7px;
		color: #8c4bc6;
		font-size: 15px;
		font-weight: 700;
		text-decoration: none;
		}

		.logo {
			height: 35px;
			width: auto;
		}

        .top-user {
            display: flex;
            align-items: center;
            gap: 13px;
        }

        .top-user div {
            text-align: right;
            display: flex;
            flex-direction: column;
            gap: 2px;
        }

        .top-user strong {
            font-size: 14px;
        }

        .top-user small {
            color: var(--muted);
            font-size: 14px;
        }

        .logout {
            border: 1px solid var(--border);
            background: white;
            border-radius: 4px;
            padding: 5px 9px;
            color: #7e7887;
            text-decoration: none;
            font-size: 13px;
        }

        /* ================= CONTAINER CENTRALIZADO ================= */
        .page-container {
            flex: 1;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }

        /* ================= CARD FORMULÁRIO ================= */
        .card-form {
            background: var(--white);
            width: 100%;
            max-width: 440px;
            padding: 28px 30px;
            border-radius: 16px;
            border: 1px solid var(--border);
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.05);
        }

        .card-form h2 {
            margin-bottom: 20px;
            font-size: 18px;
            font-weight: 700;
            color: #1f2937;
        }

        .form-group {
            margin-bottom: 16px;
        }

        .form-group label {
            display: block;
            font-size: 13px;
            font-weight: 600;
            color: var(--text);
            margin-bottom: 6px;
        }

        .form-group input,
        .form-group select {
            width: 100%;
            height: 42px;
            border: 1px solid #e2d9eb;
            border-radius: 8px;
            padding: 0 14px;
            font-size: 14px;
            color: var(--text);
            outline: none;
            background: var(--white);
            transition: border-color 0.2s;
        }

        .form-group input::placeholder {
            color: #a09cb0;
        }

        .form-group input:focus,
        .form-group select:focus {
            border-color: var(--purple);
        }

        /* ================= BOTÕES ================= */
        .form-actions {
            display: flex;
            gap: 12px;
            margin-top: 24px;
        }

        .btn-cancelar,
        .btn-salvar {
            flex: 1;
            height: 42px;
            border-radius: 8px;
            font-size: 14px;
            font-weight: 600;
            display: flex;
            align-items: center;
            justify-content: center;
            text-decoration: none;
            cursor: pointer;
            transition: background-color 0.2s;
        }

        .btn-cancelar {
            background: transparent;
            border: 1px solid var(--purple);
            color: var(--purple);
        }
		.logo {
		    height: 35px;
		    width: auto;
		}

        .btn-cancelar:hover {
            background: #f8f1ff;
        }

        .btn-salvar {
            background: var(--dark-btn);
            border: none;
            color: var(--white);
        }

        .btn-salvar:hover {
            background: var(--dark-btn-hover);
        }
    </style>
	<link rel="icon" type="image/png" href="../images/logopet.png">
</head>
<body>

    <!-- TOPBAR -->
    <header class="topbar">

    <a href="admin.php" class="brand">
        <img src="../images/logo.png" class="logo" alt="Logo">
        <span>PetCare</span>
    </a>

    <div class="top-user">
        <div>
            <strong><?= e($usuario['nome']) ?></strong>
            <small>Administrador(a)</small>
        </div>
        <a href="../acoes/logout.php" class="logout">Sair</a>
    </div>

	</header>

    <!-- CONTEÚDO PRINCIPAL (CARD CENTRALIZADO) -->
    <main class="page-container">
        <div class="card-form">
            <h2>Novo Usuário</h2>

            <form action="admin-usuario.php" method="POST">
                <?php if ($erro): ?>
                    <p style="color:#b42318;background:#fdecec;padding:10px 12px;border-radius:8px;margin-bottom:16px;font-size:14px;"><?= e($erro) ?></p>
                <?php endif; ?>

                <div class="form-group">
                    <label for="nome">Nome completo *</label>
                    <input type="text" id="nome" name="nome" placeholder="Nome completo" value="<?= e($dados['nome']) ?>" required>
                </div>

                <div class="form-group">
                    <label for="email">E-mail *</label>
                    <input type="email" id="email" name="email" placeholder="email@petcare.com" value="<?= e($dados['email']) ?>" required>
                </div>

                <div class="form-group">
                    <label for="telefone">Telefone</label>
                    <input type="tel" id="telefone" name="telefone" placeholder="(11) 99999-9999" value="<?= e($dados['telefone']) ?>">
                </div>

                <div class="form-group">
                    <label for="senha">Senha inicial * (mín. 6 caracteres)</label>
                    <input type="password" id="senha" name="senha" placeholder="••••••••" minlength="6" required>
                </div>

                <div class="form-group">
                    <label for="perfil">Perfil *</label>
                    <select id="perfil" name="perfil" required>
                        <option value="recepcionista" <?= $dados['perfil'] === 'recepcionista' ? 'selected' : '' ?>>Recepcionista</option>
                        <option value="tutor" <?= $dados['perfil'] === 'tutor' ? 'selected' : '' ?>>Tutor</option>
                        <option value="veterinario" <?= $dados['perfil'] === 'veterinario' ? 'selected' : '' ?>>Veterinário(a)</option>
                        <option value="administrador" <?= $dados['perfil'] === 'administrador' ? 'selected' : '' ?>>Administrador(a)</option>
                    </select>
                </div>

                <div class="form-actions">
                    <a href="admin.php" class="btn-cancelar">Cancelar</a>
                    <button type="submit" class="btn-salvar">Salvar</button>
                </div>
            </form>
        </div>
    </main>

</body>
</html>
