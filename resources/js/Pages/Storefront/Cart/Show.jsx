import { Link, router, useForm, usePage } from '@inertiajs/react';
import Layout from '../../../Components/Layout';

const currency = new Intl.NumberFormat('tr-TR', {
    style: 'currency',
    currency: 'TRY',
});

export default function Show({
    items = [],
    sellerGroups = [],
    subtotal = '0.00',
    summary = {},
    appliedCoupon = null,
    cartCount = 0,
}) {
    const { auth, errors } = usePage().props;
    const user = auth?.user;
    const couponForm = useForm({ code: '' });

    const shippingTotal = Number(summary.shippingTotal ?? 0);
    const discountAmount = Number(summary.discountAmount ?? 0);
    const grandTotal = Number(summary.grandTotal ?? subtotal ?? 0);

    function changeQuantity(item, nextQuantity) {
        if (nextQuantity < 1) {
            return;
        }
        router.patch(
            `/cart/items/${item.id}`,
            { quantity: nextQuantity },
            { preserveScroll: true },
        );
    }

    function removeItem(itemId) {
        router.delete(`/cart/items/${itemId}`, { preserveScroll: true });
    }

    function applyCoupon(event) {
        event.preventDefault();
        couponForm.post('/sepet/kupon', {
            preserveScroll: true,
            onSuccess: () => couponForm.reset('code'),
        });
    }

    function removeCoupon() {
        router.delete('/sepet/kupon', { preserveScroll: true });
    }

    return (
        <Layout title="Sepetim">
            <section className="grid gap-6">
                <header className="flex flex-wrap items-end justify-between gap-3">
                    <div>
                        <h2 className="text-2xl font-extrabold text-slate-900 sm:text-3xl">
                            Sepetim ({cartCount} Ürün)
                        </h2>
                        <p className="mt-1 text-sm text-slate-500">
                            Ürünleriniz satıcı mağazalara göre gruplanır; her mağazada 300 TL ve üzeri alışverişlerde kargo ücretsizdir.
                        </p>
                    </div>
                    <Link href="/" className="text-sm font-bold text-orange-600 hover:underline">
                        ← Alışverişe devam et
                    </Link>
                </header>

                {errors?.quantity && (
                    <div role="alert" className="rounded-2xl border border-red-200 bg-red-50 px-4 py-3 text-sm font-semibold text-red-700">
                        {errors.quantity}
                    </div>
                )}

                {items.length > 0 ? (
                    <div className="grid items-start gap-6 lg:grid-cols-[1fr_23rem]">
                        {/* Sol Sütun: Satıcı Bazlı Gruplanmış Sepet Kartları */}
                        <div className="grid gap-5">
                            {!user && (
                                <div className="flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-orange-200 bg-orange-50/70 px-5 py-3.5 text-sm">
                                    <p className="font-medium text-slate-800">
                                        💡 Misafir sepetiniz oturumunuzda saklanıyor. Giriş yaptığınızda sepetiniz hesabınızla otomatik birleşir.
                                    </p>
                                    <Link
                                        href="/login"
                                        className="shrink-0 rounded-xl bg-orange-500 px-3.5 py-1.5 text-xs font-bold text-white hover:bg-orange-600"
                                    >
                                        Giriş yap
                                    </Link>
                                </div>
                            )}

                            {sellerGroups.map((group) => {
                                const threshold = Number(group.freeShippingThreshold || 300);
                                const sellerSub = Number(group.subtotal || 0);
                                const progressPercent = Math.min(100, Math.round((sellerSub / threshold) * 100));

                                return (
                                    <section
                                        key={group.sellerId}
                                        aria-label={`${group.sellerName} ürünleri`}
                                        className="overflow-hidden rounded-3xl border border-slate-200/80 bg-white shadow-xs"
                                    >
                                        {/* Mağaza Başlığı & Kargo Durumu */}
                                        <div className="border-b border-slate-100 bg-slate-50/80 px-5 py-4 sm:px-6">
                                            <div className="flex flex-wrap items-center justify-between gap-3">
                                                <div className="flex items-center gap-2.5">
                                                    <span className="flex h-8 w-8 items-center justify-center rounded-lg bg-slate-900 text-xs font-extrabold text-white">
                                                        {group.sellerName?.charAt(0) ?? 'M'}
                                                    </span>
                                                    <div>
                                                        <span className="text-xs text-slate-500">Satıcı: </span>
                                                        <Link
                                                            href={`/magaza/${group.sellerSlug}`}
                                                            className="text-sm font-extrabold text-slate-900 hover:text-orange-600"
                                                        >
                                                            {group.sellerName} ›
                                                        </Link>
                                                    </div>
                                                </div>

                                                {group.hasFreeShipping ? (
                                                    <span className="inline-flex items-center gap-1 rounded-full bg-emerald-100 px-3 py-1 text-xs font-extrabold text-emerald-800">
                                                        🚚 Kargo Bedava
                                                    </span>
                                                ) : (
                                                    <span className="inline-flex items-center gap-1 rounded-full bg-slate-200/70 px-3 py-1 text-xs font-bold text-slate-700">
                                                        Kargo: {currency.format(Number(group.shippingCost))}
                                                    </span>
                                                )}
                                            </div>

                                            {/* Ücretsiz Kargo İlerleme Çubuğu */}
                                            {!group.hasFreeShipping && (
                                                <div className="mt-3 space-y-1.5">
                                                    <p className="text-xs font-medium text-slate-600">
                                                        Ücretsiz kargo için bu mağazadan{' '}
                                                        <strong className="font-extrabold text-orange-600">
                                                            {currency.format(Number(group.remainingForFreeShipping))}
                                                        </strong>{' '}
                                                        daha ürün ekleyin!
                                                    </p>
                                                    <div className="h-1.5 w-full overflow-hidden rounded-full bg-slate-200">
                                                        <div
                                                            className="h-full rounded-full bg-orange-500 transition-all duration-300"
                                                            style={{ width: `${progressPercent}%` }}
                                                        />
                                                    </div>
                                                </div>
                                            )}
                                        </div>

                                        {/* Mağazanın Ürün Satırları */}
                                        <div className="divide-y divide-slate-100">
                                            {group.items.map((item) => (
                                                <article
                                                    key={item.id}
                                                    className="flex flex-col gap-4 p-5 sm:flex-row sm:items-center sm:justify-between sm:px-6"
                                                >
                                                    <div className="flex items-start gap-4">
                                                        {item.image ? (
                                                            <Link href={`/urun/${item.productSlug}`} className="shrink-0">
                                                                <img
                                                                    src={item.image}
                                                                    alt={item.productName}
                                                                    className="h-22 w-22 rounded-2xl border border-slate-100 object-cover"
                                                                />
                                                            </Link>
                                                        ) : (
                                                            <div className="flex h-22 w-22 shrink-0 items-center justify-center rounded-2xl bg-orange-50 text-xs font-bold text-orange-700">
                                                                Ürün
                                                            </div>
                                                        )}

                                                        <div className="space-y-1">
                                                            <Link
                                                                href={`/urun/${item.productSlug}`}
                                                                className="line-clamp-2 text-sm font-bold text-slate-900 hover:text-orange-600 sm:text-base"
                                                            >
                                                                {item.brandName && (
                                                                    <span className="mr-1.5 font-extrabold">{item.brandName}</span>
                                                                )}
                                                                {item.productName}
                                                            </Link>

                                                            {item.variant && (
                                                                <p className="inline-flex rounded-md bg-slate-100 px-2 py-0.5 text-xs font-medium text-slate-600">
                                                                    Seçenek: {item.variant}
                                                                </p>
                                                            )}

                                                            <p className="text-xs text-slate-500">
                                                                Birim Fiyat: {currency.format(Number(item.unitPrice))}
                                                                {item.stock <= 5 && (
                                                                    <span className="ml-2 font-bold text-amber-600">
                                                                        · Stokta son {item.stock} adet!
                                                                    </span>
                                                                )}
                                                            </p>
                                                        </div>
                                                    </div>

                                                    {/* Adet Değiştir & Sil & Satır Toplamı */}
                                                    <div className="flex items-center justify-between gap-4 sm:justify-end">
                                                        <div className="flex items-center rounded-xl border border-slate-200 bg-slate-50">
                                                            <button
                                                                type="button"
                                                                onClick={() => changeQuantity(item, item.quantity - 1)}
                                                                disabled={item.quantity <= 1}
                                                                aria-label={`${item.productName} adedini azalt`}
                                                                className="px-3 py-1.5 text-sm font-extrabold text-slate-700 hover:text-orange-600 disabled:cursor-not-allowed disabled:opacity-35 cursor-pointer"
                                                            >
                                                                −
                                                            </button>
                                                            <span
                                                                aria-label="Seçili adet"
                                                                className="min-w-8 text-center text-sm font-extrabold text-slate-900"
                                                            >
                                                                {item.quantity}
                                                            </span>
                                                            <button
                                                                type="button"
                                                                onClick={() => changeQuantity(item, item.quantity + 1)}
                                                                disabled={item.stock !== undefined && item.quantity >= item.stock}
                                                                aria-label={`${item.productName} adedini artır`}
                                                                title={
                                                                    item.stock !== undefined && item.quantity >= item.stock
                                                                        ? 'Maksimum stok sınırına ulaşıldı'
                                                                        : 'Adet artır'
                                                                }
                                                                className="px-3 py-1.5 text-sm font-extrabold text-slate-700 hover:text-orange-600 disabled:cursor-not-allowed disabled:opacity-35 cursor-pointer"
                                                            >
                                                                +
                                                            </button>
                                                        </div>

                                                        <div className="min-w-24 text-right">
                                                            {item.originalPrice && (
                                                                <p className="text-xs text-slate-400 line-through">
                                                                    {currency.format(Number(item.originalPrice) * item.quantity)}
                                                                </p>
                                                            )}
                                                            <p className="text-base font-extrabold text-orange-600">
                                                                {currency.format(Number(item.lineTotal))}
                                                            </p>
                                                        </div>

                                                        <button
                                                            type="button"
                                                            onClick={() => removeItem(item.id)}
                                                            aria-label={`${item.productName} ürününü sepetten sil`}
                                                            className="rounded-xl p-2 text-slate-400 transition hover:bg-red-50 hover:text-red-600 cursor-pointer"
                                                            title="Sepetten çıkar"
                                                        >
                                                            <svg className="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2">
                                                                <path strokeLinecap="round" strokeLinejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                                                            </svg>
                                                        </button>
                                                    </div>
                                                </article>
                                            ))}
                                        </div>

                                        {/* Mağaza Alt Toplam Özeti */}
                                        <div className="flex flex-wrap items-center justify-between gap-2 border-t border-slate-100 bg-slate-50/40 px-6 py-3 text-xs text-slate-600">
                                            <span>Mağaza Ürün Toplamı: <strong>{currency.format(Number(group.subtotal))}</strong></span>
                                            <span>
                                                Mağaza Kargo Ücreti:{' '}
                                                <strong className={group.hasFreeShipping ? 'text-emerald-700' : 'text-slate-900'}>
                                                    {group.hasFreeShipping ? 'Ücretsiz (0,00 TL)' : currency.format(Number(group.shippingCost))}
                                                </strong>
                                            </span>
                                        </div>
                                    </section>
                                );
                            })}
                        </div>

                        {/* Sağ Sütun: İndirim Kuponu ve Sipariş Özeti */}
                        <aside className="grid gap-4 lg:sticky lg:top-28">
                            {/* İndirim Kuponu Kartı */}
                            <div className="rounded-3xl border border-slate-200/80 bg-white p-5 shadow-xs">
                                <h3 className="text-sm font-extrabold uppercase tracking-wider text-slate-900">
                                    🎟️ İndirim Kuponu
                                </h3>

                                {appliedCoupon ? (
                                    <div className="mt-3 flex items-center justify-between gap-3 rounded-2xl border border-emerald-200 bg-emerald-50 p-3.5">
                                        <div>
                                            <p className="text-xs font-extrabold text-emerald-900">
                                                {appliedCoupon.code} aktif!
                                            </p>
                                            <p className="text-xs text-emerald-700">
                                                {appliedCoupon.type === 'yuzde'
                                                    ? `%${Number(appliedCoupon.value)} indirim`
                                                    : `${currency.format(Number(appliedCoupon.value))} tutar indirimi`}
                                                {' · '}
                                                <strong>−{currency.format(Number(appliedCoupon.discountAmount))}</strong>
                                            </p>
                                        </div>
                                        <button
                                            type="button"
                                            onClick={removeCoupon}
                                            className="rounded-lg bg-white px-2.5 py-1.5 text-xs font-bold text-red-600 ring-1 ring-red-200 hover:bg-red-50 cursor-pointer"
                                        >
                                            Kaldır
                                        </button>
                                    </div>
                                ) : (
                                    <form onSubmit={applyCoupon} className="mt-3 grid gap-2.5">
                                        <div className="flex gap-2">
                                            <input
                                                type="text"
                                                name="code"
                                                value={couponForm.data.code}
                                                onChange={(e) => couponForm.setData('code', e.target.value.toUpperCase())}
                                                placeholder="Kupon kodu girin"
                                                aria-label="Kupon kodu"
                                                className="w-full rounded-xl border-slate-200 bg-slate-50 px-3.5 py-2 text-sm font-bold uppercase tracking-wider text-slate-900 placeholder:font-normal placeholder:normal-case focus:border-orange-500 focus:bg-white focus:ring-orange-500"
                                            />
                                            <button
                                                type="submit"
                                                disabled={couponForm.processing || !couponForm.data.code.trim()}
                                                className="shrink-0 rounded-xl bg-slate-900 px-4 py-2 text-xs font-extrabold text-white transition hover:bg-orange-600 disabled:opacity-50 cursor-pointer"
                                            >
                                                Uygula
                                            </button>
                                        </div>
                                        {couponForm.errors.code && (
                                            <p role="alert" className="text-xs font-semibold text-red-600">
                                                {couponForm.errors.code}
                                            </p>
                                        )}
                                        <div className="flex flex-wrap gap-1.5 pt-1">
                                            {['BAHAR20', 'HOSGELDIN100', 'BITMIS50', 'LIMITDOLU'].map((sample) => (
                                                <button
                                                    key={sample}
                                                    type="button"
                                                    onClick={() => couponForm.setData('code', sample)}
                                                    className="rounded-md border border-dashed border-slate-300 bg-slate-50 px-2 py-0.5 text-[11px] font-semibold text-slate-600 hover:border-orange-400 hover:text-orange-600 cursor-pointer"
                                                >
                                                    {sample}
                                                </button>
                                            ))}
                                        </div>
                                    </form>
                                )}
                            </div>

                            {/* Sipariş Özeti Kartı */}
                            <div className="grid gap-3.5 rounded-3xl border border-slate-200/80 bg-white p-6 shadow-xs">
                                <h3 className="text-lg font-extrabold text-slate-900">Sipariş Özeti</h3>

                                <div className="grid gap-2.5 text-sm">
                                    <div className="flex justify-between gap-3 text-slate-600">
                                        <span>Ürünlerin Toplamı</span>
                                        <span className="font-bold text-slate-900">
                                            {currency.format(Number(summary.subtotal ?? subtotal))}
                                        </span>
                                    </div>

                                    <div className="flex justify-between gap-3 text-slate-600">
                                        <span>Kargo Toplamı ({sellerGroups.length} mağaza)</span>
                                        <span className={`font-bold ${shippingTotal === 0 ? 'text-emerald-600' : 'text-slate-900'}`}>
                                            {shippingTotal === 0 ? 'Ücretsiz' : currency.format(shippingTotal)}
                                        </span>
                                    </div>

                                    {discountAmount > 0 && (
                                        <div className="flex justify-between gap-3 text-emerald-700">
                                            <span>Kupon İndirimi</span>
                                            <span className="font-extrabold">−{currency.format(discountAmount)}</span>
                                        </div>
                                    )}
                                </div>

                                <div className="flex items-baseline justify-between border-t border-slate-200 pt-3.5">
                                    <span className="text-base font-extrabold text-slate-900">Genel Toplam</span>
                                    <span className="text-2xl font-extrabold tracking-tight text-orange-600">
                                        {currency.format(grandTotal)}
                                    </span>
                                </div>

                                {user ? (
                                    <Link
                                        href="/odeme"
                                        className="mt-1 flex items-center justify-center gap-2 rounded-xl bg-orange-500 px-5 py-3.5 text-center text-sm font-extrabold text-white shadow-md shadow-orange-500/25 transition hover:bg-orange-600"
                                    >
                                        <span>Sepeti Onayla ve Ödemeye Geç</span>
                                        <span aria-hidden="true">→</span>
                                    </Link>
                                ) : (
                                    <Link
                                        href="/login"
                                        className="mt-1 flex items-center justify-center gap-2 rounded-xl bg-orange-500 px-5 py-3.5 text-center text-sm font-extrabold text-white shadow-md shadow-orange-500/25 transition hover:bg-orange-600"
                                    >
                                        <span>Alışverişi Tamamlamak İçin Giriş Yap</span>
                                        <span aria-hidden="true">→</span>
                                    </Link>
                                )}

                                <p className="text-center text-[11px] leading-4 text-slate-400">
                                    🔒 iyzico 3D Secure korumalı ödeme ve Mesafeli Satış Sözleşmesi güvencesiyle.
                                </p>
                            </div>
                        </aside>
                    </div>
                ) : (
                    <div className="grid justify-items-center gap-4 rounded-3xl border border-dashed border-slate-300 bg-white px-6 py-16 text-center">
                        <span className="flex h-16 w-16 items-center justify-center rounded-2xl bg-orange-50 text-3xl">🛒</span>
                        <p className="text-xl font-extrabold text-slate-900">Sepetiniz şu anda boş</p>
                        <p className="max-w-md text-sm text-slate-500">
                            TıklaAl’daki binlerce ürünü inceleyip hemen sepetinize ekleyebilirsiniz.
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
