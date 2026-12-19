import { Link } from '@inertiajs/react';
import AccountNav from '../../Components/AccountNav';
import Layout from '../../Components/Layout';
import ProductCard from '../../Components/ProductCard';

export default function Favorites({ favorites }) {
    return (
        <Layout title="Favorilerim">
            <section className="grid gap-6">
                <AccountNav active="favorites" />

                <header className="flex flex-wrap items-end justify-between gap-4 rounded-2xl border border-slate-200/80 bg-white p-6 shadow-xs">
                    <div>
                        <p className="text-xs font-bold uppercase tracking-wider text-rose-600">Beğendiğim Ürünler</p>
                        <h2 className="mt-1 text-2xl font-extrabold text-slate-900 sm:text-3xl">
                            Favorilerim ({favorites.total})
                        </h2>
                        <p className="mt-1 text-sm text-slate-500">
                            Kalp ikonuna tıklayarak eklediğiniz ürünleri buradan takip edebilir ve sepetinize ekleyebilirsiniz.
                        </p>
                    </div>
                </header>

                {favorites.data.length > 0 ? (
                    <div className="grid grid-cols-2 gap-4 sm:grid-cols-3 lg:grid-cols-4">
                        {favorites.data.map((product) => (
                            <ProductCard key={product.id} product={product} />
                        ))}
                    </div>
                ) : (
                    <div className="grid justify-items-center gap-4 rounded-3xl border border-dashed border-slate-300 bg-white px-6 py-16 text-center">
                        <span className="flex h-16 w-16 items-center justify-center rounded-2xl bg-rose-50 text-3xl">❤️</span>
                        <p className="text-xl font-extrabold text-slate-900">Favori listeniz henüz boş</p>
                        <p className="max-w-md text-sm text-slate-500">
                            Beğendiğiniz ürünlerin sağ üst köşesindeki kalp ikonuna dokunarak favori listenizi oluşturabilirsiniz.
                        </p>
                        <Link
                            href="/"
                            className="rounded-xl bg-orange-500 px-5 py-2.5 text-sm font-bold text-white shadow-xs transition hover:bg-orange-600"
                        >
                            Ürünleri Keşfet
                        </Link>
                    </div>
                )}

                {favorites.last_page > 1 && (
                    <nav aria-label="Favori ürün sayfaları" className="flex flex-wrap justify-center gap-2">
                        {favorites.links.map((link, index) =>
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
