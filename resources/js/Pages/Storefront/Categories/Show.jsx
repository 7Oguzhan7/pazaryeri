import { Link, router } from '@inertiajs/react';
import Layout from '../../../Components/Layout';
import ProductCard from '../../../Components/ProductCard';
import ProductFilters from '../../../Components/ProductFilters';

const sortOptions = [
    { value: 'newest', label: 'En yeni ürünler' },
    { value: 'price_asc', label: 'En düşük fiyat' },
    { value: 'price_desc', label: 'En yüksek fiyat' },
    { value: 'rating', label: 'En çok değerlendirilen' },
];

export default function Show({ category, products, sort, filters, filterOptions }) {
    function changeSort(event) {
        const query = Object.fromEntries(new URLSearchParams(window.location.search));
        router.get(`/kategori/${category.slug}`, { ...query, sort: event.target.value }, {
            preserveScroll: true,
            preserveState: true,
            replace: true,
        });
    }

    return (
        <Layout title={category.name}>
            <section className="grid gap-6">
                {/* Kategori Başlığı & Breadcrumb */}
                <header className="rounded-2xl border border-slate-200/80 bg-white p-6 shadow-xs">
                    <div className="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
                        <div className="space-y-2">
                            <nav aria-label="Sayfa konumu" className="flex flex-wrap items-center gap-1.5 text-xs font-semibold text-slate-500">
                                <Link href="/" className="hover:text-orange-600">Ana sayfa</Link>
                                <span>/</span>
                                {category.parent && (
                                    <>
                                        <Link href={`/kategori/${category.parent.slug}`} className="hover:text-orange-600">
                                            {category.parent.name}
                                        </Link>
                                        <span>/</span>
                                    </>
                                )}
                                <span className="text-orange-600">{category.name}</span>
                            </nav>

                            <div className="flex flex-wrap items-baseline gap-3">
                                <h2 className="text-2xl font-extrabold tracking-tight text-slate-900 sm:text-3xl">
                                    {category.name}
                                </h2>
                                <span className="rounded-full bg-slate-100 px-2.5 py-0.5 text-xs font-bold text-slate-600">
                                    {products.total} ürün
                                </span>
                            </div>

                            {category.children?.length > 0 && (
                                <nav aria-label="Alt kategoriler" className="flex flex-wrap gap-2 pt-1">
                                    {category.children.map((child) => (
                                        <Link
                                            key={child.slug}
                                            href={`/kategori/${child.slug}`}
                                            prefetch
                                            className="rounded-full border border-orange-200 bg-orange-50 px-3.5 py-1 text-xs font-bold text-orange-700 transition hover:bg-orange-500 hover:text-white"
                                        >
                                            {child.name}
                                        </Link>
                                    ))}
                                </nav>
                            )}
                        </div>

                        <label className="flex items-center gap-2.5 text-sm font-semibold text-slate-700">
                            <span className="shrink-0">Sırala:</span>
                            <select
                                value={sort}
                                onChange={changeSort}
                                className="min-w-48 rounded-xl border-slate-200 bg-slate-50 py-2 pl-3 pr-8 text-sm font-medium focus:border-orange-500 focus:ring-orange-500"
                            >
                                {sortOptions.map((option) => (
                                    <option key={option.value} value={option.value}>{option.label}</option>
                                ))}
                            </select>
                        </label>
                    </div>
                </header>

                {/* Sol Filtre + Sağ Ürün Grid Düzeni */}
                <div className="grid items-start gap-6 lg:grid-cols-[17rem_1fr]">
                    <aside className="lg:sticky lg:top-28">
                        <ProductFilters
                            action={`/kategori/${category.slug}`}
                            filters={filters}
                            filterOptions={filterOptions}
                            sort={sort}
                        />
                    </aside>

                    <div className="grid gap-6">
                        {products.data.length > 0 ? (
                            <div className="grid grid-cols-2 gap-4 sm:grid-cols-3">
                                {products.data.map((product) => (
                                    <ProductCard key={product.id} product={product} />
                                ))}
                            </div>
                        ) : (
                            <div className="rounded-2xl border border-dashed border-slate-300 bg-white p-12 text-center">
                                <p className="text-lg font-bold text-slate-900">Bu kriterlere uygun stokta ürün bulunamadı</p>
                                <p className="mt-1 text-sm text-slate-500">Filtre seçeneklerini değiştirerek tekrar deneyebilirsiniz.</p>
                                <Link
                                    href={`/kategori/${category.slug}`}
                                    className="mt-4 inline-flex rounded-xl bg-orange-500 px-4 py-2 text-sm font-bold text-white hover:bg-orange-600"
                                >
                                    Filtreleri Temizle
                                </Link>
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
                                                    : 'border-slate-200 bg-white text-slate-700 hover:border-orange-300 hover:text-orange-600'
                                            }`}
                                        >
                                            {link.label.replace('&laquo;', '«').replace('&raquo;', '»')}
                                        </Link>
                                    ) : (
                                        <span
                                            key={`${link.label}-${index}`}
                                            className="rounded-xl border border-slate-200 bg-slate-100 px-3.5 py-2 text-sm text-slate-400"
                                        >
                                            {link.label.replace('&laquo;', '«').replace('&raquo;', '»')}
                                        </span>
                                    ),
                                )}
                            </nav>
                        )}
                    </div>
                </div>
            </section>
        </Layout>
    );
}
