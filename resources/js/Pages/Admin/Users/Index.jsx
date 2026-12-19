import { Link, router } from '@inertiajs/react';
import { useState } from 'react';
import AdminNav from '../../../Components/AdminNav';
import Layout from '../../../Components/Layout';

const roleLabels = {
    admin: { label: 'Yönetici', className: 'bg-slate-900 text-white' },
    seller: { label: 'Satıcı', className: 'bg-emerald-100 text-emerald-800' },
    customer: { label: 'Müşteri', className: 'bg-orange-100 text-orange-800' },
};

export default function Index({ filters = {}, users }) {
    const [search, setSearch] = useState(filters.q ?? '');
    const list = users?.data ?? [];

    function handleSearch(event) {
        event.preventDefault();
        router.get('/admin/users', { q: search, rol: filters.rol || undefined }, { preserveState: true });
    }

    return (
        <Layout title="Kullanıcı Yönetimi">
            <section className="grid gap-6">
                <AdminNav active="users" />

                <div className="flex flex-wrap items-center justify-between gap-4 rounded-2xl border border-slate-200/80 bg-white p-6 shadow-xs">
                    <div>
                        <h2 className="text-2xl font-extrabold text-slate-900">Kullanıcı Yönetimi</h2>
                        <p className="text-sm text-slate-500">
                            Platformdaki tüm müşteri, satıcı ve yönetici hesapları
                        </p>
                    </div>

                    <form onSubmit={handleSearch} className="flex flex-wrap items-center gap-2">
                        <input
                            type="search"
                            placeholder="Ad, e-posta veya telefon ara…"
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
                        ['', 'Tüm Roller'],
                        ['customer', 'Müşteriler'],
                        ['seller', 'Satıcılar'],
                        ['admin', 'Yöneticiler'],
                    ].map(([val, label]) => {
                        const active = (filters.rol ?? '') === val;
                        const href = val ? `/admin/users?rol=${val}` : '/admin/users';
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
                                <th className="px-5 py-3.5">Ad Soyad</th>
                                <th className="px-5 py-3.5">E-posta / Telefon</th>
                                <th className="px-5 py-3.5">Rol</th>
                                <th className="px-5 py-3.5">Mağaza</th>
                                <th className="px-5 py-3.5 text-right">Sipariş</th>
                                <th className="px-5 py-3.5">Kayıt Tarihi</th>
                            </tr>
                        </thead>
                        <tbody className="divide-y divide-slate-100">
                            {list.map((u) => (
                                <tr key={u.id} className="hover:bg-slate-50/70">
                                    <td className="px-5 py-3.5 font-bold text-slate-900">
                                        {u.name}
                                        {u.isVerified && (
                                            <span className="ml-1.5 text-xs text-emerald-600" title="E-posta Doğrulandı">
                                                ✓
                                            </span>
                                        )}
                                    </td>
                                    <td className="px-5 py-3.5 text-slate-600">
                                        <span className="block font-medium text-slate-800">{u.email}</span>
                                        {u.phone && <span className="text-xs text-slate-400">{u.phone}</span>}
                                    </td>
                                    <td className="px-5 py-3.5">
                                        <div className="flex flex-wrap gap-1">
                                            {u.roles.map((r) => {
                                                const meta = roleLabels[r] ?? { label: r, className: 'bg-slate-100 text-slate-700' };
                                                return (
                                                    <span
                                                        key={r}
                                                        className={`rounded-full px-2.5 py-0.5 text-xs font-bold ${meta.className}`}
                                                    >
                                                        {meta.label}
                                                    </span>
                                                );
                                            })}
                                        </div>
                                    </td>
                                    <td className="px-5 py-3.5 text-xs font-semibold text-slate-600">
                                        {u.storeName || '—'}
                                    </td>
                                    <td className="px-5 py-3.5 text-right font-bold text-slate-800">
                                        {u.ordersCount}
                                    </td>
                                    <td className="px-5 py-3.5 text-xs text-slate-500">{u.createdAt}</td>
                                </tr>
                            ))}
                        </tbody>
                    </table>
                </div>
            </section>
        </Layout>
    );
}
