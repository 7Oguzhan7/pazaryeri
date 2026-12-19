import { Link, useForm } from '@inertiajs/react';
import Field from '../../Components/Field';
import Layout from '../../Components/Layout';

export default function Application({ application }) {
    const form = useForm({
        store_name: application?.storeName ?? '',
        tax_number: application?.taxNumber ?? '',
        iban: application?.iban ?? '',
    });

    function submit(event) {
        event.preventDefault();
        form.post('/satici-basvurusu');
    }

    if (application?.status === 'beklemede') {
        return (
            <Layout title="Satıcı başvurusu">
                <section className="mx-auto grid max-w-2xl gap-4 rounded-3xl border border-amber-200 bg-amber-50/80 p-8 text-center shadow-xs">
                    <span className="mx-auto flex h-14 w-14 items-center justify-center rounded-2xl bg-amber-500 text-2xl text-white">
                        ⏳
                    </span>
                    <h2 className="text-2xl font-extrabold text-slate-900">Başvurunuz İnceleniyor</h2>
                    <p className="text-sm leading-6 text-slate-700">
                        <strong>{application.storeName}</strong> mağazası için başvurunuz yönetici onayı bekliyor. Onaylandığında mağaza paneliniz otomatik olarak açılacaktır.
                    </p>
                </section>
            </Layout>
        );
    }

    if (application?.status === 'onayli') {
        return (
            <Layout title="Satıcı başvurusu">
                <section className="mx-auto grid max-w-2xl justify-items-center gap-4 rounded-3xl border border-emerald-200 bg-emerald-50/80 p-8 text-center shadow-xs">
                    <span className="flex h-14 w-14 items-center justify-center rounded-2xl bg-emerald-600 text-2xl text-white">
                        ✓
                    </span>
                    <h2 className="text-2xl font-extrabold text-slate-900">Mağazanız Onaylandı</h2>
                    <Link
                        href="/satici"
                        className="rounded-xl bg-orange-500 px-5 py-2.5 text-sm font-bold text-white shadow-xs hover:bg-orange-600"
                    >
                        Satıcı paneline git →
                    </Link>
                </section>
            </Layout>
        );
    }

    return (
        <Layout title="Satıcı başvurusu">
            <section className="mx-auto grid max-w-2xl gap-6 rounded-3xl border border-slate-200/80 bg-white p-7 shadow-xs sm:p-8">
                <header className="space-y-2 border-b border-slate-100 pb-5">
                    <span className="inline-flex rounded-full bg-orange-50 px-3 py-1 text-xs font-bold text-orange-700">
                        TıklaAl Pazaryeri Ortaklığı
                    </span>
                    <h2 className="text-2xl font-extrabold text-slate-900">Satıcı Başvurusu Yapın</h2>
                    <p className="text-sm text-slate-600">
                        Mağaza bilgilerinizi doldurun. Başvurunuz yönetici onayından geçtikten sonra ürünlerinizi satışa sunabilirsiniz.
                    </p>
                    {application?.status === 'reddedildi' && (
                        <p role="status" className="mt-2 rounded-xl border border-red-200 bg-red-50 p-3.5 text-sm font-medium text-red-800">
                            Önceki başvurunuz reddedildi. Bilgilerinizi kontrol edip yeniden başvurabilirsiniz.
                        </p>
                    )}
                </header>

                <form onSubmit={submit} className="grid gap-4">
                    <Field
                        label="Mağaza adı"
                        name="store_name"
                        placeholder="Örn: Anadolu Teknoloji Mağazası"
                        value={form.data.store_name}
                        onChange={(event) => form.setData('store_name', event.target.value)}
                        error={form.errors.store_name}
                        required
                        maxLength={255}
                    />
                    <Field
                        label="Vergi numarası / TCKN"
                        name="tax_number"
                        inputMode="numeric"
                        placeholder="10 veya 11 haneli vergi/kimlik numarası"
                        value={form.data.tax_number}
                        onChange={(event) => form.setData('tax_number', event.target.value)}
                        error={form.errors.tax_number}
                        required
                    />
                    <Field
                        label="IBAN"
                        name="iban"
                        placeholder="TR000000000000000000000000"
                        hint="TR ile başlayan 26 haneli banka hesap numaranız (MOD-97 kontrolü yapılır)"
                        value={form.data.iban}
                        onChange={(event) => form.setData('iban', event.target.value)}
                        error={form.errors.iban}
                        required
                    />
                    <button
                        disabled={form.processing}
                        className="mt-2 w-fit rounded-xl bg-orange-500 px-6 py-3 text-sm font-extrabold text-white shadow-sm transition hover:bg-orange-600 disabled:opacity-50 cursor-pointer"
                    >
                        {form.processing ? 'Gönderiliyor…' : 'Başvuruyu Gönder'}
                    </button>
                </form>
            </section>
        </Layout>
    );
}
