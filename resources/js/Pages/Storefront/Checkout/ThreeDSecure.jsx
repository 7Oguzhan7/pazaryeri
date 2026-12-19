import { router } from '@inertiajs/react';
import { useState } from 'react';
import Layout from '../../../Components/Layout';

const currency = new Intl.NumberFormat('tr-TR', {
    style: 'currency',
    currency: 'TRY',
});

export default function ThreeDSecure({ paymentSession }) {
    const [smsCode, setSmsCode] = useState(paymentSession?.demoSmsCode ?? '284562');
    const [submittingAction, setSubmittingAction] = useState(null);

    function handleSubmit(event) {
        event.preventDefault();
        if (submittingAction) {
            return;
        }
        setSubmittingAction('approve');
        router.post('/odeme/iyzico/callback', {
            token: paymentSession.token,
            sms_code: smsCode,
            action: 'approve',
        });
    }

    function handleCancel() {
        if (submittingAction) {
            return;
        }
        setSubmittingAction('cancel');
        router.post('/odeme/iyzico/callback', {
            token: paymentSession.token,
            sms_code: '',
            action: 'cancel',
        });
    }

    return (
        <Layout title="3D Secure Doğrulama">
            <section className="mx-auto max-w-lg py-4">
                <div className="overflow-hidden rounded-3xl border border-slate-200 bg-white shadow-xl">
                    {/* Üst Banka & iyzico Başlığı */}
                    <div className="flex items-center justify-between bg-slate-900 px-6 py-4 text-white">
                        <div className="flex items-center gap-2.5">
                            <span className="flex h-9 w-9 items-center justify-center rounded-xl bg-indigo-500 text-sm font-extrabold">
                                3DS
                            </span>
                            <div>
                                <h2 className="text-sm font-extrabold tracking-wide">iyzico 3D Secure Doğrulama</h2>
                                <p className="text-[11px] text-slate-300">Sandbox Banka Güvenlik Ekranı</p>
                            </div>
                        </div>
                        <span className="rounded-full bg-emerald-500/20 px-3 py-1 text-[11px] font-bold text-emerald-300">
                            🔒 256-Bit SSL
                        </span>
                    </div>

                    <div className="grid gap-5 p-6">
                        {/* İşlem Özeti Tablosu */}
                        <div className="grid gap-2.5 rounded-2xl border border-slate-200/80 bg-slate-50 p-4 text-xs">
                            <div className="flex justify-between gap-3">
                                <span className="text-slate-500">Üye İşyeri</span>
                                <span className="font-extrabold text-slate-900">TıklaAl Pazaryeri A.Ş.</span>
                            </div>
                            <div className="flex justify-between gap-3">
                                <span className="text-slate-500">İşlem Tutarı</span>
                                <span className="text-sm font-extrabold text-orange-600">
                                    {currency.format(Number(paymentSession.amount ?? 0))}
                                </span>
                            </div>
                            <div className="flex justify-between gap-3">
                                <span className="text-slate-500">Kart Numarası</span>
                                <span className="font-mono font-bold text-slate-800">{paymentSession.maskedCard}</span>
                            </div>
                            <div className="flex justify-between gap-3">
                                <span className="text-slate-500">Kart Sahibi</span>
                                <span className="font-bold uppercase text-slate-800">{paymentSession.cardHolder}</span>
                            </div>
                        </div>

                        {/* Sandbox Test SMS Bilgisi */}
                        <div className="rounded-2xl border border-indigo-200 bg-indigo-50/70 px-4 py-3 text-xs text-indigo-900">
                            <p className="font-bold">
                                📱 Sandbox Test SMS Şifresi:{' '}
                                <code className="rounded bg-white px-2 py-0.5 font-mono text-sm font-extrabold text-indigo-700">
                                    {paymentSession.demoSmsCode}
                                </code>
                            </p>
                            <p className="mt-1 text-[11px] text-indigo-700">
                                Başarılı ödeme için şifreyi onaylayın; başarısız ödeme testi için yanlış kod girebilir veya işlemi iptal edebilirsiniz.
                            </p>
                        </div>

                        <form onSubmit={handleSubmit} className="grid gap-4">
                            <div>
                                <label
                                    htmlFor="sms_code"
                                    className="mb-1.5 block text-center text-xs font-extrabold uppercase tracking-wider text-slate-700"
                                >
                                    6 Haneli Tek Kullanımlık SMS Şifresi
                                </label>
                                <input
                                    id="sms_code"
                                    name="sms_code"
                                    type="text"
                                    inputMode="numeric"
                                    maxLength={6}
                                    required
                                    value={smsCode}
                                    onChange={(e) => setSmsCode(e.target.value.replace(/\D+/g, '').slice(0, 6))}
                                    className="block w-full rounded-2xl border-slate-300 bg-white py-3 text-center font-mono text-xl font-extrabold tracking-[0.35em] text-slate-900 shadow-xs focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20"
                                />
                            </div>

                            <button
                                type="submit"
                                disabled={Boolean(submittingAction) || smsCode.length < 4}
                                className="w-full rounded-xl bg-emerald-600 px-5 py-3.5 text-sm font-extrabold text-white shadow-md shadow-emerald-600/20 transition hover:bg-emerald-700 disabled:cursor-not-allowed disabled:opacity-50 cursor-pointer"
                            >
                                {submittingAction === 'approve' ? 'Ödeme Doğrulanıyor…' : '✓ Doğrula ve Ödemeyi Tamamla'}
                            </button>

                            <button
                                type="button"
                                onClick={handleCancel}
                                disabled={Boolean(submittingAction)}
                                className="w-full rounded-xl border border-slate-200 bg-white px-5 py-2.5 text-xs font-bold text-slate-600 transition hover:border-red-200 hover:bg-red-50 hover:text-red-600 disabled:opacity-50 cursor-pointer"
                            >
                                {submittingAction === 'cancel' ? 'İptal Ediliyor…' : 'İşlemi İptal Et ve Geri Dön'}
                            </button>
                        </form>
                    </div>
                </div>
            </section>
        </Layout>
    );
}
