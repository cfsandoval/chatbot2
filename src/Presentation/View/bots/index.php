<div class="page-header">
    <h1>Chatbots-Tutor</h1>
    <a href="/admin/bots/new" class="btn btn-primary">+ Nuevo chatbot</a>
</div>

<?php if (!empty($flashSuccess)): ?>
    <div class="alert alert-success" role="status"><?= $e($flashSuccess) ?></div>
<?php endif; ?>
<?php if (!empty($flashError)): ?>
    <div class="alert alert-error" role="alert"><?= $e($flashError) ?></div>
<?php endif; ?>

<div class="card">
    <?php if (empty($bots)): ?>
        <p class="help-text">Aún no hay chatbots creados. Crea el primero para comenzar.</p>
    <?php else: ?>
        <table class="table">
            <thead>
                <tr>
                    <th>Nombre</th>
                    <th>Modo</th>
                    <th>Cursos Moodle</th>
                    <th>Estado</th>
                    <th>Acciones</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($bots as $bot): ?>
                    <tr>
                        <td>
                            <strong><?= $e($bot->name) ?></strong><br>
                            <span class="help-text">slug: <code><?= $e($bot->slug) ?></code> · ID: <?= $e((string) $bot->id) ?></span>
                        </td>
                        <td><?= $bot->tutorMode === 'socratic' ? 'Socrático' : 'Respuesta directa' ?></td>
                        <td><?= count($bot->courses) ?> curso(s)</td>
                        <td>
                            <span class="badge <?= $bot->isActive ? 'badge-active' : 'badge-inactive' ?>">
                                <?= $bot->isActive ? 'Activo' : 'Inactivo' ?>
                            </span>
                        </td>
                        <td>
                            <div class="actions-inline">
                                <a href="/admin/bots/<?= $e((string) $bot->id) ?>/edit" class="btn btn-secondary">Editar</a>
                                <a href="/admin/bots/<?= $e((string) $bot->id) ?>/test" class="btn btn-secondary">Probar</a>
                                <form method="post" action="/admin/bots/<?= $e((string) $bot->id) ?>/delete" style="margin:0;" onsubmit="return confirm('¿Eliminar este chatbot y toda su base de conocimientos?');">
                                    <input type="hidden" name="_csrf_token" value="<?= $e($csrfToken) ?>">
                                    <button type="submit" class="btn btn-danger">Eliminar</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</div>
