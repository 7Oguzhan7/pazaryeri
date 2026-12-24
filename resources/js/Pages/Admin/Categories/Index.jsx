import { Link, router } from '@inertiajs/react';
import AdminNav from '../../../Components/AdminNav';
import Layout from '../../../Components/Layout';

export default function Index({ categoryList }) {
    const categories = categoryList ?? { data: [], links: [], last_page: 1 };
    const removeCategory = (category) => {
        if (window.confirm(`“${category.name}” kategorisini silmek istiyor musunuz?`)) {
            router.delete(`/admin/categories/${category.id}`);
        }
    };

    return (
        <Layout title="Kategori yönetimi">
            <section className="grid gap-6">
                <AdminNav active="categories" />
                <div className="flex flex-wrap items-center justify-between gap-4 rounded-2xl border border-slate-200/80 bg-white p-6 shadow-xs">
                    <div>
                        <Link href="/admin" className="text-xs font-bold text-orange-600 hover:underline">
                            ← Yönetim paneline dön
                        </Link>
                        <h2 className="mt-1 text-2xl font-extrabold text-slate-900">Kategori Yönetimi</h2>
                        <p className="text-sm text-slate-500">Ana/alt kategori hiyerarşisi, sıralama ve komisyon oranları</p>
                    </div>
                    <Link
                        href="/admin/categories/create"
                        className="rounded-xl bg-orange-500 px-4 py-2.5 text-sm font-bold text-white shadow-xs transition hover:bg-orange-600"
                    >
                        + Yeni kategori
                    </Link>
                </div>

                <div className="overflow-x-auto rounded-2xl border border-slate-200/80 bg-white shadow-xs">
                    <table className="min-w-full divide-y divide-slate-200 text-sm">
                        <thead className="bg-slate-50 text-left text-xs font-extrabold uppercase tracking-wider text-slate-600">
                            <tr>
                                <th className="px-5 py-3.5">Kategori</th>
                                <th className="px-5 py-3.5">Üst Kategori</th>
                                <th className="px-5 py-3.5">Komisyon</th>
                                <th className="px-5 py-3.5">Alt Kategori</th>
                                <th className="px-5 py-3.5">Ürün</th>
                                <th className="px-5 py-3.5">Sıra</th>
                                <th className="px-5 py-3.5 text-right">İşlemler</th>
                            </tr>
                        </thead>
                        <tbody className="divide-y divide-slate-100">
                            {categories.data.map((category) => (
                                <tr key={category.id} className="transition hover:bg-slate-50/70">
                                    <td className="px-5 py-3.5 font-bold text-slate-900">
                                        {category.name}
                                        <span className="block text-xs font-normal text-slate-400">/{category.slug}</span>
                                    </td>
                                    <td className="px-5 py-3.5 text-slate-600">
                                        {category.parent?.name ? (
                                            <span className="rounded-lg bg-slate-100 px-2.5 py-1 text-xs font-semibold text-slate-700">
                                                {category.parent.name}
                                            </span>
                                        ) : (
                                            <span className="text-xs font-semibold text-orange-600">Ana Kategori</span>
                                        )}
                                    </td>
                                    <td className="px-5 py-3.5 font-semibold text-slate-700">%{category.commission_rate}</td>
                                    <td className="px-5 py-3.5 text-slate-600">{category.children_count}</td>
                                    <td className="px-5 py-3.5 text-slate-600">{category.products_count}</td>
                                    <td className="px-5 py-3.5 text-slate-600">{category.sort}</td>
                                    <td className="px-5 py-3.5 text-right">
                                        <div className="inline-flex gap-3">
                                            <Link
                                                href={`/admin/categories/${category.id}/edit`}
                                                className="font-bold text-orange-600 hover:text-orange-800"
                                            >
                                                Düzenle
                                            </Link>
                                            <button
                                                type="button"
                                                onClick={() => removeCategory(category)}
                                                className="font-bold text-red-600 hover:text-red-800 cursor-pointer"
                                            >
                                                Sil
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            ))}
                            {categories.data.length === 0 && (
                                <tr>
                                    <td colSpan="7" className="px-5 py-10 text-center text-slate-500">
                                        Henüz kategori eklenmemiş.
                                    </td>
                                </tr>
                            )}
                        </tbody>
                    </table>
                </div>

                {categories.last_page > 1 && (
                    <nav aria-label="Sayfalama" className="flex flex-wrap justify-center gap-2">
                        {categories.links.map((link, index) => (
                            <Link
                                key={index}
                                href={link.url ?? '#'}
                                preserveScroll
                                className={`rounded-xl border px-3.5 py-2 text-sm font-semibold ${
                                    link.active
                                        ? 'border-orange-500 bg-orange-500 text-white'
                                        : 'border-slate-200 bg-white text-slate-700'
                                } ${!link.url ? 'pointer-events-none opacity-45' : ''}`}
                            >
                                {link.label.replace(/&laquo;/g, '«').replace(/&raquo;/g, '»').replace(/<[^>]*>/g, '')}
                            </Link>
                        ))}
                    </nav>
                )}
            </section>
        </Layout>
    );
}
