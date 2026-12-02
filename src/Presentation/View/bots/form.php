<?php
$coursesLines = [];
foreach ($bot->courses as $course) {
    $coursesLines[] = $course['course_name'] !== ''
        ? $course['moodle_course_id'] . ' | ' . $course['course_name']
        : $course['moodle_course_id'];
}
$coursesText = implode("\n", $coursesLines);
$actionUrl = $isEdit ? '/admin/bots/' . $bot->id : '/admin/bots';
?>
<div class="page-header">
    <h1><?= $isEdit ? 'Editar chatbot: ' . $e($bot->name) : 'Nuevo chatbot' ?></h1>
    <div class="actions-inline">
        <?php if ($isEdit): ?>
            <a href="/admin/bots/<?= $e((string) $bot->id) ?>/test" class="btn btn-secondary">Probar bot</a>
        <?php endif; ?>
        <a href="/admin/bots" class="btn btn-secondary">Volver</a>
    </div>
</div>

<?php if (!empty($flashSuccess)): ?>
    <div class="alert alert-success" role="status"><?= $e($flashSuccess) ?></div>
<?php endif; ?>
<?php if (!empty($error)): ?>
    <div class="alert alert-error" role="alert"><?= $e($error) ?></div>
<?php endif; ?>

<form method="post" action="<?= $e($actionUrl) ?>" class="card">
    <input type="hidden" name="_csrf_token" value="<?= $e($csrfToken) ?>">

    <div class="form-grid">
        <div class="form-group">
            <label for="name">Nombre *</label>
            <input id="name" name="name" type="text" required value="<?= $e($bot->name) ?>">
        </div>

        <div class="form-group">
            <label for="slug">Slug (identificador URL)</label>
            <input id="slug" name="slug" type="text" placeholder="se-genera-automaticamente" value="<?= $e($bot->slug) ?>">
        </div>

        <div class="form-group full">
            <label for="description">Descripción</label>
            <textarea id="description" name="description" rows="2"><?= $e($bot->description) ?></textarea>
        </div>

        <div class="form-group">
            <label for="language">Idioma</label>
            <input id="language" name="language" type="text" value="<?= $e($bot->language) ?>">
        </div>

        <div class="form-group">
            <label for="tutor_mode">Modo tutor</label>
            <select id="tutor_mode" name="tutor_mode">
                <option value="direct" <?= $bot->tutorMode === 'direct' ? 'selected' : '' ?>>Respuesta directa (con citas)</option>
                <option value="socratic" <?= $bot->tutorMode === 'socratic' ? 'selected' : '' ?>>Socrático (guía con preguntas)</option>
            </select>
        </div>

        <div class="form-group full">
            <label for="tone">Tono / personalidad</label>
            <input id="tone" name="tone" type="text" value="<?= $e($bot->tone) ?>">
        </div>

        <div class="form-group full">
            <label for="pedagogical_instructions">Instrucciones pedagógicas adicionales</label>
            <textarea id="pedagogical_instructions" name="pedagogical_instructions" rows="3" placeholder="Ej.: Adapta los ejemplos a estudiantes de primer año."><?= $e($bot->pedagogicalInstructions) ?></textarea>
        </div>

        <div class="form-group full">
            <label for="welcome_message">Mensaje de bienvenida</label>
            <textarea id="welcome_message" name="welcome_message" rows="2"><?= $e($bot->welcomeMessage) ?></textarea>
        </div>

        <div class="form-group full">
            <label for="no_answer_message">Mensaje cuando la información no está en la base</label>
            <textarea id="no_answer_message" name="no_answer_message" rows="2"><?= $e($bot->noAnswerMessage) ?></textarea>
        </div>

        <div class="form-group">
            <label for="similarity_threshold">Umbral de similitud (0.0 – 1.0)</label>
            <input id="similarity_threshold" name="similarity_threshold" type="number" step="0.01" min="0" max="1" value="<?= $e((string) $bot->similarityThreshold) ?>">
        </div>

        <div class="form-group">
            <label for="top_k">Fragmentos a recuperar (top-k)</label>
            <input id="top_k" name="top_k" type="number" min="1" max="20" value="<?= $e((string) $bot->topK) ?>">
        </div>

        <div class="form-group">
            <label for="temperature">Temperatura LLM (0.0 – 1.0)</label>
            <input id="temperature" name="temperature" type="number" step="0.05" min="0" max="1" value="<?= $e((string) $bot->temperature) ?>">
        </div>

        <div class="form-group">
            <label for="daily_message_limit">Límite de mensajes por usuario/día</label>
            <input id="daily_message_limit" name="daily_message_limit" type="number" min="1" max="10000" value="<?= $e((string) $bot->dailyMessageLimit) ?>">
        </div>

        <div class="form-group">
            <label for="avatar_url">URL del avatar</label>
            <input id="avatar_url" name="avatar_url" type="url" placeholder="https://..." value="<?= $e($bot->avatarUrl) ?>">
        </div>

        <div class="form-group">
            <label for="primary_color">Color principal</label>
            <input id="primary_color" name="primary_color" type="color" value="<?= $e($bot->primaryColor) ?>">
        </div>

        <div class="form-group">
            <label for="widget_position">Posición del widget</label>
            <select id="widget_position" name="widget_position">
                <option value="bottom-right" <?= $bot->widgetPosition === 'bottom-right' ? 'selected' : '' ?>>Inferior derecha</option>
                <option value="bottom-left" <?= $bot->widgetPosition === 'bottom-left' ? 'selected' : '' ?>>Inferior izquierda</option>
            </select>
        </div>

        <div class="form-group" style="display:flex; align-items:center; gap:0.5rem; padding-top:1.5rem;">
            <input id="is_active" name="is_active" type="checkbox" value="1" <?= $bot->isActive ? 'checked' : '' ?> style="width:auto;">
            <label for="is_active" style="margin:0;">Chatbot activo</label>
        </div>

        <div class="form-group full">
            <label for="moodle_courses_text">Cursos Moodle asociados (uno por línea: <code>ID_CURSO | Nombre</code>)</label>
            <textarea id="moodle_courses_text" name="moodle_courses_text" rows="3" placeholder="101 | Introducción a la Programación&#10;204 | Estadística I"><?= $e($coursesText) ?></textarea>
        </div>
    </div>

    <div class="actions-inline" style="margin-top:0.5rem;">
        <button type="submit" class="btn btn-primary"><?= $isEdit ? 'Guardar cambios' : 'Crear chatbot' ?></button>
        <a href="/admin/bots" class="btn btn-secondary">Cancelar</a>
    </div>
</form>
