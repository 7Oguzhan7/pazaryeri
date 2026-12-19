import { router, useForm, usePage } from '@inertiajs/react';
import { useState } from 'react';
import AdminNav from '../../../Components/AdminNav';
import Field from '../../../Components/Field';
import Layout from '../../../Components/Layout';

export default function Index({ brands }) {
    const { errors } = usePage().props;
    const [editingId, setEditingId] = useState(null);
    const list = brands?.data ?? [];

    const form = useForm({
        name: '',
        slug: '',
        logo: '',
    });

    function startEdit(brand) {
        setEditingId(brand.id);
        form.clearErrors();
        form.setData({
            name: brand.name,
            slug: brand.slug,
            logo: brand.logo ?? '',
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
            form.put(`/admin/brands/${editingId}`, {
                preserveScroll: true,
                onSuccess: () => resetForm(),
            });
        } else {
            form.post('/admin/brands', {
                preserveScroll: true,
                onSuccess: () => resetForm(),
            });
        }
    }

    function removeBrand(brand) {
        if (window.confirm(`“${brand.name}” markasını silmek istediğinize emin misiniz?`)) {
            router.delete(`/admin/brands/${brand.id}`, { preserveScroll: true });
        }
    }

    return (
        <Layout title="Marka Yönetimi">
            <section className="grid gap-6">
                <AdminNav active="brands" />

                {errors?.brand && (
                    <div role="alert" className="rounded-2xl border border-red-200 bg-red-50 px-5 py-3 text-sm font-semibold text-red-700">
                        {errors.brand}
                    </div>
                )}

                <div className="grid items-start gap-6 lg:grid-cols-[22rem_1fr]">
                    <form
                        onSubmit={handleSubmit}
                        className="grid gap-4 rounded-3xl border border-slate-200/80 bg-white p-6 shadow-xs"
                    >
                        <h2 className="text-lg font-extrabold text-slate-900">
                            {editingId ? 'Markayı Düzenle' : '+ Yeni Marka Ekle'}
                        </h2>

                        <Field
                            label="Marka Adı"
                            name="name"
                            required
                            placeholder="Örn: Dyson"
                            value={form.data.name}
                            onChange={(e) => form.setData('name', e.target.value)}
                            error={form.errors.name}
                        />

                        <Field
                            label="Kısa Adres (Slug — Boş bırakılırsa otomatik)"
                            name="slug"
                            placeholder="Örn: dyson"
                            value={form.data.slug}
                            onChange={(e) => form.setData('slug', e.target.value)}
                            error={form.errors.slug}
                        />

                        <div className="flex gap-2">
                            <button
                                type="submit"
                                disabled={form.processing}
                                className="flex-1 rounded-xl bg-orange-500 px-4 py-2.5 text-xs font-extrabold text-white hover:bg-orange-600 disabled:opacity-50 cursor-pointer"
                            >
                                {editingId ? 'Güncelle' : 'Markayı Kaydet'}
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

                    <div className="overflow-x-auto rounded-3xl border border-slate-200/80 bg-white shadow-xs">
                        <table className="min-w-full divide-y divide-slate-200 text-sm">
                            <thead className="bg-slate-50 text-left text-xs font-extrabold uppercase tracking-wider text-slate-600">
                                <tr>
                                    <th className="px-5 py-3.5">Marka</th>
                                    <th className="px-5 py-3.5">Slug</th>
                                    <th className="px-5 py-3.5 text-right">Ürün Sayısı</th>
                                    <th className="px-5 py-3.5 text-right">İşlem</th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-slate-100">
                                {list.map((b) => (
                                    <tr key={b.id} className="hover:bg-slate-50/70">
                                        <td className="px-5 py-3.5 font-bold text-slate-900">{b.name}</td>
                                        <td className="px-5 py-3.5 font-mono text-xs text-slate-500">{b.slug}</td>
                                        <td className="px-5 py-3.5 text-right font-bold text-slate-700">
                                            {b.productsCount}
                                        </td>
                                        <td className="px-5 py-3.5 text-right">
                                            <div className="inline-flex gap-3">
                                                <button
                                                    type="button"
                                                    onClick={() => startEdit(b)}
                                                    className="text-xs font-bold text-orange-600 hover:underline cursor-pointer"
                                                >
                                                    Düzenle
                                                </button>
                                                <button
                                                    type="button"
                                                    onClick={() => removeBrand(b)}
                                                    className="text-xs font-bold text-rose-600 hover:underline cursor-pointer"
                                                >
                                                    Sil
                                                </button>
                                            </div>
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </div>
                </div>
            </section>
        </Layout>
    );
}
