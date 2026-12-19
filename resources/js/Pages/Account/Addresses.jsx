import { router, useForm } from '@inertiajs/react';
import { useState } from 'react';
import AccountNav from '../../Components/AccountNav';
import Field from '../../Components/Field';
import Layout from '../../Components/Layout';

const selectClass =
    'block w-full rounded-xl border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 shadow-xs focus:border-orange-500 focus:ring-2 focus:ring-orange-500/20';

export default function Addresses({ addresses = [], locations = {} }) {
    const cities = Object.keys(locations);
    const [editingId, setEditingId] = useState(null);

    const form = useForm({
        title: '',
        city: cities[0] ?? 'İstanbul',
        district: locations[cities[0] ?? 'İstanbul']?.[0] ?? '',
        full_address: '',
        is_default: addresses.length === 0,
    });

    const availableDistricts = locations[form.data.city] ?? [];

    function handleCityChange(event) {
        const nextCity = event.target.value;
        const firstDistrict = locations[nextCity]?.[0] ?? '';
        form.setData({
            ...form.data,
            city: nextCity,
            district: firstDistrict,
        });
    }

    function startEditing(address) {
        setEditingId(address.id);
        form.clearErrors();
        form.setData({
            title: address.title,
            city: address.city,
            district: address.district,
            full_address: address.fullAddress,
            is_default: address.isDefault,
        });
    }

    function cancelEditing() {
        const defaultCity = cities[0] ?? 'İstanbul';
        setEditingId(null);
        form.clearErrors();
        form.setData({
            title: '',
            city: defaultCity,
            district: locations[defaultCity]?.[0] ?? '',
            full_address: '',
            is_default: false,
        });
    }

    function submit(event) {
        event.preventDefault();

        if (editingId) {
            form.put(`/hesabim/adresler/${editingId}`, {
                preserveScroll: true,
                onSuccess: () => cancelEditing(),
            });
        } else {
            form.post('/hesabim/adresler', {
                preserveScroll: true,
                onSuccess: () => cancelEditing(),
            });
        }
    }

    function makeDefault(addressId) {
        router.patch(`/hesabim/adresler/${addressId}/varsayilan`, {}, { preserveScroll: true });
    }

    function removeAddress(address) {
        if (window.confirm(`“${address.title}” adresini silmek istediğinize emin misiniz?`)) {
            router.delete(`/hesabim/adresler/${address.id}`, { preserveScroll: true });
        }
    }

    return (
        <Layout title="Adres Defterim">
            <section className="grid gap-6">
                <AccountNav active="addresses" />

                <div className="grid items-start gap-6 lg:grid-cols-[24rem_1fr]">
                    {/* Sol: İl / İlçe Seçimli Adres Ekleme & Düzenleme Formu */}
                    <section className="rounded-3xl border border-slate-200/80 bg-white p-6 shadow-xs lg:sticky lg:top-28">
                        <div className="flex items-center justify-between border-b border-slate-100 pb-4">
                            <h2 className="text-lg font-extrabold text-slate-900">
                                {editingId ? 'Adresi Düzenle' : 'Yeni Teslimat Adresi'}
                            </h2>
                            {editingId && (
                                <button
                                    type="button"
                                    onClick={cancelEditing}
                                    className="text-xs font-bold text-slate-500 hover:text-slate-800 cursor-pointer"
                                >
                                    İptal
                                </button>
                            )}
                        </div>

                        <form onSubmit={submit} className="mt-5 grid gap-4">
                            <Field
                                label="Adres Başlığı"
                                name="title"
                                placeholder="Örn: Ev Adresim, İş Yerim"
                                value={form.data.title}
                                onChange={(e) => form.setData('title', e.target.value)}
                                error={form.errors.title}
                                required
                                maxLength={100}
                            />

                            <div className="grid grid-cols-2 gap-3">
                                <label className="grid gap-1.5 text-sm font-semibold text-slate-700">
                                    İl
                                    <select
                                        name="city"
                                        value={form.data.city}
                                        onChange={handleCityChange}
                                        className={selectClass}
                                        required
                                    >
                                        {cities.map((city) => (
                                            <option key={city} value={city}>{city}</option>
                                        ))}
                                    </select>
                                    {form.errors.city && <span className="text-xs font-medium text-red-600">{form.errors.city}</span>}
                                </label>

                                <label className="grid gap-1.5 text-sm font-semibold text-slate-700">
                                    İlçe
                                    <select
                                        name="district"
                                        value={form.data.district}
                                        onChange={(e) => form.setData('district', e.target.value)}
                                        className={selectClass}
                                        required
                                    >
                                        {availableDistricts.map((district) => (
                                            <option key={district} value={district}>{district}</option>
                                        ))}
                                    </select>
                                    {form.errors.district && <span className="text-xs font-medium text-red-600">{form.errors.district}</span>}
                                </label>
                            </div>

                            <label className="grid gap-1.5 text-sm font-semibold text-slate-700">
                                Açık Adres
                                <textarea
                                    name="full_address"
                                    rows="3"
                                    placeholder="Mahalle, cadde, sokak, bina ve daire numarası…"
                                    value={form.data.full_address}
                                    onChange={(e) => form.setData('full_address', e.target.value)}
                                    className={selectClass}
                                    required
                                    minLength={10}
                                    maxLength={500}
                                />
                                {form.errors.full_address && (
                                    <span className="text-xs font-medium text-red-600">{form.errors.full_address}</span>
                                )}
                            </label>

                            <label className="flex items-center gap-2.5 text-sm font-medium text-slate-700">
                                <input
                                    type="checkbox"
                                    checked={form.data.is_default}
                                    onChange={(e) => form.setData('is_default', e.target.checked)}
                                    className="rounded border-slate-300 text-orange-500 focus:ring-orange-500"
                                />
                                Varsayılan teslimat adresim olarak ayarla
                            </label>

                            <button
                                type="submit"
                                disabled={form.processing}
                                className="mt-1 w-full rounded-xl bg-orange-500 px-5 py-3 text-sm font-extrabold text-white shadow-xs transition hover:bg-orange-600 disabled:opacity-50 cursor-pointer"
                            >
                                {form.processing
                                    ? 'Kaydediliyor…'
                                    : editingId
                                      ? 'Adresi Güncelle'
                                      : 'Adresi Kaydet'}
                            </button>
                        </form>
                    </section>

                    {/* Sağ: Kayıtlı Adres Kartları */}
                    <div className="grid gap-4">
                        <div className="rounded-2xl border border-slate-200/80 bg-white p-5 shadow-xs">
                            <h3 className="text-xl font-extrabold text-slate-900">
                                Kayıtlı Adreslerim ({addresses.length})
                            </h3>
                            <p className="mt-0.5 text-xs text-slate-500">
                                Siparişlerinizde hızlı teslimat seçimi için varsayılan adresinizi belirleyebilirsiniz.
                            </p>
                        </div>

                        {addresses.length > 0 ? (
                            <div className="grid gap-4 sm:grid-cols-2">
                                {addresses.map((address) => (
                                    <article
                                        key={address.id}
                                        className={`flex flex-col justify-between gap-4 rounded-3xl border bg-white p-5 shadow-xs transition ${
                                            address.isDefault
                                                ? 'border-orange-400 ring-2 ring-orange-500/15'
                                                : 'border-slate-200/80'
                                        }`}
                                    >
                                        <div className="space-y-2">
                                            <div className="flex items-center justify-between gap-2">
                                                <h4 className="font-extrabold text-slate-900">{address.title}</h4>
                                                {address.isDefault && (
                                                    <span className="rounded-full bg-orange-500 px-2.5 py-0.5 text-[11px] font-extrabold text-white">
                                                        Varsayılan Adres
                                                    </span>
                                                )}
                                            </div>
                                            <p className="text-xs font-bold text-orange-700">
                                                📍 {address.district} / {address.city}
                                            </p>
                                            <p className="text-sm leading-6 text-slate-600">{address.fullAddress}</p>
                                        </div>

                                        <div className="flex flex-wrap items-center gap-2 border-t border-slate-100 pt-3.5 text-xs">
                                            {!address.isDefault && (
                                                <button
                                                    type="button"
                                                    onClick={() => makeDefault(address.id)}
                                                    className="rounded-lg border border-orange-200 bg-orange-50 px-3 py-1.5 font-bold text-orange-700 hover:bg-orange-500 hover:text-white cursor-pointer"
                                                >
                                                    Varsayılan Yap
                                                </button>
                                            )}
                                            <button
                                                type="button"
                                                onClick={() => startEditing(address)}
                                                className="rounded-lg border border-slate-200 px-3 py-1.5 font-bold text-slate-700 hover:bg-slate-50 cursor-pointer"
                                            >
                                                Düzenle
                                            </button>
                                            <button
                                                type="button"
                                                onClick={() => removeAddress(address)}
                                                className="ml-auto rounded-lg border border-red-200 px-3 py-1.5 font-bold text-red-600 hover:bg-red-50 cursor-pointer"
                                            >
                                                Sil
                                            </button>
                                        </div>
                                    </article>
                                ))}
                            </div>
                        ) : (
                            <div className="rounded-3xl border border-dashed border-slate-300 bg-white p-12 text-center text-sm text-slate-500">
                                Henüz kayıtlı bir adresiniz bulunmuyor. Soldaki formu kullanarak ilk adresinizi ekleyebilirsiniz.
                            </div>
                        )}
                    </div>
                </div>
            </section>
        </Layout>
    );
}
