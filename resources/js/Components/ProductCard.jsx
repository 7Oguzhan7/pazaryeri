import { Link, router, usePage } from '@inertiajs/react';

const currency = new Intl.NumberFormat('tr-TR', {
    style: 'currency',
    currency: 'TRY',
});

export default function ProductCard({ product }) {
    const { auth, favoriteIds = [] } = usePage().props;
    const user = auth?.user;
    const canFavorite = !user || user.canShop;
    const isFavorited = Array.isArray(favoriteIds) && favoriteIds.includes(product.id);
    const discount = product.discountPercentage;

    function toggleFavorite(event) {
        event.preventDefault();
        event.stopPropagation();

        if (!user) {
            router.visit('/login');
            return;
        }

        router.post(`/favoriler/${product.id}`, {}, { preserveScroll: true });
    }

    return (
        <article className="group relative flex flex-col overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-xs transition duration-200 hover:-translate-y-0.5 hover:border-orange-300 hover:shadow-lg">
            {canFavorite && (
                <button
                    type="button"
                    onClick={toggleFavorite}
                    aria-label={isFavorited ? 'Favorilerden çıkar' : 'Favorilere ekle'}
                    aria-pressed={isFavorited}
                    className="absolute right-2.5 top-2.5 z-20 flex h-9 w-9 items-center justify-center rounded-full border border-slate-200/80 bg-white/95 shadow-sm transition hover:scale-110 hover:border-rose-300 cursor-pointer"
                >
                    <svg
                        className={`h-4 w-4 transition ${
                            isFavorited ? 'fill-rose-500 text-rose-500' : 'text-slate-400 hover:text-rose-500'
                        }`}
                        viewBox="0 0 24 24"
                        fill="none"
                        stroke="currentColor"
                        strokeWidth="2.2"
                    >
                        <path
                            strokeLinecap="round"
                            strokeLinejoin="round"
                            d="M20.84 4.61a5.5 5.5 0 00-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 00-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 000-7.78z"
                        />
                    </svg>
                </button>
            )}

            <Link href={`/urun/${product.slug}`} className="flex flex-1 flex-col">
                <div className="relative aspect-square overflow-hidden bg-slate-100">
                    {product.image ? (
                        <img
                            src={product.image}
                            alt={product.name}
                            className="h-full w-full object-cover transition duration-300 group-hover:scale-105"
                            loading="lazy"
                            decoding="async"
                        />
                    ) : (
                        <div className="flex h-full w-full items-center justify-center bg-gradient-to-br from-orange-50 to-slate-100 p-6 text-center text-sm font-semibold text-slate-500">
                            {product.name}
                        </div>
                    )}

                    {/* Sol Üst Rozetler */}
                    <div className="absolute left-2.5 top-2.5 flex flex-col gap-1.5">
                        {discount > 0 && (
                            <span className="inline-flex items-center rounded-lg bg-red-600 px-2 py-1 text-[11px] font-extrabold text-white shadow-xs">
                                %{discount} İndirim
                            </span>
                        )}
                        {product.soldUnits > 0 && (
                            <span className="inline-flex items-center gap-1 rounded-lg bg-orange-500 px-2 py-1 text-[11px] font-bold text-white shadow-xs">
                                🔥 Çok Satan
                            </span>
                        )}
                    </div>
                </div>

                <div className="flex flex-1 flex-col justify-between gap-3 p-4">
                    <div className="space-y-1.5">
                        <h3 className="line-clamp-2 min-h-10 text-sm leading-5 text-slate-800 group-hover:text-orange-600">
                            {product.brandName && (
                                <span className="mr-1.5 font-extrabold text-slate-900">{product.brandName}</span>
                            )}
                            <span className="font-medium">{product.name}</span>
                        </h3>

                        <div className="flex items-center gap-1.5 text-xs">
                            {product.averageRating > 0 ? (
                                <>
                                    <span className="font-bold text-amber-500">★ {product.averageRating}</span>
                                    <span className="text-slate-400">({product.reviewCount})</span>
                                </>
                            ) : (
                                <span className="text-slate-400">Yeni eklendi</span>
                            )}
                        </div>
                    </div>

                    <div className="space-y-1 border-t border-slate-100 pt-2.5">
                        {product.originalPrice && (
                            <p className="text-xs font-medium text-slate-400 line-through">
                                {currency.format(Number(product.originalPrice))}
                            </p>
                        )}
                        <div className="flex items-center justify-between gap-2">
                            <p className="text-base font-extrabold tracking-tight text-orange-600 sm:text-lg">
                                {currency.format(Number(product.price ?? 0))}
                            </p>
                            <span className="rounded-lg bg-orange-50 px-2 py-1 text-[11px] font-semibold text-orange-700 transition group-hover:bg-orange-500 group-hover:text-white">
                                İncele
                            </span>
                        </div>
                        {product.sellerName && (
                            <p className="truncate text-[11px] text-slate-400">
                                Satıcı: <span className="font-medium text-slate-600">{product.sellerName}</span>
                            </p>
                        )}
                    </div>
                </div>
            </Link>
        </article>
    );
}
