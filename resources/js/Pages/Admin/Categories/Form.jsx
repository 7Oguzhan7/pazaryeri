import { Link, useForm } from '@inertiajs/react';
import Field from '../../../Components/Field';
import Layout from '../../../Components/Layout';

export default function CategoryForm({ category, parents, editing = false }) {
    const form = useForm({
        name: category.name ?? '',
        slug: category.slug ?? '',
        parent_id: category.parent_id ?? '',
        sort: category.sort ?? 0,
        commission_rate: category.commission_rate ?? '10.00',
    });

    const submit = (event) => {
        event.preventDefault();

        if (editing) {
            form.put(`/admin/categories/${category.id}`);
        } else {
            form.post('/admin/categories');
        }
    };

    return (
        <Layout title={editing ? 'Kategori düzenle' : 'Yeni kategori'}>
            <section className="mx-auto max-w-2xl rounded-3xl border border-slate-200/80 bg-white p-7 shadow-xs sm:p-8">
                <Link href="/admin/categories" className="text-xs font-bold text-orange-600 hover:underline">
                    ← Kategorilere dön
                </Link>
                <h2 className="mt-1 text-2xl font-extrabold text-slate-900">
                    {editing ? 'Kategori düzenle' : 'Yeni kategori oluştur'}
                </h2>
                <form onSubmit={submit} className="mt-6 grid gap-5">
                    <Field
                        label="Kategori adı"
                        name="name"
                        value={form.data.name}
                        onChange={(event) => form.setData('name', event.target.value)}
                        error={form.errors.name}
                        required
                    />
                    <Field
                        label="Bağlantı adresi (slug)"
                        name="slug"
                        value={form.data.slug}
                        onChange={(event) => form.setData('slug', event.target.value)}
                        error={form.errors.slug}
                        placeholder="Boş bırakılırsa isimden otomatik üretilir"
                    />
                    <div>
                        <label htmlFor="parent_id" className="mb-1.5 block text-sm font-semibold text-slate-700">
                            Üst kategori
                        </label>
                        <select
                            id="parent_id"
                            value={form.data.parent_id}
                            onChange={(event) => form.setData('parent_id', event.target.value)}
                            className="block w-full rounded-xl border-slate-300 bg-white px-3.5 py-2.5 text-sm shadow-xs focus:border-orange-500 focus:ring-2 focus:ring-orange-500/20"
                        >
                            <option value="">Ana kategori (üst seviye)</option>
                            {parents.map((parent) => (
                                <option key={parent.id} value={parent.id}>{parent.name}</option>
                            ))}
                        </select>
                        {form.errors.parent_id && <p className="mt-1.5 text-xs font-medium text-red-600">{form.errors.parent_id}</p>}
                    </div>
                    <div className="grid gap-4 sm:grid-cols-2">
                        <Field
                            label="Sıralama"
                            name="sort"
                            type="number"
                            min="0"
                            value={form.data.sort}
                            onChange={(event) => form.setData('sort', event.target.value)}
                            error={form.errors.sort}
                            required
                        />
                        <Field
                            label="Komisyon oranı (%)"
                            name="commission_rate"
                            type="number"
                            min="0"
                            max="100"
                            step="0.01"
                            value={form.data.commission_rate}
                            onChange={(event) => form.setData('commission_rate', event.target.value)}
                            error={form.errors.commission_rate}
                            required
                        />
                    </div>
                    {form.errors.category && <p className="text-sm font-medium text-red-600">{form.errors.category}</p>}
                    <div className="flex items-center gap-3 pt-2">
                        <button
                            disabled={form.processing}
                            className="rounded-xl bg-orange-500 px-6 py-2.5 text-sm font-bold text-white shadow-xs transition hover:bg-orange-600 disabled:opacity-50 cursor-pointer"
                        >
                            {form.processing ? 'Kaydediliyor…' : 'Kaydet'}
                        </button>
                        <Link href="/admin/categories" className="text-sm font-semibold text-slate-600 hover:text-slate-900">
                            İptal
                        </Link>
                    </div>
                </form>
            </section>
        </Layout>
    );
}
