import { Link, router, usePage } from '@inertiajs/react';
import { useState } from 'react';
import Layout from '../../../Components/Layout';

const currency = new Intl.NumberFormat('tr-TR', {
    style: 'currency',
    currency: 'TRY',
});

const statusBadgeStyles = {
    onay_bekliyor: 'bg-amber-100 text-amber-800',
    hazirlaniyor: 'bg-sky-100 text-sky-800',
    kargoya_verildi: 'bg-indigo-100 text-indigo-800',
    teslim_edildi: 'bg-emerald-100 text-emerald-800',
    iptal: 'bg-rose-100 text-rose-800',
    iade: 'bg-purple-100 text-purple-800',
};

function SubOrderCard({ subOrder, cargoCompanies = [] }) {
    const [cargoCompany, setCargoCompany] = useState(subOrder.cargoCompany || cargoCompanies[0] || 'Yurtiçi Kargo');
    const [trackingNumber, setTrackingNumber] = useState(subOrder.trackingNumber || '');
    const [processingStatus, setProcessingStatus] = useState(null);

    const needsCargoAction = subOrder.allowedActions?.some((act) => act.requiresCargo);
    const directActions = (subOrder.allowedActions ?? []).filter((act) => !act.requiresCargo);
    const address = subOrder.address ?? {};

    function transitionTo(nextStatus, extra = {}) {
        if (processingStatus) {
            return;
        }
        setProcessingStatus(nextStatus);
        router.patch(
            `/satici/siparisler/${subOrder.id}/durum`,
            {
                status: nextStatus,
                ...extra,
            },
            {
                preserveScroll: true,
                onFinish: () => setProcessingStatus(null),
            },
        );
    }

    function submitShipment(event) {
        event.preventDefault();
        transitionTo('kargoya_verildi', {
            cargo_company: cargoCompany,
            tracking_number: trackingNumber,
        });
    }

    return (
        <article className="overflow-hidden rounded-3xl border border-slate-200/80 bg-white shadow-xs">
            {/* Üst Başlık */}
            <div className="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 bg-slate-50/80 px-6 py-4">
                <div className="flex flex-wrap items-center gap-4 text-xs">
                    <div>
                        <span className="block font-semibold uppercase tracking-wider text-slate-400">
                            Alt Sipariş No
                        </span>
                        <span className="font-mono text-sm font-extrabold text-slate-900">
                            #{subOrder.subOrderNumber}
                        </span>
                    </div>
                    <div>
                        <span className="block font-semibold uppercase tracking-wider text-slate-400">
                            Sipariş Tarihi
                        </span>
                        <span className="font-bold text-slate-700">{subOrder.createdAt}</span>
                    </div>
                    <div>
                        <span className="block font-semibold uppercase tracking-wider text-slate-400">
                            Alıcı Müşteri
                        </span>
                        <span className="font-bold text-slate-800">{subOrder.customerName}</span>
                    </div>
                    <div>
                        <span className="block font-semibold uppercase tracking-wider text-slate-400">
                            Net Hakedişiniz
                        </span>
                        <span className="text-sm font-extrabold text-emerald-700">
                            {currency.format(Number(subOrder.sellerAmount))}
                        </span>
                    </div>
                </div>

                <div className="flex flex-wrap items-center gap-2">
                    <a
                        href={`/satici/siparisler/${subOrder.id}/fatura`}
                        className="inline-flex items-center gap-1.5 rounded-full border border-slate-300 bg-white px-3.5 py-1 text-xs font-extrabold text-slate-700 shadow-2xs transition hover:border-orange-400 hover:text-orange-600"
                    >
                        <span>📄 PDF Fatura</span>
                    </a>
                    <span
                        className={`rounded-full px-3.5 py-1 text-xs font-extrabold ${
                            statusBadgeStyles[subOrder.status] ?? 'bg-slate-100 text-slate-700'
                        }`}
                    >
                        {subOrder.statusLabel}
                    </span>
                </div>
            </div>

            <div className="grid gap-5 p-6 lg:grid-cols-[1.25fr_1fr]">
                {/* Sol: Ürünler ve Teslimat Adresi */}
                <div className="grid content-start gap-4">
                    <div className="divide-y divide-slate-100 rounded-2xl border border-slate-200/70 bg-slate-50/50 px-4">
                        {subOrder.items.map((item) => (
                            <div key={item.id} className="flex flex-wrap items-center justify-between gap-3 py-3 text-xs">
                                <div className="space-y-1">
                                    <p className="text-sm font-bold text-slate-900">{item.productName}</p>
                                    <p className="text-slate-500">
                                        {item.quantity} adet × {currency.format(Number(item.price))}
                                    </p>
                                    {item.returnRequest && (
                                        <div className="mt-1 inline-flex flex-wrap items-center gap-2 rounded-xl border border-purple-200 bg-purple-50 px-2.5 py-1 text-[11px] font-bold text-purple-900">
                                            <span>↩ İade Talebi: {item.returnRequest.statusLabel}</span>
                                            <Link href="/satici/iadeler" className="text-orange-600 underline">
                                                İade Yönetimine Git →
                                            </Link>
                                        </div>
                                    )}
                                </div>
                                <span className="text-sm font-extrabold text-slate-900">
                                    {currency.format(Number(item.lineTotal))}
                                </span>
                            </div>
                        ))}
                    </div>

                    <div className="rounded-2xl border border-slate-200/70 bg-white p-4 text-xs text-slate-600">
                        <p className="font-extrabold text-slate-900">
                            📍 Teslimat Adresi: {address.title} ({address.district} / {address.city})
                        </p>
                        <p className="mt-1 leading-5">{address.full_address}</p>
                        {subOrder.customerPhone && (
                            <p className="mt-1 text-slate-500">İletişim: {subOrder.customerPhone}</p>
                        )}
                    </div>
                </div>

                {/* Sağ: Kargo Takip & Durum Geçiş Aksiyonları */}
                <div className="grid content-start gap-4 rounded-2xl border border-slate-200/80 bg-slate-50/70 p-4">
                    <div className="flex items-center justify-between text-xs text-slate-600">
                        <span>Mağaza Ürün Toplamı: <strong>{currency.format(Number(subOrder.subtotal))}</strong></span>
                        <span>Komisyon: <strong>−{currency.format(Number(subOrder.commissionAmount))}</strong></span>
                    </div>

                    {subOrder.trackingNumber && (
                        <div className="rounded-xl border border-indigo-200 bg-indigo-50 px-3.5 py-2.5 text-xs text-indigo-900">
                            <p className="font-extrabold">
                                🚚 {subOrder.cargoCompany || 'Kargo'} — Takip No:{' '}
                                <span className="font-mono">{subOrder.trackingNumber}</span>
                            </p>
                            {subOrder.shippedAt && (
                                <p className="mt-0.5 text-[11px] text-indigo-700">
                                    Kargoya Veriliş: {subOrder.shippedAt}
                                    {subOrder.deliveredAt ? ` · Teslim: ${subOrder.deliveredAt}` : ''}
                                </p>
                            )}
                        </div>
                    )}

                    {/* Kargoya Verme Formu (Yalnızca Hazırlanıyor durumunda görünür) */}
                    {needsCargoAction && (
                        <form onSubmit={submitShipment} className="grid gap-3 rounded-xl border border-indigo-200 bg-white p-3.5">
                            <p className="text-xs font-extrabold text-slate-900">
                                📦 Kargo Firması ve Takip Numarası Girin
                            </p>
                            <div className="grid gap-2.5 sm:grid-cols-2">
                                <div>
                                    <label className="mb-1 block text-[11px] font-bold text-slate-600">
                                        Kargo Firması
                                    </label>
                                    <select
                                        value={cargoCompany}
                                        onChange={(e) => setCargoCompany(e.target.value)}
                                        className="block w-full rounded-xl border-slate-300 bg-white px-3 py-2 text-xs font-semibold text-slate-900 focus:border-orange-500 focus:ring-orange-500"
                                    >
                                        {cargoCompanies.map((company) => (
                                            <option key={company} value={company}>
                                                {company}
                                            </option>
                                        ))}
                                    </select>
                                </div>
                                <div>
                                    <div className="mb-1 flex items-center justify-between gap-1">
                                        <label className="block text-[11px] font-bold text-slate-600">
                                            Kargo Takip Kodu
                                        </label>
                                        <button
                                            type="button"
                                            onClick={() =>
                                                setTrackingNumber(
                                                    `TRK${String(subOrder.id).padStart(3, '0')}${Math.floor(10000 + Math.random() * 89999)}`,
                                                )
                                            }
                                            className="text-[11px] font-extrabold text-orange-600 hover:underline cursor-pointer"
                                        >
                                            Otomatik Kod Üret
                                        </button>
                                    </div>
                                    <input
                                        type="text"
                                        required
                                        minLength={4}
                                        placeholder="Örn: YK84930215"
                                        value={trackingNumber}
                                        onChange={(e) => setTrackingNumber(e.target.value)}
                                        className="block w-full rounded-xl border-slate-300 bg-white px-3 py-2 font-mono text-xs font-bold text-slate-900 focus:border-orange-500 focus:ring-orange-500"
                                    />
                                </div>
                            </div>
                            <button
                                type="submit"
                                disabled={Boolean(processingStatus)}
                                className="rounded-xl bg-indigo-600 px-4 py-2.5 text-xs font-extrabold text-white shadow-2xs transition hover:bg-indigo-700 disabled:opacity-50 cursor-pointer"
                            >
                                {processingStatus === 'kargoya_verildi'
                                    ? 'Kargo Bilgisi Kaydediliyor…'
                                    : '🚚 Siparişi Kargoya Ver ve Müşteriye Bildir'}
                            </button>
                        </form>
                    )}

                    {/* Diğer Geçerli Durum Geçiş Butonları */}
                    {directActions.length > 0 ? (
                        <div className="flex flex-wrap gap-2">
                            {directActions.map((act) => {
                                const isCancel = act.value === 'iptal';
                                return (
                                    <button
                                        key={act.value}
                                        type="button"
                                        disabled={Boolean(processingStatus)}
                                        onClick={() => transitionTo(act.value)}
                                        className={`flex-1 rounded-xl px-4 py-2.5 text-xs font-extrabold transition disabled:opacity-50 cursor-pointer ${
                                            isCancel
                                                ? 'border border-rose-200 bg-white text-rose-700 hover:bg-rose-50'
                                                : act.value === 'teslim_edildi'
                                                  ? 'bg-emerald-600 text-white hover:bg-emerald-700'
                                                  : 'bg-orange-500 text-white hover:bg-orange-600'
                                        }`}
                                    >
                                        {processingStatus === act.value
                                            ? 'Güncelleniyor…'
                                            : isCancel
                                              ? '✕ Siparişi İptal Et'
                                              : `✓ ${act.label} Durumuna Geçir`}
                                    </button>
                                );
                            })}
                        </div>
                    ) : (
                        !needsCargoAction && (
                            <p className="rounded-xl bg-white px-3 py-2 text-center text-xs font-semibold text-slate-500">
                                Bu alt sipariş son durumuna ({subOrder.statusLabel}) ulaşmıştır.
                            </p>
                        )
                    )}
                </div>
            </div>
        </article>
    );
}

export default function Index({
    storeName = 'Mağazam',
    activeFilter = '',
    subOrders,
    cargoCompanies = [],
    pendingReturnCount = 0,
    statusTabs = [],
}) {
    const { errors } = usePage().props;
    const list = subOrders?.data ?? [];

    return (
        <Layout title="Mağaza Sipariş Yönetimi">
            <section className="grid gap-6">
                <header className="flex flex-wrap items-center justify-between gap-4 rounded-3xl bg-gradient-to-r from-slate-900 via-slate-800 to-emerald-800 p-7 text-white shadow-md">
                    <div>
                        <span className="rounded-full bg-emerald-400/20 px-3 py-1 text-xs font-bold text-emerald-300">
                            {storeName} · Sipariş & Kargo Yönetimi
                        </span>
                        <h2 className="mt-2 text-2xl font-extrabold sm:text-3xl">Gelen Alt Siparişlerim</h2>
                        <p className="mt-1 text-sm text-slate-300">
                            Her durum değişikliğinde müşteriye otomatik e-posta ve site içi bildirim gönderilir.
                        </p>
                    </div>
                    <div className="flex flex-wrap gap-2.5">
                        <Link
                            href="/satici/iadeler"
                            prefetch
                            className="inline-flex items-center gap-2 rounded-xl bg-orange-500 px-4 py-2.5 text-xs font-extrabold text-white shadow-xs transition hover:bg-orange-600"
                        >
                            <span>↩ İade Talepleri</span>
                            {pendingReturnCount > 0 && (
                                <span className="rounded-full bg-white px-2 py-0.5 text-[11px] font-extrabold text-orange-700">
                                    {pendingReturnCount}
                                </span>
                            )}
                        </Link>
                        <Link
                            href="/satici"
                            prefetch
                            className="rounded-xl bg-white/15 px-4 py-2.5 text-xs font-bold text-white transition hover:bg-white/25"
                        >
                            ← Satıcı Özeti
                        </Link>
                    </div>
                </header>

                {(errors?.status || errors?.cargo_company || errors?.tracking_number) && (
                    <div
                        role="alert"
                        className="rounded-2xl border border-red-200 bg-red-50 px-5 py-3.5 text-sm font-semibold text-red-700"
                    >
                        {errors.status || errors.cargo_company || errors.tracking_number}
                    </div>
                )}

                {/* Durum Filtre Sekmeleri */}
                <nav aria-label="Sipariş durumu filtreleri" className="flex flex-wrap gap-2">
                    {statusTabs.map((tab) => {
                        const isActive = tab.value === activeFilter;
                        const href = tab.value ? `/satici/siparisler?durum=${tab.value}` : '/satici/siparisler';
                        return (
                            <Link
                                key={tab.value || 'all'}
                                href={href}
                                className={`inline-flex items-center gap-2 rounded-xl px-3.5 py-2 text-xs font-extrabold transition ${
                                    isActive
                                        ? 'bg-slate-900 text-white shadow-xs'
                                        : 'border border-slate-200 bg-white text-slate-700 hover:border-orange-300 hover:text-orange-600'
                                }`}
                            >
                                <span>{tab.label}</span>
                                <span
                                    className={`rounded-full px-2 py-0.5 text-[10px] ${
                                        isActive ? 'bg-white/20 text-white' : 'bg-slate-100 text-slate-600'
                                    }`}
                                >
                                    {tab.count}
                                </span>
                            </Link>
                        );
                    })}
                </nav>

                {list.length > 0 ? (
                    <div className="grid gap-5">
                        {list.map((subOrder) => (
                            <SubOrderCard
                                key={subOrder.id}
                                subOrder={subOrder}
                                cargoCompanies={cargoCompanies}
                            />
                        ))}
                    </div>
                ) : (
                    <div className="rounded-3xl border border-dashed border-slate-300 bg-white px-6 py-16 text-center">
                        <p className="text-lg font-extrabold text-slate-900">
                            Bu filtrede görüntülenecek alt sipariş bulunmuyor
                        </p>
                        <p className="mt-1 text-sm text-slate-500">
                            Müşteriler mağazanızdan ürün satın aldığında alt siparişler burada listelenir.
                        </p>
                    </div>
                )}
            </section>
        </Layout>
    );
}
