import { router, useForm } from '@inertiajs/react';
import { useState } from 'react';
import AdminNav from '../../../Components/AdminNav';
import Field from '../../../Components/Field';
import Layout from '../../../Components/Layout';

const currency = new Intl.NumberFormat('tr-TR', {
    style: 'currency',
    currency: 'TRY',
});

export default function Index({ coupons }) {
    const [editingId, setEditingId] = useState(null);
    const list = coupons?.data ?? [];

    const form = useForm({
        code: '',
        type: 'yuzde',
        value: '15',
        min_total: '200',
        starts_at: '',
        ends_at: '',
        usage_limit: '100',
    });

    function startEdit(coupon) {
        setEditingId(coupon.id);
        form.clearErrors();
        form.setData({
            code: coupon.code,
            type: coupon.type,
            value: coupon.value,
            min_total: coupon.minTotal,
            starts_at: coupon.startsAt ?? '',
            ends_at: coupon.endsAt ?? '',
            usage_limit: coupon.usageLimit ?? '',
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
            form.put(`/admin/coupons/${editingId}`, {
                preserveScroll: true,
                onSuccess: () => resetForm(),
            });
        } else {
            form.post('/admin/coupons', {
                preserveScroll: true,
                onSuccess: () => resetForm(),
            });
        }
    }

    function removeCoupon(coupon) {
        if (window.confirm(`“${coupon.code}” kuponunu silmek istediğinize emin misiniz?`)) {
            router.delete(`/admin/coupons/${coupon.id}`, { preserveScroll: true });
        }
    }

    return (
        <Layout title="Kupon Yönetimi">
            <section className="grid gap-6">
                <AdminNav active="coupons" />

                <div className="grid items-start gap-6 lg:grid-cols-[23rem_1fr]">
                    <form
                        onSubmit={handleSubmit}
                        className="grid gap-3.5 rounded-3xl border border-slate-200/80 bg-white p-6 shadow-xs"
                    >
                        <h2 className="text-lg font-extrabold text-slate-900">
                            {editingId ? 'Kuponu Düzenle' : '+ Yeni İndirim Kuponu'}
                        </h2>

                        <Field
                            label="Kupon Kodu"
                            name="code"
                            required
                            placeholder="Örn: YAZ25"
                            value={form.data.code}
                            onChange={(e) => form.setData('code', e.target.value.toUpperCase())}
                            error={form.errors.code}
                        />

                        <div className="grid grid-cols-2 gap-3">
                            <div>
                                <label className="mb-1.5 block text-sm font-semibold text-slate-700">İndirim Tipi</label>
                                <select
                                    value={form.data.type}
                                    onChange={(e) => form.setData('type', e.target.value)}
                                    className="block w-full rounded-xl border-slate-300 bg-white px-3 py-2.5 text-sm text-slate-900 focus:border-orange-500 focus:ring-orange-500"
                                >
                                    <option value="yuzde">Yüzde (%)</option>
                                    <option value="tutar">Sabit Tutar (TL)</option>
                                </select>
                            </div>

                            <Field
                                label={form.data.type === 'yuzde' ? 'Oran (%)' : 'Tutar (TL)'}
                                name="value"
                                type="number"
                                step="0.01"
                                required
                                value={form.data.value}
                                onChange={(e) => form.setData('value', e.target.value)}
                                error={form.errors.value}
                            />
                        </div>

                        <div className="grid grid-cols-2 gap-3">
                            <Field
                                label="Min. Sepet (TL)"
                                name="min_total"
                                type="number"
                                step="0.01"
                                value={form.data.min_total}
                                onChange={(e) => form.setData('min_total', e.target.value)}
                                error={form.errors.min_total}
                            />
                            <Field
                                label="Kullanım Limiti"
                                name="usage_limit"
                                type="number"
                                placeholder="Sınırsız"
                                value={form.data.usage_limit}
                                onChange={(e) => form.setData('usage_limit', e.target.value)}
                                error={form.errors.usage_limit}
                            />
                        </div>

                        <div className="grid grid-cols-2 gap-3">
                            <Field
                                label="Başlangıç Tarihi"
                                name="starts_at"
                                type="date"
                                value={form.data.starts_at}
                                onChange={(e) => form.setData('starts_at', e.target.value)}
                                error={form.errors.starts_at}
                            />
                            <Field
                                label="Bitiş Tarihi"
                                name="ends_at"
                                type="date"
                                value={form.data.ends_at}
                                onChange={(e) => form.setData('ends_at', e.target.value)}
                                error={form.errors.ends_at}
                            />
                        </div>

                        <div className="flex gap-2 pt-1">
                            <button
                                type="submit"
                                disabled={form.processing}
                                className="flex-1 rounded-xl bg-orange-500 px-4 py-2.5 text-xs font-extrabold text-white hover:bg-orange-600 disabled:opacity-50 cursor-pointer"
                            >
                                {editingId ? 'Güncelle' : 'Kupon Oluştur'}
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
                                    <th className="px-5 py-3.5">Kod</th>
                                    <th className="px-5 py-3.5">İndirim</th>
                                    <th className="px-5 py-3.5">Min. Sepet</th>
                                    <th className="px-5 py-3.5">Kullanım</th>
                                    <th className="px-5 py-3.5">Durum</th>
                                    <th className="px-5 py-3.5 text-right">İşlem</th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-slate-100">
                                {list.map((c) => (
                                    <tr key={c.id} className="hover:bg-slate-50/70">
                                        <td className="px-5 py-3.5 font-mono font-extrabold text-slate-900">{c.code}</td>
                                        <td className="px-5 py-3.5 font-bold text-orange-600">
                                            {c.type === 'yuzde' ? `%${Number(c.value)}` : currency.format(Number(c.value))}
                                        </td>
                                        <td className="px-5 py-3.5 text-slate-600">
                                            {currency.format(Number(c.minTotal))}
                                        </td>
                                        <td className="px-5 py-3.5 text-xs font-bold text-slate-700">
                                            {c.usedCount} / {c.usageLimit ?? '∞'}
                                        </td>
                                        <td className="px-5 py-3.5">
                                            {c.isExpired ? (
                                                <span className="rounded-full bg-rose-100 px-2.5 py-0.5 text-xs font-bold text-rose-800">
                                                    Süresi Doldu
                                                </span>
                                            ) : c.isLimitFull ? (
                                                <span className="rounded-full bg-amber-100 px-2.5 py-0.5 text-xs font-bold text-amber-800">
                                                    Limiti Doldu
                                                </span>
                                            ) : (
                                                <span className="rounded-full bg-emerald-100 px-2.5 py-0.5 text-xs font-bold text-emerald-800">
                                                    Aktif
                                                </span>
                                            )}
                                        </td>
                                        <td className="px-5 py-3.5 text-right">
                                            <div className="inline-flex gap-3">
                                                <button
                                                    type="button"
                                                    onClick={() => startEdit(c)}
                                                    className="text-xs font-bold text-orange-600 hover:underline cursor-pointer"
                                                >
                                                    Düzenle
                                                </button>
                                                <button
                                                    type="button"
                                                    onClick={() => removeCoupon(c)}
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
