import { Link } from '@inertiajs/react';
import AdminNav from '../../../Components/AdminNav';
import Layout from '../../../Components/Layout';

const currency = new Intl.NumberFormat('tr-TR', {
    style: 'currency',
    currency: 'TRY',
});

export default function Show({ order }) {
    const address = order.address ?? {};

    return (
        <Layout title={`Yönetim · Sipariş #${order.orderNumber}`}>
            <section className="grid gap-6">
                <AdminNav active="orders" />

                <div className="flex flex-wrap items-center justify-between gap-4 rounded-2xl border border-slate-200/80 bg-white p-6 shadow-xs">
                    <div>
                        <Link href="/admin/orders" className="text-xs font-bold text-orange-600 hover:underline">
                            ← Tüm siparişlere dön
                        </Link>
                        <h2 className="mt-1 font-mono text-2xl font-extrabold text-slate-900">
                            Sipariş #{order.orderNumber}
                        </h2>
                        <p className="text-xs text-slate-500">
                            Müşteri: <strong>{order.customerName}</strong> ({order.customerEmail}) · {order.createdAt}
                        </p>
                    </div>

                    <div className="text-right">
                        <span className="block text-xs font-bold uppercase text-slate-400">Genel Toplam</span>
                        <span className="text-2xl font-extrabold text-emerald-700">
                            {currency.format(Number(order.total))}
                        </span>
                    </div>
                </div>

                <div className="grid gap-5 lg:grid-cols-2">
                    <div className="rounded-2xl border border-slate-200/80 bg-white p-5 text-sm">
                        <h3 className="font-extrabold text-slate-900">Teslimat Adresi (Snapshot)</h3>
                        <p className="mt-2 font-bold text-slate-800">
                            {address.title} ({address.district} / {address.city})
                        </p>
                        <p className="mt-1 text-slate-600">{address.full_address}</p>
                    </div>

                    <div className="grid gap-2 rounded-2xl border border-slate-200/80 bg-white p-5 text-sm">
                        <h3 className="font-extrabold text-slate-900">Finansal Özet</h3>
                        <div className="flex justify-between text-slate-600">
                            <span>Ara Toplam</span>
                            <strong>{currency.format(Number(order.subtotal))}</strong>
                        </div>
                        <div className="flex justify-between text-slate-600">
                            <span>Kargo</span>
                            <strong>{currency.format(Number(order.shipping))}</strong>
                        </div>
                        <div className="flex justify-between text-emerald-700">
                            <span>Kupon İndirimi {order.couponCode ? `(${order.couponCode})` : ''}</span>
                            <strong>−{currency.format(Number(order.discount))}</strong>
                        </div>
                    </div>
                </div>

                <div className="grid gap-4">
                    <h3 className="text-lg font-extrabold text-slate-900">
                        Mağaza Alt Siparişleri ve Komisyon Dağılımı ({order.subOrders.length})
                    </h3>

                    {order.subOrders.map((sub) => (
                        <section key={sub.id} className="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-xs">
                            <div className="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 bg-slate-50 px-5 py-3.5 text-xs">
                                <div>
                                    <span className="font-mono font-extrabold text-slate-900">#{sub.subOrderNumber}</span>
                                    <span className="mx-2 text-slate-300">·</span>
                                    <strong className="text-slate-800">{sub.sellerName}</strong>
                                </div>
                                <div className="flex flex-wrap items-center gap-3">
                                    <span>Brüt: <strong>{currency.format(Number(sub.subtotal))}</strong></span>
                                    <span className="text-indigo-700">
                                        Komisyon: <strong>{currency.format(Number(sub.commissionAmount))}</strong>
                                    </span>
                                    <span className="text-emerald-700">
                                        Satıcı Net: <strong>{currency.format(Number(sub.sellerAmount))}</strong>
                                    </span>
                                    <span className="rounded-full bg-slate-900 px-2.5 py-0.5 font-bold text-white">
                                        {sub.statusLabel}
                                    </span>
                                </div>
                            </div>

                            <div className="divide-y divide-slate-100 px-5">
                                {sub.items.map((item) => (
                                    <div key={item.id} className="flex items-center justify-between py-3 text-xs">
                                        <div>
                                            <p className="font-bold text-slate-900">{item.productName}</p>
                                            <p className="text-slate-500">
                                                {item.quantity} adet × {currency.format(Number(item.price))}
                                                {item.returnStatus ? ` · İade: ${item.returnStatus}` : ''}
                                            </p>
                                        </div>
                                        <strong className="text-slate-900">
                                            {currency.format(Number(item.lineTotal))}
                                        </strong>
                                    </div>
                                ))}
                            </div>
                        </section>
                    ))}
                </div>
            </section>
        </Layout>
    );
}
