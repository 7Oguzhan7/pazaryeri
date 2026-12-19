import { Link, router } from '@inertiajs/react';
import { useState } from 'react';
import AdminNav from '../../../Components/AdminNav';
import Layout from '../../../Components/Layout';

const currency = new Intl.NumberFormat('tr-TR', {
    style: 'currency',
    currency: 'TRY',
});

export default function Index({ filters = {}, products }) {
    const [search, setSearch] = useState(filters.q ?? '');
    const list = products?.data ?? [];

    function handleSearch(event) {
        event.preventDefault();
        router.get('/admin/products', { q: search, durum: filters.durum || undefined }, { preserveState: true });
    }

    function toggleStatus(product) {
        const nextStatus = product.status === 'aktif' ? 'pasif' : 'aktif';
        router.patch(`/admin/products/${product.id}/status`, { status: nextStatus }, { preserveScroll: true });
    }

    return (
        <Layout title="Ürün Yönetimi">
            <section className="grid gap-6">
                <AdminNav active="products" />

                <div className="flex flex-wrap items-center justify-between gap-4 rounded-2xl border border-slate-200/80 bg-white p-6 shadow-xs">
                    <div>
                        <h2 className="text-2xl font-extrabold text-slate-900">Platform Ürünleri</h2>
                        <p className="text-sm text-slate-500">
                            Tüm satıcı mağazalardaki ürünleri, kategori komisyon oranlarını ve yayın durumlarını yönetin
                        </p>
                    </div>

                    <form onSubmit={handleSearch} className="flex items-center gap-2">
                        <input
                            type="search"
                            placeholder="Ürün veya mağaza ara…"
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
                    {[
                        ['', 'Tümü'],
                        ['aktif', 'Yayındakiler'],
                        ['pasif', 'Pasif Ürünler'],
                    ].map(([val, label]) => {
                        const active = (filters.durum ?? '') === val;
                        const href = val ? `/admin/products?durum=${val}` : '/admin/products';
                        return (
                            <Link
                                key={val || 'all'}
                                href={href}
                                className={`rounded-xl px-3.5 py-2 text-xs font-extrabold transition ${
                                    active
                                        ? 'bg-orange-500 text-white'
                                        : 'border border-slate-200 bg-white text-slate-700 hover:border-orange-300'
                                }`}
                            >
                                {label}
                            </Link>
                        );
                    })}
                </div>

                <div className="overflow-x-auto rounded-2xl border border-slate-200/80 bg-white shadow-xs">
                    <table className="min-w-full divide-y divide-slate-200 text-sm">
                        <thead className="bg-slate-50 text-left text-xs font-extrabold uppercase tracking-wider text-slate-600">
                            <tr>
                                <th className="px-5 py-3.5">Ürün & Marka</th>
                                <th className="px-5 py-3.5">Satıcı Mağaza</th>
                                <th className="px-5 py-3.5">Kategori (Komisyon)</th>
                                <th className="px-5 py-3.5 text-right">Başlangıç Fiyatı</th>
                                <th className="px-5 py-3.5 text-right">Toplam Stok</th>
                                <th className="px-5 py-3.5">Durum</th>
                                <th className="px-5 py-3.5 text-right">İşlem</th>
                            </tr>
                        </thead>
                        <tbody className="divide-y divide-slate-100">
                            {list.map((p) => (
                                <tr key={p.id} className="hover:bg-slate-50/70">
                                    <td className="px-5 py-3.5">
                                        <p className="font-bold text-slate-900">{p.name}</p>
                                        <p className="text-xs text-slate-400">
                                            {p.brandName ? `${p.brandName} · ` : ''}
                                            {p.variantCount} varyant
                                        </p>
                                    </td>
                                    <td className="px-5 py-3.5 text-xs font-bold text-slate-700">
                                        {p.sellerName}
                                    </td>
                                    <td className="px-5 py-3.5 text-xs text-slate-600">
                                        {p.categoryName}{' '}
                                        <span className="rounded-md bg-slate-100 px-1.5 py-0.5 font-bold text-slate-700">
                                            %{p.commissionRate}
                                        </span>
                                    </td>
                                    <td className="px-5 py-3.5 text-right font-bold text-slate-900">
                                        {currency.format(Number(p.minPrice))}
                                    </td>
                                    <td className="px-5 py-3.5 text-right font-bold text-slate-700">
                                        {p.totalStock}
                                    </td>
                                    <td className="px-5 py-3.5">
                                        <span
                                            className={`rounded-full px-2.5 py-0.5 text-xs font-extrabold ${
                                                p.status === 'aktif'
                                                    ? 'bg-emerald-100 text-emerald-800'
                                                    : 'bg-slate-200 text-slate-700'
                                            }`}
                                        >
                                            {p.status === 'aktif' ? 'Aktif' : 'Pasif'}
                                        </span>
                                    </td>
                                    <td className="px-5 py-3.5 text-right">
                                        <button
                                            type="button"
                                            onClick={() => toggleStatus(p)}
                                            className="rounded-xl border border-slate-200 bg-white px-3 py-1.5 text-xs font-bold text-slate-700 hover:border-orange-300 hover:text-orange-600 cursor-pointer"
                                        >
                                            {p.status === 'aktif' ? 'Pasife Al' : 'Yayına Al'}
                                        </button>
                                    </td>
                                </tr>
                            ))}
                        </tbody>
                    </table>
                </div>
            </section>
        </Layout>
    );
}
