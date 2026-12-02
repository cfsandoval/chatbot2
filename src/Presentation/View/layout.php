<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $e($title ?? 'TutorBot Admin') ?></title>
    <link rel="stylesheet" href="/assets/admin/admin.css">
</head>
<body>
    <header class="topbar">
        <a href="/admin/bots" class="topbar-brand">TutorBot · Panel</a>
        <nav class="topbar-nav">
            <a href="/admin/bots" class="btn btn-secondary">Chatbots</a>
            <span class="help-text"><?= $e($adminName ?? '') ?></span>
            <form method="post" action="/admin/logout" style="margin:0;">
                <input type="hidden" name="_csrf_token" value="<?= $e($csrfToken) ?>">
                <button type="submit" class="btn btn-secondary">Cerrar sesión</button>
            </form>
        </nav>
    </header>
    <main class="container">
        <?= $content ?>
    </main>
</body>
</html>
