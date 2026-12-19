import { Link, usePage } from '@inertiajs/react';

export default function AccountNav({ active = 'dashboard' }) {
    const { auth, unreadNotificationCount = 0 } = usePage().props;
    const canShop = auth?.user?.canShop;

    const tabs = [
        { key: 'dashboard', label: 'Hesap Özeti', href: '/hesabim', show: true },
        { key: 'orders', label: 'Siparişlerim', href: '/hesabim/siparisler', show: canShop },
        {
            key: 'notifications',
            label: unreadNotificationCount > 0 ? `Bildirimlerim (${unreadNotificationCount})` : 'Bildirimlerim',
            href: '/hesabim/bildirimler',
            show: true,
        },
        { key: 'favorites', label: 'Favorilerim', href: '/hesabim/favoriler', show: canShop },
        { key: 'addresses', label: 'Adres Defterim', href: '/hesabim/adresler', show: canShop },
        { key: 'profile', label: 'Profil & Güvenlik', href: '/profile', show: true },
    ].filter((tab) => tab.show);

    return (
        <nav
            aria-label="Hesabım menüsü"
            className="flex flex-wrap items-center gap-2 rounded-2xl border border-slate-200/80 bg-white p-2 shadow-xs"
        >
            {tabs.map((tab) => {
                const isActive = tab.key === active;
                return (
                    <Link
                        key={tab.key}
                        href={tab.href}
                        className={`rounded-xl px-4 py-2 text-sm font-bold transition ${
                            isActive
                                ? 'bg-orange-500 text-white shadow-xs'
                                : 'text-slate-600 hover:bg-orange-50 hover:text-orange-600'
                        }`}
                    >
                        {tab.label}
                    </Link>
                );
            })}
        </nav>
    );
}
