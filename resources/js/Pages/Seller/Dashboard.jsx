import { Link } from '@inertiajs/react';
import Layout from '../../Components/Layout';

const currency = new Intl.NumberFormat('tr-TR', {
    style: 'currency',
    currency: 'TRY',
});

export default function Dashboard({
    storeName = 'Mağazam',
    commissionRate,
    stats = {},
    financials = {},
    monthlyPayouts = [],
    products = [],
    storeUrl,
}) {
    return (
        <Layout title="Satıcı paneli">
            <section className="grid gap-6">
                <header className="flex flex-wrap items-center justify-between gap-4 rounded-3xl bg-gradient-to-r from-slate-900 via-slate-800 to-emerald-800 p-7 text-white shadow-md">
                    <div>
                        <span className="rounded-full bg-emerald-400/20 px-3 py-1 text-xs font-bold text-emerald-300">
                            Satıcı Yönetim Merkezi {commissionRate ? `· %${commissionRate} Komisyon` : ''}
                        </span>
                        <h2 className="mt-2 text-2xl font-extrabold sm:text-3xl">{storeName}</h2>
                        <p className="mt-1 text-sm text-slate-300">
                            Ürünlerinizi, varyant fiyatlarını, stok adetlerini ve görselleri tek ekrandan yönetin.
                        </p>
                    </div>
                    <div className="flex flex-wrap gap-2.5">
                        <Link
                            href="/satici/siparisler"
                            className="inline-flex items-center gap-2 rounded-xl bg-orange-500 px-4 py-2.5 text-sm font-bold text-white shadow-sm transition hover:bg-orange-600"
                        >
                            <span>📦 Siparişler & Kargo</span>
                            {(stats.pendingSubOrders ?? 0) > 0 && (
                                <span className="rounded-full bg-white px-2 py-0.5 text-xs font-extrabold text-orange-700">
                                    {stats.pendingSubOrders}
                                </span>
                            )}
                        </Link>
                        <Link
                            href="/satici/iadeler"
                            className="inline-flex items-center gap-2 rounded-xl bg-white/15 px-4 py-2.5 text-sm font-bold text-white backdrop-blur-xs transition hover:bg-white/25"
                        >
                            <span>↩ İade Talepleri</span>
                            {(stats.pendingReturns ?? 0) > 0 && (
                                <span className="rounded-full bg-amber-400 px-2 py-0.5 text-xs font-extrabold text-slate-900">
                                    {stats.pendingReturns}
                                </span>
                            )}
                        </Link>
                        <Link
                            href="/satici/sorular"
                            className="inline-flex items-center gap-2 rounded-xl bg-white/15 px-4 py-2.5 text-sm font-bold text-white backdrop-blur-xs transition hover:bg-white/25"
                        >
                            <span>💬 Müşteri Soruları</span>
                        </Link>
                        <Link
                            href="/satici/urunler/create"
                            className="rounded-xl bg-white/10 px-4 py-2.5 text-sm font-bold text-white backdrop-blur-xs transition hover:bg-white/20"
                        >
                            + Yeni ürün ekle
                        </Link>
                        <Link
                            href="/satici/urunler"
                            className="rounded-xl bg-white/10 px-4 py-2.5 text-sm font-bold text-white backdrop-blur-xs transition hover:bg-white/20"
                        >
                            Tüm ürünleri yönet
                        </Link>
                        <Link
                            href={storeUrl}
                            className="rounded-xl border border-white/25 px-4 py-2.5 text-sm font-bold text-white transition hover:bg-white/10"
                        >
                            Mağazamı görüntüle ↗
                        </Link>
                    </div>
                </header>

                {/* Finansal Ciro, Komisyon Kesintisi ve Net Kazanç Kartları */}
                <div className="grid gap-4 sm:grid-cols-3">
                    <div className="rounded-2xl border border-slate-200/80 bg-white p-5 shadow-xs">
                        <span className="text-xs font-extrabold uppercase tracking-wider text-slate-500">
                            Mağaza Brüt Cirosu
                        </span>
                        <p className="mt-2 text-2xl font-extrabold text-slate-900">
                            {currency.format(Number(financials.grossRevenue ?? 0))}
                        </p>
                        <p className="mt-1 text-xs text-slate-500">
                            {financials.activeSubOrderCount ?? 0} tamamlanan / aktif alt sipariş
                        </p>
                    </div>

                    <div className="rounded-2xl border border-indigo-200 bg-indigo-50/40 p-5 shadow-xs">
                        <span className="text-xs font-extrabold uppercase tracking-wider text-indigo-800">
                            Platform Komisyon Kesintisi
                        </span>
                        <p className="mt-2 text-2xl font-extrabold text-indigo-700">
                            −{currency.format(Number(financials.commissionTotal ?? 0))}
                        </p>
                        <p className="mt-1 text-xs font-medium text-indigo-700">
                            Satılan ürünlerin kategori komisyon oranlarına göre
                        </p>
                    </div>

                    <div className="rounded-2xl border border-emerald-200 bg-emerald-50/50 p-5 shadow-xs">
                        <span className="text-xs font-extrabold uppercase tracking-wider text-emerald-800">
                            Net Mağaza Kazancım
                        </span>
                        <p className="mt-2 text-2xl font-extrabold text-emerald-700">
                            {currency.format(Number(financials.netEarnings ?? 0))}
                        </p>
                        <p className="mt-1 text-xs font-semibold text-emerald-800">
                            Komisyon düşüldükten sonraki net hakediş
                        </p>
                    </div>
                </div>

                {/* İstatistik Kartları */}
                <div className="grid grid-cols-2 gap-4 lg:grid-cols-3">
                    {[
                        ['Gelen Alt Siparişler', stats.totalSubOrders ?? 0, '🧾', 'bg-indigo-50 text-indigo-700', '/satici/siparisler'],
                        ['Kargo Bekleyen Paket', stats.pendingSubOrders ?? 0, '🚚', 'bg-orange-50 text-orange-700', '/satici/siparisler'],
                        ['Bekleyen İade Talebi', stats.pendingReturns ?? 0, '↩', 'bg-purple-50 text-purple-700', '/satici/iadeler'],
                        ['Toplam Ürün', stats.totalProducts ?? products.length, '📦', 'bg-slate-100 text-slate-800', '/satici/urunler'],
                        ['Yayındaki Ürünler', stats.activeProducts ?? 0, '✅', 'bg-emerald-50 text-emerald-700', '/satici/urunler'],
                        ['Toplam Varyant Stoğu', stats.totalStock ?? 0, '📊', 'bg-amber-50 text-amber-700', '/satici/urunler'],
                    ].map(([label, value, icon, tone, href]) => (
                        <Link
                            key={label}
                            href={href}
                            className="rounded-2xl border border-slate-200/80 bg-white p-5 shadow-xs transition hover:border-orange-300 hover:shadow-sm"
                        >
                            <div className="flex items-center justify-between">
                                <span className="text-xs font-bold uppercase tracking-wider text-slate-500">{label}</span>
                                <span className={`flex h-9 w-9 items-center justify-center rounded-xl text-base ${tone}`}>{icon}</span>
                            </div>
                            <p className="mt-3 text-3xl font-extrabold text-slate-900">{value}</p>
                        </Link>
                    ))}
                </div>

                {/* Aylık Hakediş Listesi */}
                <div className="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-xs">
                    <div className="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 px-6 py-5">
                        <div>
                            <h3 className="text-lg font-extrabold text-slate-900">💰 Aylık Hakediş Listesi</h3>
                            <p className="text-xs text-slate-500">
                                Dönem bazlı brüt satış, platform komisyon kesintisi ve net hakediş dökümünüz
                            </p>
                        </div>
                    </div>

                    {monthlyPayouts.length > 0 ? (
                        <div className="overflow-x-auto">
                            <table className="min-w-full divide-y divide-slate-200 text-sm">
                                <thead className="bg-slate-50 text-left text-xs font-extrabold uppercase tracking-wider text-slate-600">
                                    <tr>
                                        <th className="px-5 py-3">Dönem</th>
                                        <th className="px-5 py-3 text-right">Alt Sipariş</th>
                                        <th className="px-5 py-3 text-right">Brüt Satış</th>
                                        <th className="px-5 py-3 text-right">Komisyon Kesintisi</th>
                                        <th className="px-5 py-3 text-right">Net Kazanç</th>
                                        <th className="px-5 py-3 text-right">Ödeme Durumu</th>
                                    </tr>
                                </thead>
                                <tbody className="divide-y divide-slate-100">
                                    {monthlyPayouts.map((row) => (
                                        <tr key={row.period} className="hover:bg-slate-50/70">
                                            <td className="px-5 py-3.5 font-mono font-extrabold text-slate-900">
                                                {row.period}
                                            </td>
                                            <td className="px-5 py-3.5 text-right font-bold text-slate-700">
                                                {row.subOrderCount}
                                            </td>
                                            <td className="px-5 py-3.5 text-right font-bold text-slate-900">
                                                {currency.format(Number(row.gross))}
                                            </td>
                                            <td className="px-5 py-3.5 text-right font-bold text-indigo-700">
                                                −{currency.format(Number(row.commission))}
                                            </td>
                                            <td className="px-5 py-3.5 text-right font-extrabold text-emerald-700">
                                                {currency.format(Number(row.net))}
                                            </td>
                                            <td className="px-5 py-3.5 text-right">
                                                {row.isPaid ? (
                                                    <span className="rounded-full bg-emerald-100 px-2.5 py-0.5 text-xs font-extrabold text-emerald-800">
                                                        Ödendi ({row.paidAt})
                                                    </span>
                                                ) : (
                                                    <span className="rounded-full bg-amber-100 px-2.5 py-0.5 text-xs font-extrabold text-amber-800">
                                                        Dönem Sonu Ödenecek
                                                    </span>
                                                )}
                                            </td>
                                        </tr>
                                    ))}
                                </tbody>
                            </table>
                        </div>
                    ) : (
                        <p className="px-6 py-8 text-center text-sm text-slate-500">
                            Henüz tamamlanmış satış bulunmadığı için aylık hakediş kaydı oluşmadı.
                        </p>
                    )}
                </div>

                {/* Son Eklenen Ürünler */}
                <div className="rounded-2xl border border-slate-200/80 bg-white p-6 shadow-xs">
                    <div className="mb-4 flex items-center justify-between">
                        <h3 className="text-lg font-extrabold text-slate-900">Son Eklenen Ürünlerim</h3>
                        <Link href="/satici/urunler" className="text-sm font-bold text-orange-600 hover:underline">
                            Tümünü Gör →
                        </Link>
                    </div>

                    {products.length > 0 ? (
                        <div className="divide-y divide-slate-100">
                            {products.map((product) => (
                                <article key={product.id} className="flex flex-wrap items-center justify-between gap-4 py-4 first:pt-0 last:pb-0">
                                    <div className="space-y-1">
                                        <div className="flex items-center gap-2">
                                            <h4 className="font-bold text-slate-900">{product.name}</h4>
                                            <span
                                                className={`rounded-full px-2.5 py-0.5 text-xs font-bold ${
                                                    product.status === 'aktif'
                                                        ? 'bg-emerald-100 text-emerald-800'
                                                        : 'bg-slate-100 text-slate-600'
                                                }`}
                                            >
                                                {product.status === 'aktif' ? 'Aktif' : 'Pasif'}
                                            </span>
                                        </div>
                                        <p className="text-xs text-slate-500">
                                            {product.categoryName}
                                            {product.stock !== undefined ? ` · Toplam ${product.stock} adet stok` : ''}
                                        </p>
                                    </div>
                                    <div className="flex flex-wrap gap-2">
                                        <Link
                                            href={`/satici/urunler/${product.id}/edit`}
                                            className="rounded-xl border border-slate-200 px-3.5 py-2 text-xs font-bold text-slate-700 transition hover:border-orange-300 hover:text-orange-600"
                                        >
                                            Ürünü düzenle
                                        </Link>
                                        {product.status === 'aktif' && (
                                            <Link
                                                href={`/urun/${product.slug}#product-images`}
                                                className="rounded-xl bg-orange-50 px-3.5 py-2 text-xs font-bold text-orange-700 transition hover:bg-orange-100"
                                            >
                                                Görselleri yönet
                                            </Link>
                                        )}
                                    </div>
                                </article>
                            ))}
                        </div>
                    ) : (
                        <p className="py-6 text-center text-sm text-slate-500">Henüz mağazanıza ürün eklenmemiş.</p>
                    )}
                </div>
            </section>
        </Layout>
    );
}
