import { Link, useForm } from '@inertiajs/react';
import { useState } from 'react';
import Layout from '../../../Components/Layout';

function QuestionRow({ item }) {
    const [open, setOpen] = useState(!item.answer);
    const form = useForm({
        answer: item.answer ?? '',
    });

    function submit(event) {
        event.preventDefault();
        form.patch(`/satici/sorular/${item.id}/cevapla`, {
            preserveScroll: true,
            onSuccess: () => setOpen(false),
        });
    }

    return (
        <article className="rounded-3xl border border-slate-200/80 bg-white p-6 shadow-xs">
            <div className="flex flex-wrap items-start justify-between gap-3">
                <div>
                    <Link
                        href={`/urun/${item.productSlug}`}
                        className="text-sm font-extrabold text-orange-600 hover:underline"
                    >
                        {item.productName} ↗
                    </Link>
                    <p className="mt-1 text-xs text-slate-500">
                        Soran: <strong className="text-slate-700">{item.customerName}</strong> · {item.createdAt}
                    </p>
                </div>
                <span
                    className={`rounded-full px-3 py-1 text-xs font-extrabold ${
                        item.answer
                            ? 'bg-emerald-100 text-emerald-800'
                            : 'bg-amber-100 text-amber-800'
                    }`}
                >
                    {item.answer ? '✓ Cevaplandı' : '⏳ Cevap Bekliyor'}
                </span>
            </div>

            <div className="mt-4 rounded-2xl bg-slate-50 p-4 text-sm text-slate-800">
                <span className="font-extrabold text-slate-900">Soru:</span> {item.question}
            </div>

            {item.answer && !open && (
                <div className="mt-3 flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-emerald-200 bg-emerald-50/70 p-4 text-sm text-emerald-950">
                    <div>
                        <span className="font-extrabold">Cevabınız ({item.answeredAt}):</span> {item.answer}
                    </div>
                    <button
                        type="button"
                        onClick={() => setOpen(true)}
                        className="rounded-xl border border-emerald-300 bg-white px-3 py-1.5 text-xs font-bold text-emerald-800 hover:bg-emerald-100"
                    >
                        Düzenle
                    </button>
                </div>
            )}

            {open && (
                <form onSubmit={submit} className="mt-4 grid gap-3">
                    <textarea
                        rows="3"
                        value={form.data.answer}
                        onChange={(e) => form.setData('answer', e.target.value)}
                        placeholder="Müşterinin sorusuna açıklayıcı cevabınızı yazın..."
                        className="w-full rounded-2xl border border-slate-300 px-4 py-3 text-sm focus:border-orange-500 focus:outline-hidden"
                        required
                    />
                    {form.errors.answer && (
                        <p className="text-xs font-semibold text-red-600">{form.errors.answer}</p>
                    )}
                    <div className="flex items-center gap-2">
                        <button
                            type="submit"
                            disabled={form.processing}
                            className="rounded-xl bg-orange-500 px-5 py-2.5 text-xs font-extrabold text-white shadow-xs transition hover:bg-orange-600 disabled:opacity-60"
                        >
                            {form.processing ? 'Kaydediliyor...' : 'Cevabı Yayınla'}
                        </button>
                        {item.answer && (
                            <button
                                type="button"
                                onClick={() => setOpen(false)}
                                className="rounded-xl border border-slate-200 px-4 py-2.5 text-xs font-bold text-slate-600 hover:bg-slate-50"
                            >
                                İptal
                            </button>
                        )}
                    </div>
                </form>
            )}
        </article>
    );
}

export default function Index({ questions }) {
    const items = questions?.data ?? [];

    return (
        <Layout title="Müşteri Soruları">
            <section className="grid gap-6">
                <header className="flex flex-wrap items-center justify-between gap-4 rounded-3xl bg-slate-900 p-7 text-white shadow-md">
                    <div>
                        <span className="rounded-full bg-orange-500/20 px-3 py-1 text-xs font-bold text-orange-300">
                            Satıcı Soru & Cevap Merkezi
                        </span>
                        <h1 className="mt-2 text-2xl font-extrabold">Ürünlerinize Gelen Müşteri Soruları</h1>
                        <p className="mt-1 text-sm text-slate-300">
                            Cevapladığınız sorular ilgili ürün sayfasında tüm müşterilere görünür.
                        </p>
                    </div>
                    <Link
                        href="/satici"
                        className="rounded-xl border border-white/25 px-4 py-2.5 text-xs font-bold text-white hover:bg-white/10"
                    >
                        ← Satıcı Paneline Dön
                    </Link>
                </header>

                {items.length > 0 ? (
                    <div className="grid gap-4">
                        {items.map((item) => (
                            <QuestionRow key={item.id} item={item} />
                        ))}
                    </div>
                ) : (
                    <div className="rounded-3xl border border-slate-200 bg-white p-12 text-center text-sm text-slate-500">
                        Henüz mağazanızdaki ürünlere soru sorulmamış.
                    </div>
                )}
            </section>
        </Layout>
    );
}
