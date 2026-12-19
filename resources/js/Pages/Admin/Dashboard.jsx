import { Link, router } from '@inertiajs/react';
import AdminNav from '../../Components/AdminNav';
import Layout from '../../Components/Layout';

const currency = new Intl.NumberFormat('tr-TR', {
    style: 'currency',
    currency: 'TRY',
});

export default function Dashboard({
    stats = {},
    topProducts = [],
    last30DaysSales = [],
    maxDailyRevenue = '0.00',
}) {
    const maxRev = Math.max(Number(maxDailyRevenue || 0), 1);

    return (
        <Layout title="Yönetim Paneli ve Raporlar">
            <section className="grid gap-6">
                <AdminNav active="dashboard" />

                <header className="flex flex-wrap items-center justify-between gap-4 rounded-3xl bg-gradient-to-r from-slate-900 via-slate-800 to-slate-900 p-7 text-white shadow-md">
                    <div>
                        <span className="rounded-full bg-orange-500/20 px-3 py-1 text-xs font-bold text-orange-300">
                            TıklaAl Yönetim & Finansal Analitik Merkezi
                        </span>
                        <h2 className="mt-2 text-2xl font-extrabold sm:text-3xl">
                            Platform Raporları ve Genel Bakış
                        </h2>
                        <p className="mt-1 text-sm text-slate-300">
                            Ödenmiş sipariş cirosu, kategori bazlı komisyon gelirleri, son 30 gün satış grafiği ve en çok satan ürünler.
                        </p>
                    </div>

                    <div className="flex flex-wrap items-center gap-2.5">
                        <a
                            href="/admin/orders/export"
                            className="inline-flex items-center gap-2 rounded-xl bg-emerald-600 px-4 py-2.5 text-xs font-extrabold text-white shadow-sm transition hover:bg-emerald-700"
                        >
                            <span>📥 Siparişleri Excel / CSV İndir</span>
                        </a>
                        <button
                            type="button"
                            onClick={() => router.post('/admin/reports/queue', {}, { preserveScroll: true })}
                            className="inline-flex items-center gap-2 rounded-xl bg-indigo-600 px-4 py-2.5 text-xs font-extrabold text-white shadow-sm transition hover:bg-indigo-700"
                        >
                            <span>⚡ Kuyruktan Rapor Üret (Queue)</span>
                        </button>
                        {(stats.pendingApplications ?? 0) > 0 && (
                            <Link
                                href="/admin/sellers?durum=beklemede"
                                className="inline-flex items-center gap-2 rounded-xl bg-amber-400 px-4 py-2.5 text-xs font-extrabold text-slate-900 transition hover:bg-amber-300"
                            >
                                <span>Bekleyen Satıcı Başvurusu: {stats.pendingApplications}</span>
                            </Link>
                        )}
                    </div>
                </header>

                {/* Finansal & Operasyonel KPI Kartları */}
                <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                    <div className="rounded-2xl border border-emerald-200 bg-emerald-50/50 p-5 shadow-xs">
                        <div className="flex items-center justify-between">
                            <span className="text-xs font-extrabold uppercase tracking-wider text-emerald-800">
                                Toplam Ciro (Ödenmiş)
                            </span>
                            <span className="flex h-9 w-9 items-center justify-center rounded-xl bg-emerald-600 text-base text-white">
                                💰
                            </span>
                        </div>
                        <p className="mt-3 text-2xl font-extrabold text-slate-900">
                            {currency.format(Number(stats.totalRevenue ?? 0))}
                        </p>
                        <p className="mt-1 text-xs font-semibold text-emerald-800">
                            {stats.paidOrdersCount ?? 0} ödenmiş sipariş toplamı ile birebir
                        </p>
                    </div>

                    <div className="rounded-2xl border border-orange-200 bg-orange-50/40 p-5 shadow-xs">
                        <div className="flex items-center justify-between">
                            <span className="text-xs font-extrabold uppercase tracking-wider text-orange-800">
                                Bugünkü Günlük Ciro
                            </span>
                            <span className="flex h-9 w-9 items-center justify-center rounded-xl bg-orange-500 text-base text-white">
                                📈
                            </span>
                        </div>
                        <p className="mt-3 text-2xl font-extrabold text-slate-900">
                            {currency.format(Number(stats.todayRevenue ?? 0))}
                        </p>
                        <p className="mt-1 text-xs font-semibold text-orange-700">
                            Bugün {stats.todayOrdersCount ?? 0} yeni sipariş
                        </p>
                    </div>

                    <div className="rounded-2xl border border-indigo-200 bg-indigo-50/40 p-5 shadow-xs">
                        <div className="flex items-center justify-between">
                            <span className="text-xs font-extrabold uppercase tracking-wider text-indigo-800">
                                Platform Komisyon Geliri
                            </span>
                            <span className="flex h-9 w-9 items-center justify-center rounded-xl bg-indigo-600 text-base text-white">
                                🏦
                            </span>
                        </div>
                        <p className="mt-3 text-2xl font-extrabold text-slate-900">
                            {currency.format(Number(stats.totalCommission ?? 0))}
                        </p>
                        <p className="mt-1 text-xs font-semibold text-indigo-700">
                            Kategori bazlı net komisyon kazancı
                        </p>
                    </div>

                    <div className="rounded-2xl border border-slate-200/80 bg-white p-5 shadow-xs">
                        <div className="flex items-center justify-between">
                            <span className="text-xs font-extrabold uppercase tracking-wider text-slate-500">
                                Yeni Üye & Toplam Kullanıcı
                            </span>
                            <span className="flex h-9 w-9 items-center justify-center rounded-xl bg-slate-100 text-base">
                                👥
                            </span>
                        </div>
                        <p className="mt-3 text-2xl font-extrabold text-slate-900">
                            +{stats.todayNewUsers ?? 0} Bugün
                        </p>
                        <p className="mt-1 text-xs font-semibold text-slate-500">
                            Son 7 gün: +{stats.last7DaysNewUsers ?? 0} · Toplam: {stats.totalUsers ?? 0} üye
                        </p>
                    </div>
                </div>

                {/* Hızlı Modül Kartları */}
                <div className="grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-6">
                    {[
                        ['Onaylı Satıcılar', stats.approvedSellers ?? 0, '/admin/sellers'],
                        ['Kategoriler', stats.totalCategories ?? 0, '/admin/categories'],
                        ['Markalar', stats.totalBrands ?? 0, '/admin/brands'],
                        ['Aktif Ürünler', stats.activeProducts ?? 0, '/admin/products'],
                        ['Kuponlar', stats.totalCoupons ?? 0, '/admin/coupons'],
                        ['Bekleyen Yorum', stats.pendingReviews ?? 0, '/admin/reviews'],
                    ].map(([label, count, href]) => (
                        <Link
                            key={label}
                            href={href}
                            className="rounded-2xl border border-slate-200/80 bg-white px-4 py-3.5 shadow-2xs transition hover:border-orange-300 hover:shadow-xs"
                        >
                            <span className="block text-[11px] font-bold uppercase tracking-wider text-slate-400">
                                {label}
                            </span>
                            <span className="mt-1 block text-xl font-extrabold text-slate-900">{count}</span>
                        </Link>
                    ))}
                </div>

                {/* Son 30 Günün Satış Grafiği */}
                <section className="rounded-3xl border border-slate-200/80 bg-white p-6 shadow-xs">
                    <div className="flex flex-wrap items-center justify-between gap-3">
                        <div>
                            <h3 className="text-lg font-extrabold text-slate-900">
                                📊 Son 30 Günün Satış Grafiği
                            </h3>
                            <p className="text-xs text-slate-500">
                                Günlük ödenmiş sipariş cirosu ve sipariş adedi dağılımı (detay için sütunların üzerine gelin)
                            </p>
                        </div>
                        <span className="rounded-xl bg-slate-100 px-3 py-1 text-xs font-bold text-slate-700">
                            Zirve Gün: {currency.format(Number(maxDailyRevenue ?? 0))}
                        </span>
                    </div>

                    <div className="mt-6 flex h-52 items-end gap-1.5 border-b border-slate-200 pb-2 pt-6 sm:gap-2">
                        {last30DaysSales.map((day, idx) => {
                            const rev = Number(day.revenue || 0);
                            const heightPercent = rev > 0 ? Math.max(10, Math.round((rev / maxRev) * 100)) : 3;
                            const showLabel = idx % 5 === 0 || idx === last30DaysSales.length - 1;

                            return (
                                <div
                                    key={day.date}
                                    className="group relative flex h-full flex-1 flex-col items-center justify-end"
                                    title={`${day.date}: ${currency.format(rev)} (${day.orderCount} sipariş)`}
                                >
                                    <div className="pointer-events-none absolute -top-9 z-20 hidden whitespace-nowrap rounded-lg bg-slate-900 px-2.5 py-1 text-[10px] font-bold text-white shadow-md group-hover:block">
                                        {day.label}: {currency.format(rev)} ({day.orderCount} sipariş)
                                    </div>
                                    <div
                                        style={{ height: `${heightPercent}%` }}
                                        className={`w-full rounded-t-md transition-all ${
                                            rev > 0
                                                ? 'bg-gradient-to-t from-orange-600 to-amber-400 group-hover:from-slate-900 group-hover:to-slate-700'
                                                : 'bg-slate-100 group-hover:bg-slate-300'
                                        }`}
                                    />
                                    <span className="mt-1.5 h-3 text-[9px] font-bold text-slate-400">
                                        {showLabel ? day.label : ''}
                                    </span>
                                </div>
                            );
                        })}
                    </div>
                </section>

                {/* En Çok Satan 10 Ürün Tablosu */}
                <section className="overflow-hidden rounded-3xl border border-slate-200/80 bg-white shadow-xs">
                    <div className="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 px-6 py-5">
                        <div>
                            <h3 className="text-lg font-extrabold text-slate-900">
                                🏆 En Çok Satan 10 Ürün
                            </h3>
                            <p className="text-xs text-slate-500">
                                Ödenmiş ve aktif siparişlerde en yüksek satış adedine ulaşan ürünler
                            </p>
                        </div>
                        <Link href="/admin/products" className="text-xs font-extrabold text-orange-600 hover:underline">
                            Tüm Ürünleri Yönet →
                        </Link>
                    </div>

                    {topProducts.length > 0 ? (
                        <div className="overflow-x-auto">
                            <table className="min-w-full divide-y divide-slate-200 text-sm">
                                <thead className="bg-slate-50 text-left text-xs font-extrabold uppercase tracking-wider text-slate-600">
                                    <tr>
                                        <th className="px-5 py-3">#</th>
                                        <th className="px-5 py-3">Ürün</th>
                                        <th className="px-5 py-3">Satıcı Mağaza</th>
                                        <th className="px-5 py-3">Kategori (Komisyon)</th>
                                        <th className="px-5 py-3 text-right">Satılan Adet</th>
                                        <th className="px-5 py-3 text-right">Brüt Satış</th>
                                    </tr>
                                </thead>
                                <tbody className="divide-y divide-slate-100">
                                    {topProducts.map((item, index) => (
                                        <tr key={`${item.productId ?? item.productName}-${index}`} className="hover:bg-slate-50/70">
                                            <td className="px-5 py-3.5 font-extrabold text-orange-600">
                                                #{index + 1}
                                            </td>
                                            <td className="px-5 py-3.5 font-bold text-slate-900">
                                                {item.productSlug ? (
                                                    <Link href={`/urun/${item.productSlug}`} className="hover:text-orange-600">
                                                        {item.productName}
                                                    </Link>
                                                ) : (
                                                    item.productName
                                                )}
                                            </td>
                                            <td className="px-5 py-3.5 text-slate-600">{item.sellerName}</td>
                                            <td className="px-5 py-3.5 text-slate-600">
                                                {item.categoryName}{' '}
                                                <span className="rounded-md bg-slate-100 px-1.5 py-0.5 text-xs font-bold text-slate-700">
                                                    %{item.commissionRate}
                                                </span>
                                            </td>
                                            <td className="px-5 py-3.5 text-right font-extrabold text-slate-900">
                                                {item.soldUnits} adet
                                            </td>
                                            <td className="px-5 py-3.5 text-right font-extrabold text-emerald-700">
                                                {currency.format(Number(item.grossSales))}
                                            </td>
                                        </tr>
                                    ))}
                                </tbody>
                            </table>
                        </div>
                    ) : (
                        <p className="px-6 py-12 text-center text-sm text-slate-500">
                            Henüz tamamlanmış sipariş bulunmadığı için çok satanlar raporu boş.
                        </p>
                    )}
                </section>
            </section>
        </Layout>
    );
}
