import { Link, useForm } from '@inertiajs/react';
import Field from '../../Components/Field';
import Layout from '../../Components/Layout';

export default function ForgotPassword() {
    const form = useForm({ email: '' });

    const submit = (event) => {
        event.preventDefault();
        form.post('/forgot-password');
    };

    return (
        <Layout title="Parola sıfırlama">
            <section className="mx-auto max-w-md rounded-3xl border border-slate-200/80 bg-white p-7 shadow-sm sm:p-8">
                <h2 className="text-2xl font-extrabold text-slate-900">Parolanızı mı unuttunuz?</h2>
                <p className="mt-2 text-sm leading-6 text-slate-500">
                    Kayıtlı e-posta adresinizi girin, yeni parolanızı belirleyebilmeniz için sıfırlama bağlantısı gönderelim.
                </p>
                <form onSubmit={submit} className="mt-6 grid gap-4">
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
                    <button
                        disabled={form.processing}
                        className="w-full rounded-xl bg-orange-500 px-5 py-3 text-sm font-extrabold text-white shadow-sm transition hover:bg-orange-600 disabled:opacity-50 cursor-pointer"
                    >
                        Sıfırlama bağlantısı gönder
                    </button>
                </form>
                <p className="mt-5 text-center text-sm text-slate-500">
                    <Link href="/login" className="font-bold text-orange-600 hover:underline">← Giriş ekranına dön</Link>
                </p>
            </section>
        </Layout>
    );
}
