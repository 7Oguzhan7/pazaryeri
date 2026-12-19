import { Link } from '@inertiajs/react';
import AccountNav from '../../../Components/AccountNav';
import Layout from '../../../Components/Layout';

const currency = new Intl.NumberFormat('tr-TR', {
    style: 'currency',
    currency: 'TRY',
});

const subOrderStatusMeta = {
    onay_bekliyor: { label: 'Onay Bekliyor', className: 'bg-amber-100 text-amber-800' },
    hazirlaniyor: { label: 'Hazırlanıyor', className: 'bg-sky-100 text-sky-800' },
    kargoya_verildi: { label: 'Kargoya Verildi', className: 'bg-indigo-100 text-indigo-800' },
    teslim_edildi: { label: 'Teslim Edildi', className: 'bg-emerald-100 text-emerald-800' },
    iptal: { label: 'İptal Edildi', className: 'bg-rose-100 text-rose-800' },
    iade: { label: 'İade Edildi', className: 'bg-purple-100 text-purple-800' },
};

const paymentStatusMeta = {
    odendi: { label: 'Ödendi', className: 'bg-emerald-100 text-emerald-800' },
    bekliyor: { label: 'Ödeme Bekliyor', className: 'bg-amber-100 text-amber-800' },
    basarisiz: { label: 'Başarısız', className: 'bg-rose-100 text-rose-800' },
    iade_edildi: { label: 'İade Edildi', className: 'bg-slate-200 text-slate-700' },
};

export default function Index({ orders }) {
    const list = orders?.data ?? [];
    const links = orders?.links ?? [];

    return (
        <Layout title="Siparişlerim">
            <section className="grid gap-6">
                <AccountNav active="orders" />

                <header className="flex flex-wrap items-end justify-between gap-3">
                    <div>
                        <h2 className="text-2xl font-extrabold text-slate-900 sm:text-3xl">Siparişlerim</h2>
                        <p className="mt-1 text-sm text-slate-500">
                            Oluşturduğunuz tüm siparişleri ve satıcı mağaza bazlı alt sipariş paketlerinizi buradan takip edebilirsiniz.
                        </p>
                    </div>
                    <Link href="/" className="text-sm font-bold text-orange-600 hover:underline">
                        ← Alışverişe Devam Et
                    </Link>
                </header>

                {list.length > 0 ? (
                    <div className="grid gap-4">
                        {list.map((order) => {
                            const payMeta = paymentStatusMeta[order.paymentStatus] ?? {
                                label: order.paymentStatus,
                                className: 'bg-slate-100 text-slate-700',
                            };

                            return (
                                <article
                                    key={order.id}
                                    className="overflow-hidden rounded-3xl border border-slate-200/80 bg-white shadow-xs transition hover:border-orange-200"
                                >
                                    {/* Üst Sipariş Özeti Barı */}
                                    <div className="flex flex-wrap items-center justify-between gap-4 border-b border-slate-100 bg-slate-50/80 px-6 py-4">
                                        <div className="flex flex-wrap items-center gap-6 text-xs">
                                            <div>
                                                <span className="block font-semibold uppercase tracking-wider text-slate-400">
                                                    Sipariş No
                                                </span>
                                                <span className="font-mono text-sm font-extrabold text-slate-900">
                                                    #{order.orderNumber}
                                                </span>
                                            </div>

                                            <div>
                                                <span className="block font-semibold uppercase tracking-wider text-slate-400">
                                                    Sipariş Tarihi
                                                </span>
                                                <span className="font-bold text-slate-700">{order.createdAt}</span>
                                            </div>

                                            {(order.city || order.district) && (
                                                <div>
                                                    <span className="block font-semibold uppercase tracking-wider text-slate-400">
                                                        Teslimat Bölgesi
                                                    </span>
                                                    <span className="font-bold text-slate-700">
                                                        {order.district} / {order.city}
                                                    </span>
                                                </div>
                                            )}

                                            <div>
                                                <span className="block font-semibold uppercase tracking-wider text-slate-400">
                                                    Toplam Tutar
                                                </span>
                                                <span className="text-sm font-extrabold text-orange-600">
                                                    {currency.format(Number(order.total))}
                                                </span>
                                            </div>
                                        </div>

                                        <div className="flex items-center gap-3">
                                            <span className={`rounded-full px-3 py-1 text-xs font-extrabold ${payMeta.className}`}>
                                                {payMeta.label}
                                            </span>
                                            <Link
                                                href={`/hesabim/siparisler/${order.orderNumber}`}
                                                prefetch
                                                className="rounded-xl bg-orange-500 px-4 py-2 text-xs font-extrabold text-white shadow-2xs transition hover:bg-orange-600"
                                            >
                                                Sipariş Detayı →
                                            </Link>
                                        </div>
                                    </div>

                                    {/* Alt Sipariş (Mağaza Paketleri) Rozetleri */}
                                    <div className="flex flex-wrap items-center justify-between gap-3 px-6 py-4">
                                        <div className="flex flex-wrap items-center gap-2">
                                            <span className="text-xs font-bold text-slate-500">
                                                {order.subOrderCount} Mağaza Paketi ({order.itemCount} Ürün):
                                            </span>
                                            {order.stores?.map((store) => {
                                                const statusInfo = subOrderStatusMeta[store.status] ?? {
                                                    label: store.status,
                                                    className: 'bg-slate-100 text-slate-700',
                                                };
                                                return (
                                                    <span
                                                        key={store.subOrderNumber}
                                                        className="inline-flex items-center gap-1.5 rounded-xl border border-slate-200 bg-slate-50 px-3 py-1.5 text-xs"
                                                    >
                                                        <strong className="font-bold text-slate-800">
                                                            {store.sellerName}
                                                        </strong>
                                                        <span className={`rounded-full px-2 py-0.5 text-[11px] font-bold ${statusInfo.className}`}>
                                                            {statusInfo.label}
                                                        </span>
                                                    </span>
                                                );
                                            })}
                                        </div>
                                    </div>
                                </article>
                            );
                        })}

                        {links.length > 3 && (
                            <nav aria-label="Sayfalama" className="flex flex-wrap justify-center gap-1.5 pt-2">
                                {links.map((link, idx) =>
                                    link.url ? (
                                        <Link
                                            key={idx}
                                            href={link.url}
                                            className={`rounded-xl px-3.5 py-2 text-xs font-bold transition ${
                                                link.active
                                                    ? 'bg-orange-500 text-white'
                                                    : 'border border-slate-200 bg-white text-slate-700 hover:border-orange-300'
                                            }`}
                                            dangerouslySetInnerHTML={{ __html: link.label }}
                                        />
                                    ) : (
                                        <span
                                            key={idx}
                                            className="rounded-xl px-3.5 py-2 text-xs font-semibold text-slate-400"
                                            dangerouslySetInnerHTML={{ __html: link.label }}
                                        />
                                    ),
                                )}
                            </nav>
                        )}
                    </div>
                ) : (
                    <div className="grid justify-items-center gap-4 rounded-3xl border border-dashed border-slate-300 bg-white px-6 py-16 text-center">
                        <span className="flex h-16 w-16 items-center justify-center rounded-2xl bg-orange-50 text-3xl">
                            📦
                        </span>
                        <p className="text-xl font-extrabold text-slate-900">Henüz siparişiniz bulunmuyor</p>
                        <p className="max-w-md text-sm text-slate-500">
                            Beğendiğiniz ürünleri sepetinize ekleyip güvenli 3D Secure adımıyla ilk siparişinizi oluşturabilirsiniz.
                        </p>
                        <Link
                            href="/"
                            className="rounded-xl bg-orange-500 px-5 py-2.5 text-sm font-bold text-white shadow-xs transition hover:bg-orange-600"
                        >
                            Alışverişe Başla
                        </Link>
                    </div>
                )}
            </section>
        </Layout>
    );
}
