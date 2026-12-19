import { Link, router } from '@inertiajs/react';
import AdminNav from '../../../Components/AdminNav';
import Layout from '../../../Components/Layout';

export default function Index({ applications }) {
    return (
        <Layout title="Satıcı başvuruları">
            <section className="grid gap-6">
                <AdminNav active="sellers" />
                <header className="rounded-2xl border border-slate-200/80 bg-white p-6 shadow-xs">
                    <Link href="/admin" className="text-xs font-bold text-orange-600 hover:underline">
                        ← Yönetim paneline dön
                    </Link>
                    <h2 className="mt-1 text-2xl font-extrabold text-slate-900 sm:text-3xl">Satıcı Başvuruları</h2>
                    <p className="mt-1 text-sm text-slate-500">
                        Başvuru onaylandığında kullanıcıya satıcı rolü atanır ve mağaza paneli erişimi açılır.
                    </p>
                </header>

                {applications.data.length ? (
                    <div className="grid gap-4">
                        {applications.data.map((application) => (
                            <article
                                key={application.id}
                                className="flex flex-wrap items-center justify-between gap-4 rounded-2xl border border-slate-200/80 bg-white p-6 shadow-xs"
                            >
                                <div className="space-y-1">
                                    <h3 className="text-lg font-extrabold text-slate-900">{application.storeName}</h3>
                                    <p className="text-sm text-slate-600">
                                        {application.applicantName} · <span className="text-slate-500">{application.applicantEmail}</span>
                                    </p>
                                    <p className="text-xs font-medium text-slate-500">
                                        Vergi No: <strong className="text-slate-700">{application.taxNumber}</strong> · IBAN:{' '}
                                        <strong className="font-mono text-slate-700">{application.iban}</strong>
                                    </p>
                                </div>
                                <div className="flex flex-wrap gap-2.5">
                                    <button
                                        type="button"
                                        onClick={() => router.patch(`/admin/seller-applications/${application.id}/approve`)}
                                        className="rounded-xl bg-emerald-600 px-4 py-2.5 text-xs font-bold text-white shadow-xs transition hover:bg-emerald-700 cursor-pointer"
                                    >
                                        ✓ Onayla
                                    </button>
                                    <button
                                        type="button"
                                        onClick={() => router.patch(`/admin/seller-applications/${application.id}/reject`)}
                                        className="rounded-xl border border-red-200 bg-white px-4 py-2.5 text-xs font-bold text-red-600 transition hover:bg-red-50 cursor-pointer"
                                    >
                                        ✕ Reddet
                                    </button>
                                </div>
                            </article>
                        ))}
                    </div>
                ) : (
                    <div className="rounded-2xl border border-dashed border-slate-300 bg-white p-12 text-center text-sm text-slate-500">
                        Bekleyen satıcı başvurusu bulunmuyor.
                    </div>
                )}
            </section>
        </Layout>
    );
}
