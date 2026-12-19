import { router, useForm } from '@inertiajs/react';
import { useState } from 'react';
import AdminNav from '../../../Components/AdminNav';
import Field from '../../../Components/Field';
import Layout from '../../../Components/Layout';

export default function Index({ banners = [], presetImages = [] }) {
    const [editingId, setEditingId] = useState(null);

    const form = useForm({
        title: '',
        image: presetImages[0]?.path ?? 'images/banners/tech-week.svg',
        url: '/kategori/elektronik',
        sort: banners.length + 1,
        is_active: true,
    });

    function startEdit(banner) {
        setEditingId(banner.id);
        form.clearErrors();
        form.setData({
            title: banner.title,
            image: banner.image,
            url: banner.url ?? '',
            sort: banner.sort,
            is_active: banner.isActive,
        });
    }

    function resetForm() {
        setEditingId(null);
        form.clearErrors();
        form.reset();
    }

    function handleSubmit(event) {
        event.preventDefault();
        if (editingId) {
            form.put(`/admin/banners/${editingId}`, {
                preserveScroll: true,
                onSuccess: () => resetForm(),
            });
        } else {
            form.post('/admin/banners', {
                preserveScroll: true,
                onSuccess: () => resetForm(),
            });
        }
    }

    function removeBanner(banner) {
        if (window.confirm(`“${banner.title}” banner kaydını silmek istiyor musunuz?`)) {
            router.delete(`/admin/banners/${banner.id}`, { preserveScroll: true });
        }
    }

    return (
        <Layout title="Banner Yönetimi">
            <section className="grid gap-6">
                <AdminNav active="banners" />

                <div className="grid items-start gap-6 lg:grid-cols-[23rem_1fr]">
                    <form
                        onSubmit={handleSubmit}
                        className="grid gap-3.5 rounded-3xl border border-slate-200/80 bg-white p-6 shadow-xs"
                    >
                        <h2 className="text-lg font-extrabold text-slate-900">
                            {editingId ? 'Banner Düzenle' : '+ Yeni Kampanya Banner’ı'}
                        </h2>

                        <Field
                            label="Kampanya Başlığı"
                            name="title"
                            required
                            placeholder="Örn: Kış Sonu Süper Teknoloji İndirimi!"
                            value={form.data.title}
                            onChange={(e) => form.setData('title', e.target.value)}
                            error={form.errors.title}
                        />

                        <div>
                            <label className="mb-1.5 block text-xs font-bold text-slate-600">
                                Hazır Şablon Seç veya Görsel Yolu Gir
                            </label>
                            <div className="mb-2 flex flex-wrap gap-1.5">
                                {presetImages.map((preset) => (
                                    <button
                                        key={preset.path}
                                        type="button"
                                        onClick={() => form.setData('image', preset.path)}
                                        className={`rounded-lg border px-2.5 py-1 text-[11px] font-bold cursor-pointer ${
                                            form.data.image === preset.path
                                                ? 'border-orange-500 bg-orange-50 text-orange-700'
                                                : 'border-slate-200 bg-slate-50 text-slate-600'
                                        }`}
                                    >
                                        {preset.label}
                                    </button>
                                ))}
                            </div>
                            <input
                                type="text"
                                required
                                value={form.data.image}
                                onChange={(e) => form.setData('image', e.target.value)}
                                className="block w-full rounded-xl border-slate-300 bg-white px-3.5 py-2 text-xs font-mono text-slate-900 focus:border-orange-500 focus:ring-orange-500"
                            />
                            {form.errors.image && (
                                <p className="mt-1 text-xs font-medium text-red-600">{form.errors.image}</p>
                            )}
                        </div>

                        <Field
                            label="Yönlendirme Adresi (URL)"
                            name="url"
                            placeholder="/kategori/elektronik"
                            value={form.data.url}
                            onChange={(e) => form.setData('url', e.target.value)}
                            error={form.errors.url}
                        />

                        <div className="grid grid-cols-2 items-end gap-3">
                            <Field
                                label="Sıra"
                                name="sort"
                                type="number"
                                value={form.data.sort}
                                onChange={(e) => form.setData('sort', Number(e.target.value))}
                                error={form.errors.sort}
                            />

                            <label className="flex cursor-pointer items-center gap-2 rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-2.5 text-xs font-bold text-slate-800">
                                <input
                                    type="checkbox"
                                    checked={form.data.is_active}
                                    onChange={(e) => form.setData('is_active', e.target.checked)}
                                    className="h-4 w-4 rounded border-slate-300 text-orange-600 focus:ring-orange-500"
                                />
                                <span>Ana Sayfada Aktif</span>
                            </label>
                        </div>

                        <div className="flex gap-2 pt-1">
                            <button
                                type="submit"
                                disabled={form.processing}
                                className="flex-1 rounded-xl bg-orange-500 px-4 py-2.5 text-xs font-extrabold text-white hover:bg-orange-600 disabled:opacity-50 cursor-pointer"
                            >
                                {editingId ? 'Güncelle' : 'Banner Ekle'}
                            </button>
                            {editingId && (
                                <button
                                    type="button"
                                    onClick={resetForm}
                                    className="rounded-xl border border-slate-200 px-4 py-2.5 text-xs font-bold text-slate-600 cursor-pointer"
                                >
                                    Vazgeç
                                </button>
                            )}
                        </div>
                    </form>

                    <div className="grid gap-3">
                        {banners.map((b) => (
                            <article
                                key={b.id}
                                className="flex flex-wrap items-center justify-between gap-4 rounded-2xl border border-slate-200/80 bg-white p-5 shadow-xs"
                            >
                                <div className="space-y-1">
                                    <div className="flex items-center gap-2">
                                        <span className="rounded-lg bg-slate-100 px-2 py-0.5 text-xs font-extrabold text-slate-700">
                                            Sıra #{b.sort}
                                        </span>
                                        <span
                                            className={`rounded-full px-2.5 py-0.5 text-xs font-extrabold ${
                                                b.isActive
                                                    ? 'bg-emerald-100 text-emerald-800'
                                                    : 'bg-slate-200 text-slate-600'
                                            }`}
                                        >
                                            {b.isActive ? 'Yayında' : 'Pasif'}
                                        </span>
                                    </div>
                                    <h3 className="text-base font-extrabold text-slate-900">{b.title}</h3>
                                    <p className="font-mono text-xs text-slate-400">
                                        {b.image} {b.url ? `→ ${b.url}` : ''}
                                    </p>
                                </div>

                                <div className="flex items-center gap-3">
                                    <button
                                        type="button"
                                        onClick={() => startEdit(b)}
                                        className="text-xs font-bold text-orange-600 hover:underline cursor-pointer"
                                    >
                                        Düzenle
                                    </button>
                                    <button
                                        type="button"
                                        onClick={() => removeBanner(b)}
                                        className="text-xs font-bold text-rose-600 hover:underline cursor-pointer"
                                    >
                                        Sil
                                    </button>
                                </div>
                            </article>
                        ))}
                    </div>
                </div>
            </section>
        </Layout>
    );
}
