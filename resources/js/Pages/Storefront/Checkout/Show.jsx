import { Link, useForm, usePage } from '@inertiajs/react';
import { useEffect, useState } from 'react';
import Field from '../../../Components/Field';
import Layout from '../../../Components/Layout';

const currency = new Intl.NumberFormat('tr-TR', {
    style: 'currency',
    currency: 'TRY',
});

const selectClass =
    'block w-full rounded-xl border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 shadow-xs focus:border-orange-500 focus:ring-2 focus:ring-orange-500/20';

function formatCardNumberDisplay(value) {
    const digits = String(value ?? '').replace(/\D+/g, '').slice(0, 16);
    return digits.replace(/(\d{4})(?=\d)/g, '$1 ');
}

export default function Show({
    addresses = [],
    locations = {},
    sellerGroups = [],
    summary = {},
    appliedCoupon = null,
    idempotencyKey = '',
    testCards = [],
}) {
    const { auth, errors: pageErrors } = usePage().props;
    const user = auth?.user;
    const cities = Object.keys(locations);

    const defaultAddress = addresses.find((addr) => addr.isDefault) ?? addresses[0] ?? null;
    const [showNewAddressForm, setShowNewAddressForm] = useState(addresses.length === 0);
    const [showContractText, setShowContractText] = useState(false);

    const currentYear = new Date().getFullYear();
    const months = Array.from({ length: 12 }, (_, idx) => String(idx + 1).padStart(2, '0'));
    const years = Array.from({ length: 12 }, (_, idx) => String(currentYear + idx));

    const paymentForm = useForm({
        address_id: defaultAddress?.id ?? '',
        idempotency_key: idempotencyKey,
        card_holder_name: user?.name ?? '',
        card_number: '',
        expire_month: '12',
        expire_year: String(Math.max(currentYear + 2, 2030)),
        cvc: '',
        distance_sales_accepted: false,
    });

    useEffect(() => {
        if (!paymentForm.data.address_id && defaultAddress?.id) {
            paymentForm.setData('address_id', defaultAddress.id);
        }
    }, [addresses, defaultAddress?.id]);

    const addressForm = useForm({
        title: '',
        city: cities[0] ?? 'İstanbul',
        district: locations[cities[0] ?? 'İstanbul']?.[0] ?? '',
        full_address: '',
        is_default: addresses.length === 0,
        return_to_checkout: true,
    });

    const availableDistricts = locations[addressForm.data.city] ?? [];
    const shippingTotal = Number(summary.shippingTotal ?? 0);
    const discountAmount = Number(summary.discountAmount ?? 0);
    const grandTotal = Number(summary.grandTotal ?? 0);

    function handleCityChange(event) {
        const nextCity = event.target.value;
        addressForm.setData({
            ...addressForm.data,
            city: nextCity,
            district: locations[nextCity]?.[0] ?? '',
        });
    }

    function submitNewAddress(event) {
        event.preventDefault();
        addressForm.post('/hesabim/adresler', {
            preserveScroll: true,
            onSuccess: () => {
                setShowNewAddressForm(false);
                addressForm.reset('title', 'full_address');
            },
        });
    }

    function fillTestCard(card) {
        paymentForm.clearErrors();
        paymentForm.setData({
            ...paymentForm.data,
            card_holder_name: card.holder || user?.name || 'Test Müşteri',
            card_number: formatCardNumberDisplay(card.number),
            expire_month: card.month,
            expire_year: card.year,
            cvc: card.cvc,
        });
    }

    function submitPayment(event) {
        event.preventDefault();
        if (paymentForm.processing) {
            return;
        }
        paymentForm.post('/odeme', {
            preserveScroll: true,
        });
    }

    const selectedAddress = addresses.find((addr) => Number(addr.id) === Number(paymentForm.data.address_id));

    return (
        <Layout title="Güvenli Ödeme">
            <section className="grid gap-6">
                {/* Adım Çubuğu */}
                <div className="flex flex-wrap items-center justify-between gap-4 rounded-3xl border border-slate-200/80 bg-white px-6 py-4 shadow-xs">
                    <div>
                        <h2 className="text-2xl font-extrabold text-slate-900">Güvenli Ödeme ve Sipariş Onayı</h2>
                        <p className="mt-0.5 text-xs text-slate-500">
                            iyzico 3D Secure korumalı ödeme altyapısı · 256-Bit SSL şifreleme
                        </p>
                    </div>
                    <ol className="flex flex-wrap items-center gap-2 text-xs font-bold">
                        <li className="flex items-center gap-1.5 rounded-full bg-emerald-50 px-3 py-1.5 text-emerald-700">
                            <span>✓</span>
                            <Link href="/sepet" className="hover:underline">1. Sepetim</Link>
                        </li>
                        <li className="text-slate-300">→</li>
                        <li className="flex items-center gap-1.5 rounded-full bg-orange-500 px-3.5 py-1.5 text-white shadow-xs">
                            <span>2. Teslimat & Kart Bilgileri</span>
                        </li>
                        <li className="text-slate-300">→</li>
                        <li className="flex items-center gap-1.5 rounded-full bg-slate-100 px-3 py-1.5 text-slate-500">
                            <span>3. 3D Secure Onay</span>
                        </li>
                    </ol>
                </div>

                {pageErrors?.cart && (
                    <div role="alert" className="rounded-2xl border border-red-200 bg-red-50 px-5 py-3.5 text-sm font-semibold text-red-700">
                        {pageErrors.cart}
                    </div>
                )}

                <div className="grid items-start gap-6 lg:grid-cols-[1fr_24rem]">
                    {/* Sol Sütun: Adres Seçimi + Kart Formu + Satıcı Paketleri */}
                    <div className="grid gap-6">
                        {/* 1. Teslimat Adresi Seçimi */}
                        <section className="rounded-3xl border border-slate-200/80 bg-white p-6 shadow-xs">
                            <div className="flex flex-wrap items-center justify-between gap-3">
                                <div className="flex items-center gap-2.5">
                                    <span className="flex h-8 w-8 items-center justify-center rounded-xl bg-orange-500 text-sm font-extrabold text-white">
                                        1
                                    </span>
                                    <div>
                                        <h3 className="text-lg font-extrabold text-slate-900">Teslimat Adresi Seçin</h3>
                                        <p className="text-xs text-slate-500">
                                            Seçtiğiniz adres sipariş anında dondurularak (JSON kopyası) kaydedilir.
                                        </p>
                                    </div>
                                </div>

                                <button
                                    type="button"
                                    onClick={() => setShowNewAddressForm((prev) => !prev)}
                                    className="rounded-xl border border-orange-200 bg-orange-50 px-3.5 py-2 text-xs font-extrabold text-orange-700 transition hover:bg-orange-500 hover:text-white cursor-pointer"
                                >
                                    {showNewAddressForm ? 'Adres Formunu Kapat' : '+ Yeni Adres Ekle'}
                                </button>
                            </div>

                            {paymentForm.errors.address_id && (
                                <p role="alert" className="mt-3 rounded-xl bg-red-50 px-3.5 py-2 text-xs font-bold text-red-600">
                                    {paymentForm.errors.address_id}
                                </p>
                            )}

                            {addresses.length > 0 ? (
                                <div className="mt-4 grid gap-3 sm:grid-cols-2">
                                    {addresses.map((address) => {
                                        const isSelected = Number(paymentForm.data.address_id) === Number(address.id);
                                        return (
                                            <label
                                                key={address.id}
                                                className={`relative flex cursor-pointer flex-col justify-between rounded-2xl border-2 p-4 transition ${
                                                    isSelected
                                                        ? 'border-orange-500 bg-orange-50/40 shadow-xs'
                                                        : 'border-slate-200 bg-white hover:border-orange-200'
                                                }`}
                                            >
                                                <div className="flex items-start justify-between gap-2">
                                                    <div className="flex items-center gap-2">
                                                        <input
                                                            type="radio"
                                                            name="address_id"
                                                            value={address.id}
                                                            checked={isSelected}
                                                            onChange={() => paymentForm.setData('address_id', address.id)}
                                                            className="h-4 w-4 border-slate-300 text-orange-600 focus:ring-orange-500"
                                                        />
                                                        <span className="text-sm font-extrabold text-slate-900">
                                                            {address.title}
                                                        </span>
                                                    </div>
                                                    {address.isDefault && (
                                                        <span className="rounded-full bg-slate-900 px-2 py-0.5 text-[10px] font-bold text-white">
                                                            Varsayılan
                                                        </span>
                                                    )}
                                                </div>
                                                <div className="mt-2.5 pl-6">
                                                    <p className="text-xs font-bold text-orange-700">
                                                        {address.district} / {address.city}
                                                    </p>
                                                    <p className="mt-1 line-clamp-2 text-xs leading-5 text-slate-600">
                                                        {address.fullAddress}
                                                    </p>
                                                </div>
                                            </label>
                                        );
                                    })}
                                </div>
                            ) : (
                                <div className="mt-4 rounded-2xl border border-amber-200 bg-amber-50 p-4 text-xs font-semibold text-amber-900">
                                    Henüz kayıtlı bir teslimat adresiniz bulunmuyor. Lütfen aşağıdaki formdan teslimat adresinizi ekleyin.
                                </div>
                            )}

                            {showNewAddressForm && (
                                <form
                                    onSubmit={submitNewAddress}
                                    className="mt-4 grid gap-4 rounded-2xl border border-slate-200 bg-slate-50/80 p-5"
                                >
                                    <div className="flex items-center justify-between">
                                        <h4 className="text-sm font-extrabold text-slate-900">Hızlı Teslimat Adresi Ekle</h4>
                                        <Link href="/hesabim/adresler" className="text-xs font-bold text-orange-600 hover:underline">
                                            Adres Defterini Aç →
                                        </Link>
                                    </div>

                                    <div className="grid gap-3 sm:grid-cols-3">
                                        <Field
                                            label="Adres Başlığı"
                                            name="new_address_title"
                                            placeholder="Örn: Evim, Ofis"
                                            value={addressForm.data.title}
                                            onChange={(e) => addressForm.setData('title', e.target.value)}
                                            error={addressForm.errors.title}
                                        />
                                        <div>
                                            <label htmlFor="checkout-city" className="mb-1.5 block text-sm font-semibold text-slate-700">
                                                İl
                                            </label>
                                            <select
                                                id="checkout-city"
                                                value={addressForm.data.city}
                                                onChange={handleCityChange}
                                                className={selectClass}
                                            >
                                                {cities.map((city) => (
                                                    <option key={city} value={city}>
                                                        {city}
                                                    </option>
                                                ))}
                                            </select>
                                            {addressForm.errors.city && (
                                                <p className="mt-1 text-xs font-medium text-red-600">{addressForm.errors.city}</p>
                                            )}
                                        </div>
                                        <div>
                                            <label htmlFor="checkout-district" className="mb-1.5 block text-sm font-semibold text-slate-700">
                                                İlçe
                                            </label>
                                            <select
                                                id="checkout-district"
                                                value={addressForm.data.district}
                                                onChange={(e) => addressForm.setData('district', e.target.value)}
                                                className={selectClass}
                                            >
                                                {availableDistricts.map((district) => (
                                                    <option key={district} value={district}>
                                                        {district}
                                                    </option>
                                                ))}
                                            </select>
                                            {addressForm.errors.district && (
                                                <p className="mt-1 text-xs font-medium text-red-600">{addressForm.errors.district}</p>
                                            )}
                                        </div>
                                    </div>

                                    <div>
                                        <label htmlFor="checkout-full-address" className="mb-1.5 block text-sm font-semibold text-slate-700">
                                            Açık Adres
                                        </label>
                                        <textarea
                                            id="checkout-full-address"
                                            rows={2}
                                            placeholder="Mahalle, sokak, bina ve daire numarası…"
                                            value={addressForm.data.full_address}
                                            onChange={(e) => addressForm.setData('full_address', e.target.value)}
                                            className="block w-full rounded-xl border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 shadow-xs focus:border-orange-500 focus:ring-2 focus:ring-orange-500/20"
                                        />
                                        {addressForm.errors.full_address && (
                                            <p className="mt-1 text-xs font-medium text-red-600">{addressForm.errors.full_address}</p>
                                        )}
                                    </div>

                                    <div className="flex justify-end">
                                        <button
                                            type="submit"
                                            disabled={addressForm.processing}
                                            className="rounded-xl bg-slate-900 px-5 py-2.5 text-xs font-extrabold text-white transition hover:bg-orange-600 disabled:opacity-50 cursor-pointer"
                                        >
                                            {addressForm.processing ? 'Kaydediliyor…' : 'Adresi Kaydet ve Seç'}
                                        </button>
                                    </div>
                                </form>
                            )}
                        </section>

                        {/* 2. Kart Bilgileri ve iyzico Sandbox Test Kartları */}
                        <section className="rounded-3xl border border-slate-200/80 bg-white p-6 shadow-xs">
                            <div className="flex flex-wrap items-center justify-between gap-3">
                                <div className="flex items-center gap-2.5">
                                    <span className="flex h-8 w-8 items-center justify-center rounded-xl bg-orange-500 text-sm font-extrabold text-white">
                                        2
                                    </span>
                                    <div>
                                        <h3 className="text-lg font-extrabold text-slate-900">Kart Bilgileri (iyzico 3D Secure)</h3>
                                        <p className="text-xs text-slate-500">
                                            Ödemeniz 3D Secure banka SMS doğrulaması tamamlanmadan tahsil edilmez.
                                        </p>
                                    </div>
                                </div>
                                <span className="rounded-xl bg-indigo-50 px-3 py-1.5 text-xs font-extrabold text-indigo-700 ring-1 ring-indigo-200/70">
                                    iyzico Sandbox
                                </span>
                            </div>

                            {/* Hızlı Test Kartı Seçici */}
                            {testCards.length > 0 && (
                                <div className="mt-4 rounded-2xl border border-dashed border-slate-300 bg-slate-50/90 p-4">
                                    <p className="text-xs font-extrabold uppercase tracking-wider text-slate-600">
                                        🧪 Sunum & Test İçin Tek Tıkla iyzico Sandbox Kartı Doldur:
                                    </p>
                                    <div className="mt-2.5 flex flex-wrap gap-2">
                                        {testCards.map((card) => (
                                            <button
                                                key={card.number}
                                                type="button"
                                                onClick={() => fillTestCard(card)}
                                                className={`inline-flex items-center gap-1.5 rounded-xl px-3.5 py-2 text-xs font-extrabold shadow-2xs transition cursor-pointer ${
                                                    card.outcome === 'success'
                                                        ? 'border border-emerald-300 bg-emerald-50 text-emerald-800 hover:bg-emerald-600 hover:text-white'
                                                        : 'border border-rose-300 bg-rose-50 text-rose-800 hover:bg-rose-600 hover:text-white'
                                                }`}
                                            >
                                                <span>{card.outcome === 'success' ? '✓' : '✕'}</span>
                                                <span>{card.label}</span>
                                            </button>
                                        ))}
                                    </div>
                                </div>
                            )}

                            {/* Görsel Kart Önizleme + Kart Form Alanları */}
                            <div className="mt-5 grid gap-5 lg:grid-cols-[17rem_1fr]">
                                <div className="flex flex-col justify-between rounded-2xl bg-gradient-to-br from-slate-900 via-slate-800 to-orange-700 p-5 text-white shadow-md">
                                    <div className="flex items-center justify-between">
                                        <span className="rounded-md bg-white/15 px-2.5 py-1 text-[10px] font-extrabold uppercase tracking-widest">
                                            3D Secure
                                        </span>
                                        <span className="text-xs font-bold text-orange-200">iyzico</span>
                                    </div>
                                    <div className="my-5 font-mono text-base font-bold tracking-widest text-white">
                                        {paymentForm.data.card_number || '•••• •••• •••• ••••'}
                                    </div>
                                    <div className="flex items-end justify-between gap-2 text-xs">
                                        <div className="min-w-0">
                                            <span className="block text-[10px] uppercase text-slate-300">Kart Sahibi</span>
                                            <span className="block truncate font-bold uppercase">
                                                {paymentForm.data.card_holder_name || 'AD SOYAD'}
                                            </span>
                                        </div>
                                        <div className="shrink-0 text-right">
                                            <span className="block text-[10px] uppercase text-slate-300">SKT</span>
                                            <span className="font-mono font-bold">
                                                {paymentForm.data.expire_month}/{String(paymentForm.data.expire_year).slice(-2)}
                                            </span>
                                        </div>
                                    </div>
                                </div>

                                <div className="grid gap-4">
                                    <Field
                                        label="Kart Üzerindeki Ad Soyad"
                                        name="card_holder_name"
                                        autoComplete="cc-name"
                                        placeholder="Örn: Ahmet Yılmaz"
                                        value={paymentForm.data.card_holder_name}
                                        onChange={(e) => paymentForm.setData('card_holder_name', e.target.value)}
                                        error={paymentForm.errors.card_holder_name}
                                    />

                                    <Field
                                        label="Kart Numarası"
                                        name="card_number"
                                        inputMode="numeric"
                                        autoComplete="cc-number"
                                        placeholder="5528 7900 0000 0008"
                                        maxLength={19}
                                        value={paymentForm.data.card_number}
                                        onChange={(e) =>
                                            paymentForm.setData('card_number', formatCardNumberDisplay(e.target.value))
                                        }
                                        error={paymentForm.errors.card_number}
                                    />

                                    <div className="grid grid-cols-3 gap-3">
                                        <div>
                                            <label htmlFor="expire_month" className="mb-1.5 block text-sm font-semibold text-slate-700">
                                                Ay
                                            </label>
                                            <select
                                                id="expire_month"
                                                name="expire_month"
                                                value={paymentForm.data.expire_month}
                                                onChange={(e) => paymentForm.setData('expire_month', e.target.value)}
                                                className={selectClass}
                                            >
                                                {months.map((month) => (
                                                    <option key={month} value={month}>
                                                        {month}
                                                    </option>
                                                ))}
                                            </select>
                                            {paymentForm.errors.expire_month && (
                                                <p className="mt-1 text-xs font-medium text-red-600">{paymentForm.errors.expire_month}</p>
                                            )}
                                        </div>

                                        <div>
                                            <label htmlFor="expire_year" className="mb-1.5 block text-sm font-semibold text-slate-700">
                                                Yıl
                                            </label>
                                            <select
                                                id="expire_year"
                                                name="expire_year"
                                                value={paymentForm.data.expire_year}
                                                onChange={(e) => paymentForm.setData('expire_year', e.target.value)}
                                                className={selectClass}
                                            >
                                                {years.map((year) => (
                                                    <option key={year} value={year}>
                                                        {year}
                                                    </option>
                                                ))}
                                            </select>
                                            {paymentForm.errors.expire_year && (
                                                <p className="mt-1 text-xs font-medium text-red-600">{paymentForm.errors.expire_year}</p>
                                            )}
                                        </div>

                                        <Field
                                            label="CVC / CVV"
                                            name="cvc"
                                            inputMode="numeric"
                                            autoComplete="cc-csc"
                                            placeholder="123"
                                            maxLength={4}
                                            value={paymentForm.data.cvc}
                                            onChange={(e) =>
                                                paymentForm.setData('cvc', e.target.value.replace(/\D+/g, '').slice(0, 4))
                                            }
                                            error={paymentForm.errors.cvc}
                                        />
                                    </div>
                                </div>
                            </div>
                        </section>

                        {/* 3. Satıcı Bazlı Alt Sipariş Paketleri Önizlemesi */}
                        <section className="rounded-3xl border border-slate-200/80 bg-white p-6 shadow-xs">
                            <div className="flex flex-wrap items-center justify-between gap-2">
                                <div className="flex items-center gap-2.5">
                                    <span className="flex h-8 w-8 items-center justify-center rounded-xl bg-slate-900 text-sm font-extrabold text-white">
                                        3
                                    </span>
                                    <div>
                                        <h3 className="text-lg font-extrabold text-slate-900">
                                            Oluşturulacak Mağaza Paketleri ({sellerGroups.length} Alt Sipariş)
                                        </h3>
                                        <p className="text-xs text-slate-500">
                                            Tek ödemeyle 1 ana sipariş ve her satıcı mağaza için ayrı takip edilebilir alt sipariş oluşturulur.
                                        </p>
                                    </div>
                                </div>
                                <Link href="/sepet" className="text-xs font-bold text-orange-600 hover:underline">
                                    Sepeti Düzenle →
                                </Link>
                            </div>

                            <div className="mt-4 grid gap-3">
                                {sellerGroups.map((group, index) => (
                                    <div
                                        key={group.sellerId}
                                        className="rounded-2xl border border-slate-200/90 bg-slate-50/60 p-4"
                                    >
                                        <div className="flex flex-wrap items-center justify-between gap-2 border-b border-slate-200/70 pb-2.5">
                                            <div className="flex items-center gap-2">
                                                <span className="rounded-lg bg-orange-100 px-2 py-0.5 text-xs font-extrabold text-orange-800">
                                                    Paket {index + 1}
                                                </span>
                                                <span className="text-sm font-extrabold text-slate-900">
                                                    {group.sellerName}
                                                </span>
                                            </div>
                                            <span className="text-xs font-bold text-slate-600">
                                                Kargo:{' '}
                                                <strong className={group.hasFreeShipping ? 'text-emerald-700' : 'text-slate-900'}>
                                                    {group.hasFreeShipping ? 'Ücretsiz' : currency.format(Number(group.shippingCost))}
                                                </strong>
                                            </span>
                                        </div>

                                        <ul className="mt-2.5 divide-y divide-slate-200/60 text-xs">
                                            {group.items.map((item) => (
                                                <li key={item.id} className="flex items-center justify-between gap-3 py-2">
                                                    <div className="min-w-0">
                                                        <p className="truncate font-bold text-slate-800">
                                                            {item.productName}
                                                        </p>
                                                        <p className="text-slate-500">
                                                            {item.variant ? `${item.variant} · ` : ''}
                                                            {item.quantity} adet × {currency.format(Number(item.unitPrice))}
                                                        </p>
                                                    </div>
                                                    <span className="shrink-0 font-extrabold text-slate-900">
                                                        {currency.format(Number(item.lineTotal))}
                                                    </span>
                                                </li>
                                            ))}
                                        </ul>
                                    </div>
                                ))}
                            </div>
                        </section>
                    </div>

                    {/* Sağ Sütun: Sipariş Özeti + Mesafeli Satış Sözleşmesi + Ödeme Butonu */}
                    <aside className="grid gap-4 lg:sticky lg:top-28">
                        <form
                            onSubmit={submitPayment}
                            className="grid gap-4 rounded-3xl border border-slate-200/80 bg-white p-6 shadow-xs"
                        >
                            <h3 className="text-lg font-extrabold text-slate-900">Ödeme Özeti</h3>

                            <div className="grid gap-2.5 text-sm">
                                <div className="flex justify-between gap-3 text-slate-600">
                                    <span>Ürünlerin Toplamı</span>
                                    <span className="font-bold text-slate-900">
                                        {currency.format(Number(summary.subtotal ?? 0))}
                                    </span>
                                </div>

                                <div className="flex justify-between gap-3 text-slate-600">
                                    <span>Kargo Toplamı ({sellerGroups.length} mağaza)</span>
                                    <span className={`font-bold ${shippingTotal === 0 ? 'text-emerald-600' : 'text-slate-900'}`}>
                                        {shippingTotal === 0 ? 'Ücretsiz' : currency.format(shippingTotal)}
                                    </span>
                                </div>

                                {appliedCoupon && discountAmount > 0 && (
                                    <div className="flex justify-between gap-3 text-emerald-700">
                                        <span>Kupon ({appliedCoupon.code})</span>
                                        <span className="font-extrabold">−{currency.format(discountAmount)}</span>
                                    </div>
                                )}
                            </div>

                            <div className="flex items-baseline justify-between border-t border-slate-200 pt-3.5">
                                <span className="text-base font-extrabold text-slate-900">Ödenecek Tutar</span>
                                <span className="text-2xl font-extrabold tracking-tight text-orange-600">
                                    {currency.format(grandTotal)}
                                </span>
                            </div>

                            {selectedAddress && (
                                <div className="rounded-2xl bg-slate-50 p-3.5 text-xs text-slate-600">
                                    <span className="font-extrabold text-slate-800">Teslimat: </span>
                                    {selectedAddress.title} ({selectedAddress.district} / {selectedAddress.city})
                                </div>
                            )}

                            {/* Mesafeli Satış Sözleşmesi Onayı */}
                            <div className="rounded-2xl border border-slate-200 bg-slate-50/70 p-3.5">
                                <label className="flex cursor-pointer items-start gap-2.5 text-xs leading-5 text-slate-700">
                                    <input
                                        type="checkbox"
                                        name="distance_sales_accepted"
                                        checked={paymentForm.data.distance_sales_accepted}
                                        onChange={(e) => paymentForm.setData('distance_sales_accepted', e.target.checked)}
                                        className="mt-0.5 h-4 w-4 rounded border-slate-300 text-orange-600 focus:ring-orange-500"
                                    />
                                    <span>
                                        <strong>Ön Bilgilendirme Formu</strong>’nu ve{' '}
                                        <strong>Mesafeli Satış Sözleşmesi</strong>’ni okudum, kabul ediyorum.
                                    </span>
                                </label>

                                <button
                                    type="button"
                                    onClick={() => setShowContractText((prev) => !prev)}
                                    className="mt-2 pl-6 text-[11px] font-bold text-orange-600 hover:underline cursor-pointer"
                                >
                                    {showContractText ? 'Sözleşme özetini gizle ▲' : 'Sözleşme özetini görüntüle ▼'}
                                </button>

                                {showContractText && (
                                    <div className="mt-2.5 max-h-44 overflow-y-auto rounded-xl border border-slate-200 bg-white p-3 text-[11px] leading-4 text-slate-600">
                                        <p className="font-bold text-slate-800">MESAFELİ SATIŞ SÖZLEŞMESİ ÖZETİ</p>
                                        <p className="mt-1">
                                            <strong>Alıcı:</strong> {user?.name} ({user?.email})
                                        </p>
                                        <p className="mt-1">
                                            <strong>Satıcı Mağaza(lar):</strong>{' '}
                                            {sellerGroups.map((g) => g.sellerName).join(', ')}
                                        </p>
                                        <p className="mt-1">
                                            <strong>Toplam Bedel:</strong> {currency.format(grandTotal)} (KDV ve kargo dahil)
                                        </p>
                                        <p className="mt-1">
                                            6502 sayılı Tüketicinin Korunması Hakkında Kanun uyarınca alıcı, malın tesliminden itibaren 14 (on dört) gün içinde herhangi bir gerekçe göstermeksizin cayma hakkına sahiptir. Sipariş onaylandığında ürün fiyatları ve teslimat adresi sözleşme anındaki haliyle sabitlenir.
                                        </p>
                                    </div>
                                )}

                                {paymentForm.errors.distance_sales_accepted && (
                                    <p role="alert" className="mt-2 text-xs font-bold text-red-600">
                                        {paymentForm.errors.distance_sales_accepted}
                                    </p>
                                )}
                            </div>

                            <button
                                type="submit"
                                disabled={paymentForm.processing || addresses.length === 0}
                                className="flex w-full items-center justify-center gap-2 rounded-xl bg-orange-500 px-5 py-3.5 text-sm font-extrabold text-white shadow-md shadow-orange-500/25 transition hover:bg-orange-600 disabled:cursor-not-allowed disabled:opacity-50 cursor-pointer"
                            >
                                <span>🔒</span>
                                <span>
                                    {paymentForm.processing
                                        ? '3D Secure Başlatılıyor…'
                                        : `3D Secure ile Güvenli Öde (${currency.format(grandTotal)})`}
                                </span>
                            </button>

                            <p className="text-center text-[11px] leading-4 text-slate-400">
                                Çift tıklama koruması (Idempotency Key) aktiftir; aynı sipariş mükerrer tahsil edilmez.
                            </p>
                        </form>
                    </aside>
                </div>
            </section>
        </Layout>
    );
}
