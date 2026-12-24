import { Head, Link, router, usePage } from '@inertiajs/react';
import { useEffect, useRef, useState } from 'react';

const flashMessages = {
    'verification-link-sent': 'Yeni bir doğrulama bağlantısı e-posta adresinize gönderildi.',
    'profile-updated': 'Profil bilgileriniz başarıyla güncellendi.',
    'password-updated': 'Parolanız başarıyla güncellendi.',
    'cart-added': 'Ürün sepetinize eklendi.',
    'cart-updated': 'Sepetinizdeki ürün adedi güncellendi.',
    'cart-item-removed': 'Ürün sepetinizden çıkarıldı.',
    'coupon-applied': 'İndirim kuponu sepetinize başarıyla uygulandı.',
    'coupon-removed': 'İndirim kuponu sepetinizden kaldırıldı.',
    'checkout-empty-cart': 'Ödeme adımına geçebilmek için sepetinizde en az 1 ürün bulunmalıdır.',
    'favorite-added': 'Ürün favori listenize eklendi.',
    'favorite-removed': 'Ürün favori listenizden çıkarıldı.',
    'address-created': 'Yeni teslimat adresiniz adres defterine kaydedildi.',
    'address-updated': 'Adres bilgileriniz güncellendi.',
    'address-default-updated': 'Varsayılan teslimat adresiniz değiştirildi.',
    'address-deleted': 'Adres kaydı silindi.',
    'product-images-uploaded': 'Ürün görselleri başarıyla yüklendi.',
    'seller-application-submitted': 'Satıcı başvurunuz alındı. Yönetici onayından sonra mağazanız açılacaktır.',
    'seller-application-approved': 'Satıcı başvurusu onaylandı ve mağaza yetkisi tanımlandı.',
    'seller-application-rejected': 'Satıcı başvurusu reddedildi.',
    'seller-product-created': 'Yeni ürün mağazanıza eklendi.',
    'seller-product-updated': 'Ürün ve varyant bilgileri güncellendi.',
    'seller-product-activated': 'Ürün mağazanızda yayına alındı.',
    'seller-product-deactivated': 'Ürün satışa kapatıldı.',
    'seller-product-deleted': 'Ürün mağazanızdan kaldırıldı.',
    'seller-product-kept-for-order-history': 'Geçmiş siparişleri korumak için ürün silinmedi ve pasife alındı.',
    'sub-order-status-updated': 'Alt sipariş durumu güncellendi ve müşteriye e-posta + site içi bildirim gönderildi.',
    'sub-order-cancelled': 'Alt sipariş iptal edildi ve ürün stokları geri yüklendi.',
    'return-request-created': '14 gün kolay iade talebiniz oluşturuldu ve satıcı mağazaya iletildi.',
    'return-request-decided': 'İade talebi kararı kaydedildi ve müşteriye bildirim gönderildi.',
    'review-submitted-for-approval': 'Yorum ve puanınız kaydedildi. Yönetici onayından sonra ürün sayfasında yayınlanacaktır.',
    'review-approved': 'Müşteri yorumu onaylandı ve ürün sayfasında yayına alındı.',
    'review-deleted': 'Yorum kaydı silindi.',
    'notifications-marked-read': 'Tüm bildirimleriniz okundu olarak işaretlendi.',
    'admin-brand-created': 'Yeni marka başarıyla eklendi.',
    'admin-brand-updated': 'Marka bilgileri güncellendi.',
    'admin-brand-deleted': 'Marka silindi.',
    'admin-product-status-updated': 'Ürünün yayın durumu güncellendi.',
    'admin-coupon-created': 'Yeni indirim kuponu oluşturuldu.',
    'admin-coupon-updated': 'İndirim kuponu güncellendi.',
    'admin-coupon-deleted': 'İndirim kuponu silindi.',
    'admin-banner-created': 'Yeni kampanya banner’ı eklendi.',
    'admin-banner-updated': 'Kampanya banner’ı güncellendi.',
    'admin-banner-deleted': 'Kampanya banner’ı silindi.',
    'admin-report-queued': 'Satış raporu üretim işi arka plan kuyruğuna (queue) eklendi.',
    'product-question-submitted': 'Sorunuz satıcıya iletildi. Cevaplandığında ürün sayfasında görünecektir.',
    'seller-question-answered': 'Müşteri sorusuna cevabınız kaydedildi ve ürün sayfasında yayınlandı.',
};

export default function Layout({ children, title = 'TıklaAl' }) {
    const {
        auth,
        cartCount = 0,
        favoriteIds = [],
        unreadNotificationCount = 0,
        categories: rawCategories = [],
        flash,
        search = '',
        locale = 'tr',
    } = usePage().props;
    const categories = Array.isArray(rawCategories) ? rawCategories : [];
    const isEn = locale === 'en';
    const [searchQuery, setSearchQuery] = useState(search);
    const [suggestions, setSuggestions] = useState([]);
    const [suggestionError, setSuggestionError] = useState('');
    const [showSuggestions, setShowSuggestions] = useState(false);
    const [megaMenuOpen, setMegaMenuOpen] = useState(false);
    const [dismissedFlash, setDismissedFlash] = useState(false);

    const searchContainerRef = useRef(null);
    const megaMenuRef = useRef(null);

    const user = auth?.user;
    const canShop = !user || user.canShop;
    const favoriteCount = Array.isArray(favoriteIds) ? favoriteIds.length : 0;
    const rawStatusMessage = flashMessages[flash?.status] ?? flash?.status;
    const statusMessage = !dismissedFlash ? rawStatusMessage : null;

    useEffect(() => {
        setDismissedFlash(false);
    }, [flash?.status]);

    useEffect(() => {
        setSearchQuery(search);
    }, [search]);

    useEffect(() => {
        function handleClickOutside(event) {
            if (searchContainerRef.current && !searchContainerRef.current.contains(event.target)) {
                setShowSuggestions(false);
            }
            if (megaMenuRef.current && !megaMenuRef.current.contains(event.target)) {
                setMegaMenuOpen(false);
            }
        }

        function handleKeyDown(event) {
            if (event.key === 'Escape') {
                setShowSuggestions(false);
                setMegaMenuOpen(false);
            }
        }

        document.addEventListener('mousedown', handleClickOutside);
        document.addEventListener('keydown', handleKeyDown);
        return () => {
            document.removeEventListener('mousedown', handleClickOutside);
            document.removeEventListener('keydown', handleKeyDown);
        };
    }, []);

    useEffect(() => {
        const query = searchQuery.trim();

        if (query.length < 2) {
            setSuggestions([]);
            setSuggestionError('');
            return undefined;
        }

        const controller = new AbortController();
        const timer = window.setTimeout(async () => {
            try {
                const response = await fetch(`/arama/oneri?q=${encodeURIComponent(query)}`, {
                    headers: { Accept: 'application/json' },
                    signal: controller.signal,
                });

                if (!response.ok) {
                    throw new Error('Arama önerileri şu anda yüklenemiyor.');
                }

                const data = await response.json();
                setSuggestions(data);
                setSuggestionError('');
            } catch (error) {
                if (error.name !== 'AbortError') {
                    setSuggestions([]);
                    setSuggestionError('Arama önerileri yüklenemedi. Aramayı göndermeyi deneyin.');
                }
            }
        }, 200);

        return () => {
            window.clearTimeout(timer);
            controller.abort();
        };
    }, [searchQuery]);

    function handleSearchSubmit(event) {
        event.preventDefault();
        setShowSuggestions(false);
        const trimmed = searchQuery.trim();
        router.get('/', trimmed ? { q: trimmed } : {}, { preserveScroll: false });
    }

    return (
        <div className="flex min-h-screen flex-col bg-slate-50 text-slate-900">
            <Head title={title === 'TıklaAl' ? 'TıklaAl — Türkiye’nin Çok Satıcılı Alışveriş Pazaryeri' : `${title} | TıklaAl`} />

            {/* Üst Bilgi Şeridi */}
            <div className="bg-slate-900 text-xs text-slate-300">
                <div className="mx-auto flex max-w-7xl flex-wrap items-center justify-between gap-2 px-4 py-2 sm:px-6 lg:px-8">
                    <div className="flex flex-wrap items-center gap-4">
                        <span className="inline-flex items-center gap-1.5 font-medium text-orange-400">
                            <span aria-hidden="true">⚡</span>{' '}
                            {isEn ? 'Free Shipping Over 300 TL Per Store' : 'Mağaza Başına 300 TL Üzeri Kargo Bedava'}
                        </span>
                        <span className="hidden sm:inline text-slate-600">|</span>
                        <span className="hidden sm:inline">{isEn ? '14-Day Easy Returns' : '14 Gün Koşulsuz Kolay İade'}</span>
                        <span className="hidden md:inline text-slate-600">|</span>
                        <span className="hidden md:inline">{isEn ? '100% Secure Shopping' : '%100 Güvenli Alışveriş'}</span>
                    </div>
                    <div className="flex items-center gap-4 font-medium">
                        {(!user || user.canShop) && (
                            <Link href={user ? '/satici-basvurusu' : '/register'} className="text-orange-300 transition hover:text-white">
                                {isEn ? 'Sell on TıklaAl' : 'TıklaAl’da Satıcı Ol'}
                            </Link>
                        )}
                        {user?.isApprovedSeller && (
                            <Link href="/satici" className="text-emerald-400 transition hover:text-white">
                                {isEn ? 'Seller Center →' : 'Mağaza Yönetim Paneli →'}
                            </Link>
                        )}
                        {user?.isAdmin && (
                            <Link href="/admin" className="text-amber-300 transition hover:text-white">
                                {isEn ? 'Admin Panel →' : 'Platform Yönetimi →'}
                            </Link>
                        )}
                        <div className="inline-flex items-center overflow-hidden rounded-lg border border-slate-700 bg-slate-800 text-[11px] font-extrabold">
                            <button
                                type="button"
                                onClick={() => router.post('/dil/tr', {}, { preserveScroll: true })}
                                className={`px-2 py-0.5 transition ${!isEn ? 'bg-orange-500 text-white' : 'text-slate-300 hover:text-white'}`}
                            >
                                TR
                            </button>
                            <button
                                type="button"
                                onClick={() => router.post('/dil/en', {}, { preserveScroll: true })}
                                className={`px-2 py-0.5 transition ${isEn ? 'bg-orange-500 text-white' : 'text-slate-300 hover:text-white'}`}
                            >
                                EN
                            </button>
                        </div>
                    </div>
                </div>
            </div>

            {/* Ana Header */}
            <header className="sticky top-0 z-40 border-b border-slate-200/80 bg-white/95 backdrop-blur-md shadow-xs">
                <div className="mx-auto flex max-w-7xl flex-wrap items-center gap-4 px-4 py-3.5 sm:px-6 lg:px-8">
                    {/* Marka Logosu */}
                    <Link href="/" className="group flex items-center gap-2.5 shrink-0">
                        <span className="flex h-10 w-10 items-center justify-center rounded-xl bg-gradient-to-br from-orange-500 to-orange-600 text-white shadow-sm shadow-orange-500/25 transition group-hover:scale-105">
                            <svg className="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2.2">
                                <path strokeLinecap="round" strokeLinejoin="round" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z" />
                            </svg>
                        </span>
                        <div className="leading-none">
                            <span className="text-2xl font-extrabold tracking-tight text-slate-900">
                                Tıkla<span className="text-orange-600">Al</span>
                            </span>
                            <span className="block text-[10px] font-semibold uppercase tracking-widest text-slate-400">
                                Pazaryeri
                            </span>
                        </div>
                    </Link>

                    {/* Akıllı Arama Çubuğu */}
                    <form
                        ref={searchContainerRef}
                        action="/"
                        method="get"
                        role="search"
                        onSubmit={handleSearchSubmit}
                        className="relative order-3 flex w-full flex-1 items-center sm:order-none sm:mx-4 sm:min-w-72"
                    >
                        <label className="sr-only" htmlFor="storefront-search">Ürün ara</label>
                        <div className="relative flex w-full items-center">
                            <svg
                                aria-hidden="true"
                                className="pointer-events-none absolute left-3.5 h-4 w-4 text-slate-400"
                                viewBox="0 0 24 24"
                                fill="none"
                                stroke="currentColor"
                                strokeWidth="2"
                            >
                                <circle cx="11" cy="11" r="8" />
                                <path strokeLinecap="round" d="m21 21-4.35-4.35" />
                            </svg>
                            <input
                                id="storefront-search"
                                name="q"
                                type="search"
                                autoComplete="off"
                                value={searchQuery}
                                onFocus={() => setShowSuggestions(true)}
                                onChange={(event) => {
                                    setSearchQuery(event.target.value);
                                    setShowSuggestions(true);
                                }}
                                aria-controls="storefront-suggestions"
                                aria-expanded={showSuggestions && suggestions.length > 0}
                                placeholder="Aradığınız ürün, kategori veya markayı yazın…"
                                className="w-full rounded-xl border-slate-200 bg-slate-100/80 py-2.5 pl-10 pr-24 text-sm text-slate-900 placeholder:text-slate-400 transition focus:border-orange-500 focus:bg-white focus:ring-2 focus:ring-orange-500/20"
                            />
                            <button
                                type="submit"
                                className="absolute right-1.5 rounded-lg bg-orange-500 px-4 py-1.5 text-sm font-semibold text-white shadow-xs transition hover:bg-orange-600 cursor-pointer"
                            >
                                Ara
                            </button>
                        </div>

                        {showSuggestions && (suggestions.length > 0 || suggestionError) && (
                            <div
                                id="storefront-suggestions"
                                role="listbox"
                                aria-label="Arama önerileri"
                                className="absolute left-0 right-0 top-full z-50 mt-2 overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-xl"
                            >
                                <div className="border-b border-slate-100 bg-slate-50/80 px-4 py-2 text-xs font-semibold uppercase tracking-wider text-slate-500">
                                    Önerilen Ürün ve Markalar
                                </div>
                                {suggestions.map((suggestion) => (
                                    <Link
                                        key={suggestion.slug}
                                        href={`/urun/${suggestion.slug}`}
                                        role="option"
                                        onClick={() => setShowSuggestions(false)}
                                        className="flex items-center justify-between gap-3 border-b border-slate-100 px-4 py-3 text-sm text-slate-800 transition last:border-0 hover:bg-orange-50/60"
                                    >
                                        <div className="min-w-0">
                                            <span className="font-semibold text-slate-900">{suggestion.name}</span>
                                            {suggestion.brand && (
                                                <span className="ml-2 inline-flex items-center rounded-md bg-slate-100 px-2 py-0.5 text-xs font-medium text-slate-600">
                                                    {suggestion.brand}
                                                </span>
                                            )}
                                        </div>
                                        {suggestion.category && (
                                            <span className="shrink-0 text-xs text-slate-400">{suggestion.category}</span>
                                        )}
                                    </Link>
                                ))}
                                {suggestionError && (
                                    <p role="status" className="px-4 py-3 text-sm text-red-700">{suggestionError}</p>
                                )}
                            </div>
                        )}
                    </form>

                    {/* Sağ Aksiyonlar: Hesap, Favoriler ve Sepet */}
                    <div className="ml-auto flex items-center gap-2 text-sm">
                        {user ? (
                            <div className="flex flex-wrap items-center gap-1.5">
                                <Link
                                    href="/hesabim/bildirimler"
                                    aria-label="Bildirimlerim"
                                    className="relative inline-flex items-center gap-1 rounded-xl px-2.5 py-2 font-semibold text-slate-700 transition hover:bg-slate-100 hover:text-orange-600"
                                >
                                    <svg className="h-4 w-4 text-slate-500" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2">
                                        <path strokeLinecap="round" strokeLinejoin="round" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9" />
                                    </svg>
                                    {unreadNotificationCount > 0 && (
                                        <span className="inline-flex min-w-5 items-center justify-center rounded-full bg-orange-500 px-1.5 py-0.5 text-[11px] font-extrabold text-white">
                                            {unreadNotificationCount}
                                        </span>
                                    )}
                                </Link>
                                <Link
                                    href="/hesabim"
                                    className="inline-flex items-center gap-1.5 rounded-xl px-3 py-2 font-semibold text-slate-700 transition hover:bg-slate-100 hover:text-orange-600"
                                >
                                    <svg className="h-4 w-4 text-slate-500" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2">
                                        <path strokeLinecap="round" strokeLinejoin="round" d="M20 21v-2a4 4 0 00-4-4H8a4 4 0 00-4 4v2" />
                                        <circle cx="12" cy="7" r="4" />
                                    </svg>
                                    <span>Hesabım</span>
                                </Link>
                                {user.isAdmin && (
                                    <Link
                                        href="/admin"
                                        className="rounded-xl bg-slate-900 px-3 py-2 text-xs font-semibold text-white transition hover:bg-slate-800"
                                    >
                                        Yönetim
                                    </Link>
                                )}
                                {user.isApprovedSeller && (
                                    <Link
                                        href="/satici"
                                        className="rounded-xl bg-emerald-600 px-3 py-2 text-xs font-semibold text-white transition hover:bg-emerald-700"
                                    >
                                        Satıcı paneli
                                    </Link>
                                )}
                                <button
                                    type="button"
                                    onClick={() => router.post('/logout')}
                                    className="rounded-xl px-2.5 py-2 text-xs font-semibold text-slate-500 transition hover:bg-red-50 hover:text-red-600 cursor-pointer"
                                >
                                    Çıkış yap
                                </button>
                            </div>
                        ) : (
                            <div className="flex items-center gap-2">
                                <Link
                                    href="/login"
                                    className="inline-flex items-center gap-1.5 rounded-xl border border-slate-200 bg-white px-3.5 py-2 font-semibold text-slate-700 transition hover:border-orange-300 hover:text-orange-600"
                                >
                                    Giriş yap
                                </Link>
                                <Link
                                    href="/register"
                                    className="rounded-xl bg-slate-900 px-3.5 py-2 font-semibold text-white transition hover:bg-slate-800"
                                >
                                    Kayıt ol
                                </Link>
                            </div>
                        )}

                        {canShop && (
                            <>
                                <Link
                                    href={user ? '/hesabim/favoriler' : '/login'}
                                    aria-label="Favorilerim"
                                    className="inline-flex items-center gap-1.5 rounded-xl border border-slate-200 bg-white px-3 py-2 font-semibold text-slate-700 transition hover:border-rose-300 hover:bg-rose-50 hover:text-rose-600"
                                >
                                    <svg
                                        className={`h-4 w-4 ${favoriteCount > 0 ? 'fill-rose-500 text-rose-500' : 'text-slate-500'}`}
                                        viewBox="0 0 24 24"
                                        fill="none"
                                        stroke="currentColor"
                                        strokeWidth="2"
                                    >
                                        <path strokeLinecap="round" strokeLinejoin="round" d="M20.84 4.61a5.5 5.5 0 00-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 00-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 000-7.78z" />
                                    </svg>
                                    <span className="hidden lg:inline">Favorilerim</span>
                                    {favoriteCount > 0 && (
                                        <span className="inline-flex min-w-5 items-center justify-center rounded-full bg-rose-500 px-1.5 py-0.5 text-xs font-bold text-white">
                                            {favoriteCount}
                                        </span>
                                    )}
                                </Link>

                                <Link
                                    href="/sepet"
                                    className="inline-flex items-center gap-2 rounded-xl bg-orange-50 px-3.5 py-2 font-semibold text-orange-700 ring-1 ring-orange-200/80 transition hover:bg-orange-500 hover:text-white hover:ring-orange-500"
                                >
                                    <svg className="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2">
                                        <circle cx="9" cy="21" r="1" />
                                        <circle cx="20" cy="21" r="1" />
                                        <path strokeLinecap="round" strokeLinejoin="round" d="M1 1h4l2.68 13.39a2 2 0 002 1.61h9.72a2 2 0 002-1.61L23 6H6" />
                                    </svg>
                                    <span className="hidden sm:inline">Sepet</span>
                                    <span className="inline-flex min-w-5 items-center justify-center rounded-full bg-orange-500 px-1.5 py-0.5 text-xs font-bold text-white">
                                        {cartCount}
                                    </span>
                                </Link>
                            </>
                        )}
                    </div>
                </div>

                {/* Kategori Barı ve Mega Menü */}
                <nav aria-label="Ürün kategorileri" className="border-t border-slate-100 bg-white">
                    <div className="mx-auto flex max-w-7xl items-center gap-2 px-4 py-1.5 sm:px-6 lg:px-8">
                        <div ref={megaMenuRef} className="relative shrink-0">
                            <button
                                type="button"
                                aria-expanded={megaMenuOpen}
                                onClick={() => setMegaMenuOpen((prev) => !prev)}
                                className="inline-flex items-center gap-2 rounded-lg bg-slate-900 px-3.5 py-2 text-xs font-bold uppercase tracking-wide text-white transition hover:bg-orange-600 cursor-pointer"
                            >
                                <svg className="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2.2">
                                    <path strokeLinecap="round" d="M4 6h16M4 12h16M4 18h16" />
                                </svg>
                                Tüm kategoriler
                            </button>

                            {megaMenuOpen && (
                                <div className="absolute left-0 z-50 mt-2 grid w-[min(92vw,60rem)] gap-6 rounded-2xl border border-slate-200 bg-white p-6 shadow-2xl sm:grid-cols-2 lg:grid-cols-3">
                                    {categories.length ? (
                                        categories.map((category) => (
                                            <section key={category.id} className="space-y-2.5">
                                                <h2 className="border-b border-slate-100 pb-1.5 text-sm font-bold text-slate-900">
                                                    <Link
                                                        href={`/kategori/${category.slug}`}
                                                        onClick={() => setMegaMenuOpen(false)}
                                                        className="inline-flex items-center gap-1.5 transition hover:text-orange-600"
                                                    >
                                                        <span>{category.name}</span>
                                                        <span aria-hidden="true" className="text-orange-500">›</span>
                                                    </Link>
                                                </h2>
                                                {category.children?.length > 0 && (
                                                    <ul className="grid gap-1.5 text-sm text-slate-600">
                                                        {category.children.map((child) => (
                                                            <li key={child.id}>
                                                                <Link
                                                                    href={`/kategori/${child.slug}`}
                                                                    onClick={() => setMegaMenuOpen(false)}
                                                                    className="block rounded-md px-1.5 py-0.5 transition hover:bg-orange-50 hover:text-orange-600"
                                                                >
                                                                    {child.name}
                                                                </Link>
                                                            </li>
                                                        ))}
                                                    </ul>
                                                )}
                                            </section>
                                        ))
                                    ) : (
                                        <p className="text-sm text-slate-600">Henüz kategori eklenmemiş.</p>
                                    )}
                                </div>
                            )}
                        </div>

                        <div className="flex items-center gap-1 overflow-x-auto py-0.5 no-scrollbar">
                            {categories.map((category) => (
                                <Link
                                    key={category.id}
                                    href={`/kategori/${category.slug}`}
                                    className="shrink-0 rounded-lg px-3 py-1.5 text-xs font-semibold text-slate-700 transition hover:bg-orange-50 hover:text-orange-600"
                                >
                                    {category.name}
                                </Link>
                            ))}
                        </div>
                    </div>
                </nav>
            </header>

            {/* Durum / Bildirim Mesajı */}
            {statusMessage && (
                <div role="status" className="mx-auto mt-5 w-full max-w-7xl px-4 sm:px-6 lg:px-8">
                    <div className="flex items-center justify-between gap-3 rounded-2xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-900 shadow-xs">
                        <div className="flex items-center gap-2.5">
                            <span className="flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-emerald-600 text-xs font-bold text-white">
                                ✓
                            </span>
                            <p>{statusMessage}</p>
                        </div>
                        <button
                            type="button"
                            onClick={() => setDismissedFlash(true)}
                            aria-label="Bildirimi kapat"
                            className="rounded-lg p-1 text-emerald-700 hover:bg-emerald-100 cursor-pointer"
                        >
                            ✕
                        </button>
                    </div>
                </div>
            )}

            {/* Ana İçerik */}
            <main className="mx-auto w-full max-w-7xl flex-1 px-4 py-8 sm:px-6 lg:px-8">
                <h1 className="sr-only">{title}</h1>
                {children}
            </main>

            {/* Profesyonel Pazaryeri Footer */}
            <footer className="mt-16 border-t border-slate-200 bg-white">
                <div className="mx-auto grid max-w-7xl gap-8 px-4 py-12 sm:grid-cols-2 sm:px-6 lg:grid-cols-4 lg:px-8">
                    <div className="space-y-3">
                        <Link href="/" className="inline-flex items-center gap-2">
                            <span className="flex h-8 w-8 items-center justify-center rounded-lg bg-orange-500 text-white font-bold">
                                T
                            </span>
                            <span className="text-xl font-extrabold text-slate-900">
                                Tıkla<span className="text-orange-600">Al</span>
                            </span>
                        </Link>
                        <p className="text-sm leading-6 text-slate-500">
                            Yüzlerce onaylı mağazayı ve binlerce orijinal ürünü güvenli alışveriş altyapısıyla buluşturan yeni nesil çok satıcılı pazaryeri platformu.
                        </p>
                    </div>

                    <div>
                        <h3 className="text-sm font-bold uppercase tracking-wider text-slate-900">Popüler Kategoriler</h3>
                        <ul className="mt-3 grid gap-2 text-sm text-slate-600">
                            {categories.slice(0, 5).map((cat) => (
                                <li key={cat.id}>
                                    <Link href={`/kategori/${cat.slug}`} className="transition hover:text-orange-600">
                                        {cat.name}
                                    </Link>
                                </li>
                            ))}
                        </ul>
                    </div>

                    <div>
                        <h3 className="text-sm font-bold uppercase tracking-wider text-slate-900">Müşteri & Satıcı</h3>
                        <ul className="mt-3 grid gap-2 text-sm text-slate-600">
                            <li>
                                <Link href="/sepet" className="transition hover:text-orange-600">
                                    Alışveriş Sepetim
                                </Link>
                            </li>
                            <li>
                                <Link href={user ? '/hesabim' : '/login'} className="transition hover:text-orange-600">
                                    Hesabım ve Adres Defterim
                                </Link>
                            </li>
                            <li>
                                <Link href={user ? '/satici-basvurusu' : '/register'} className="transition hover:text-orange-600">
                                    TıklaAl’da Mağaza Aç
                                </Link>
                            </li>
                        </ul>
                    </div>

                    <div>
                        <h3 className="text-sm font-bold uppercase tracking-wider text-slate-900">Güvenli Alışveriş</h3>
                        <div className="mt-3 flex flex-wrap gap-2">
                            <span className="rounded-lg border border-slate-200 bg-slate-50 px-3 py-1.5 text-xs font-semibold text-slate-700">
                                256-Bit SSL
                            </span>
                            <span className="rounded-lg border border-slate-200 bg-slate-50 px-3 py-1.5 text-xs font-semibold text-slate-700">
                                3D Secure Ödeme
                            </span>
                            <span className="rounded-lg border border-slate-200 bg-slate-50 px-3 py-1.5 text-xs font-semibold text-slate-700">
                                Hızlı Teslimat
                            </span>
                        </div>
                    </div>
                </div>

                <div className="border-t border-slate-100 bg-slate-50">
                    <div className="mx-auto flex max-w-7xl flex-col gap-3 px-4 py-5 text-xs text-slate-500 sm:flex-row sm:items-center sm:justify-between sm:px-6 lg:px-8">
                        <p>&copy; {new Date().getFullYear()} TıklaAl Pazaryeri A.Ş. Tüm hakları saklıdır.</p>
                        <nav aria-label="Alt menü" className="flex gap-5 font-medium">
                            <Link href="/" className="hover:text-orange-600">Ana sayfa</Link>
                            {!user && <Link href="/login" className="hover:text-orange-600">Giriş yap</Link>}
                            {!user && <Link href="/register" className="hover:text-orange-600">Kayıt ol</Link>}
                        </nav>
                    </div>
                </div>
            </footer>
        </div>
    );
}
