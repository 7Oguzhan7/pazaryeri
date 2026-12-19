import { Link, useForm } from '@inertiajs/react';
import Field from '../../Components/Field';
import Layout from '../../Components/Layout';

export default function Register() {
    const form = useForm({ name: '', email: '', password: '', password_confirmation: '' });

    const submit = (event) => {
        event.preventDefault();
        form.post('/register');
    };

    return (
        <Layout title="Kayıt ol">
            <section className="mx-auto max-w-md rounded-3xl border border-slate-200/80 bg-white p-7 shadow-sm sm:p-8">
                <div className="text-center">
                    <span className="inline-flex h-12 w-12 items-center justify-center rounded-2xl bg-orange-50 text-xl font-extrabold text-orange-600">
                        ✨
                    </span>
                    <h2 className="mt-3 text-2xl font-extrabold text-slate-900">Yeni Hesap Oluştur</h2>
                    <p className="mt-1 text-sm text-slate-500">TıklaAl ayrıcalıklarından yararlanmak için hemen üye olun</p>
                </div>

                <form onSubmit={submit} className="mt-6 grid gap-4">
                    <Field
                        label="Ad soyad"
                        name="name"
                        autoComplete="name"
                        autoFocus
                        value={form.data.name}
                        onChange={(event) => form.setData('name', event.target.value)}
                        error={form.errors.name}
                        required
                    />
                    <Field
                        label="E-posta"
                        name="email"
                        type="email"
                        autoComplete="username"
                        value={form.data.email}
                        onChange={(event) => form.setData('email', event.target.value)}
                        error={form.errors.email}
                        required
                    />
                    <Field
                        label="Parola"
                        name="password"
                        type="password"
                        autoComplete="new-password"
                        value={form.data.password}
                        onChange={(event) => form.setData('password', event.target.value)}
                        error={form.errors.password}
                        required
                    />
                    <Field
                        label="Parola tekrarı"
                        name="password_confirmation"
                        type="password"
                        autoComplete="new-password"
                        value={form.data.password_confirmation}
                        onChange={(event) => form.setData('password_confirmation', event.target.value)}
                        error={form.errors.password_confirmation}
                        required
                    />
                    <button
                        disabled={form.processing}
                        className="mt-1 w-full rounded-xl bg-orange-500 px-5 py-3 text-sm font-extrabold text-white shadow-sm transition hover:bg-orange-600 disabled:opacity-50 cursor-pointer"
                    >
                        {form.processing ? 'Hesap oluşturuluyor…' : 'Kayıt ol'}
                    </button>
                </form>

                <p className="mt-6 text-center text-sm text-slate-600">
                    Zaten hesabınız var mı?{' '}
                    <Link href="/login" className="font-bold text-orange-600 hover:underline">
                        Giriş yapın
                    </Link>
                </p>
            </section>
        </Layout>
    );
}
