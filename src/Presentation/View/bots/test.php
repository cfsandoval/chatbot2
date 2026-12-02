<div class="page-header">
    <h1>Probar chatbot: <?= $e($bot->name) ?></h1>
    <div class="actions-inline">
        <a href="/admin/bots/<?= $e((string) $bot->id) ?>/edit" class="btn btn-secondary">Configuración</a>
        <a href="/admin/bots" class="btn btn-secondary">Volver</a>
    </div>
</div>

<div class="card">
    <p><strong>Estado:</strong> <?= $bot->isActive ? 'Activo' : 'Inactivo' ?> ·
       <strong>Modo:</strong> <?= $bot->tutorMode === 'socratic' ? 'Socrático' : 'Respuesta directa' ?> ·
       <strong>Umbral:</strong> <?= $e((string) $bot->similarityThreshold) ?> ·
       <strong>Top-k:</strong> <?= $e((string) $bot->topK) ?></p>
    <p><strong>Bienvenida:</strong> <?= $e($bot->welcomeMessage) ?></p>
    <p><strong>Sin respuesta:</strong> <?= $e($bot->noAnswerMessage) ?></p>

    <div class="alert alert-success" role="status" style="margin-top:1rem;">
        Vista de prueba lista. En la <strong>Fase 3</strong> se habilitará la carga de documentos (PDF/DOCX/TXT/MD) y en la <strong>Fase 4</strong> el chat RAG en vivo desde esta pantalla.
    </div>
</div>
