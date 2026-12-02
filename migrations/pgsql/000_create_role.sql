-- Script opcional para crear un rol dedicado con permisos mínimos en producción.
-- Ejecutar manualmente como administrador (postgres) reemplazando la contraseña antes de usar.
-- No se ejecuta automáticamente desde bin/migrate.php.

DO $$
BEGIN
    IF NOT EXISTS (SELECT 1 FROM pg_roles WHERE rolname = 'tutorbot_app') THEN
        CREATE ROLE tutorbot_app WITH LOGIN PASSWORD 'CAMBIAR_POR_PASSWORD_SEGURO';
    END IF;
END
$$;

GRANT USAGE ON SCHEMA public TO tutorbot_app;
GRANT SELECT, INSERT, UPDATE, DELETE ON ALL TABLES IN SCHEMA public TO tutorbot_app;
GRANT USAGE, SELECT ON ALL SEQUENCES IN SCHEMA public TO tutorbot_app;

ALTER DEFAULT PRIVILEGES IN SCHEMA public
    GRANT SELECT, INSERT, UPDATE, DELETE ON TABLES TO tutorbot_app;
ALTER DEFAULT PRIVILEGES IN SCHEMA public
    GRANT USAGE, SELECT ON SEQUENCES TO tutorbot_app;
