import { router } from '@inertiajs/react';
import Layout from '../../Components/Layout';

export default function VerifyEmail() {
    return (
        <Layout title="E-posta doğrulama">
            <section className="mx-auto max-w-xl rounded-3xl border border-slate-200/80 bg-white p-7 shadow-sm sm:p-8">
                <h2 className="text-2xl font-extrabold text-slate-900">E-posta adresinizi doğrulayın</h2>
                <p className="mt-3 text-sm leading-6 text-slate-600">
                    Alışveriş ve hesap işlemlerine başlamadan önce, e-posta adresinize gönderdiğimiz doğrulama bağlantısına tıklayın. E-posta ulaşmadıysa yeni bir bağlantı isteyebilirsiniz.
                </p>
                <div className="mt-6 flex flex-wrap items-center justify-between gap-3">
                    <button
                        type="button"
                        onClick={() => router.post('/email/verification-notification')}
                        className="rounded-xl bg-orange-500 px-5 py-2.5 text-sm font-bold text-white shadow-xs transition hover:bg-orange-600 cursor-pointer"
                    >
                        Doğrulama e-postasını yeniden gönder
                    </button>
                    <button
                        type="button"
                        onClick={() => router.post('/logout')}
                        className="text-sm font-semibold text-slate-600 underline hover:text-slate-900 cursor-pointer"
                    >
                        Çıkış yap
                    </button>
                </div>
            </section>
        </Layout>
    );
}
