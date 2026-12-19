import { Link, router } from '@inertiajs/react';
import { useEffect, useState } from 'react';
import Layout from '../../Components/Layout';
import ProductCard from '../../Components/ProductCard';
import ProductFilters from '../../Components/ProductFilters';

const categoryIcons = ['📱', '👗', '🏠', '🏋️', '✨', '🎧'];

export default function Home({
    banners = [],
    bestSellers = [],
    featuredCategories = [],
    newArrivals = [],
    search,
    searchResults = null,
    filters = {},
    filterOptions = {},
    sort = 'newest',
}) {
    const [activeBannerIndex, setActiveBannerIndex] = useState(0);
    const activeBanner = banners[activeBannerIndex];

    useEffect(() => {
        if (banners.length < 2) {
            return undefined;
        }

        const timer = window.setInterval(() => {
            setActiveBannerIndex((index) => (index + 1) % banners.length);
        }, 5500);

        return () => window.clearInterval(timer);
    }, [banners.length]);

    return (
        <Layout title="Ana sayfa">
            {searchResults ? (
                <section className="grid gap-6">
                    <div className="flex flex-wrap items-end justify-between gap-4 rounded-2xl border border-slate-200/80 bg-white p-5 shadow-xs">
                        <div>
                            <p className="text-xs font-bold uppercase tracking-wider text-orange-600">Arama Sonuçları</p>
                            <h2 className="mt-1 text-2xl font-extrabold text-slate-900">
                                “{search}” için {searchResults.total} ürün listeleniyor
                            </h2>
                        </div>
                        <label className="flex items-center gap-2.5 text-sm font-semibold text-slate-700">
                            <span>Sırala:</span>
                            <select
                                value={sort}
                                onChange={(event) => {
                                    const query = Object.fromEntries(new URLSearchParams(window.location.search));
                                    router.get('/', { ...query, sort: event.target.value }, {
                                        preserveScroll: true,
                                        preserveState: true,
                                        replace: true,
                                    });
                                }}
                                className="rounded-xl border-slate-200 bg-slate-50 py-2 pl-3 pr-8 text-sm font-medium focus:border-orange-500 focus:ring-orange-500"
                            >
                                <option value="newest">En yeni</option>
                                <option value="price_asc">En düşük fiyat</option>
                                <option value="price_desc">En yüksek fiyat</option>
                                <option value="rating">En çok değerlendirilen</option>
                            </select>
                        </label>
                    </div>

                    <div className="grid items-start gap-6 lg:grid-cols-[17rem_1fr]">
                        <aside className="lg:sticky lg:top-28">
                            <ProductFilters
                                action="/"
                                filters={filters}
                                filterOptions={filterOptions}
                                query={search}
                                sort={sort}
                                includeCategory
                            />
                        </aside>

                        <div className="grid gap-6">
                            {searchResults.data.length ? (
                                <div className="grid grid-cols-2 gap-4 sm:grid-cols-3">
                                    {searchResults.data.map((product) => (
                                        <ProductCard key={product.id} product={product} />
                                    ))}
                                </div>
                            ) : (
                                <div className="rounded-2xl border border-dashed border-slate-300 bg-white p-12 text-center">
                                    <p className="text-lg font-bold text-slate-900">Aramanızla eşleşen ürün bulunamadı</p>
                                    <p className="mt-1 text-sm text-slate-500">Farklı anahtar kelimeler deneyebilir veya filtreleri temizleyebilirsiniz.</p>
                                    <Link href="/" className="mt-4 inline-flex rounded-xl bg-orange-500 px-4 py-2 text-sm font-bold text-white hover:bg-orange-600">
                                        Ana sayfaya dön
                                    </Link>
                                </div>
                            )}

                            {searchResults.last_page > 1 && (
                                <nav aria-label="Arama sonuçları sayfaları" className="flex flex-wrap justify-center gap-2">
                                    {searchResults.links.map((link, index) =>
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
                        </div>
                    </div>
                </section>
            ) : (
                <div className="grid gap-10">
                    {/* Hero Kampanya Vitrin Alanı */}
                    <div className="grid gap-4 lg:grid-cols-[1fr_20rem]">
                        <section
                            aria-label="Kampanyalar"
                            className="relative overflow-hidden rounded-3xl bg-slate-900 text-white shadow-lg"
                        >
                            {activeBanner?.imageUrl && (
                                <img
                                    src={activeBanner.imageUrl}
                                    alt=""
                                    className="absolute inset-0 h-full w-full object-cover opacity-85 transition duration-500"
                                />
                            )}
                            <div className="relative z-10 flex min-h-80 flex-col justify-center gap-4 p-8 sm:p-12">
                                <span className="inline-flex w-fit items-center gap-1.5 rounded-full bg-orange-500/90 px-3.5 py-1 text-xs font-bold uppercase tracking-wider text-white shadow-xs">
                                    🔥 Haftanın Süper Kampanyası
                                </span>
                                <h2 className="max-w-xl text-3xl font-extrabold tracking-tight sm:text-4xl lg:text-5xl">
                                    {activeBanner?.title ?? 'Binlerce Üründe Süper Pazaryeri Fırsatları'}
                                </h2>
                                <p className="max-w-lg text-sm leading-6 text-slate-200 sm:text-base">
                                    Onaylı mağazalardan orijinal ürünler, güvenli ödeme altyapısı ve hızlı kargo avantajıyla TıklaAl’da.
                                </p>
                                <div className="mt-2 flex flex-wrap items-center gap-3">
                                    <Link
                                        href={activeBanner?.url ?? '#categories'}
                                        className="inline-flex items-center gap-2 rounded-xl bg-orange-500 px-6 py-3 text-sm font-bold text-white shadow-md shadow-orange-500/30 transition hover:bg-orange-600"
                                    >
                                        <span>{activeBanner?.url ? 'Kampanyayı Keşfet' : 'Alışverişe Başla'}</span>
                                        <span aria-hidden="true">→</span>
                                    </Link>
                                </div>
                            </div>

                            {banners.length > 1 && (
                                <div className="absolute bottom-5 right-6 z-10 flex items-center gap-2" aria-label="Kampanya seçimi">
                                    {banners.map((banner, index) => (
                                        <button
                                            key={banner.id}
                                            type="button"
                                            aria-label={`${index + 1}. kampanyayı göster`}
                                            aria-current={index === activeBannerIndex}
                                            onClick={() => setActiveBannerIndex(index)}
                                            className={`h-2.5 rounded-full transition-all cursor-pointer ${
                                                index === activeBannerIndex ? 'w-8 bg-orange-400' : 'w-2.5 bg-white/45 hover:bg-white/75'
                                            }`}
                                        />
                                    ))}
                                </div>
                            )}
                        </section>

                        {/* Yan Kampanya Kartları */}
                        <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-1">
                            <Link
                                href="/kategori/elektronik"
                                className="group flex flex-col justify-between rounded-3xl border border-orange-200/70 bg-gradient-to-br from-orange-500 to-amber-600 p-6 text-white shadow-sm transition hover:shadow-md"
                            >
                                <div>
                                    <span className="rounded-lg bg-white/20 px-2.5 py-1 text-xs font-bold">Teknoloji Fırsatları</span>
                                    <h3 className="mt-3 text-xl font-extrabold leading-snug">Telefon & Bilgisayarlarda Özel İndirimler</h3>
                                </div>
                                <span className="mt-4 inline-flex items-center gap-1 text-sm font-bold text-orange-50 group-hover:translate-x-1 transition">
                                    Hemen İncele →
                                </span>
                            </Link>

                            <Link
                                href="/satici-basvurusu"
                                className="group flex flex-col justify-between rounded-3xl border border-slate-200 bg-white p-6 shadow-xs transition hover:border-orange-300 hover:shadow-md"
                            >
                                <div>
                                    <span className="rounded-lg bg-slate-100 px-2.5 py-1 text-xs font-bold text-slate-700">Mağaza Aç</span>
                                    <h3 className="mt-3 text-xl font-extrabold leading-snug text-slate-900">
                                        Ürünlerini Milyonlarca Müşteriye Ulaştır
                                    </h3>
                                </div>
                                <span className="mt-4 inline-flex items-center gap-1 text-sm font-bold text-orange-600 group-hover:translate-x-1 transition">
                                    Satıcı Başvurusu Yap →
                                </span>
                            </Link>
                        </div>
                    </div>

                    {/* Güven Avantaj Şeridi */}
                    <section aria-label="Alışveriş avantajları" className="grid grid-cols-2 gap-3 sm:grid-cols-4">
                        {[
                            ['🚚', 'Hızlı & Güvenli Kargo', '300 TL üstü ücretsiz kargo'],
                            ['🛡️', 'Onaylı Satıcılar', 'Doğrulanmış resmi mağazalar'],
                            ['💳', 'Güvenli Ödeme', '256-bit SSL ve 3D Secure'],
                            ['↩️', 'Kolay İade Garantisi', '14 gün içinde ücretsiz iade'],
                        ].map(([icon, heading, sub]) => (
                            <div key={heading} className="flex items-center gap-3 rounded-2xl border border-slate-200/80 bg-white p-4 shadow-xs">
                                <span className="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-orange-50 text-lg">
                                    {icon}
                                </span>
                                <div className="min-w-0">
                                    <p className="truncate text-xs font-bold text-slate-900 sm:text-sm">{heading}</p>
                                    <p className="truncate text-xs text-slate-500">{sub}</p>
                                </div>
                            </div>
                        ))}
                    </section>

                    {/* Öne Çıkan Kategoriler */}
                    <section id="categories" className="grid gap-5">
                        <div className="flex items-end justify-between gap-4">
                            <div>
                                <h2 className="text-2xl font-extrabold tracking-tight text-slate-900">Öne Çıkan Kategoriler</h2>
                                <p className="mt-1 text-sm text-slate-500">En çok tercih edilen koleksiyonları keşfedin</p>
                            </div>
                        </div>

                        {featuredCategories.length ? (
                            <div className="grid grid-cols-2 gap-3.5 sm:grid-cols-3 lg:grid-cols-6">
                                {featuredCategories.map((category, idx) => (
                                    <Link
                                        key={category.id}
                                        href={`/kategori/${category.slug}`}
                                        prefetch
                                        className="group flex flex-col justify-between gap-3 rounded-2xl border border-slate-200/80 bg-white p-4 shadow-xs transition hover:-translate-y-0.5 hover:border-orange-300 hover:shadow-md"
                                    >
                                        <span className="flex h-11 w-11 items-center justify-center rounded-xl bg-orange-50 text-xl transition group-hover:bg-orange-500 group-hover:scale-105">
                                            {categoryIcons[idx % categoryIcons.length]}
                                        </span>
                                        <div>
                                            <h3 className="font-bold text-slate-900 group-hover:text-orange-600">{category.name}</h3>
                                            <p className="mt-0.5 text-xs font-medium text-slate-500">{category.active_products_count} aktif ürün</p>
                                        </div>
                                    </Link>
                                ))}
                            </div>
                        ) : (
                            <p className="rounded-2xl border border-slate-200 bg-white p-6 text-sm text-slate-600">
                                Henüz ürün bulunan kategori yok.
                            </p>
                        )}
                    </section>

                    <ProductSection
                        badge="🔥 En Popüler"
                        title="Çok satanlar"
                        subtitle="Müşterilerimizin en çok tercih ettiği favori ürünler"
                        products={bestSellers}
                        emptyMessage="Henüz tamamlanmış satış bulunmuyor."
                    />

                    <ProductSection
                        badge="✨ Vitrin"
                        title="Yeni gelenler"
                        subtitle="Mağazalara yeni eklenen güncel ürünler"
                        products={newArrivals}
                        emptyMessage="Henüz listelenecek ürün yok."
                    />
                </div>
            )}
        </Layout>
    );
}

function ProductSection({ badge, title, subtitle, products, emptyMessage }) {
    return (
        <section className="grid gap-5">
            <div className="flex flex-wrap items-end justify-between gap-2">
                <div>
                    <span className="text-xs font-extrabold uppercase tracking-wider text-orange-600">{badge}</span>
                    <h2 className="mt-0.5 text-2xl font-extrabold tracking-tight text-slate-900">{title}</h2>
                    {subtitle && <p className="mt-0.5 text-sm text-slate-500">{subtitle}</p>}
                </div>
            </div>

            {products.length ? (
                <div className="grid grid-cols-2 gap-4 sm:grid-cols-3 lg:grid-cols-4">
                    {products.map((product) => (
                        <ProductCard key={product.id} product={product} />
                    ))}
                </div>
            ) : (
                <p className="rounded-2xl border border-slate-200 bg-white p-6 text-sm text-slate-600">{emptyMessage}</p>
            )}
        </section>
    );
}
