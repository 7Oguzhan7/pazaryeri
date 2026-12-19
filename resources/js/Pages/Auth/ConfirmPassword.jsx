import { useForm } from '@inertiajs/react';
import Field from '../../Components/Field';
import Layout from '../../Components/Layout';

export default function ConfirmPassword() {
    const form = useForm({ password: '' });

    const submit = (event) => {
        event.preventDefault();
        form.post('/confirm-password');
    };

    return (
        <Layout title="Parolayı doğrula">
            <section className="mx-auto max-w-md rounded-3xl border border-slate-200/80 bg-white p-7 shadow-sm sm:p-8">
                <h2 className="text-2xl font-extrabold text-slate-900">Parolanızı doğrulayın</h2>
                <p className="mt-2 text-sm text-slate-600">Bu güvenli alanı açmak için lütfen mevcut parolanızı girin.</p>
                <form onSubmit={submit} className="mt-6 grid gap-4">
                    <Field
                        label="Parola"
                        name="password"
                        type="password"
                        autoComplete="current-password"
                        autoFocus
                        value={form.data.password}
                        onChange={(event) => form.setData('password', event.target.value)}
                        error={form.errors.password}
                        required
                    />
                    <button
                        disabled={form.processing}
                        className="w-full rounded-xl bg-orange-500 px-5 py-3 text-sm font-extrabold text-white shadow-sm transition hover:bg-orange-600 disabled:opacity-50 cursor-pointer"
                    >
                        Onayla
                    </button>
                </form>
            </section>
        </Layout>
    );
}
