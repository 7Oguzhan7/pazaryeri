import { useForm, usePage } from '@inertiajs/react';
import AccountNav from '../../Components/AccountNav';
import Field from '../../Components/Field';
import Layout from '../../Components/Layout';

export default function Edit() {
    const { auth } = usePage().props;
    const information = useForm({ name: auth.user.name, email: auth.user.email });
    const password = useForm({ current_password: '', password: '', password_confirmation: '' });
    const deletion = useForm({ password: '' });

    const submit = (event, form, url, method = 'put') => {
        event.preventDefault();
        form[method](url, { preserveScroll: true });
    };

    const deleteAccount = (event) => {
        event.preventDefault();
        if (window.confirm('Hesabınız kalıcı olarak silinecek. Devam etmek istiyor musunuz?')) {
            deletion.delete('/profile', { preserveScroll: true });
        }
    };

    return (
        <Layout title="Profil">
            <section className="grid gap-6">
                <AccountNav active="profile" />

                <div className="grid gap-6 lg:grid-cols-2">
                    <section className="rounded-3xl border border-slate-200/80 bg-white p-7 shadow-xs">
                        <h2 className="text-xl font-extrabold text-slate-900">Profil Bilgileri</h2>
                        <p className="mt-1 text-xs text-slate-500">Hesap adınızı ve iletişim e-posta adresinizi güncelleyin.</p>
                        <form onSubmit={(event) => submit(event, information, '/profile')} className="mt-5 grid gap-4">
                            <Field
                                label="Ad soyad"
                                name="name"
                                value={information.data.name}
                                onChange={(event) => information.setData('name', event.target.value)}
                                error={information.errors.name}
                                required
                            />
                            <Field
                                label="E-posta"
                                name="email"
                                type="email"
                                value={information.data.email}
                                onChange={(event) => information.setData('email', event.target.value)}
                                error={information.errors.email}
                                required
                            />
                            <button
                                disabled={information.processing}
                                className="justify-self-start rounded-xl bg-orange-500 px-5 py-2.5 text-sm font-bold text-white shadow-xs hover:bg-orange-600 disabled:opacity-50 cursor-pointer"
                            >
                                Kaydet
                            </button>
                        </form>
                    </section>

                    <section className="rounded-3xl border border-slate-200/80 bg-white p-7 shadow-xs">
                        <h2 className="text-xl font-extrabold text-slate-900">Parolayı Güncelle</h2>
                        <p className="mt-1 text-xs text-slate-500">Hesap güvenliğiniz için güçlü ve benzersiz bir parola kullanın.</p>
                        <form onSubmit={(event) => submit(event, password, '/password')} className="mt-5 grid gap-4">
                            <Field
                                label="Mevcut parola"
                                name="current_password"
                                type="password"
                                autoComplete="current-password"
                                value={password.data.current_password}
                                onChange={(event) => password.setData('current_password', event.target.value)}
                                error={password.errors.current_password}
                                required
                            />
                            <Field
                                label="Yeni parola"
                                name="password"
                                type="password"
                                autoComplete="new-password"
                                value={password.data.password}
                                onChange={(event) => password.setData('password', event.target.value)}
                                error={password.errors.password}
                                required
                            />
                            <Field
                                label="Yeni parola tekrarı"
                                name="password_confirmation"
                                type="password"
                                autoComplete="new-password"
                                value={password.data.password_confirmation}
                                onChange={(event) => password.setData('password_confirmation', event.target.value)}
                                error={password.errors.password_confirmation}
                                required
                            />
                            <button
                                disabled={password.processing}
                                className="justify-self-start rounded-xl bg-orange-500 px-5 py-2.5 text-sm font-bold text-white shadow-xs hover:bg-orange-600 disabled:opacity-50 cursor-pointer"
                            >
                                Parolayı güncelle
                            </button>
                        </form>
                    </section>

                    <section className="rounded-3xl border border-red-200 bg-white p-7 shadow-xs lg:col-span-2">
                        <h2 className="text-xl font-extrabold text-red-700">Hesabı Kalıcı Olarak Sil</h2>
                        <p className="mt-1 text-sm text-slate-600">
                            Hesabınız ve ilişkili kişisel verileriniz kalıcı olarak silinecektir. Onaylamak için mevcut parolanızı girin.
                        </p>
                        <form onSubmit={deleteAccount} className="mt-5 flex flex-wrap items-end gap-4">
                            <Field
                                label="Parola"
                                name="delete_password"
                                type="password"
                                autoComplete="current-password"
                                value={deletion.data.password}
                                onChange={(event) => deletion.setData('password', event.target.value)}
                                error={deletion.errors.password}
                                required
                            />
                            <button
                                disabled={deletion.processing}
                                className="rounded-xl bg-red-600 px-5 py-2.5 text-sm font-bold text-white hover:bg-red-700 disabled:opacity-50 cursor-pointer"
                            >
                                Hesabı sil
                            </button>
                        </form>
                    </section>
                </div>
            </section>
        </Layout>
    );
}
