import { Link, router, useForm, usePage } from '@inertiajs/react';
import { useMemo, useState } from 'react';
import Layout from '../../../Components/Layout';
import ProductCard from '../../../Components/ProductCard';

const currency = new Intl.NumberFormat('tr-TR', {
    style: 'currency',
    currency: 'TRY',
});

export default function Show({
    product,
    relatedProducts = [],
    alsoBoughtProducts = [],
    questions = [],
    installments = [],
    canAddToCart,
    canUploadImages,
    canReview = false,
    eligibleOrderItems = [],
    myReviews = [],
}) {
    const { auth, favoriteIds = [] } = usePage().props;
    const user = auth?.user;
    const isFavorited = Array.isArray(favoriteIds) && favoriteIds.includes(product.id);

    const initialVariant = product.variants.find((variant) => variant.stock > 0) ?? product.variants[0] ?? null;
    const [selectedVariantId, setSelectedVariantId] = useState(initialVariant?.id ?? null);
    const [selectedImageIndex, setSelectedImageIndex] = useState(0);

    const selectedVariant = useMemo(
        () => product.variants.find((variant) => variant.id === selectedVariantId) ?? null,
        [product.variants, selectedVariantId],
    );

    const cartForm = useForm({
        variant_id: selectedVariant?.id ?? '',
        quantity: 1,
    });
    const imageForm = useForm({ images: [] });
    const reviewForm = useForm({
        order_item_id: eligibleOrderItems[0]?.id ?? '',
        rating: 5,
        comment: '',
    });
    const questionForm = useForm({
        question: '',
    });
    const [showInstallments, setShowInstallments] = useState(false);
    const selectedImage = product.images[selectedImageIndex];

    const hasDiscount =
        selectedVariant?.discountPrice &&
        Number(selectedVariant.discountPrice) > 0 &&
        Number(selectedVariant.discountPrice) < Number(selectedVariant.price);

    const discountPercent = hasDiscount
        ? Math.round((1 - Number(selectedVariant.activePrice) / Number(selectedVariant.price)) * 100)
        : 0;

    function selectVariant(variant) {
        setSelectedVariantId(variant.id);
        cartForm.setData({
            variant_id: variant.id,
            quantity: 1,
        });
    }

    function adjustQuantity(delta) {
        const maxStock = selectedVariant?.stock ?? 1;
        const next = Math.max(1, Math.min(maxStock, Number(cartForm.data.quantity || 1) + delta));
        cartForm.setData('quantity', next);
    }

    function addToCart(event) {
        event.preventDefault();
        cartForm.post('/cart/items', { preserveScroll: true });
    }

    function toggleFavorite() {
        if (!user) {
            router.visit('/login');
            return;
        }
        router.post(`/favoriler/${product.id}`, {}, { preserveScroll: true });
    }

    function uploadImages(event) {
        event.preventDefault();
        imageForm.post(`/urun/${product.slug}/gorseller`, {
            forceFormData: true,
            preserveScroll: true,
            onSuccess: () => imageForm.reset(),
        });
    }

    function submitReview(event) {
        event.preventDefault();
        reviewForm.post(`/urun/${product.slug}/yorumlar`, {
            preserveScroll: true,
            onSuccess: () => reviewForm.reset('comment'),
        });
    }

    return (
        <Layout title={product.name}>
            {/* Breadcrumb */}
            <nav aria-label="Sayfa konumu" className="mb-6 flex flex-wrap items-center gap-1.5 text-xs font-semibold text-slate-500">
                <Link href="/" className="hover:text-orange-600">Ana sayfa</Link>
                <span>/</span>
                {product.parentCategoryName && product.parentCategorySlug && (
                    <>
                        <Link href={`/kategori/${product.parentCategorySlug}`} className="hover:text-orange-600">
                            {product.parentCategoryName}
                        </Link>
                        <span>/</span>
                    </>
                )}
                <Link href={`/kategori/${product.categorySlug}`} className="hover:text-orange-600">
                    {product.categoryName}
                </Link>
                <span>/</span>
                <span className="truncate text-slate-800">{product.name}</span>
            </nav>

            <div className="grid gap-8 lg:grid-cols-[1.05fr_1fr]">
                {/* Sol: Ürün Görsel Galerisi */}
                <section aria-label="Ürün görselleri" className="grid content-start gap-4">
                    <div className="relative overflow-hidden rounded-3xl border border-slate-200/80 bg-white p-4 shadow-xs">
                        {discountPercent > 0 && (
                            <span className="absolute left-5 top-5 z-10 rounded-xl bg-red-600 px-3 py-1.5 text-xs font-extrabold text-white shadow-xs">
                                %{discountPercent} İndirim
                            </span>
                        )}
                        {selectedImage ? (
                            <img
                                src={selectedImage.previewUrl}
                                alt={product.name}
                                className="aspect-square w-full rounded-2xl object-contain"
                            />
                        ) : (
                            <div className="flex aspect-square items-center justify-center rounded-2xl bg-gradient-to-br from-orange-50 to-slate-100 p-8 text-center text-lg font-semibold text-slate-500">
                                Ürün görseli henüz eklenmemiş
                            </div>
                        )}
                    </div>

                    {product.images.length > 1 && (
                        <div className="flex flex-wrap gap-3">
                            {product.images.map((image, index) => (
                                <button
                                    key={image.id}
                                    type="button"
                                    aria-label={`${index + 1}. ürün görselini göster`}
                                    aria-pressed={index === selectedImageIndex}
                                    onClick={() => setSelectedImageIndex(index)}
                                    className={`overflow-hidden rounded-xl border-2 bg-white p-1 transition cursor-pointer ${
                                        index === selectedImageIndex
                                            ? 'border-orange-500 ring-2 ring-orange-500/20'
                                            : 'border-slate-200 hover:border-orange-300'
                                    }`}
                                >
                                    <img src={image.url} alt="" className="h-18 w-18 rounded-lg object-cover" />
                                </button>
                            ))}
                        </div>
                    )}
                </section>

                {/* Sağ: Ürün Detay ve Satın Alma Kartı */}
                <section className="grid content-start gap-5">
                    <div className="rounded-3xl border border-slate-200/80 bg-white p-6 shadow-xs sm:p-7">
                        <div className="space-y-2.5">
                            <div className="flex flex-wrap items-center justify-between gap-2">
                                {product.brandName ? (
                                    <Link
                                        href={`/kategori/${product.categorySlug}?marka=${product.brandSlug}`}
                                        className="inline-flex items-center rounded-lg bg-orange-50 px-2.5 py-1 text-xs font-extrabold uppercase tracking-wide text-orange-700 hover:bg-orange-100"
                                    >
                                        {product.brandName}
                                    </Link>
                                ) : (
                                    <Link
                                        href={`/kategori/${product.categorySlug}`}
                                        className="text-xs font-bold uppercase tracking-wide text-orange-600 hover:underline"
                                    >
                                        {product.categoryName}
                                    </Link>
                                )}

                                <a href="#degerlendirmeler" className="inline-flex items-center gap-1.5 text-xs font-semibold text-slate-600 hover:text-orange-600">
                                    {product.averageRating > 0 ? (
                                        <>
                                            <span className="rounded-md bg-amber-50 px-2 py-0.5 font-bold text-amber-600">
                                                ★ {product.averageRating}
                                            </span>
                                            <span>({product.reviewCount} değerlendirme)</span>
                                        </>
                                    ) : (
                                        <span className="text-slate-400">Henüz değerlendirilmedi</span>
                                    )}
                                </a>
                            </div>

                            <h2 className="text-2xl font-extrabold leading-tight text-slate-900 sm:text-3xl">
                                {product.name}
                            </h2>
                        </div>

                        {/* Fiyat ve Stok Alanı */}
                        {selectedVariant && (
                            <div className="mt-5 flex flex-wrap items-end justify-between gap-4 rounded-2xl bg-slate-50 p-4">
                                <div>
                                    {hasDiscount && (
                                        <p className="text-sm font-medium text-slate-400 line-through">
                                            {currency.format(Number(selectedVariant.price))}
                                        </p>
                                    )}
                                    <p className="text-3xl font-extrabold tracking-tight text-orange-600">
                                        {currency.format(Number(selectedVariant.activePrice))}
                                    </p>
                                </div>
                                <span
                                    className={`inline-flex items-center gap-1.5 rounded-full px-3 py-1 text-xs font-bold ${
                                        selectedVariant.stock > 0
                                            ? 'bg-emerald-100 text-emerald-800'
                                            : 'bg-red-100 text-red-800'
                                    }`}
                                >
                                    <span className={`h-2 w-2 rounded-full ${selectedVariant.stock > 0 ? 'bg-emerald-500' : 'bg-red-500'}`} />
                                    {selectedVariant.stock > 0 ? `${selectedVariant.stock} adet stokta` : 'Bu varyant stokta yok'}
                                </span>
                            </div>
                        )}

                        {/* Varyant Seçimi, Sepete Ekle ve Favori */}
                        {product.variants.length > 0 ? (
                            <div className="mt-6 grid gap-5">
                                <div className="grid gap-2.5">
                                    <div className="flex items-center justify-between">
                                        <h3 className="text-sm font-bold text-slate-900">Seçenek / Varyant</h3>
                                        {selectedVariant?.sku && (
                                            <span className="text-xs text-slate-400">SKU: {selectedVariant.sku}</span>
                                        )}
                                    </div>
                                    <div className="flex flex-wrap gap-2">
                                        {product.variants.map((variant) => {
                                            const isSelected = variant.id === selectedVariant?.id;
                                            const isOut = variant.stock === 0;
                                            return (
                                                <button
                                                    key={variant.id}
                                                    type="button"
                                                    aria-pressed={isSelected}
                                                    onClick={() => selectVariant(variant)}
                                                    className={`rounded-xl border px-3.5 py-2 text-sm font-semibold transition cursor-pointer ${
                                                        isSelected
                                                            ? 'border-orange-500 bg-orange-50 text-orange-700 ring-2 ring-orange-500/20'
                                                            : isOut
                                                              ? 'border-slate-200 bg-slate-50 text-slate-400 line-through'
                                                              : 'border-slate-200 bg-white text-slate-700 hover:border-orange-300'
                                                    }`}
                                                >
                                                    {[variant.color, variant.size].filter(Boolean).join(' / ') || variant.sku}
                                                    {isOut && ' · Tükendi'}
                                                </button>
                                            );
                                        })}
                                    </div>
                                </div>

                                {canAddToCart ? (
                                    <form onSubmit={addToCart} className="grid gap-3 pt-1">
                                        <div className="flex flex-wrap items-center gap-3">
                                            <div className="flex items-center rounded-xl border border-slate-200 bg-slate-50">
                                                <button
                                                    type="button"
                                                    onClick={() => adjustQuantity(-1)}
                                                    className="px-3.5 py-2.5 text-base font-bold text-slate-600 hover:text-orange-600 cursor-pointer"
                                                    aria-label="Adet azalt"
                                                >
                                                    −
                                                </button>
                                                <input
                                                    type="number"
                                                    aria-label="Adet"
                                                    min="1"
                                                    max={selectedVariant?.stock ?? 1}
                                                    value={cartForm.data.quantity}
                                                    onChange={(event) => cartForm.setData('quantity', Number(event.target.value))}
                                                    className="w-14 border-0 bg-transparent text-center text-sm font-bold text-slate-900 focus:ring-0"
                                                />
                                                <button
                                                    type="button"
                                                    onClick={() => adjustQuantity(1)}
                                                    className="px-3.5 py-2.5 text-base font-bold text-slate-600 hover:text-orange-600 cursor-pointer"
                                                    aria-label="Adet artır"
                                                >
                                                    +
                                                </button>
                                            </div>

                                            <button
                                                type="submit"
                                                disabled={!selectedVariant || selectedVariant.stock < 1 || cartForm.processing}
                                                className="flex-1 rounded-xl bg-orange-500 px-6 py-3.5 text-base font-extrabold text-white shadow-md shadow-orange-500/25 transition hover:bg-orange-600 disabled:cursor-not-allowed disabled:bg-slate-300 disabled:shadow-none cursor-pointer"
                                            >
                                                {cartForm.processing ? 'Sepete ekleniyor…' : '🛒 Sepete ekle'}
                                            </button>

                                            <button
                                                type="button"
                                                onClick={toggleFavorite}
                                                aria-label={isFavorited ? 'Favorilerden çıkar' : 'Favorilere ekle'}
                                                aria-pressed={isFavorited}
                                                className={`flex h-13 w-13 shrink-0 items-center justify-center rounded-xl border transition cursor-pointer ${
                                                    isFavorited
                                                        ? 'border-rose-300 bg-rose-50 text-rose-600'
                                                        : 'border-slate-200 bg-white text-slate-500 hover:border-rose-300 hover:text-rose-500'
                                                }`}
                                            >
                                                <svg
                                                    className={`h-5 w-5 ${isFavorited ? 'fill-rose-500 text-rose-500' : ''}`}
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
                                        </div>
                                        {cartForm.errors.quantity && (
                                            <p className="text-sm font-medium text-red-600">{cartForm.errors.quantity}</p>
                                        )}
                                    </form>
                                ) : (
                                    <p className="rounded-xl bg-slate-100 p-3 text-xs font-medium text-slate-600">
                                        Yönetici ve satıcı hesaplarıyla alışveriş yapılamaz.
                                    </p>
                                )}
                            </div>
                        ) : (
                            <p className="mt-5 rounded-xl bg-amber-50 p-4 text-sm font-medium text-amber-900">
                                Bu ürün için henüz satın alınabilir varyant bulunmuyor.
                            </p>
                        )}

                        {/* Satıcı Kartı */}
                        <div className="mt-6 flex items-center justify-between gap-4 rounded-2xl border border-slate-200/80 bg-slate-50/70 p-4">
                            <div className="flex items-center gap-3">
                                <span className="flex h-10 w-10 items-center justify-center rounded-xl bg-slate-900 text-sm font-extrabold text-white">
                                    {product.sellerName?.charAt(0) ?? 'M'}
                                </span>
                                <div>
                                    <p className="text-xs text-slate-500">Satıcı Mağaza</p>
                                    <Link
                                        href={`/magaza/${product.sellerSlug}`}
                                        className="text-sm font-bold text-slate-900 hover:text-orange-600"
                                    >
                                        {product.sellerName}
                                    </Link>
                                </div>
                            </div>
                            <Link
                                href={`/magaza/${product.sellerSlug}`}
                                prefetch
                                className="rounded-xl border border-slate-200 bg-white px-3.5 py-2 text-xs font-bold text-slate-700 transition hover:border-orange-300 hover:text-orange-600"
                            >
                                Mağazaya Git →
                            </Link>
                        </div>

                        {/* Ürün Açıklaması */}
                        {product.description && (
                            <div className="mt-6 border-t border-slate-100 pt-5">
                                <h3 className="text-sm font-bold text-slate-900">Ürün Açıklaması</h3>
                                <p className="mt-2 whitespace-pre-line text-sm leading-7 text-slate-600">
                                    {product.description}
                                </p>
                            </div>
                        )}
                    </div>

                    {/* Satıcı / Yönetici Görsel Yükleme Alanı */}
                    {canUploadImages && (
                        <form
                            id="product-images"
                            onSubmit={uploadImages}
                            className="grid gap-3 rounded-2xl border-2 border-dashed border-orange-200 bg-orange-50/40 p-5"
                        >
                            <div>
                                <h3 className="text-sm font-bold text-slate-900">Mağaza Görsel Yönetimi</h3>
                                <p className="text-xs text-slate-500">JPG, PNG veya WebP formatında en fazla 8 görsel yükleyebilirsiniz.</p>
                            </div>
                            <input
                                type="file"
                                accept="image/jpeg,image/png,image/webp"
                                multiple
                                onChange={(event) => imageForm.setData('images', Array.from(event.target.files ?? []))}
                                className="block w-full text-sm text-slate-700 file:mr-3 file:rounded-xl file:border-0 file:bg-orange-500 file:px-4 file:py-2 file:text-xs file:font-bold file:text-white hover:file:bg-orange-600"
                            />
                            {(imageForm.errors.images || imageForm.errors['images.0']) && (
                                <p className="text-xs font-semibold text-red-600">
                                    {imageForm.errors.images || imageForm.errors['images.0']}
                                </p>
                            )}
                            <button
                                type="submit"
                                disabled={imageForm.processing || imageForm.data.images.length === 0}
                                className="w-fit rounded-xl bg-slate-900 px-4 py-2 text-xs font-bold text-white transition hover:bg-slate-800 disabled:cursor-not-allowed disabled:opacity-50 cursor-pointer"
                            >
                                {imageForm.processing ? 'Yükleniyor…' : 'Görselleri yükle'}
                            </button>
                        </form>
                    )}
                </section>
            </div>

            {/* Müşteri Değerlendirmeleri */}
            <section id="degerlendirmeler" className="mt-14 grid gap-5">
                <div className="flex flex-wrap items-center justify-between gap-4">
                    <div>
                        <h2 className="text-2xl font-extrabold text-slate-900">Müşteri değerlendirmeleri</h2>
                        <p className="text-sm text-slate-500">
                            Yalnızca ürünü satın alıp teslim alan müşteriler yorum yazabilir; yorumlar yönetici onayından sonra yayınlanır.
                        </p>
                    </div>
                    {product.averageRating > 0 && (
                        <div className="flex items-center gap-2 rounded-2xl border border-amber-200 bg-amber-50 px-4 py-2">
                            <span className="text-xl font-extrabold text-amber-600">★ {product.averageRating}</span>
                            <span className="text-xs font-semibold text-amber-800">/ 5.0 ({product.reviewCount} yorum)</span>
                        </div>
                    )}
                </div>

                {/* Kabul Kriteri: Ürünü satın alıp teslim almamış biri yorum formunu ASLA göremez */}
                {canReview && (
                    <form
                        onSubmit={submitReview}
                        className="grid gap-4 rounded-3xl border border-orange-200 bg-orange-50/40 p-6 shadow-xs"
                    >
                        <div className="flex flex-wrap items-center justify-between gap-3">
                            <div>
                                <h3 className="text-base font-extrabold text-slate-900">
                                    ★ Teslim Aldığınız Ürünü Değerlendirin
                                </h3>
                                <p className="text-xs text-slate-500">
                                    Puan ve yorumunuz yönetici onayının ardından ürün sayfasında görünür olur.
                                </p>
                            </div>

                            {eligibleOrderItems.length > 1 && (
                                <select
                                    value={reviewForm.data.order_item_id}
                                    onChange={(e) => reviewForm.setData('order_item_id', Number(e.target.value))}
                                    className="rounded-xl border-slate-300 bg-white px-3 py-1.5 text-xs font-bold text-slate-700"
                                >
                                    {eligibleOrderItems.map((item) => (
                                        <option key={item.id} value={item.id}>
                                            #{item.subOrderNumber} {item.variantLabel ? `(${item.variantLabel})` : ''}
                                        </option>
                                    ))}
                                </select>
                            )}
                        </div>

                        <div className="flex items-center gap-2">
                            <span className="text-xs font-extrabold text-slate-700">Puanınız:</span>
                            {[1, 2, 3, 4, 5].map((star) => (
                                <button
                                    key={star}
                                    type="button"
                                    aria-label={`${star} yıldız ver`}
                                    onClick={() => reviewForm.setData('rating', star)}
                                    className={`rounded-xl px-3 py-1.5 text-base font-extrabold transition cursor-pointer ${
                                        reviewForm.data.rating >= star
                                            ? 'bg-amber-400 text-white shadow-2xs'
                                            : 'border border-slate-200 bg-white text-slate-300 hover:text-amber-400'
                                    }`}
                                >
                                    ★
                                </button>
                            ))}
                            <span className="ml-1 text-xs font-bold text-slate-600">
                                ({reviewForm.data.rating} / 5)
                            </span>
                        </div>

                        <div>
                            <label htmlFor="review-comment" className="mb-1.5 block text-xs font-extrabold text-slate-700">
                                Deneyiminiz ve Yorumunuz
                            </label>
                            <textarea
                                id="review-comment"
                                rows={3}
                                required
                                minLength={5}
                                placeholder="Ürünün kalitesi, paketlemesi ve teslimat süreci hakkındaki görüşlerinizi paylaşın…"
                                value={reviewForm.data.comment}
                                onChange={(e) => reviewForm.setData('comment', e.target.value)}
                                className="block w-full rounded-2xl border-slate-300 bg-white px-4 py-2.5 text-sm text-slate-900 shadow-xs focus:border-orange-500 focus:ring-2 focus:ring-orange-500/20"
                            />
                            {(reviewForm.errors.comment || reviewForm.errors.rating) && (
                                <p role="alert" className="mt-1.5 text-xs font-bold text-red-600">
                                    {reviewForm.errors.comment || reviewForm.errors.rating}
                                </p>
                            )}
                        </div>

                        <div className="flex justify-end">
                            <button
                                type="submit"
                                disabled={reviewForm.processing}
                                className="rounded-xl bg-orange-500 px-5 py-2.5 text-xs font-extrabold text-white shadow-xs transition hover:bg-orange-600 disabled:opacity-50 cursor-pointer"
                            >
                                {reviewForm.processing ? 'Gönderiliyor…' : 'Yorum ve Puanı Gönder'}
                            </button>
                        </div>
                    </form>
                )}

                {myReviews.length > 0 && (
                    <div className="grid gap-2.5">
                        {myReviews.map((mine) => (
                            <div
                                key={mine.id}
                                className="flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-amber-200 bg-amber-50/70 px-5 py-3.5 text-xs"
                            >
                                <div>
                                    <span className="font-extrabold text-amber-900">
                                        Değerlendirmeniz ({'★'.repeat(mine.rating)}):
                                    </span>{' '}
                                    <span className="text-slate-700">{mine.comment}</span>
                                </div>
                                <span
                                    className={`rounded-full px-3 py-1 font-extrabold ${
                                        mine.isApproved
                                            ? 'bg-emerald-100 text-emerald-800'
                                            : 'bg-amber-200/80 text-amber-900'
                                    }`}
                                >
                                    {mine.isApproved ? '✓ Onaylandı ve Yayında' : '⏳ Yönetici Onayı Bekliyor'}
                                </span>
                            </div>
                        ))}
                    </div>
                )}

                {product.reviews.length > 0 ? (
                    <div className="grid gap-4 md:grid-cols-2">
                        {product.reviews.map((review, index) => (
                            <article
                                key={`${review.reviewer}-${index}`}
                                className="rounded-2xl border border-slate-200/80 bg-white p-5 shadow-xs"
                            >
                                <div className="flex items-center justify-between gap-2">
                                    <p className="font-bold text-slate-900">{review.reviewer}</p>
                                    <p className="text-sm font-bold text-amber-500">{'★'.repeat(review.rating)}</p>
                                </div>
                                {review.comment && <p className="mt-3 text-sm leading-6 text-slate-700">{review.comment}</p>}
                                <p className="mt-3 text-xs text-slate-400">{review.createdAt}</p>
                            </article>
                        ))}
                    </div>
                ) : (
                    <div className="rounded-2xl border border-slate-200/80 bg-white p-8 text-center text-sm text-slate-500">
                        Bu ürün henüz değerlendirilmemiş.
                    </div>
                )}
            </section>

            {/* Taksit Seçenekleri (iyzico) */}
            {installments.length > 0 && (
                <section className="mt-12 rounded-3xl border border-slate-200/80 bg-white p-6 shadow-xs">
                    <div className="flex flex-wrap items-center justify-between gap-3">
                        <div>
                            <h2 className="text-xl font-extrabold text-slate-900">💳 Taksit Seçenekleri (iyzico)</h2>
                            <p className="mt-0.5 text-xs text-slate-500">
                                3 taksite kadar peşin fiyatına, 12 aya kadar vade seçenekleri.
                            </p>
                        </div>
                        <button
                            type="button"
                            onClick={() => setShowInstallments((prev) => !prev)}
                            className="rounded-xl border border-slate-200 px-4 py-2 text-xs font-extrabold text-slate-700 hover:bg-slate-50"
                        >
                            {showInstallments ? 'Tabloyu Gizle ▲' : 'Tüm Taksit Tablosunu Gör ▼'}
                        </button>
                    </div>

                    {showInstallments && (
                        <div className="mt-5 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                            {installments.map((card) => (
                                <div key={card.cardFamily} className="overflow-hidden rounded-2xl border border-slate-200">
                                    <div
                                        className="px-4 py-2.5 text-xs font-extrabold text-white"
                                        style={{ backgroundColor: card.accentColor }}
                                    >
                                        {card.cardFamily} · {card.bankName}
                                    </div>
                                    <table className="w-full text-left text-xs">
                                        <thead className="bg-slate-50 text-[11px] text-slate-500">
                                            <tr>
                                                <th className="px-3 py-2">Taksit</th>
                                                <th className="px-3 py-2">Aylık</th>
                                                <th className="px-3 py-2 text-right">Toplam</th>
                                            </tr>
                                        </thead>
                                        <tbody className="divide-y divide-slate-100">
                                            {card.options.map((opt) => (
                                                <tr key={opt.installmentNumber}>
                                                    <td className="px-3 py-2 font-bold text-slate-800">
                                                        {opt.installmentNumber === 1 ? 'Tek Çekim' : `${opt.installmentNumber} Taksit`}
                                                    </td>
                                                    <td className="px-3 py-2 text-slate-700">
                                                        {currency.format(Number(opt.monthlyPrice))}
                                                    </td>
                                                    <td className="px-3 py-2 text-right font-semibold text-slate-900">
                                                        {currency.format(Number(opt.totalPrice))}
                                                    </td>
                                                </tr>
                                            ))}
                                        </tbody>
                                    </table>
                                </div>
                            ))}
                        </div>
                    )}
                </section>
            )}

            {/* Satıcıya Soru Sor & Cevaplar */}
            <section className="mt-12 grid gap-5 rounded-3xl border border-slate-200/80 bg-white p-6 shadow-xs">
                <div className="flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <h2 className="text-xl font-extrabold text-slate-900">
                            💬 Satıcıya Soru Sor ({questions.length})
                        </h2>
                        <p className="mt-0.5 text-xs text-slate-500">
                            Ürün hakkında merak ettiklerinizi doğrudan <strong>{product.sellerName}</strong> mağazasına sorabilirsiniz.
                        </p>
                    </div>
                </div>

                {user?.canShop ? (
                    <form
                        onSubmit={(e) => {
                            e.preventDefault();
                            questionForm.post(`/urun/${product.slug}/sorular`, {
                                preserveScroll: true,
                                onSuccess: () => questionForm.reset(),
                            });
                        }}
                        className="grid gap-3 rounded-2xl border border-slate-200 bg-slate-50/70 p-4"
                    >
                        <textarea
                            rows="2"
                            value={questionForm.data.question}
                            onChange={(e) => questionForm.setData('question', e.target.value)}
                            placeholder="Örn: Kutu içeriğinde garanti belgesi ve kablo bulunuyor mu?"
                            className="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm focus:border-orange-500 focus:outline-hidden"
                            required
                        />
                        {questionForm.errors.question && (
                            <p className="text-xs font-semibold text-red-600">{questionForm.errors.question}</p>
                        )}
                        <div>
                            <button
                                type="submit"
                                disabled={questionForm.processing}
                                className="rounded-xl bg-slate-900 px-5 py-2 text-xs font-extrabold text-white transition hover:bg-orange-600 disabled:opacity-60"
                            >
                                {questionForm.processing ? 'Gönderiliyor...' : 'Satıcıya Soruyu Gönder'}
                            </button>
                        </div>
                    </form>
                ) : (
                    !user && (
                        <p className="text-xs text-slate-500">
                            Satıcıya soru sormak için{' '}
                            <Link href="/login" className="font-bold text-orange-600 underline">
                                giriş yapın
                            </Link>
                            .
                        </p>
                    )
                )}

                {questions.length > 0 ? (
                    <div className="grid gap-3">
                        {questions.map((q) => (
                            <article key={q.id} className="rounded-2xl border border-slate-200/80 p-4 text-sm">
                                <p className="font-bold text-slate-900">Soru: {q.question}</p>
                                <p className="mt-0.5 text-[11px] text-slate-400">
                                    {q.askerName} · {q.askedAt}
                                </p>
                                <div className="mt-3 rounded-xl bg-emerald-50/80 px-4 py-3 text-emerald-950">
                                    <span className="font-extrabold text-emerald-800">{product.sellerName} cevabı:</span>{' '}
                                    {q.answer}
                                    <span className="ml-2 text-[11px] text-emerald-700/70">({q.answeredAt})</span>
                                </div>
                            </article>
                        ))}
                    </div>
                ) : (
                    <p className="text-sm text-slate-500">Bu ürün için henüz cevaplanmış soru bulunmuyor.</p>
                )}
            </section>

            {/* Bu Ürünü Alanlar Bunları Da Aldı */}
            {alsoBoughtProducts.length > 0 && (
                <section className="mt-14 grid gap-5">
                    <h2 className="text-2xl font-extrabold text-slate-900">🛍️ Bu Ürünü Alanlar Bunları Da Aldı</h2>
                    <div className="grid grid-cols-2 gap-4 sm:grid-cols-4">
                        {alsoBoughtProducts.map((item) => (
                            <ProductCard key={`also-${item.id}`} product={item} />
                        ))}
                    </div>
                </section>
            )}

            {/* Benzer Ürünler */}
            {relatedProducts.length > 0 && (
                <section className="mt-14 grid gap-5">
                    <h2 className="text-2xl font-extrabold text-slate-900">Benzer Ürünler</h2>
                    <div className="grid grid-cols-2 gap-4 sm:grid-cols-4">
                        {relatedProducts.map((related) => (
                            <ProductCard key={related.id} product={related} />
                        ))}
                    </div>
                </section>
            )}
        </Layout>
    );
}
