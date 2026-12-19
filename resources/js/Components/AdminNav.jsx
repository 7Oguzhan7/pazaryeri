import { Link } from '@inertiajs/react';

const tabs = [
    { key: 'dashboard', label: '📊 Raporlar & Özet', href: '/admin' },
    { key: 'orders', label: '🧾 Siparişler', href: '/admin/orders' },
    { key: 'sellers', label: '🏪 Satıcılar', href: '/admin/sellers' },
    { key: 'categories', label: '🗂️ Kategoriler', href: '/admin/categories' },
    { key: 'brands', label: '🏷️ Markalar', href: '/admin/brands' },
    { key: 'products', label: '📦 Ürünler', href: '/admin/products' },
    { key: 'coupons', label: '🎟️ Kuponlar', href: '/admin/coupons' },
    { key: 'banners', label: '🖼️ Bannerlar', href: '/admin/banners' },
    { key: 'reviews', label: '★ Yorumlar', href: '/admin/reviews' },
    { key: 'users', label: '👥 Kullanıcılar', href: '/admin/users' },
];

export default function AdminNav({ active = 'dashboard' }) {
    return (
        <nav
            aria-label="Yönetim paneli menüsü"
            className="flex flex-wrap items-center gap-1.5 rounded-2xl border border-slate-200/80 bg-white p-2 shadow-xs"
        >
            {tabs.map((tab) => {
                const isActive = tab.key === active;
                return (
                    <Link
                        key={tab.key}
                        href={tab.href}
                        className={`rounded-xl px-3.5 py-2 text-xs font-extrabold transition ${
                            isActive
                                ? 'bg-slate-900 text-white shadow-xs'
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
