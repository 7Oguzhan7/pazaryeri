import { Link, router } from '@inertiajs/react';
import AdminNav from '../../../Components/AdminNav';
import Layout from '../../../Components/Layout';

export default function Index({
    activeFilter = '',
    pendingCount = 0,
    approvedCount = 0,
    reviews,
}) {
    const list = reviews?.data ?? [];

    function approveReview(id) {
        router.patch(`/admin/reviews/${id}/approve`, {}, { preserveScroll: true });
    }

    function deleteReview(id) {
        router.delete(`/admin/reviews/${id}`, { preserveScroll: true });
    }

    const tabs = [
        { value: '', label: 'Tüm Yorumlar', count: pendingCount + approvedCount },
        { value: 'bekleyen', label: 'Onay Bekleyenler', count: pendingCount },
        { value: 'onayli', label: 'Yayındakiler', count: approvedCount },
    ];

    return (
        <Layout title="Yorum Moderasyonu">
            <section className="grid gap-6">
                <AdminNav active="reviews" />
                <header className="flex flex-wrap items-center justify-between gap-4 rounded-3xl bg-gradient-to-r from-slate-900 via-slate-800 to-slate-900 p-7 text-white shadow-md">
                    <div>
                        <span className="rounded-full bg-orange-500/20 px-3 py-1 text-xs font-bold text-orange-300">
                            Yönetici Moderasyonu
                        </span>
                        <h2 className="mt-2 text-2xl font-extrabold sm:text-3xl">
                            Ürün Yorumları ve Puan Onayı
                        </h2>
                        <p className="mt-1 text-sm text-slate-300">
                            Müşteri yorumları onayınızdan sonra ürün detay sayfasında yayınlanır ve ortalama puana dahil edilir.
                        </p>
                    </div>
                    <Link
                        href="/admin"
                        prefetch
                        className="rounded-xl bg-white/15 px-4 py-2.5 text-xs font-bold text-white transition hover:bg-white/25"
                    >
                        ← Yönetim Paneline Dön
                    </Link>
                </header>

                <nav aria-label="Yorum filtreleri" className="flex flex-wrap gap-2">
                    {tabs.map((tab) => {
                        const isActive = tab.value === activeFilter;
                        const href = tab.value ? `/admin/reviews?durum=${tab.value}` : '/admin/reviews';
                        return (
                            <Link
                                key={tab.value || 'all'}
                                href={href}
                                className={`inline-flex items-center gap-2 rounded-xl px-4 py-2 text-xs font-extrabold transition ${
                                    isActive
                                        ? 'bg-orange-500 text-white shadow-xs'
                                        : 'border border-slate-200 bg-white text-slate-700 hover:border-orange-300'
                                }`}
                            >
                                <span>{tab.label}</span>
                                <span
                                    className={`rounded-full px-2 py-0.5 text-[10px] ${
                                        isActive ? 'bg-white/20 text-white' : 'bg-slate-100 text-slate-600'
                                    }`}
                                >
                                    {tab.count}
                                </span>
                            </Link>
                        );
                    })}
                </nav>

                {list.length > 0 ? (
                    <div className="grid gap-4">
                        {list.map((review) => (
                            <article
                                key={review.id}
                                className="flex flex-wrap items-start justify-between gap-4 rounded-3xl border border-slate-200/80 bg-white p-6 shadow-xs"
                            >
                                <div className="space-y-2">
                                    <div className="flex flex-wrap items-center gap-2.5 text-xs">
                                        <span className="rounded-lg bg-amber-50 px-2.5 py-1 text-sm font-extrabold text-amber-600">
                                            {'★'.repeat(review.rating)} ({review.rating}/5)
                                        </span>
                                        <span
                                            className={`rounded-full px-3 py-0.5 font-extrabold ${
                                                review.isApproved
                                                    ? 'bg-emerald-100 text-emerald-800'
                                                    : 'bg-amber-100 text-amber-800'
                                            }`}
                                        >
                                            {review.isApproved ? 'Yayında' : 'Onay Bekliyor'}
                                        </span>
                                        <span className="text-slate-400">{review.createdAt}</span>
                                    </div>

                                    <p className="text-sm font-bold text-slate-900">
                                        Ürün:{' '}
                                        {review.productSlug ? (
                                            <Link
                                                href={`/urun/${review.productSlug}`}
                                                className="text-orange-600 hover:underline"
                                            >
                                                {review.productName}
                                            </Link>
                                        ) : (
                                            review.productName
                                        )}
                                    </p>

                                    {review.comment && (
                                        <p className="max-w-3xl text-sm leading-6 text-slate-700">
                                            “{review.comment}”
                                        </p>
                                    )}

                                    <p className="text-xs text-slate-500">
                                        Yazan: <strong>{review.reviewerName}</strong> ({review.reviewerEmail})
                                        {review.subOrderNumber ? ` · Alt Sipariş #${review.subOrderNumber}` : ''}
                                    </p>
                                </div>

                                <div className="flex items-center gap-2">
                                    {!review.isApproved && (
                                        <button
                                            type="button"
                                            onClick={() => approveReview(review.id)}
                                            className="rounded-xl bg-emerald-600 px-4 py-2 text-xs font-extrabold text-white transition hover:bg-emerald-700 cursor-pointer"
                                        >
                                            ✓ Onayla ve Yayınla
                                        </button>
                                    )}
                                    <button
                                        type="button"
                                        onClick={() => deleteReview(review.id)}
                                        className="rounded-xl border border-rose-200 bg-white px-3.5 py-2 text-xs font-bold text-rose-700 transition hover:bg-rose-50 cursor-pointer"
                                    >
                                        Sil
                                    </button>
                                </div>
                            </article>
                        ))}
                    </div>
                ) : (
                    <div className="rounded-3xl border border-dashed border-slate-300 bg-white px-6 py-16 text-center text-sm text-slate-500">
                        Bu filtrede değerlendirme kaydı bulunmuyor.
                    </div>
                )}
            </section>
        </Layout>
    );
}
