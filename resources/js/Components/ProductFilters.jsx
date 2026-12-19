import { Link, router } from '@inertiajs/react';
import { useEffect, useState } from 'react';

const fieldClass =
    'w-full rounded-xl border-slate-200 bg-slate-50/70 px-3 py-2 text-sm text-slate-900 focus:border-orange-500 focus:bg-white focus:ring-2 focus:ring-orange-500/20';

export default function ProductFilters({
    action,
    filters = {},
    filterOptions = {},
    query = '',
    sort = 'newest',
    includeCategory = false,
}) {
    const [formValues, setFormValues] = useState({
        category: filters.category ?? '',
        marka: filters.brand ?? '',
        min: filters.min ?? '',
        max: filters.max ?? '',
        renk: filters.color ?? '',
        beden: filters.size ?? '',
        puan: filters.rating ?? '',
    });

    useEffect(() => {
        setFormValues({
            category: filters.category ?? '',
            marka: filters.brand ?? '',
            min: filters.min ?? '',
            max: filters.max ?? '',
            renk: filters.color ?? '',
            beden: filters.size ?? '',
            puan: filters.rating ?? '',
        });
    }, [filters.category, filters.brand, filters.min, filters.max, filters.color, filters.size, filters.rating]);

    function handleSubmit(event) {
        event.preventDefault();
        const params = {};
        if (query) {
            params.q = query;
        }
        if (sort && sort !== 'newest') {
            params.sort = sort;
        }

        Object.entries(formValues).forEach(([key, value]) => {
            if (value !== '' && value !== null && value !== undefined) {
                params[key] = value;
            }
        });

        router.get(action, params, {
            preserveScroll: true,
            preserveState: true,
        });
    }

    const resetHref = query ? `${action}?q=${encodeURIComponent(query)}` : action;

    return (
        <form
            action={action}
            method="get"
            onSubmit={handleSubmit}
            className="grid gap-4 rounded-2xl border border-slate-200/80 bg-white p-5 shadow-xs"
        >
            <div className="flex items-center justify-between border-b border-slate-100 pb-3">
                <h3 className="text-sm font-extrabold uppercase tracking-wider text-slate-900">Filtrele</h3>
                <Link href={resetHref} className="text-xs font-semibold text-orange-600 hover:underline">
                    Temizle
                </Link>
            </div>

            {query && <input type="hidden" name="q" value={query} />}
            <input type="hidden" name="sort" value={sort} />

            {includeCategory && (
                <label className="grid gap-1.5 text-xs font-semibold text-slate-700">
                    Kategori
                    <select
                        name="category"
                        value={formValues.category}
                        onChange={(e) => setFormValues({ ...formValues, category: e.target.value })}
                        className={fieldClass}
                    >
                        <option value="">Tüm kategoriler</option>
                        {(filterOptions.categories ?? []).map((category) => (
                            <option key={category.id} value={category.slug}>{category.name}</option>
                        ))}
                    </select>
                </label>
            )}

            <label className="grid gap-1.5 text-xs font-semibold text-slate-700">
                Marka
                <select
                    name="marka"
                    value={formValues.marka}
                    onChange={(e) => setFormValues({ ...formValues, marka: e.target.value })}
                    className={fieldClass}
                >
                    <option value="">Tüm markalar</option>
                    {(filterOptions.brands ?? []).map((brand) => (
                        <option key={brand.id} value={brand.slug}>{brand.name}</option>
                    ))}
                </select>
            </label>

            <div className="grid gap-2">
                <span className="text-xs font-semibold text-slate-700">Fiyat Aralığı (TL)</span>
                <div className="grid grid-cols-2 gap-2">
                    <input
                        type="number"
                        name="min"
                        min="0"
                        step="0.01"
                        placeholder="En az"
                        aria-label="En düşük fiyat (TL)"
                        value={formValues.min}
                        onChange={(e) => setFormValues({ ...formValues, min: e.target.value })}
                        className={fieldClass}
                    />
                    <input
                        type="number"
                        name="max"
                        min="0"
                        step="0.01"
                        placeholder="En çok"
                        aria-label="En yüksek fiyat (TL)"
                        value={formValues.max}
                        onChange={(e) => setFormValues({ ...formValues, max: e.target.value })}
                        className={fieldClass}
                    />
                </div>
            </div>

            <label className="grid gap-1.5 text-xs font-semibold text-slate-700">
                Renk
                <select
                    name="renk"
                    value={formValues.renk}
                    onChange={(e) => setFormValues({ ...formValues, renk: e.target.value })}
                    className={fieldClass}
                >
                    <option value="">Tüm renkler</option>
                    {(filterOptions.colors ?? []).map((color) => (
                        <option key={color} value={color}>{color}</option>
                    ))}
                </select>
            </label>

            <label className="grid gap-1.5 text-xs font-semibold text-slate-700">
                Beden / ölçü
                <select
                    name="beden"
                    value={formValues.beden}
                    onChange={(e) => setFormValues({ ...formValues, beden: e.target.value })}
                    className={fieldClass}
                >
                    <option value="">Tüm beden ve ölçüler</option>
                    {(filterOptions.sizes ?? []).map((size) => (
                        <option key={size} value={size}>{size}</option>
                    ))}
                </select>
            </label>

            <label className="grid gap-1.5 text-xs font-semibold text-slate-700">
                Değerlendirme Puanı
                <select
                    name="puan"
                    value={formValues.puan}
                    onChange={(e) => setFormValues({ ...formValues, puan: e.target.value })}
                    className={fieldClass}
                >
                    <option value="">Tüm puanlar</option>
                    {[5, 4, 3, 2, 1].map((rating) => (
                        <option key={rating} value={rating}>★ {rating} yıldız ve üzeri</option>
                    ))}
                </select>
            </label>

            <button
                type="submit"
                className="mt-1 w-full rounded-xl bg-orange-500 px-4 py-2.5 text-sm font-bold text-white shadow-xs transition hover:bg-orange-600 cursor-pointer"
            >
                Sonuçları Filtrele
            </button>
        </form>
    );
}
