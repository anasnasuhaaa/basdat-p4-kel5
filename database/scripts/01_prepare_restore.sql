-- Run before the archive in the same transaction. An existing database is refused.
SELECT pg_catalog.pg_advisory_xact_lock(4284100);

DO $$
BEGIN
    IF EXISTS (
        SELECT 1 FROM pg_catalog.pg_namespace
        WHERE nspname NOT IN ('pg_catalog', 'information_schema', 'public')
          AND nspname !~ '^pg_(toast|temp)'
    ) OR EXISTS (
        SELECT 1 FROM pg_catalog.pg_class
        WHERE relnamespace = pg_catalog.to_regnamespace('public')
    ) OR EXISTS (
        SELECT 1 FROM pg_catalog.pg_proc
        WHERE pronamespace = pg_catalog.to_regnamespace('public')
    ) OR EXISTS (
        SELECT 1 FROM pg_catalog.pg_type
        WHERE typnamespace = pg_catalog.to_regnamespace('public')
    ) THEN
        RAISE EXCEPTION 'Target restore sudah berisi skema atau objek aplikasi';
    END IF;
    IF EXISTS (SELECT 1 FROM pg_catalog.pg_roles WHERE rolname IN ('authenticated', 'farmtech_login')
               AND (rolsuper OR rolbypassrls OR rolcanlogin OR rolinherit OR rolcreaterole OR rolcreatedb OR rolreplication)) THEN
        RAISE EXCEPTION 'Role PostgreSQL yang tersedia tidak aman untuk Farmtech';
    END IF;
    IF NOT EXISTS (SELECT 1 FROM pg_catalog.pg_roles WHERE rolname = 'authenticated') THEN
        CREATE ROLE authenticated NOLOGIN NOINHERIT;
    END IF;
    IF NOT EXISTS (SELECT 1 FROM pg_catalog.pg_roles WHERE rolname = 'farmtech_login') THEN
        CREATE ROLE farmtech_login NOLOGIN NOINHERIT;
    END IF;
END
$$;

CREATE SCHEMA IF NOT EXISTS public;
CREATE SCHEMA auth;
CREATE TABLE auth.users (
    id uuid PRIMARY KEY,
    email text NOT NULL,
    encrypted_password text,
    email_confirmed_at timestamptz
);
CREATE UNIQUE INDEX users_email_ci ON auth.users (pg_catalog.lower(email));

CREATE FUNCTION auth.uid() RETURNS uuid
LANGUAGE sql STABLE SET search_path = ''
RETURN NULLIF(pg_catalog.current_setting('request.jwt.claim.sub', true), '')::uuid;

REVOKE ALL ON SCHEMA auth FROM PUBLIC;
REVOKE EXECUTE ON FUNCTION auth.uid() FROM PUBLIC;
GRANT USAGE ON SCHEMA auth TO authenticated, farmtech_login;
GRANT EXECUTE ON FUNCTION auth.uid() TO authenticated;
GRANT SELECT ON auth.users TO farmtech_login;
