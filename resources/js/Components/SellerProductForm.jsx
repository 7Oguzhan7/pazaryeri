import { Link, router, useForm } from '@inertiajs/react';
import Layout from './Layout';

const blankVariant = () => ({
    sku: '',
    color: '',
    size: '',
    price: '',
    discount_price: '',
    stock: 0,
});

const inputClass =
    'block w-full rounded-xl border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 shadow-xs focus:border-orange-500 focus:ring-2 focus:ring-orange-500/20';

export default function SellerProductForm({ product, categories, brands, action, method, productStatus }) {
    const form = useForm({
        name: product.name,
        category_id: product.categoryId ?? '',
        brand_id: product.brandId ?? '',
        description: product.description ?? '',
        variants: product.variants.map((variant) => ({
            ...variant,
            discount_price: variant.discount_price ?? '',
        })),
    });

    function updateVariant(index, field, value) {
        form.setData(
            'variants',
            form.data.variants.map((variant, variantIndex) =>
                variantIndex === index ? { ...variant, [field]: value } : variant,
            ),
        );
    }

    function removeNewVariant(index) {
        if (form.data.variants.length <= 1) {
            return;
        }
        form.setData(
            'variants',
            form.data.variants.filter((_, variantIndex) => variantIndex !== index),
        );
    }

    function submit(event) {
        event.preventDefault();
        form.submit(method, action);
    }

    return (
        <Layout title={product.id ? 'Ürünü düzenle' : 'Yeni ürün'}>
            <section className="mx-auto grid max-w-4xl gap-6 rounded-3xl border border-slate-200/80 bg-white p-6 shadow-xs sm:p-8">
                <header className="flex flex-wrap items-start justify-between gap-4 border-b border-slate-100 pb-5">
                    <div>
                        <Link href="/satici/urunler" className="text-xs font-bold text-orange-600 hover:underline">
                            ← Ürün listesine dön
                        </Link>
                        <h2 className="mt-1 text-2xl font-extrabold text-slate-900">
                            {product.id ? 'Ürünü düzenle' : 'Mağazaya ürün ekle'}
                        </h2>
                    </div>
                    {productStatus && (
                        <span
                            className={`rounded-full px-3 py-1 text-xs font-bold ${
                                productStatus === 'aktif'
                                    ? 'bg-emerald-100 text-emerald-800'
                                    : 'bg-slate-100 text-slate-700'
                            }`}
                        >
                            Yayın durumu: {productStatus}
                        </span>
                    )}
                </header>

                <form onSubmit={submit} className="grid gap-6">
                    <label className="grid gap-1.5 text-sm font-semibold text-slate-700">
                        Ürün adı
                        <input
                            value={form.data.name}
                            onChange={(event) => form.setData('name', event.target.value)}
                            className={inputClass}
                            placeholder="Örn: Kablosuz Gürültü Önleyici Kulaklık"
                            required
                            maxLength={255}
                        />
                        {form.errors.name && <span className="text-xs text-red-600">{form.errors.name}</span>}
                    </label>

                    <div className="grid gap-4 sm:grid-cols-2">
                        <label className="grid gap-1.5 text-sm font-semibold text-slate-700">
                            Kategori
                            <select
                                value={form.data.category_id}
                                onChange={(event) => form.setData('category_id', event.target.value)}
                                className={inputClass}
                                required
                            >
                                <option value="">Kategori seçin</option>
                                {categories.map((category) => (
                                    <option key={category.id} value={category.id}>{category.name}</option>
                                ))}
                            </select>
                            {form.errors.category_id && <span className="text-xs text-red-600">{form.errors.category_id}</span>}
                        </label>

                        <label className="grid gap-1.5 text-sm font-semibold text-slate-700">
                            Marka
                            <select
                                value={form.data.brand_id}
                                onChange={(event) => form.setData('brand_id', event.target.value)}
                                className={inputClass}
                            >
                                <option value="">Marka seçin (isteğe bağlı)</option>
                                {brands.map((brand) => (
                                    <option key={brand.id} value={brand.id}>{brand.name}</option>
                                ))}
                            </select>
                            {form.errors.brand_id && <span className="text-xs text-red-600">{form.errors.brand_id}</span>}
                        </label>
                    </div>

                    <label className="grid gap-1.5 text-sm font-semibold text-slate-700">
                        Açıklama
                        <textarea
                            value={form.data.description}
                            onChange={(event) => form.setData('description', event.target.value)}
                            rows="4"
                            placeholder="Ürünün teknik özelliklerini, garanti ve kutu içeriğini belirtin…"
                            className={inputClass}
                            maxLength={10000}
                        />
                        {form.errors.description && <span className="text-xs text-red-600">{form.errors.description}</span>}
                    </label>

                    <div className="grid gap-4 border-t border-slate-100 pt-5">
                        <div className="flex flex-wrap items-center justify-between gap-3">
                            <div>
                                <h3 className="text-lg font-extrabold text-slate-900">Varyantlar ve stok</h3>
                                <p className="text-xs text-slate-500">Fiyatlar kuruş hassasiyetinde (decimal) saklanır.</p>
                            </div>
                            <button
                                type="button"
                                onClick={() => form.setData('variants', [...form.data.variants, blankVariant()])}
                                className="rounded-xl border border-orange-200 bg-orange-50 px-3.5 py-2 text-xs font-bold text-orange-700 transition hover:bg-orange-100 cursor-pointer"
                            >
                                + Varyant ekle
                            </button>
                        </div>

                        {form.errors.variants && <p className="text-sm font-medium text-red-600">{form.errors.variants}</p>}

                        {form.data.variants.map((variant, index) => (
                            <fieldset
                                key={variant.id ?? `new-${index}`}
                                className="grid gap-3.5 rounded-2xl border border-slate-200 bg-slate-50/60 p-5 sm:grid-cols-2 lg:grid-cols-3"
                            >
                                <div className="col-span-full flex items-center justify-between">
                                    <legend className="text-xs font-extrabold uppercase tracking-wider text-slate-600">
                                        Varyant #{index + 1}
                                    </legend>
                                    {!variant.id && form.data.variants.length > 1 && (
                                        <button
                                            type="button"
                                            onClick={() => removeNewVariant(index)}
                                            className="text-xs font-semibold text-red-600 hover:underline cursor-pointer"
                                        >
                                            Kaldır
                                        </button>
                                    )}
                                </div>

                                {variant.id && <input type="hidden" name={`variants[${index}][id]`} value={variant.id} />}

                                {[
                                    ['sku', 'SKU kodu', 'text'],
                                    ['color', 'Renk', 'text'],
                                    ['size', 'Beden / ölçü', 'text'],
                                    ['price', 'Fiyat (TL)', 'number'],
                                    ['discount_price', 'İndirimli fiyat (TL)', 'number'],
                                    ['stock', 'Stok adedi', 'number'],
                                ].map(([field, label, type]) => (
                                    <label key={field} className="grid gap-1 text-xs font-semibold text-slate-700">
                                        {label}
                                        <input
                                            type={type}
                                            value={variant[field] ?? ''}
                                            onChange={(event) => updateVariant(index, field, event.target.value)}
                                            min={type === 'number' ? '0' : undefined}
                                            step={field === 'price' || field === 'discount_price' ? '0.01' : undefined}
                                            className={inputClass}
                                            required={field === 'sku' || field === 'price' || field === 'stock'}
                                        />
                                        {form.errors[`variants.${index}.${field}`] && (
                                            <span className="text-xs text-red-600">{form.errors[`variants.${index}.${field}`]}</span>
                                        )}
                                    </label>
                                ))}
                            </fieldset>
                        ))}
                    </div>

                    <div className="flex items-center gap-3">
                        <button
                            disabled={form.processing}
                            className="rounded-xl bg-orange-500 px-6 py-3 text-sm font-extrabold text-white shadow-sm transition hover:bg-orange-600 disabled:opacity-50 cursor-pointer"
                        >
                            {form.processing ? 'Kaydediliyor…' : 'Değişiklikleri Kaydet'}
                        </button>
                    </div>
                </form>

                {product.id && (
                    <div className="flex flex-wrap items-center gap-3 border-t border-slate-100 pt-5">
                        <button
                            type="button"
                            onClick={() =>
                                router.patch(`/satici/urunler/${product.id}/durum`, {
                                    status: productStatus === 'aktif' ? 'pasif' : 'aktif',
                                })
                            }
                            className="rounded-xl border border-slate-300 px-4 py-2 text-xs font-bold text-slate-700 transition hover:bg-slate-50 cursor-pointer"
                        >
                            {productStatus === 'aktif' ? 'Satışa kapat' : 'Yayına al'}
                        </button>
                        {productStatus === 'aktif' ? (
                            <Link
                                href={`/urun/${product.slug}#product-images`}
                                className="rounded-xl border border-orange-200 bg-orange-50 px-4 py-2 text-xs font-bold text-orange-700 transition hover:bg-orange-100"
                            >
                                Ürün görsellerini yönet ↗
                            </Link>
                        ) : (
                            <p className="text-xs text-slate-500">Görselleri yönetmek için ürünü yayına alın.</p>
                        )}
                    </div>
                )}
            </section>
        </Layout>
    );
}
