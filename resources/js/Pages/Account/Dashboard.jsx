import { Link, usePage } from '@inertiajs/react';
import AccountNav from '../../Components/AccountNav';
import Layout from '../../Components/Layout';
import ProductCard from '../../Components/ProductCard';

export default function Dashboard({ stats = {}, defaultAddress = null, recentFavorites = [] }) {
    const { auth } = usePage().props;
    const user = auth.user;

    return (
        <Layout title="Hesabım">
            <section className="grid gap-6">
                <AccountNav active="dashboard" />

                <header className="flex flex-wrap items-center justify-between gap-4 rounded-3xl bg-gradient-to-r from-slate-900 via-slate-800 to-orange-700 p-8 text-white shadow-md">
                    <div>
                        <span className="rounded-full bg-white/15 px-3 py-1 text-xs font-bold text-orange-200">
                            TıklaAl Hesabım
                        </span>
                        <h2 className="mt-2 text-2xl font-extrabold sm:text-3xl">Merhaba, {user.name}</h2>
                        <p className="mt-1 text-sm text-slate-200">{user.email}</p>
                    </div>
                    <div className="flex flex-wrap gap-2.5">
                        {user.isAdmin && (
                            <Link
                                href="/admin"
                                className="rounded-xl bg-orange-500 px-5 py-2.5 text-sm font-bold text-white shadow-xs transition hover:bg-orange-600"
                            >
                                📊 Yönetim Paneline Git →
                            </Link>
                        )}
                        {user.isApprovedSeller && (
                            <Link
                                href="/satici"
                                className="rounded-xl bg-emerald-500 px-5 py-2.5 text-sm font-bold text-white shadow-xs transition hover:bg-emerald-600"
                            >
                                🏪 Satıcı Paneline Git →
                            </Link>
                        )}
                        {user.canShop && (
                            <Link
                                href="/sepet"
                                className="rounded-xl bg-orange-500 px-5 py-2.5 text-sm font-bold text-white shadow-xs transition hover:bg-orange-600"
                            >
                                🛒 Sepetime Git
                            </Link>
                        )}
                        <Link
                            href="/profile"
                            className="rounded-xl bg-white/15 px-5 py-2.5 text-sm font-bold text-white transition hover:bg-white/25"
                        >
                            Profilimi düzenle
                        </Link>
                    </div>
                </header>

                {user.canShop && (
                    <>
                        <div className="grid gap-4 sm:grid-cols-3">
                            {[
                                ['Kayıtlı Adreslerim', stats.addressCount ?? 0, '📍', '/hesabim/adresler'],
                                ['Favori Ürünlerim', stats.favoriteCount ?? 0, '❤️', '/hesabim/favoriler'],
                                ['Siparişlerim', stats.orderCount ?? 0, '📦', '/hesabim/siparisler'],
                            ].map(([label, count, icon, href]) => (
                                <Link
                                    key={label}
                                    href={href}
                                    className="group rounded-2xl border border-slate-200/80 bg-white p-5 shadow-xs transition hover:border-orange-300 hover:shadow-md"
                                >
                                    <div className="flex items-center justify-between">
                                        <span className="text-xs font-bold uppercase tracking-wider text-slate-500 group-hover:text-orange-600">
                                            {label}
                                        </span>
                                        <span className="flex h-9 w-9 items-center justify-center rounded-xl bg-orange-50 text-base">
                                            {icon}
                                        </span>
                                    </div>
                                    <p className="mt-3 text-3xl font-extrabold text-slate-900">{count}</p>
                                </Link>
                            ))}
                        </div>

                        {/* Varsayılan Teslimat Adresi Özeti */}
                        <div className="rounded-3xl border border-slate-200/80 bg-white p-6 shadow-xs">
                            <div className="flex flex-wrap items-center justify-between gap-3">
                                <h3 className="text-lg font-extrabold text-slate-900">Varsayılan Teslimat Adresim</h3>
                                <Link href="/hesabim/adresler" className="text-sm font-bold text-orange-600 hover:underline">
                                    Adres Defterini Yönet →
                                </Link>
                            </div>
                            {defaultAddress ? (
                                <div className="mt-4 rounded-2xl border border-orange-200/80 bg-orange-50/40 p-4">
                                    <div className="flex items-center gap-2">
                                        <span className="font-bold text-slate-900">{defaultAddress.title}</span>
                                        <span className="rounded-full bg-orange-500 px-2.5 py-0.5 text-[11px] font-bold text-white">
                                            Varsayılan
                                        </span>
                                    </div>
                                    <p className="mt-1 text-xs font-semibold text-slate-600">
                                        {defaultAddress.district} / {defaultAddress.city}
                                    </p>
                                    <p className="mt-1 text-sm text-slate-700">{defaultAddress.fullAddress}</p>
                                </div>
                            ) : (
                                <p className="mt-3 text-sm text-slate-500">
                                    Henüz kayıtlı bir teslimat adresiniz bulunmuyor.{' '}
                                    <Link href="/hesabim/adresler" className="font-bold text-orange-600 hover:underline">
                                        Yeni adres ekleyin
                                    </Link>
                                </p>
                            )}
                        </div>

                        {/* Son Favoriler Önizleme */}
                        {recentFavorites.length > 0 && (
                            <div className="grid gap-4">
                                <div className="flex items-center justify-between">
                                    <h3 className="text-lg font-extrabold text-slate-900">Son Favorilediğim Ürünler</h3>
                                    <Link href="/hesabim/favoriler" className="text-sm font-bold text-orange-600 hover:underline">
                                        Tümünü Gör →
                                    </Link>
                                </div>
                                <div className="grid grid-cols-2 gap-4 sm:grid-cols-4">
                                    {recentFavorites.map((product) => (
                                        <ProductCard key={product.id} product={product} />
                                    ))}
                                </div>
                            </div>
                        )}
                    </>
                )}
            </section>
        </Layout>
    );
}
