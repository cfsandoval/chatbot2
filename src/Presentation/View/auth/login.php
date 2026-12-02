<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $e($title ?? 'Iniciar sesión — TutorBot') ?></title>
    <link rel="stylesheet" href="/assets/admin/admin.css">
</head>
<body>
    <main class="login-wrap">
        <section class="card login-card">
            <h1 style="margin-top:0;">TutorBot</h1>
            <p class="help-text" style="margin-bottom:1.25rem;">Acceso al panel de administración</p>

            <?php if (!empty($error)): ?>
                <div class="alert alert-error" role="alert"><?= $e($error) ?></div>
            <?php endif; ?>

            <form method="post" action="/admin/login">
                <input type="hidden" name="_csrf_token" value="<?= $e($csrfToken) ?>">
                <div class="form-group">
                    <label for="email">Correo electrónico</label>
                    <input id="email" name="email" type="email" required autocomplete="email" value="<?= $e($email ?? '') ?>">
                </div>
                <div class="form-group">
                    <label for="password">Contraseña</label>
                    <input id="password" name="password" type="password" required autocomplete="current-password">
                </div>
                <button type="submit" class="btn btn-primary" style="width:100%; justify-content:center;">Entrar</button>
            </form>
        </section>
    </main>
</body>
</html>
