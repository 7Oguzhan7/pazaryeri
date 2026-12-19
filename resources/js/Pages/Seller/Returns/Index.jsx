import { Link, router, usePage } from '@inertiajs/react';
import { useState } from 'react';
import Layout from '../../../Components/Layout';

const currency = new Intl.NumberFormat('tr-TR', {
    style: 'currency',
    currency: 'TRY',
});

const returnStatusStyles = {
    talep_edildi: 'bg-amber-100 text-amber-800',
    onaylandi: 'bg-emerald-100 text-emerald-800',
    reddedildi: 'bg-rose-100 text-rose-800',
    tamamlandi: 'bg-slate-200 text-slate-800',
};

function ReturnDecisionCard({ item }) {
    const [sellerNote, setSellerNote] = useState(item.sellerNote || '');
    const [submitting, setSubmitting] = useState(null);

    function decide(status) {
        if (submitting) {
            return;
        }
        setSubmitting(status);
        router.patch(
            `/satici/iadeler/${item.id}`,
            {
                status,
                seller_note: sellerNote,
            },
            {
                preserveScroll: true,
                onFinish: () => setSubmitting(null),
            },
        );
    }

    return (
        <article className="rounded-3xl border border-slate-200/80 bg-white p-6 shadow-xs">
            <div className="flex flex-wrap items-start justify-between gap-3 border-b border-slate-100 pb-4">
                <div>
                    <div className="flex flex-wrap items-center gap-2">
                        <span className="font-mono text-xs font-extrabold text-slate-500">
                            #{item.subOrderNumber}
                        </span>
                        <span className="text-slate-300">·</span>
                        <span className="text-xs font-bold text-slate-600">Müşteri: {item.customerName}</span>
                        <span className="text-slate-300">·</span>
                        <span className="text-xs text-slate-400">Talep: {item.createdAt}</span>
                    </div>
                    <h3 className="mt-1 text-base font-extrabold text-slate-900">
                        {item.productName} ({item.quantity} adet)
                    </h3>
                </div>

                <div className="flex items-center gap-3">
                    <span className="text-sm font-extrabold text-orange-600">
                        İade Tutarı: {currency.format(Number(item.refundAmount))}
                    </span>
                    <span
                        className={`rounded-full px-3 py-1 text-xs font-extrabold ${
                            returnStatusStyles[item.status] ?? 'bg-slate-100 text-slate-700'
                        }`}
                    >
                        {item.statusLabel}
                    </span>
                </div>
            </div>

            <div className="mt-4 rounded-2xl border border-slate-200/70 bg-slate-50 p-4 text-xs">
                <p className="font-extrabold text-slate-800">Müşterinin İade Nedeni:</p>
                <p className="mt-1 leading-5 text-slate-700">“{item.reason}”</p>
            </div>

            {item.canDecide ? (
                <div className="mt-4 grid gap-3">
                    <div>
                        <label className="mb-1 block text-xs font-bold text-slate-700">
                            Müşteriye İletilecek Açıklama Notu (İsteğe Bağlı)
                        </label>
                        <input
                            type="text"
                            maxLength={500}
                            placeholder="Örn: İade talebiniz onaylandı, ürün bedeli kartınıza iade edildi."
                            value={sellerNote}
                            onChange={(e) => setSellerNote(e.target.value)}
                            className="block w-full rounded-xl border-slate-300 bg-white px-3.5 py-2 text-xs text-slate-900 focus:border-orange-500 focus:ring-orange-500"
                        />
                    </div>
                    <div className="flex flex-wrap gap-2.5">
                        <button
                            type="button"
                            disabled={Boolean(submitting)}
                            onClick={() => decide('onaylandi')}
                            className="rounded-xl bg-emerald-600 px-4 py-2.5 text-xs font-extrabold text-white transition hover:bg-emerald-700 disabled:opacity-50 cursor-pointer"
                        >
                            {submitting === 'onaylandi'
                                ? 'Onaylanıyor…'
                                : '✓ İadeyi Onayla (Stoğu Geri Yükle)'}
                        </button>
                        <button
                            type="button"
                            disabled={Boolean(submitting)}
                            onClick={() => decide('reddedildi')}
                            className="rounded-xl border border-rose-200 bg-white px-4 py-2.5 text-xs font-extrabold text-rose-700 transition hover:bg-rose-50 disabled:opacity-50 cursor-pointer"
                        >
                            {submitting === 'reddedildi' ? 'Reddediliyor…' : '✕ İadeyi Reddet'}
                        </button>
                    </div>
                </div>
            ) : (
                item.sellerNote && (
                    <p className="mt-3 text-xs text-slate-600">
                        <strong>Mağaza Yanıtınız:</strong> {item.sellerNote}
                        {item.decidedAt ? ` (${item.decidedAt})` : ''}
                    </p>
                )
            )}
        </article>
    );
}

export default function Index({ storeName = 'Mağazam', returns }) {
    const { errors } = usePage().props;
    const list = returns?.data ?? [];

    return (
        <Layout title="İade Talepleri Yönetimi">
            <section className="grid gap-6">
                <header className="flex flex-wrap items-center justify-between gap-4 rounded-3xl bg-gradient-to-r from-slate-900 via-slate-800 to-emerald-800 p-7 text-white shadow-md">
                    <div>
                        <span className="rounded-full bg-emerald-400/20 px-3 py-1 text-xs font-bold text-emerald-300">
                            {storeName} · 14 Gün Yasal İade Süreci
                        </span>
                        <h2 className="mt-2 text-2xl font-extrabold sm:text-3xl">Müşteri İade Talepleri</h2>
                        <p className="mt-1 text-sm text-slate-300">
                            Teslim edilen ürünler için 14 gün içinde açılan iade taleplerini onaylayabilir veya reddedebilirsiniz.
                        </p>
                    </div>
                    <div className="flex flex-wrap gap-2.5">
                        <Link
                            href="/satici/siparisler"
                            prefetch
                            className="rounded-xl bg-orange-500 px-4 py-2.5 text-xs font-extrabold text-white transition hover:bg-orange-600"
                        >
                            📦 Siparişlere Dön
                        </Link>
                        <Link
                            href="/satici"
                            prefetch
                            className="rounded-xl bg-white/15 px-4 py-2.5 text-xs font-bold text-white transition hover:bg-white/25"
                        >
                            ← Satıcı Özeti
                        </Link>
                    </div>
                </header>

                {(errors?.status || errors?.seller_note) && (
                    <div
                        role="alert"
                        className="rounded-2xl border border-red-200 bg-red-50 px-5 py-3.5 text-sm font-semibold text-red-700"
                    >
                        {errors.status || errors.seller_note}
                    </div>
                )}

                {list.length > 0 ? (
                    <div className="grid gap-4">
                        {list.map((item) => (
                            <ReturnDecisionCard key={item.id} item={item} />
                        ))}
                    </div>
                ) : (
                    <div className="rounded-3xl border border-dashed border-slate-300 bg-white px-6 py-16 text-center">
                        <p className="text-lg font-extrabold text-slate-900">
                            Mağazanıza ait iade talebi bulunmuyor
                        </p>
                        <p className="mt-1 text-sm text-slate-500">
                            Müşteriler teslim aldıkları ürünler için 14 gün içinde iade istediğinde burada listelenir.
                        </p>
                    </div>
                )}
            </section>
        </Layout>
    );
}
