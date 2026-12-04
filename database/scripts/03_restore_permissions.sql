-- Reconstruct the missing application grants under the dump's existing policies.
REVOKE CREATE ON SCHEMA public FROM PUBLIC;
REVOKE EXECUTE ON ALL FUNCTIONS IN SCHEMA public FROM PUBLIC;
GRANT USAGE ON SCHEMA public TO authenticated;
GRANT SELECT ON
    public.pengguna, public.administrator, public.pemilik, public.abk,
    public.kandang, public.kategori_ternak, public.populasi_ternak, public.mutasi_populasi,
    public.pakan, public.pakan_masuk, public.mix_pakan, public.detail_mix_pakan, public.pengeluaran_pakan,
    public.panen, public.kategori_telur, public.detail_sortir, public.distribusi_telur, public.detail_distribusi,
    public.kategori_keuangan, public.transaksi_keuangan, public.pemasukan, public.pengeluaran,
    public.v_populasi_aktif, public.v_stok_pakan, public.v_stok_telur, public.v_buku_keuangan
TO authenticated;
GRANT INSERT, UPDATE, DELETE ON public.kandang, public.kategori_ternak, public.pakan,
    public.kategori_telur, public.kategori_keuangan TO authenticated;

-- The public-only archive's population view uses owner privileges by default.
ALTER VIEW public.v_populasi_aktif SET (security_invoker = true);

GRANT EXECUTE ON FUNCTION
    public."current_role"(),
    public.update_pengguna(uuid, text, text, text),
    public.create_population(uuid, uuid, date, integer, integer, text, text),
    public.add_population_mutation(uuid, date, text, integer, text),
    public.move_population(uuid, uuid),
    public.create_feed_receipt(uuid, date, numeric, numeric, text),
    public.create_feed_mix(date, text, uuid, jsonb),
    public.create_feed_issue(uuid, uuid, date, numeric, text, text),
    public.create_harvest(uuid, date, integer, integer, numeric, text),
    public.sort_harvest(uuid, jsonb),
    public.create_egg_distribution(date, text, jsonb, text),
    public.create_manual_finance(text, uuid, date, numeric, text),
    public.create_abk_income(date, numeric, text),
    public.cancel_operation(text, uuid)
TO authenticated;
