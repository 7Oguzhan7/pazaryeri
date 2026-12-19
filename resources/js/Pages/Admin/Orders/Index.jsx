import { Link, router } from '@inertiajs/react';
import { useState } from 'react';
import AdminNav from '../../../Components/AdminNav';
import Layout from '../../../Components/Layout';

const currency = new Intl.NumberFormat('tr-TR', {
    style: 'currency',
    currency: 'TRY',
});

const payBadge = {
    odendi: 'bg-emerald-100 text-emerald-800',
    bekliyor: 'bg-amber-100 text-amber-800',
    basarisiz: 'bg-rose-100 text-rose-800',
    iade_edildi: 'bg-slate-200 text-slate-700',
};

export default function Index({ filters = {}, paidOrdersRevenue = '0.00', orders }) {
    const [search, setSearch] = useState(filters.q ?? '');
    const list = orders?.data ?? [];

    function handleSearch(event) {
        event.preventDefault();
        router.get('/admin/orders', { q: search, odeme: filters.odeme || undefined }, { preserveState: true });
    }

    const exportParams = new URLSearchParams();
    if (filters.odeme) {
        exportParams.set('odeme', filters.odeme);
    }
    if (filters.q) {
        exportParams.set('q', filters.q);
    }
    const exportHref = `/admin/orders/export${exportParams.toString() ? `?${exportParams.toString()}` : ''}`;

    return (
        <Layout title="Sipariş Yönetimi ve Dışa Aktarma">
            <section className="grid gap-6">
                <AdminNav active="orders" />

                <div className="flex flex-wrap items-center justify-between gap-4 rounded-2xl border border-slate-200/80 bg-white p-6 shadow-xs">
                    <div>
                        <h2 className="text-2xl font-extrabold text-slate-900">Tüm Platform Siparişleri</h2>
                        <p className="text-sm text-slate-500">
                            Ödenmiş Siparişler Toplam Cirosu:{' '}
                            <strong className="font-extrabold text-emerald-700">
                                {currency.format(Number(paidOrdersRevenue))}
                            </strong>
                        </p>
                    </div>

                    <div className="flex flex-wrap items-center gap-2.5">
                        <form onSubmit={handleSearch} className="flex items-center gap-2">
                            <input
                                type="search"
                                placeholder="Sipariş no veya müşteri…"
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

                        <a
                            href={exportHref}
                            className="inline-flex items-center gap-1.5 rounded-xl bg-emerald-600 px-4 py-2 text-xs font-extrabold text-white shadow-2xs transition hover:bg-emerald-700"
                        >
                            <span>📥 Excel / CSV İndir</span>
                        </a>
                    </div>
                </div>

                <div className="overflow-x-auto rounded-2xl border border-slate-200/80 bg-white shadow-xs">
                    <table className="min-w-full divide-y divide-slate-200 text-sm">
                        <thead className="bg-slate-50 text-left text-xs font-extrabold uppercase tracking-wider text-slate-600">
                            <tr>
                                <th className="px-5 py-3.5">Sipariş No</th>
                                <th className="px-5 py-3.5">Müşteri</th>
                                <th className="px-5 py-3.5">Mağaza Paketleri</th>
                                <th className="px-5 py-3.5 text-right">Genel Toplam</th>
                                <th className="px-5 py-3.5 text-right">Komisyon</th>
                                <th className="px-5 py-3.5">Ödeme</th>
                                <th className="px-5 py-3.5">Tarih</th>
                                <th className="px-5 py-3.5 text-right">Detay</th>
                            </tr>
                        </thead>
                        <tbody className="divide-y divide-slate-100">
                            {list.map((o) => (
                                <tr key={o.id} className="hover:bg-slate-50/70">
                                    <td className="px-5 py-3.5 font-mono text-xs font-extrabold text-slate-900">
                                        #{o.orderNumber}
                                    </td>
                                    <td className="px-5 py-3.5">
                                        <p className="font-bold text-slate-900">{o.customerName}</p>
                                        <p className="text-xs text-slate-400">{o.customerEmail}</p>
                                    </td>
                                    <td className="px-5 py-3.5 text-xs text-slate-600">
                                        {o.subOrderCount} paket ({o.stores.map((s) => s.sellerName).join(', ')})
                                    </td>
                                    <td className="px-5 py-3.5 text-right font-extrabold text-slate-900">
                                        {currency.format(Number(o.total))}
                                    </td>
                                    <td className="px-5 py-3.5 text-right font-bold text-indigo-700">
                                        {currency.format(Number(o.commissionTotal))}
                                    </td>
                                    <td className="px-5 py-3.5">
                                        <span
                                            className={`rounded-full px-2.5 py-0.5 text-xs font-extrabold ${
                                                payBadge[o.paymentStatus] ?? 'bg-slate-100 text-slate-700'
                                            }`}
                                        >
                                            {o.paymentStatus}
                                        </span>
                                    </td>
                                    <td className="px-5 py-3.5 text-xs text-slate-500">{o.createdAt}</td>
                                    <td className="px-5 py-3.5 text-right">
                                        <Link
                                            href={`/admin/orders/${o.orderNumber}`}
                                            className="text-xs font-extrabold text-orange-600 hover:underline"
                                        >
                                            İncele →
                                        </Link>
                                    </td>
                                </tr>
                            ))}
                            {list.length === 0 && (
                                <tr>
                                    <td colSpan={8} className="px-5 py-12 text-center text-slate-500">
                                        Henüz sipariş kaydı bulunmuyor.
                                    </td>
                                </tr>
                            )}
                        </tbody>
                    </table>
                </div>
            </section>
        </Layout>
    );
}
