import { Link, useForm } from '@inertiajs/react';
import Field from '../../Components/Field';
import Layout from '../../Components/Layout';

const demoAccounts = [
    { label: 'Müşteri Demo', email: 'musteri1@pazaryeri.com' },
    { label: 'Satıcı Demo', email: 'satici1@pazaryeri.com' },
    { label: 'Yönetici Demo', email: 'admin@pazaryeri.com' },
];

export default function Login() {
    const form = useForm({ email: '', password: '', remember: false });

    const submit = (event) => {
        event.preventDefault();
        form.post('/login');
    };

    return (
        <Layout title="Giriş yap">
            <div className="mx-auto max-w-md space-y-4">
                <section className="rounded-3xl border border-slate-200/80 bg-white p-7 shadow-sm sm:p-8">
                    <div className="text-center">
                        <span className="inline-flex h-12 w-12 items-center justify-center rounded-2xl bg-orange-50 text-xl font-extrabold text-orange-600">
                            👋
                        </span>
                        <h2 className="mt-3 text-2xl font-extrabold text-slate-900">TıklaAl’a Giriş Yap</h2>
                        <p className="mt-1 text-sm text-slate-500">Alışverişe ve kampanyalara kaldığınız yerden devam edin</p>
                    </div>

                    <form onSubmit={submit} className="mt-6 grid gap-4">
                        <Field
                            label="E-posta"
                            name="email"
                            type="email"
                            autoComplete="username"
                            autoFocus
                            value={form.data.email}
                            onChange={(event) => form.setData('email', event.target.value)}
                            error={form.errors.email}
                            required
                        />
                        <Field
                            label="Parola"
                            name="password"
                            type="password"
                            autoComplete="current-password"
                            value={form.data.password}
                            onChange={(event) => form.setData('password', event.target.value)}
                            error={form.errors.password}
                            required
                        />

                        <div className="flex items-center justify-between text-sm">
                            <label className="flex items-center gap-2 text-slate-600">
                                <input
                                    type="checkbox"
                                    checked={form.data.remember}
                                    onChange={(event) => form.setData('remember', event.target.checked)}
                                    className="rounded border-slate-300 text-orange-500 focus:ring-orange-500"
                                />
                                Beni hatırla
                            </label>
                            <Link href="/forgot-password" className="font-semibold text-orange-600 hover:underline">
                                Parolanızı mı unuttunuz?
                            </Link>
                        </div>

                        <button
                            disabled={form.processing}
                            className="mt-1 w-full rounded-xl bg-orange-500 px-5 py-3 text-sm font-extrabold text-white shadow-sm transition hover:bg-orange-600 disabled:opacity-50 cursor-pointer"
                        >
                            {form.processing ? 'Giriş yapılıyor…' : 'Giriş yap'}
                        </button>
                    </form>

                    <p className="mt-6 text-center text-sm text-slate-600">
                        Henüz hesabınız yok mu?{' '}
                        <Link href="/register" className="font-bold text-orange-600 hover:underline">
                            Hemen ücretsiz kayıt olun
                        </Link>
                    </p>
                </section>

                {/* Demo Sunum Hızlı Doldurma Çubuğu */}
                <div className="rounded-2xl border border-slate-200/80 bg-white p-4 text-center shadow-xs">
                    <p className="text-xs font-bold uppercase tracking-wider text-slate-400">Hızlı Demo Hesap Seçimi</p>
                    <div className="mt-2.5 flex flex-wrap justify-center gap-2">
                        {demoAccounts.map((acc) => (
                            <button
                                key={acc.email}
                                type="button"
                                onClick={() => form.setData({ ...form.data, email: acc.email, password: 'password123' })}
                                className="rounded-lg border border-slate-200 bg-slate-50 px-3 py-1.5 text-xs font-semibold text-slate-700 transition hover:border-orange-300 hover:bg-orange-50 hover:text-orange-700 cursor-pointer"
                            >
                                {acc.label}
                            </button>
                        ))}
                    </div>
                </div>
            </div>
        </Layout>
    );
}
