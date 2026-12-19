import { Link, router } from '@inertiajs/react';
import { useState } from 'react';
import AdminNav from '../../../Components/AdminNav';
import Layout from '../../../Components/Layout';

const currency = new Intl.NumberFormat('tr-TR', {
    style: 'currency',
    currency: 'TRY',
});

const statusStyles = {
    beklemede: { label: 'Onay Bekliyor', className: 'bg-amber-100 text-amber-800' },
    onayli: { label: 'Onaylı Mağaza', className: 'bg-emerald-100 text-emerald-800' },
    reddedildi: { label: 'Reddedildi', className: 'bg-rose-100 text-rose-800' },
};

export default function Index({ filters = {}, counts = {}, sellers }) {
    const [search, setSearch] = useState(filters.q ?? '');
    const list = sellers?.data ?? [];

    function handleSearch(event) {
        event.preventDefault();
        router.get('/admin/sellers', { q: search, durum: filters.durum || undefined }, { preserveState: true });
    }

    function approveSeller(id) {
        router.patch(`/admin/seller-applications/${id}/approve`, { from_sellers: true }, { preserveScroll: true });
    }

    function rejectSeller(id) {
        router.patch(`/admin/seller-applications/${id}/reject`, { from_sellers: true }, { preserveScroll: true });
    }

    const tabs = [
        { value: '', label: 'Tüm Satıcılar', count: counts.all ?? 0 },
        { value: 'beklemede', label: 'Başvuru Bekleyenler', count: counts.pending ?? 0 },
        { value: 'onayli', label: 'Onaylı Mağazalar', count: counts.approved ?? 0 },
        { value: 'reddedildi', label: 'Reddedilenler', count: counts.rejected ?? 0 },
    ];

    return (
        <Layout title="Satıcılar ve Başvurular">
            <section className="grid gap-6">
                <AdminNav active="sellers" />

                <div className="flex flex-wrap items-center justify-between gap-4 rounded-2xl border border-slate-200/80 bg-white p-6 shadow-xs">
                    <div>
                        <h2 className="text-2xl font-extrabold text-slate-900">
                            Satıcı Mağazalar ve Başvuru Onayı
                        </h2>
                        <p className="text-sm text-slate-500">
                            Başvurusu onaylanan satıcılara otomatik onay e-postası gönderilir ve mağaza yetkisi tanımlanır.
                        </p>
                    </div>

                    <form onSubmit={handleSearch} className="flex items-center gap-2">
                        <input
                            type="search"
                            placeholder="Mağaza, vergi no veya e-posta…"
                            value={search}
                            onChange={(e) => setSearch(e.target.value)}
                            className="rounded-xl border-slate-300 bg-slate-50 px-3.5 py-2 text-xs font-semibold text-slate-900 focus:border-orange-500 focus:bg-white focus:ring-orange-500"
                        />
                        <button
                            type="submit"
                            className="rounded-xl bg-orange-500 px-4 py-2 text-xs font-extrabold text-white hover:bg-orange-600 cursor-pointer"
                        >
                            Ara
                        </button>
                    </form>
                </div>

                <div className="flex flex-wrap gap-2">
                    {tabs.map((tab) => {
                        const active = (filters.durum ?? '') === tab.value;
                        const href = tab.value ? `/admin/sellers?durum=${tab.value}` : '/admin/sellers';
                        return (
                            <Link
                                key={tab.value || 'all'}
                                href={href}
                                className={`inline-flex items-center gap-2 rounded-xl px-3.5 py-2 text-xs font-extrabold transition ${
                                    active
                                        ? 'bg-orange-500 text-white'
                                        : 'border border-slate-200 bg-white text-slate-700 hover:border-orange-300'
                                }`}
                            >
                                <span>{tab.label}</span>
                                <span
                                    className={`rounded-full px-2 py-0.5 text-[10px] ${
                                        active ? 'bg-white/20 text-white' : 'bg-slate-100 text-slate-600'
                                    }`}
                                >
                                    {tab.count}
                                </span>
                            </Link>
                        );
                    })}
                </div>

                <div className="overflow-x-auto rounded-2xl border border-slate-200/80 bg-white shadow-xs">
                    <table className="min-w-full divide-y divide-slate-200 text-sm">
                        <thead className="bg-slate-50 text-left text-xs font-extrabold uppercase tracking-wider text-slate-600">
                            <tr>
                                <th className="px-5 py-3.5">Mağaza & Yetkili</th>
                                <th className="px-5 py-3.5">Vergi No / IBAN</th>
                                <th className="px-5 py-3.5">Durum</th>
                                <th className="px-5 py-3.5 text-right">Ürün</th>
                                <th className="px-5 py-3.5 text-right">Brüt Satış</th>
                                <th className="px-5 py-3.5 text-right">Komisyon</th>
                                <th className="px-5 py-3.5 text-right">Net Hakediş</th>
                                <th className="px-5 py-3.5 text-right">İşlem</th>
                            </tr>
                        </thead>
                        <tbody className="divide-y divide-slate-100">
                            {list.map((s) => {
                                const meta = statusStyles[s.status] ?? {
                                    label: s.status,
                                    className: 'bg-slate-100 text-slate-700',
                                };
                                return (
                                    <tr key={s.id} className="hover:bg-slate-50/70">
                                        <td className="px-5 py-3.5">
                                            <p className="font-extrabold text-slate-900">{s.storeName}</p>
                                            <p className="text-xs text-slate-500">
                                                {s.ownerName} · {s.ownerEmail}
                                            </p>
                                        </td>
                                        <td className="px-5 py-3.5 font-mono text-xs text-slate-600">
                                            <span className="block">VKN: {s.taxNumber}</span>
                                            <span className="block text-[11px] text-slate-400">{s.iban}</span>
                                        </td>
                                        <td className="px-5 py-3.5">
                                            <span className={`rounded-full px-2.5 py-1 text-xs font-extrabold ${meta.className}`}>
                                                {meta.label}
                                            </span>
                                        </td>
                                        <td className="px-5 py-3.5 text-right font-bold text-slate-700">
                                            {s.productsCount}
                                        </td>
                                        <td className="px-5 py-3.5 text-right font-bold text-slate-900">
                                            {currency.format(Number(s.grossSales))}
                                        </td>
                                        <td className="px-5 py-3.5 text-right font-bold text-indigo-700">
                                            {currency.format(Number(s.commissionTotal))}
                                        </td>
                                        <td className="px-5 py-3.5 text-right font-extrabold text-emerald-700">
                                            {currency.format(Number(s.netPayout))}
                                        </td>
                                        <td className="px-5 py-3.5 text-right">
                                            {s.status === 'beklemede' ? (
                                                <div className="inline-flex gap-2">
                                                    <button
                                                        type="button"
                                                        onClick={() => approveSeller(s.id)}
                                                        className="rounded-xl bg-emerald-600 px-3 py-1.5 text-xs font-extrabold text-white hover:bg-emerald-700 cursor-pointer"
                                                    >
                                                        ✓ Onayla
                                                    </button>
                                                    <button
                                                        type="button"
                                                        onClick={() => rejectSeller(s.id)}
                                                        className="rounded-xl border border-rose-200 bg-white px-3 py-1.5 text-xs font-bold text-rose-700 hover:bg-rose-50 cursor-pointer"
                                                    >
                                                        Reddet
                                                    </button>
                                                </div>
                                            ) : s.status === 'onayli' ? (
                                                <Link
                                                    href={`/magaza/${s.slug}`}
                                                    className="text-xs font-bold text-orange-600 hover:underline"
                                                >
                                                    Mağazayı Gör ↗
                                                </Link>
                                            ) : (
                                                <span className="text-xs text-slate-400">—</span>
                                            )}
                                        </td>
                                    </tr>
                                );
                            })}
                        </tbody>
                    </table>
                </div>
            </section>
        </Layout>
    );
}
