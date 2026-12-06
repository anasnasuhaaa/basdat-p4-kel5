CREATE OR REPLACE FUNCTION public.edit_feed_receipt(
    receipt_id uuid, feed_id uuid, entry_date date, weight_kg numeric, price_total numeric, note text
)
RETURNS void
LANGUAGE plpgsql
SECURITY DEFINER
SET search_path TO ''
AS $function$
DECLARE
    previous_feed_id uuid;
BEGIN
    PERFORM public.require_role(ARRAY['Administrator', 'ABK']);
    IF feed_id IS NULL OR entry_date IS NULL
        OR NOT coalesce(weight_kg > 0 AND weight_kg < 'Infinity'::numeric, false)
        OR NOT coalesce(price_total >= 0 AND price_total < 'Infinity'::numeric, false) THEN
        RAISE EXCEPTION 'Data pakan masuk tidak valid';
    END IF;

    -- Share the stock lock used by feed issues, mixes, and cancellations.
    PERFORM pg_advisory_xact_lock(4284101);
    SELECT id_pakan INTO previous_feed_id
    FROM public.pakan_masuk WHERE id_pakan_masuk = receipt_id FOR UPDATE;
    IF NOT FOUND THEN
        RAISE EXCEPTION 'Pakan masuk tidak ditemukan';
    END IF;

    UPDATE public.pakan_masuk
    SET id_pakan = feed_id, tanggal = entry_date, berat_kg = weight_kg, harga_total = price_total, keterangan = note
    WHERE id_pakan_masuk = receipt_id;

    -- Only the previous feed can lose stock, including when the feed type changes.
    IF public.feed_stock(previous_feed_id) < 0 THEN
        RAISE EXCEPTION 'Stok pakan tidak mencukupi';
    END IF;

    UPDATE public.transaksi_keuangan AS t
    SET tanggal = entry_date, nominal = price_total, keterangan = note
    FROM public.pengeluaran AS e
    WHERE e.id_pakan_masuk = receipt_id AND t.id_transaksi = e.id_transaksi;
END;
$function$;

CREATE OR REPLACE FUNCTION public.edit_feed_issue(
    issue_id uuid, feed_id uuid, cage_id uuid, issue_date date, weight_kg numeric, purpose text, note text
)
RETURNS void
LANGUAGE plpgsql
SECURITY DEFINER
SET search_path TO ''
AS $function$
BEGIN
    PERFORM public.require_role(ARRAY['Administrator', 'ABK']);
    IF feed_id IS NULL OR issue_date IS NULL OR nullif(trim(purpose), '') IS NULL
        OR NOT coalesce(weight_kg > 0 AND weight_kg < 'Infinity'::numeric, false) THEN
        RAISE EXCEPTION 'Data pengeluaran pakan tidak valid';
    END IF;

    PERFORM pg_advisory_xact_lock(4284101);
    UPDATE public.pengeluaran_pakan
    SET id_pakan = feed_id, id_kandang = cage_id, tanggal = issue_date,
        jumlah_kg = weight_kg, tujuan = trim(purpose), keterangan = note
    WHERE id_pakan_keluar = issue_id;
    IF NOT FOUND THEN
        RAISE EXCEPTION 'Pakan keluar tidak ditemukan';
    END IF;

    -- Read the balance after replacing the original quantity.
    IF public.feed_stock(feed_id) < 0 THEN
        RAISE EXCEPTION 'Stok pakan tidak mencukupi';
    END IF;
END;
$function$;

REVOKE ALL ON FUNCTION
    public.edit_feed_receipt(uuid, uuid, date, numeric, numeric, text),
    public.edit_feed_issue(uuid, uuid, uuid, date, numeric, text, text)
FROM PUBLIC;
GRANT EXECUTE ON FUNCTION
    public.edit_feed_receipt(uuid, uuid, date, numeric, numeric, text),
    public.edit_feed_issue(uuid, uuid, uuid, date, numeric, text, text)
TO authenticated;
