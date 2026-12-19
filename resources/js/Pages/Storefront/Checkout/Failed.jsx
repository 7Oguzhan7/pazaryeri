import { Link } from '@inertiajs/react';
import Layout from '../../../Components/Layout';

export default function Failed({ reason }) {
    return (
        <Layout title="Ödeme Tamamlanamadı">
            <section className="mx-auto max-w-2xl py-6">
                <div className="rounded-3xl border border-red-200/80 bg-white p-8 text-center shadow-sm">
                    <div className="mx-auto flex h-16 w-16 items-center justify-center rounded-2xl bg-red-50 text-3xl text-red-600 ring-1 ring-red-200">
                        ✕
                    </div>

                    <span className="mt-4 inline-block rounded-full bg-red-50 px-3 py-1 text-xs font-extrabold text-red-700">
                        Ödeme İşlemi Başarısız
                    </span>

                    <h2 className="mt-2 text-2xl font-extrabold text-slate-900">
                        Ödemeniz Onaylanmadı
                    </h2>

                    <p
                        role="alert"
                        className="mx-auto mt-3 max-w-lg rounded-2xl border border-red-100 bg-red-50/70 px-4 py-3 text-sm font-semibold text-red-800"
                    >
                        {reason}
                    </p>

                    <div className="mt-6 rounded-2xl border border-slate-200/80 bg-slate-50 p-4 text-left text-xs text-slate-700">
                        <p className="font-extrabold text-slate-900">Güvenli İşlem Garantisi (Atomik Koruma):</p>
                        <ul className="mt-2 grid gap-1.5">
                            <li className="flex items-center gap-2">
                                <span className="font-bold text-emerald-600">✓</span>
                                <span>Kartınızdan herhangi bir tutar tahsil edilmedi.</span>
                            </li>
                            <li className="flex items-center gap-2">
                                <span className="font-bold text-emerald-600">✓</span>
                                <span>Sepetinizdeki ürünler ve uyguladığınız indirim kuponu olduğu gibi korundu.</span>
                            </li>
                            <li className="flex items-center gap-2">
                                <span className="font-bold text-emerald-600">✓</span>
                                <span>Veritabanında yarım kalmış sipariş veya stok düşümü oluşturulmadı.</span>
                            </li>
                        </ul>
                    </div>

                    <div className="mt-6 flex flex-wrap items-center justify-center gap-3">
                        <Link
                            href="/odeme"
                            className="rounded-xl bg-orange-500 px-6 py-3 text-sm font-extrabold text-white shadow-md shadow-orange-500/20 transition hover:bg-orange-600"
                        >
                            Farklı Kartla Tekrar Dene →
                        </Link>
                        <Link
                            href="/sepet"
                            className="rounded-xl border border-slate-200 bg-white px-5 py-3 text-sm font-bold text-slate-700 transition hover:border-slate-300 hover:bg-slate-50"
                        >
                            Sepetime Dön
                        </Link>
                    </div>
                </div>
            </section>
        </Layout>
    );
}
