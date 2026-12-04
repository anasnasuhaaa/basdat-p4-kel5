-- Run between data and post-data so the original foreign key can be validated.
-- Only profiles are in the archive. A NULL hash means the account cannot log in.
INSERT INTO auth.users (id, email)
SELECT id_pengguna, email FROM public.pengguna;
