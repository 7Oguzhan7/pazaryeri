import { Link, router, useForm } from '@inertiajs/react';
import { useState } from 'react';
import AccountNav from '../../../Components/AccountNav';
import Layout from '../../../Components/Layout';

const currency = new Intl.NumberFormat('tr-TR', {
    style: 'currency',
    currency: 'TRY',
});

const subOrderStatusMeta = {
    onay_bekliyor: { label: 'Onay Bekliyor', className: 'bg-amber-100 text-amber-800', step: 1 },
    hazirlaniyor: { label: 'Hazırlanıyor', className: 'bg-sky-100 text-sky-800', step: 2 },
    kargoya_verildi: { label: 'Kargoya Verildi', className: 'bg-indigo-100 text-indigo-800', step: 3 },
    teslim_edildi: { label: 'Teslim Edildi', className: 'bg-emerald-100 text-emerald-800', step: 4 },
    iptal: { label: 'İptal Edildi', className: 'bg-rose-100 text-rose-800', step: 0 },
    iade: { label: 'İade Edildi', className: 'bg-purple-100 text-purple-800', step: 5 },
};

const returnStatusMeta = {
    talep_edildi: { label: 'İnceleniyor', className: 'border-amber-200 bg-amber-50 text-amber-900' },
    onaylandi: { label: 'İade Onaylandı', className: 'border-emerald-200 bg-emerald-50 text-emerald-900' },
    reddedildi: { label: 'İade Reddedildi', className: 'border-rose-200 bg-rose-50 text-rose-900' },
    tamamlandi: { label: 'İade Tamamlandı', className: 'border-slate-200 bg-slate-50 text-slate-800' },
};

const timelineSteps = [
    { step: 1, label: 'Onay Bekliyor' },
    { step: 2, label: 'Hazırlanıyor' },
    { step: 3, label: 'Kargoya Verildi' },
    { step: 4, label: 'Teslim Edildi' },
];

function OrderItemRow({ item, returnDeadline, subOrderStatus }) {
    const [showReturnForm, setShowReturnForm] = useState(false);
    const returnForm = useForm({ reason: '' });
    const isBeforeDelivery = ['onay_bekliyor', 'hazirlaniyor', 'kargoya_verildi'].includes(subOrderStatus);

    function submitReturn(event) {
        event.preventDefault();
        returnForm.post(`/hesabim/siparis-kalemleri/${item.id}/iade`, {
            preserveScroll: true,
            onSuccess: () => {
                setShowReturnForm(false);
                returnForm.reset();
            },
        });
    }

    const retMeta = item.returnRequest
        ? returnStatusMeta[item.returnRequest.status] ?? {
              label: item.returnRequest.statusLabel,
              className: 'border-slate-200 bg-slate-50 text-slate-800',
          }
        : null;

    return (
        <div className="grid gap-3 px-6 py-4">
            <div className="flex flex-wrap items-center justify-between gap-4">
                <div className="space-y-1">
                    {item.productSlug ? (
                        <Link
                            href={`/urun/${item.productSlug}`}
                            className="text-sm font-bold text-slate-900 hover:text-orange-600"
                        >
                            {item.productName}
                        </Link>
                    ) : (
                        <p className="text-sm font-bold text-slate-900">{item.productName}</p>
                    )}
                    <p className="text-xs text-slate-500">
                        Sabitlenmiş Birim Fiyat: {currency.format(Number(item.price))} × {item.quantity} adet
                    </p>
                </div>

                <div className="flex flex-wrap items-center gap-2.5">
                    {item.canWriteReview && item.productSlug && (
                        <Link
                            href={`/urun/${item.productSlug}#degerlendirmeler`}
                            className="rounded-xl border border-amber-300 bg-amber-50 px-3 py-1.5 text-xs font-extrabold text-amber-800 transition hover:bg-amber-500 hover:text-white"
                        >
                            ★ Ürünü Değerlendir
                        </Link>
                    )}

                    {item.review && (
                        <span className="rounded-xl border border-amber-200 bg-amber-50/70 px-3 py-1.5 text-xs font-bold text-amber-800">
                            ★ Puanınız: {item.review.rating}/5 ({item.review.isApproved ? 'Yayında' : 'Onay Bekliyor'})
                        </span>
                    )}

                    {item.canRequestReturn && (
                        <button
                            type="button"
                            onClick={() => setShowReturnForm((prev) => !prev)}
                            className="rounded-xl border border-slate-200 bg-white px-3 py-1.5 text-xs font-bold text-slate-700 transition hover:border-orange-300 hover:text-orange-600 cursor-pointer"
                        >
                            {showReturnForm ? 'İade Formunu Kapat' : '↩ Kolay İade Talebi Aç'}
                        </button>
                    )}

                    {item.returnWindowExpired && (
                        <span className="rounded-xl bg-slate-100 px-3 py-1.5 text-[11px] font-semibold text-slate-500">
                            14 günlük iade süresi doldu
                        </span>
                    )}

                    {isBeforeDelivery && (
                        <span className="rounded-xl border border-slate-200 bg-slate-50 px-3 py-1.5 text-[11px] font-semibold text-slate-500">
                            ⏳ Teslim edildiğinde İade ve Yorum açılır
                        </span>
                    )}

                    <p className="min-w-20 text-right text-sm font-extrabold text-slate-900">
                        {currency.format(Number(item.lineTotal))}
                    </p>
                </div>
            </div>

            {/* Mevcut İade Talebi Özeti */}
            {item.returnRequest && retMeta && (
                <div className={`rounded-2xl border p-3.5 text-xs ${retMeta.className}`}>
                    <div className="flex flex-wrap items-center justify-between gap-2">
                        <span className="font-extrabold">
                            ↩ İade Talebi Durumu: {item.returnRequest.statusLabel}
                        </span>
                        <span className="font-bold">
                            İade Tutarı: {currency.format(Number(item.returnRequest.refundAmount))}
                        </span>
                    </div>
                    <p className="mt-1 opacity-90">İade Nedeniniz: “{item.returnRequest.reason}”</p>
                    {item.returnRequest.sellerNote && (
                        <p className="mt-1 font-semibold">
                            Mağaza Yanıtı: “{item.returnRequest.sellerNote}”
                        </p>
                    )}
                </div>
            )}

            {/* 14 Gün İade Talebi Formu */}
            {showReturnForm && item.canRequestReturn && (
                <form
                    onSubmit={submitReturn}
                    className="grid gap-3 rounded-2xl border border-orange-200 bg-orange-50/40 p-4"
                >
                    <div className="flex flex-wrap items-center justify-between gap-2 text-xs">
                        <span className="font-extrabold text-slate-900">
                            14 Gün Koşulsuz İade Talebi ({currency.format(Number(item.lineTotal))})
                        </span>
                        {returnDeadline && (
                            <span className="text-slate-500">Son İade Tarihi: {returnDeadline}</span>
                        )}
                    </div>
                    <textarea
                        rows={2}
                        required
                        minLength={10}
                        placeholder="Lütfen iade nedeninizi kısaca açıklayın (en az 10 karakter)…"
                        value={returnForm.data.reason}
                        onChange={(e) => returnForm.setData('reason', e.target.value)}
                        className="block w-full rounded-xl border-slate-300 bg-white px-3.5 py-2 text-xs text-slate-900 focus:border-orange-500 focus:ring-orange-500"
                    />
                    {returnForm.errors.reason && (
                        <p role="alert" className="text-xs font-bold text-red-600">
                            {returnForm.errors.reason}
                        </p>
                    )}
                    <div className="flex justify-end gap-2">
                        <button
                            type="button"
                            onClick={() => setShowReturnForm(false)}
                            className="rounded-xl border border-slate-200 bg-white px-3.5 py-2 text-xs font-bold text-slate-600 cursor-pointer"
                        >
                            Vazgeç
                        </button>
                        <button
                            type="submit"
                            disabled={returnForm.processing}
                            className="rounded-xl bg-orange-500 px-4 py-2 text-xs font-extrabold text-white transition hover:bg-orange-600 disabled:opacity-50 cursor-pointer"
                        >
                            {returnForm.processing ? 'Gönderiliyor…' : 'İade Talebini Gönder'}
                        </button>
                    </div>
                </form>
            )}
        </div>
    );
}

export default function Show({ order, justCompleted = false }) {
    const [cancellingId, setCancellingId] = useState(null);
    const address = order.address ?? {};
    const subOrders = order.subOrders ?? [];
    const discount = Number(order.discount ?? 0);
    const shipping = Number(order.shipping ?? 0);

    function cancelSubOrder(subOrderId) {
        if (cancellingId) {
            return;
        }
        setCancellingId(subOrderId);
        router.patch(
            `/hesabim/alt-siparisler/${subOrderId}/iptal`,
            {},
            {
                preserveScroll: true,
                onFinish: () => setCancellingId(null),
            },
        );
    }

    return (
        <Layout title={`Sipariş #${order.orderNumber}`}>
            <section className="grid gap-6">
                <AccountNav active="orders" />

                {justCompleted && (
                    <div
                        role="status"
                        className="flex flex-wrap items-center justify-between gap-4 rounded-3xl border border-emerald-200 bg-emerald-50 p-6 shadow-xs"
                    >
                        <div className="flex items-start gap-3.5">
                            <span className="flex h-11 w-11 shrink-0 items-center justify-center rounded-2xl bg-emerald-600 text-xl font-extrabold text-white">
                                ✓
                            </span>
                            <div>
                                <h2 className="text-lg font-extrabold text-emerald-950">
                                    Siparişiniz Başarıyla Oluşturuldu!
                                </h2>
                                <p className="mt-0.5 text-sm text-emerald-800">
                                    <strong>#{order.orderNumber}</strong> numaralı ana siparişiniz ve{' '}
                                    <strong>{subOrders.length} mağaza alt siparişiniz</strong> atomik olarak kaydedildi.
                                    Sipariş onay e-postanız arka plan kuyruğuna (queue) eklendi.
                                </p>
                            </div>
                        </div>
                        <Link
                            href="/"
                            className="rounded-xl bg-emerald-700 px-4 py-2.5 text-xs font-extrabold text-white transition hover:bg-emerald-800"
                        >
                            Alışverişe Devam Et →
                        </Link>
                    </div>
                )}

                <header className="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <div className="flex flex-wrap items-center gap-2.5">
                            <h2 className="font-mono text-2xl font-extrabold text-slate-900">
                                Sipariş #{order.orderNumber}
                            </h2>
                            <span className="rounded-full bg-emerald-100 px-3 py-1 text-xs font-extrabold text-emerald-800">
                                {order.paymentStatus === 'odendi' ? 'Ödeme Onaylandı' : order.paymentStatus}
                            </span>
                        </div>
                        <p className="mt-1 text-xs text-slate-500">
                            Sipariş Tarihi: <strong>{order.createdAt}</strong> · Toplam {subOrders.length} Satıcı Alt Siparişi
                        </p>
                    </div>

                    <Link
                        href="/hesabim/siparisler"
                        prefetch
                        className="rounded-xl border border-slate-200 bg-white px-4 py-2 text-xs font-bold text-slate-700 transition hover:border-orange-300 hover:text-orange-600"
                    >
                        ← Tüm Siparişlerime Dön
                    </Link>
                </header>

                {/* Üst Bilgi Kartları: Sabitlenmiş Teslimat Adresi & Ödeme / Tutar Özeti */}
                <div className="grid gap-5 lg:grid-cols-2">
                    <div className="rounded-3xl border border-slate-200/80 bg-white p-6 shadow-xs">
                        <div className="flex items-center justify-between gap-2">
                            <h3 className="text-base font-extrabold text-slate-900">📍 Teslimat Adresi</h3>
                            <span className="rounded-lg bg-slate-100 px-2.5 py-1 text-[11px] font-bold text-slate-600">
                                Sipariş Anı Kopyası (Snapshot)
                            </span>
                        </div>
                        <div className="mt-4 space-y-1.5 text-sm text-slate-700">
                            <p className="font-extrabold text-slate-900">
                                {address.title}
                                {address.recipient_name ? ` — ${address.recipient_name}` : ''}
                            </p>
                            <p className="text-xs font-bold text-orange-700">
                                {address.district} / {address.city}
                            </p>
                            <p className="leading-6 text-slate-600">{address.full_address}</p>
                            {address.recipient_phone && (
                                <p className="pt-1 text-xs text-slate-500">Telefon: {address.recipient_phone}</p>
                            )}
                        </div>
                    </div>

                    <div className="rounded-3xl border border-slate-200/80 bg-white p-6 shadow-xs">
                        <div className="flex items-center justify-between gap-2">
                            <h3 className="text-base font-extrabold text-slate-900">💳 Ödeme & Tutar Detayı</h3>
                            {order.payment && (
                                <span className="rounded-lg bg-indigo-50 px-2.5 py-1 font-mono text-[11px] font-bold text-indigo-700">
                                    {order.payment.provider.toUpperCase()} · {order.payment.transactionId}
                                </span>
                            )}
                        </div>

                        <div className="mt-4 grid gap-2 text-sm">
                            <div className="flex justify-between text-slate-600">
                                <span>Ürünler Ara Toplamı</span>
                                <span className="font-bold text-slate-900">
                                    {currency.format(Number(order.subtotal))}
                                </span>
                            </div>
                            <div className="flex justify-between text-slate-600">
                                <span>Kargo Toplamı</span>
                                <span className={`font-bold ${shipping === 0 ? 'text-emerald-600' : 'text-slate-900'}`}>
                                    {shipping === 0 ? 'Ücretsiz' : currency.format(shipping)}
                                </span>
                            </div>
                            {discount > 0 && (
                                <div className="flex justify-between text-emerald-700">
                                    <span>
                                        Kupon İndirimi {order.couponCode ? `(${order.couponCode})` : ''}
                                    </span>
                                    <span className="font-extrabold">−{currency.format(discount)}</span>
                                </div>
                            )}
                            <div className="mt-1 flex items-baseline justify-between border-t border-slate-200 pt-3">
                                <span className="font-extrabold text-slate-900">Tahsil Edilen Genel Toplam</span>
                                <span className="text-xl font-extrabold text-orange-600">
                                    {currency.format(Number(order.total))}
                                </span>
                            </div>
                        </div>
                    </div>
                </div>

                {/* Satıcı Bazlı Alt Siparişler */}
                <div className="grid gap-4">
                    <h3 className="text-lg font-extrabold text-slate-900">
                        Mağaza Bazlı Alt Sipariş Paketleri ({subOrders.length})
                    </h3>

                    {subOrders.map((subOrder, idx) => {
                        const statusInfo = subOrderStatusMeta[subOrder.status] ?? {
                            label: subOrder.statusLabel || subOrder.status,
                            className: 'bg-slate-100 text-slate-700',
                            step: 1,
                        };
                        const subShipping = Number(subOrder.shippingCost ?? 0);

                        return (
                            <section
                                key={subOrder.id}
                                className="overflow-hidden rounded-3xl border border-slate-200/80 bg-white shadow-xs"
                            >
                                <div className="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 bg-slate-50/80 px-6 py-4">
                                    <div className="flex flex-wrap items-center gap-3">
                                        <span className="rounded-xl bg-slate-900 px-3 py-1 text-xs font-extrabold text-white">
                                            Alt Sipariş {idx + 1}
                                        </span>
                                        <div>
                                            <p className="font-mono text-xs font-bold text-slate-500">
                                                #{subOrder.subOrderNumber}
                                            </p>
                                            <p className="text-sm font-extrabold text-slate-900">
                                                Satıcı:{' '}
                                                <Link
                                                    href={`/magaza/${subOrder.sellerSlug}`}
                                                    className="text-orange-600 hover:underline"
                                                >
                                                    {subOrder.sellerName} ›
                                                </Link>
                                            </p>
                                        </div>
                                    </div>

                                    <div className="flex flex-wrap items-center gap-2.5">
                                        {subOrder.trackingNumber && (
                                            <span className="rounded-xl border border-indigo-200 bg-indigo-50 px-3 py-1 text-xs font-bold text-indigo-800">
                                                🚚 {subOrder.cargoCompany || 'Kargo'}:{' '}
                                                <span className="font-mono">{subOrder.trackingNumber}</span>
                                            </span>
                                        )}

                                        {subOrder.canCancel && (
                                            <button
                                                type="button"
                                                disabled={cancellingId === subOrder.id}
                                                onClick={() => cancelSubOrder(subOrder.id)}
                                                className="rounded-xl border border-rose-200 bg-white px-3 py-1 text-xs font-bold text-rose-700 transition hover:bg-rose-50 disabled:opacity-50 cursor-pointer"
                                            >
                                                {cancellingId === subOrder.id ? 'İptal Ediliyor…' : '✕ Paketi İptal Et'}
                                            </button>
                                        )}

                                        <span className={`rounded-full px-3.5 py-1 text-xs font-extrabold ${statusInfo.className}`}>
                                            {statusInfo.label}
                                        </span>
                                    </div>
                                </div>

                                {/* 4 Adımlı Görsel Kargo ve Sipariş Durum Çubuğu */}
                                {statusInfo.step >= 1 && statusInfo.step <= 4 && (
                                    <div className="grid grid-cols-4 gap-2 border-b border-slate-100 bg-white px-6 py-3">
                                        {timelineSteps.map((t) => {
                                            const completed = statusInfo.step >= t.step;
                                            return (
                                                <div key={t.step} className="space-y-1">
                                                    <div
                                                        className={`h-1.5 rounded-full ${
                                                            completed ? 'bg-emerald-500' : 'bg-slate-200'
                                                        }`}
                                                    />
                                                    <p
                                                        className={`text-[11px] font-bold ${
                                                            completed ? 'text-emerald-800' : 'text-slate-400'
                                                        }`}
                                                    >
                                                        {t.label}
                                                    </p>
                                                </div>
                                            );
                                        })}
                                    </div>
                                )}

                                <div className="divide-y divide-slate-100">
                                    {subOrder.items.map((item) => (
                                        <OrderItemRow
                                            key={item.id}
                                            item={item}
                                            returnDeadline={subOrder.returnDeadline}
                                            subOrderStatus={subOrder.status}
                                        />
                                    ))}
                                </div>

                                <div className="flex flex-wrap items-center justify-between gap-2 border-t border-slate-100 bg-slate-50/40 px-6 py-3 text-xs text-slate-600">
                                    <span>
                                        Mağaza Ürün Toplamı:{' '}
                                        <strong className="text-slate-900">
                                            {currency.format(Number(subOrder.subtotal))}
                                        </strong>
                                    </span>
                                    <span>
                                        Mağaza Kargo Ücreti:{' '}
                                        <strong className={subShipping === 0 ? 'text-emerald-700' : 'text-slate-900'}>
                                            {subShipping === 0 ? 'Ücretsiz' : currency.format(subShipping)}
                                        </strong>
                                    </span>
                                </div>
                            </section>
                        );
                    })}
                </div>
            </section>
        </Layout>
    );
}
