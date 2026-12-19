import { Link, router } from '@inertiajs/react';
import Layout from '../../../Components/Layout';

const currency = new Intl.NumberFormat('tr-TR', {
    style: 'currency',
    currency: 'TRY',
});

export default function Index({ products }) {
    return (
        <Layout title="Ürünlerim">
            <section className="grid gap-6">
                <header className="flex flex-wrap items-center justify-between gap-4 rounded-2xl border border-slate-200/80 bg-white p-6 shadow-xs">
                    <div>
                        <p className="text-xs font-bold uppercase tracking-wider text-orange-600">Mağaza Kataloğu</p>
                        <h2 className="mt-1 text-2xl font-extrabold text-slate-900 sm:text-3xl">Ürünlerim</h2>
                        <p className="mt-1 text-sm text-slate-500">Ürün, varyant, fiyat ve stok yönetimi</p>
                    </div>
                    <div className="flex items-center gap-2.5">
                        <Link
                            href="/satici"
                            className="rounded-xl border border-slate-200 px-4 py-2.5 text-sm font-semibold text-slate-700 hover:bg-slate-50"
                        >
                            ← Panele dön
                        </Link>
                        <Link
                            href="/satici/urunler/create"
                            className="rounded-xl bg-orange-500 px-4 py-2.5 text-sm font-bold text-white shadow-xs transition hover:bg-orange-600"
                        >
                            + Yeni ürün ekle
                        </Link>
                    </div>
                </header>

                {products.data.length ? (
                    <div className="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-xs">
                        <div className="divide-y divide-slate-100">
                            {products.data.map((product) => (
                                <article
                                    key={product.id}
                                    className="flex flex-wrap items-center justify-between gap-4 p-5 transition hover:bg-slate-50/70"
                                >
                                    <div className="space-y-1">
                                        <div className="flex flex-wrap items-center gap-2">
                                            <h3 className="font-bold text-slate-900">{product.name}</h3>
                                            <span
                                                className={`rounded-full px-2.5 py-0.5 text-xs font-bold ${
                                                    product.status === 'aktif'
                                                        ? 'bg-emerald-100 text-emerald-800'
                                                        : 'bg-slate-100 text-slate-600'
                                                }`}
                                            >
                                                {product.status === 'aktif' ? 'Yayında' : 'Pasif'}
                                            </span>
                                        </div>
                                        <p className="text-xs font-medium text-slate-500">
                                            {product.categoryName}
                                            {product.brandName ? ` · ${product.brandName}` : ''}
                                            {' · '}
                                            <span className={product.stock > 0 ? 'text-emerald-700 font-semibold' : 'text-red-600 font-semibold'}>
                                                {product.stock} adet stok
                                            </span>
                                            {` · ${product.variantCount} varyant`}
                                            {product.minPrice ? ` · ${currency.format(Number(product.minPrice))}` : ''}
                                        </p>
                                    </div>

                                    <div className="flex flex-wrap gap-2">
                                        <Link
                                            href={`/satici/urunler/${product.id}/edit`}
                                            className="rounded-xl border border-orange-200 bg-orange-50 px-3.5 py-2 text-xs font-bold text-orange-700 transition hover:bg-orange-500 hover:text-white"
                                        >
                                            Düzenle
                                        </Link>
                                        <button
                                            type="button"
                                            onClick={() =>
                                                router.patch(`/satici/urunler/${product.id}/durum`, {
                                                    status: product.status === 'aktif' ? 'pasif' : 'aktif',
                                                })
                                            }
                                            className="rounded-xl border border-slate-200 bg-white px-3.5 py-2 text-xs font-bold text-slate-700 transition hover:bg-slate-100 cursor-pointer"
                                        >
                                            {product.status === 'aktif' ? 'Pasife al' : 'Aktifleştir'}
                                        </button>
                                        <button
                                            type="button"
                                            onClick={() => {
                                                if (window.confirm('Bu ürünü mağazadan kaldırmak istediğinize emin misiniz?')) {
                                                    router.delete(`/satici/urunler/${product.id}`);
                                                }
                                            }}
                                            className="rounded-xl border border-red-200 bg-white px-3.5 py-2 text-xs font-bold text-red-600 transition hover:bg-red-50 cursor-pointer"
                                        >
                                            Sil
                                        </button>
                                    </div>
                                </article>
                            ))}
                        </div>
                    </div>
                ) : (
                    <div className="rounded-2xl border border-dashed border-slate-300 bg-white p-12 text-center text-slate-600">
                        Henüz ürün eklenmemiş.
                    </div>
                )}

                {products.last_page > 1 && (
                    <nav aria-label="Ürün sayfaları" className="flex flex-wrap justify-center gap-2">
                        {products.links.map((link, index) =>
                            link.url ? (
                                <Link
                                    key={`${link.label}-${index}`}
                                    href={link.url}
                                    preserveScroll
                                    className={`rounded-xl border px-3.5 py-2 text-sm font-semibold transition ${
                                        link.active
                                            ? 'border-orange-500 bg-orange-500 text-white'
                                            : 'border-slate-200 bg-white text-slate-700 hover:border-orange-300'
                                    }`}
                                >
                                    {link.label.replace('&laquo;', '«').replace('&raquo;', '»')}
                                </Link>
                            ) : null,
                        )}
                    </nav>
                )}
            </section>
        </Layout>
    );
}
