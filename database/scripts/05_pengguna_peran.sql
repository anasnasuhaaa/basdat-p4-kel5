-- Jalankan dengan psql -1 atau di dalam transaksi db:restore.
-- LOCK juga mencegah eksekusi sebagian jika dijalankan dalam mode autocommit.
LOCK TABLE public.pengguna IN ACCESS EXCLUSIVE MODE;

DO $migration$
BEGIN
    -- Arsip public yang dibuat setelah migrasi sudah memakai peran.
    IF EXISTS (
        SELECT 1 FROM pg_catalog.pg_attribute
        WHERE attrelid = 'public.pengguna'::regclass AND attname = 'peran' AND NOT attisdropped
    ) THEN
        IF to_regclass('public.administrator') IS NOT NULL OR to_regclass('public.pemilik') IS NOT NULL
           OR to_regclass('public.abk') IS NOT NULL THEN
            RAISE EXCEPTION 'Skema pengguna mencampur dua sumber peran';
        END IF;
        IF NOT EXISTS (
            SELECT 1 FROM pg_catalog.pg_attribute a
            JOIN pg_catalog.pg_constraint c ON c.conrelid = a.attrelid AND a.attnum = ANY(c.conkey)
            WHERE a.attrelid = 'public.pengguna'::regclass AND a.attname = 'peran' AND a.attnotnull
              AND c.conname = 'pengguna_peran_check' AND c.contype = 'c' AND c.convalidated
        ) THEN
            RAISE EXCEPTION 'Constraint peran pengguna belum lengkap';
        END IF;
        RETURN;
    END IF;

    LOCK TABLE public.administrator, public.pemilik, public.abk IN ACCESS EXCLUSIVE MODE;

    -- FULL JOIN juga mendeteksi UUID tanpa profil. Jangan memilih peran
    -- berdasarkan prioritas apabila satu UUID muncul di beberapa tabel.
    IF EXISTS (
        SELECT 1
        FROM public.pengguna p
        FULL JOIN (
            SELECT id_pengguna FROM public.administrator
            UNION ALL SELECT id_pengguna FROM public.pemilik
            UNION ALL SELECT id_pengguna FROM public.abk
        ) r USING (id_pengguna)
        GROUP BY p.id_pengguna
        HAVING p.id_pengguna IS NULL OR count(r.id_pengguna) <> 1
    ) THEN
        RAISE EXCEPTION 'Setiap UUID harus memiliki satu profil dan tepat satu peran';
    END IF;

    -- Hindari event trigger deferred pada UPDATE sebelum ALTER TABLE.
    DROP TRIGGER pengguna_role_total ON public.pengguna;
    ALTER TABLE public.pengguna ADD COLUMN peran text;

    UPDATE public.pengguna AS p SET peran = r.peran
    FROM (
        SELECT id_pengguna, 'Administrator' AS peran FROM public.administrator
        UNION ALL SELECT id_pengguna, 'Pemilik' FROM public.pemilik
        UNION ALL SELECT id_pengguna, 'ABK' FROM public.abk
    ) AS r
    WHERE p.id_pengguna = r.id_pengguna;

    ALTER TABLE public.pengguna
        ALTER COLUMN peran SET NOT NULL,
        ADD CONSTRAINT pengguna_peran_check CHECK (peran IN ('Administrator', 'Pemilik', 'ABK'));

    -- Trigger dan kebijakan milik ketiga tabel ikut dihapus. Tanpa CASCADE
    -- agar dependensi lain yang tidak dikenal membatalkan migrasi.
    DROP TABLE public.administrator, public.pemilik, public.abk;
    DROP FUNCTION public.check_user_subclass();
END
$migration$;

-- Pertahankan identitas fungsi, izin EXECUTE, dan semua kebijakan RLS pemanggil.
CREATE OR REPLACE FUNCTION public."current_role"() RETURNS text
LANGUAGE sql STABLE SECURITY DEFINER
SET search_path TO ''
AS $function$
    SELECT peran FROM public.pengguna
    WHERE id_pengguna = auth.uid() AND status_akun = 'AKTIF'
$function$;

CREATE OR REPLACE FUNCTION public.update_pengguna(
    target_id uuid, new_name text, new_status text, new_role text
) RETURNS void
LANGUAGE plpgsql SECURITY DEFINER
SET search_path TO ''
AS $function$
BEGIN
    PERFORM public.require_role(ARRAY['Administrator']);
    IF nullif(trim(new_name), '') IS NULL
       OR new_status IS NULL OR new_status NOT IN ('AKTIF', 'NONAKTIF')
       OR new_role IS NULL OR new_role NOT IN ('Administrator', 'Pemilik', 'ABK') THEN
        RAISE EXCEPTION 'Data pengguna tidak valid';
    END IF;
    IF target_id = auth.uid() AND (new_status <> 'AKTIF' OR new_role <> 'Administrator') THEN
        RAISE EXCEPTION 'Administrator tidak dapat mencabut aksesnya sendiri';
    END IF;

    UPDATE public.pengguna
    SET nama = trim(new_name), status_akun = new_status, peran = new_role, updated_at = now()
    WHERE id_pengguna = target_id;
    IF NOT FOUND THEN
        RAISE EXCEPTION 'Pengguna tidak ditemukan';
    END IF;
END
$function$;

CREATE OR REPLACE FUNCTION public.bootstrap_current_demo_user() RETURNS text
LANGUAGE plpgsql SECURITY DEFINER
SET search_path TO ''
AS $function$
DECLARE
    user_id uuid := auth.uid();
    user_email text;
    role_name text;
BEGIN
    IF user_id IS NULL THEN
        RAISE EXCEPTION 'Silakan login dahulu' USING errcode = '42501';
    END IF;
    SELECT lower(email) INTO user_email FROM auth.users
    WHERE id = user_id AND email_confirmed_at IS NOT NULL;
    role_name := CASE user_email
        WHEN 'admin@farmtech.test' THEN 'Administrator'
        WHEN 'pemilik@farmtech.test' THEN 'Pemilik'
        WHEN 'abk@farmtech.test' THEN 'ABK'
    END;
    IF role_name IS NULL THEN
        RAISE EXCEPTION 'Akun demo belum terdaftar' USING errcode = '42501';
    END IF;

    INSERT INTO public.pengguna (id_pengguna, nama, email, peran)
    VALUES (user_id, role_name || ' Demo', user_email, role_name)
    ON CONFLICT (id_pengguna) DO NOTHING;

    -- Hormati perubahan peran dan penonaktifan oleh Administrator.
    role_name := public."current_role"();
    IF role_name IS NULL THEN
        RAISE EXCEPTION 'Akun ini nonaktif' USING errcode = '42501';
    END IF;
    RETURN role_name;
END
$function$;
