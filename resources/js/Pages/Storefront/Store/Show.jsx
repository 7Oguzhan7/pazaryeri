import { Link } from '@inertiajs/react';
import Layout from '../../../Components/Layout';
import ProductCard from '../../../Components/ProductCard';

export default function Show({ store, products }) {
    return (
        <Layout title={store.name}>
            <section className="grid gap-8">
                <header className="relative overflow-hidden rounded-3xl bg-gradient-to-r from-slate-900 via-slate-800 to-orange-700 p-8 text-white shadow-md sm:p-10">
                    <div className="flex flex-wrap items-center justify-between gap-6">
                        <div className="flex items-center gap-4">
                            <span className="flex h-16 w-16 items-center justify-center rounded-2xl bg-orange-500 text-2xl font-extrabold text-white shadow-md">
                                {store.name.charAt(0)}
                            </span>
                            <div>
                                <div className="flex items-center gap-2">
                                    <span className="rounded-full bg-emerald-500/20 px-3 py-0.5 text-xs font-bold text-emerald-300 ring-1 ring-emerald-400/30">
                                        ✓ Onaylı TıklaAl Mağazası
                                    </span>
                                </div>
                                <h2 className="mt-1.5 text-2xl font-extrabold sm:text-3xl">{store.name}</h2>
                                <p className="mt-1 text-sm text-slate-300">
                                    Toplam {products.total} aktif ürün satışta
                                </p>
                            </div>
                        </div>
                    </div>
                </header>

                {products.data.length ? (
                    <div className="grid grid-cols-2 gap-4 sm:grid-cols-3 lg:grid-cols-4">
                        {products.data.map((product) => (
                            <ProductCard key={product.id} product={product} />
                        ))}
                    </div>
                ) : (
                    <div className="rounded-2xl border border-dashed border-slate-300 bg-white p-12 text-center text-slate-600">
                        Bu mağazada şu anda stokta ürün bulunmuyor.
                    </div>
                )}

                {products.last_page > 1 && (
                    <nav aria-label="Mağaza ürün sayfaları" className="flex flex-wrap justify-center gap-2">
                        {products.links.map((link, index) =>
                            link.url ? (
                                <Link
                                    key={`${link.label}-${index}`}
                                    href={link.url}
                                    preserveScroll
                                    className={`rounded-xl border px-3.5 py-2 text-sm font-semibold transition ${
                                        link.active
                                            ? 'border-orange-500 bg-orange-500 text-white'
                                            : 'border-slate-200 bg-white text-slate-700 hover:border-orange-300 hover:text-orange-600'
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
