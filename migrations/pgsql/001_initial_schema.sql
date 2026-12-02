-- Esquema inicial de TutorBot para PostgreSQL + pgvector (Supabase)
-- El marcador {{EMBEDDING_DIM}} es reemplazado por bin/migrate.php desde EMBEDDING_DIM en .env

CREATE EXTENSION IF NOT EXISTS vector;

CREATE TABLE IF NOT EXISTS admins (
    id BIGSERIAL PRIMARY KEY,
    email VARCHAR(190) NOT NULL UNIQUE,
    name VARCHAR(150) NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    failed_attempts INTEGER NOT NULL DEFAULT 0,
    locked_until TIMESTAMPTZ NULL,
    last_login_at TIMESTAMPTZ NULL,
    created_at TIMESTAMPTZ NOT NULL DEFAULT NOW(),
    updated_at TIMESTAMPTZ NOT NULL DEFAULT NOW()
);

CREATE TABLE IF NOT EXISTS bots (
    id BIGSERIAL PRIMARY KEY,
    slug VARCHAR(120) NOT NULL UNIQUE,
    name VARCHAR(150) NOT NULL,
    description TEXT NULL,
    avatar_url VARCHAR(500) NULL,
    welcome_message TEXT NOT NULL DEFAULT '¡Hola! Soy tu tutor virtual. Pregúntame sobre los materiales del curso.',
    no_answer_message TEXT NOT NULL DEFAULT 'No encuentro esa información en los materiales del curso disponibles en mi base de conocimientos.',
    language VARCHAR(16) NOT NULL DEFAULT 'es',
    tone VARCHAR(120) NOT NULL DEFAULT 'cercano, claro y académico',
    pedagogical_instructions TEXT NULL,
    tutor_mode VARCHAR(20) NOT NULL DEFAULT 'direct' CHECK (tutor_mode IN ('direct', 'socratic')),
    similarity_threshold DOUBLE PRECISION NOT NULL DEFAULT 0.65,
    top_k INTEGER NOT NULL DEFAULT 5,
    temperature DOUBLE PRECISION NOT NULL DEFAULT 0.2,
    daily_message_limit INTEGER NOT NULL DEFAULT 50,
    primary_color VARCHAR(20) NOT NULL DEFAULT '#1d4ed8',
    widget_position VARCHAR(20) NOT NULL DEFAULT 'bottom-right' CHECK (widget_position IN ('bottom-right', 'bottom-left')),
    is_active BOOLEAN NOT NULL DEFAULT TRUE,
    created_at TIMESTAMPTZ NOT NULL DEFAULT NOW(),
    updated_at TIMESTAMPTZ NOT NULL DEFAULT NOW()
);

CREATE TABLE IF NOT EXISTS bot_courses (
    id BIGSERIAL PRIMARY KEY,
    bot_id BIGINT NOT NULL REFERENCES bots(id) ON DELETE CASCADE,
    moodle_course_id VARCHAR(100) NOT NULL,
    course_name VARCHAR(255) NULL,
    created_at TIMESTAMPTZ NOT NULL DEFAULT NOW(),
    UNIQUE (bot_id, moodle_course_id)
);

CREATE TABLE IF NOT EXISTS documents (
    id BIGSERIAL PRIMARY KEY,
    bot_id BIGINT NOT NULL REFERENCES bots(id) ON DELETE CASCADE,
    original_filename VARCHAR(255) NOT NULL,
    stored_path VARCHAR(500) NOT NULL,
    mime_type VARCHAR(120) NOT NULL,
    file_size_bytes BIGINT NOT NULL,
    file_hash_sha256 CHAR(64) NOT NULL,
    status VARCHAR(20) NOT NULL DEFAULT 'pending' CHECK (status IN ('pending', 'processing', 'ready', 'error')),
    error_message TEXT NULL,
    is_scanned_warning BOOLEAN NOT NULL DEFAULT FALSE,
    page_count INTEGER NOT NULL DEFAULT 0,
    chunk_count INTEGER NOT NULL DEFAULT 0,
    embedding_model VARCHAR(120) NULL,
    embedding_dim INTEGER NULL,
    created_at TIMESTAMPTZ NOT NULL DEFAULT NOW(),
    updated_at TIMESTAMPTZ NOT NULL DEFAULT NOW()
);

CREATE INDEX IF NOT EXISTS idx_documents_bot_status ON documents (bot_id, status);

CREATE TABLE IF NOT EXISTS chunks (
    id BIGSERIAL PRIMARY KEY,
    bot_id BIGINT NOT NULL REFERENCES bots(id) ON DELETE CASCADE,
    document_id BIGINT NOT NULL REFERENCES documents(id) ON DELETE CASCADE,
    chunk_index INTEGER NOT NULL,
    content TEXT NOT NULL,
    page_number INTEGER NULL,
    section_title VARCHAR(255) NULL,
    token_estimate INTEGER NOT NULL DEFAULT 0,
    embedding vector({{EMBEDDING_DIM}}) NOT NULL,
    created_at TIMESTAMPTZ NOT NULL DEFAULT NOW()
);

CREATE INDEX IF NOT EXISTS idx_chunks_bot_id ON chunks (bot_id);
CREATE INDEX IF NOT EXISTS idx_chunks_document_id ON chunks (document_id);
CREATE INDEX IF NOT EXISTS idx_chunks_embedding_hnsw
    ON chunks USING hnsw (embedding vector_cosine_ops);

CREATE TABLE IF NOT EXISTS ingestion_jobs (
    id BIGSERIAL PRIMARY KEY,
    document_id BIGINT NOT NULL REFERENCES documents(id) ON DELETE CASCADE,
    bot_id BIGINT NOT NULL REFERENCES bots(id) ON DELETE CASCADE,
    action VARCHAR(20) NOT NULL DEFAULT 'index' CHECK (action IN ('index', 'reindex')),
    status VARCHAR(20) NOT NULL DEFAULT 'pending' CHECK (status IN ('pending', 'processing', 'completed', 'failed')),
    attempts INTEGER NOT NULL DEFAULT 0,
    last_error TEXT NULL,
    scheduled_at TIMESTAMPTZ NOT NULL DEFAULT NOW(),
    started_at TIMESTAMPTZ NULL,
    finished_at TIMESTAMPTZ NULL,
    created_at TIMESTAMPTZ NOT NULL DEFAULT NOW()
);

CREATE INDEX IF NOT EXISTS idx_ingestion_jobs_status_sched ON ingestion_jobs (status, scheduled_at);

CREATE TABLE IF NOT EXISTS conversations (
    id BIGSERIAL PRIMARY KEY,
    bot_id BIGINT NOT NULL REFERENCES bots(id) ON DELETE CASCADE,
    moodle_course_id VARCHAR(100) NULL,
    external_user_id VARCHAR(190) NULL,
    user_display_name VARCHAR(190) NULL,
    user_role VARCHAR(30) NOT NULL DEFAULT 'learner' CHECK (user_role IN ('learner', 'instructor', 'guest', 'admin_test')),
    channel VARCHAR(20) NOT NULL DEFAULT 'lti' CHECK (channel IN ('lti', 'embed', 'admin_test')),
    is_anonymized BOOLEAN NOT NULL DEFAULT FALSE,
    created_at TIMESTAMPTZ NOT NULL DEFAULT NOW(),
    last_message_at TIMESTAMPTZ NOT NULL DEFAULT NOW()
);

CREATE INDEX IF NOT EXISTS idx_conversations_bot_course ON conversations (bot_id, moodle_course_id, created_at);

CREATE TABLE IF NOT EXISTS messages (
    id BIGSERIAL PRIMARY KEY,
    conversation_id BIGINT NOT NULL REFERENCES conversations(id) ON DELETE CASCADE,
    bot_id BIGINT NOT NULL REFERENCES bots(id) ON DELETE CASCADE,
    role VARCHAR(20) NOT NULL CHECK (role IN ('user', 'assistant')),
    content TEXT NOT NULL,
    sources_json JSONB NULL,
    answered_from_kb BOOLEAN NOT NULL DEFAULT TRUE,
    feedback SMALLINT NULL CHECK (feedback IN (-1, 0, 1)),
    prompt_tokens INTEGER NOT NULL DEFAULT 0,
    completion_tokens INTEGER NOT NULL DEFAULT 0,
    latency_ms INTEGER NOT NULL DEFAULT 0,
    created_at TIMESTAMPTZ NOT NULL DEFAULT NOW()
);

CREATE INDEX IF NOT EXISTS idx_messages_conversation_created ON messages (conversation_id, created_at);
CREATE INDEX IF NOT EXISTS idx_messages_bot_created ON messages (bot_id, created_at);

CREATE TABLE IF NOT EXISTS lti_platforms (
    id BIGSERIAL PRIMARY KEY,
    issuer VARCHAR(255) NOT NULL,
    client_id VARCHAR(255) NOT NULL,
    auth_login_url VARCHAR(500) NOT NULL,
    auth_token_url VARCHAR(500) NOT NULL,
    key_set_url VARCHAR(500) NOT NULL,
    deployment_id VARCHAR(255) NULL,
    public_key_set_cache JSONB NULL,
    tool_private_key_pem TEXT NULL,
    is_active BOOLEAN NOT NULL DEFAULT TRUE,
    created_at TIMESTAMPTZ NOT NULL DEFAULT NOW(),
    UNIQUE (issuer, client_id)
);

CREATE TABLE IF NOT EXISTS lti_deployments (
    id BIGSERIAL PRIMARY KEY,
    platform_id BIGINT NOT NULL REFERENCES lti_platforms(id) ON DELETE CASCADE,
    deployment_id VARCHAR(255) NOT NULL,
    created_at TIMESTAMPTZ NOT NULL DEFAULT NOW(),
    UNIQUE (platform_id, deployment_id)
);

CREATE TABLE IF NOT EXISTS lti_nonces (
    id BIGSERIAL PRIMARY KEY,
    nonce VARCHAR(190) NOT NULL UNIQUE,
    platform_id BIGINT NULL REFERENCES lti_platforms(id) ON DELETE SET NULL,
    expires_at TIMESTAMPTZ NOT NULL,
    created_at TIMESTAMPTZ NOT NULL DEFAULT NOW()
);

CREATE INDEX IF NOT EXISTS idx_lti_nonces_expires ON lti_nonces (expires_at);

CREATE TABLE IF NOT EXISTS embed_tokens (
    id BIGSERIAL PRIMARY KEY,
    bot_id BIGINT NOT NULL REFERENCES bots(id) ON DELETE CASCADE,
    token VARCHAR(64) NOT NULL UNIQUE,
    label VARCHAR(150) NOT NULL,
    allowed_origins JSONB NOT NULL DEFAULT '[]'::jsonb,
    is_active BOOLEAN NOT NULL DEFAULT TRUE,
    created_at TIMESTAMPTZ NOT NULL DEFAULT NOW()
);

CREATE TABLE IF NOT EXISTS usage_logs (
    id BIGSERIAL PRIMARY KEY,
    bot_id BIGINT NULL REFERENCES bots(id) ON DELETE SET NULL,
    actor_key VARCHAR(128) NOT NULL,
    event_type VARCHAR(30) NOT NULL CHECK (event_type IN ('chat', 'rate_limit', 'auth_fail', 'eval')),
    tokens_used INTEGER NOT NULL DEFAULT 0,
    ip_address VARCHAR(45) NULL,
    created_at TIMESTAMPTZ NOT NULL DEFAULT NOW()
);

CREATE INDEX IF NOT EXISTS idx_usage_logs_actor_event ON usage_logs (actor_key, event_type, created_at);

CREATE TABLE IF NOT EXISTS eval_cases (
    id BIGSERIAL PRIMARY KEY,
    bot_id BIGINT NOT NULL REFERENCES bots(id) ON DELETE CASCADE,
    question TEXT NOT NULL,
    expected_in_kb BOOLEAN NOT NULL DEFAULT TRUE,
    expected_source_hint VARCHAR(255) NULL,
    created_at TIMESTAMPTZ NOT NULL DEFAULT NOW()
);
