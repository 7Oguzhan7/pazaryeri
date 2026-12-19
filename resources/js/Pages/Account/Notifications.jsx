import { Link, router, usePage } from '@inertiajs/react';
import AccountNav from '../../Components/AccountNav';
import Layout from '../../Components/Layout';

export default function Notifications({ notifications }) {
    const { unreadNotificationCount = 0 } = usePage().props;
    const list = notifications?.data ?? [];

    function markRead(id) {
        router.patch(`/hesabim/bildirimler/${id}/okundu`, {}, { preserveScroll: true });
    }

    function markAllRead() {
        router.post('/hesabim/bildirimler/tumunu-oku', {}, { preserveScroll: true });
    }

    return (
        <Layout title="Bildirimlerim">
            <section className="grid gap-6">
                <AccountNav active="notifications" />

                <header className="flex flex-wrap items-end justify-between gap-3">
                    <div>
                        <h2 className="text-2xl font-extrabold text-slate-900 sm:text-3xl">
                            Site İçi Bildirimlerim
                        </h2>
                        <p className="mt-1 text-sm text-slate-500">
                            Sipariş, kargo takip ve iade durumu güncellemeleriniz Laravel Notifications üzerinden anlık olarak iletilir.
                        </p>
                    </div>

                    {unreadNotificationCount > 0 && (
                        <button
                            type="button"
                            onClick={markAllRead}
                            className="rounded-xl bg-slate-900 px-4 py-2 text-xs font-extrabold text-white transition hover:bg-orange-600 cursor-pointer"
                        >
                            ✓ Tümünü Okundu İşaretle ({unreadNotificationCount})
                        </button>
                    )}
                </header>

                {list.length > 0 ? (
                    <div className="grid gap-3">
                        {list.map((notification) => {
                            const isUnread = !notification.readAt;
                            const payload = notification.data ?? {};

                            return (
                                <article
                                    key={notification.id}
                                    className={`flex flex-wrap items-start justify-between gap-4 rounded-2xl border p-5 transition ${
                                        isUnread
                                            ? 'border-orange-200 bg-orange-50/50 shadow-xs'
                                            : 'border-slate-200/80 bg-white'
                                    }`}
                                >
                                    <div className="flex items-start gap-3.5">
                                        <span
                                            className={`mt-1 h-2.5 w-2.5 shrink-0 rounded-full ${
                                                isUnread ? 'bg-orange-500' : 'bg-slate-300'
                                            }`}
                                        />
                                        <div className="space-y-1">
                                            <div className="flex flex-wrap items-center gap-2">
                                                <h3 className="text-sm font-extrabold text-slate-900">
                                                    {payload.title || 'Sipariş Bildirimi'}
                                                </h3>
                                                <span className="text-xs text-slate-400">
                                                    {notification.createdAt}
                                                </span>
                                            </div>
                                            <p className="text-sm leading-6 text-slate-700">
                                                {payload.message}
                                            </p>
                                            {payload.tracking_number && (
                                                <p className="inline-flex rounded-lg bg-indigo-50 px-2.5 py-1 font-mono text-xs font-bold text-indigo-800">
                                                    🚚 {payload.cargo_company || 'Kargo'} Takip No: {payload.tracking_number}
                                                </p>
                                            )}
                                        </div>
                                    </div>

                                    <div className="flex items-center gap-2">
                                        {payload.action_url && (
                                            <Link
                                                href={payload.action_url}
                                                className="rounded-xl bg-orange-500 px-3.5 py-2 text-xs font-extrabold text-white transition hover:bg-orange-600"
                                            >
                                                Siparişe Git →
                                            </Link>
                                        )}
                                        {isUnread && (
                                            <button
                                                type="button"
                                                onClick={() => markRead(notification.id)}
                                                className="rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs font-bold text-slate-600 transition hover:border-slate-300 hover:text-slate-900 cursor-pointer"
                                            >
                                                Okundu
                                            </button>
                                        )}
                                    </div>
                                </article>
                            );
                        })}
                    </div>
                ) : (
                    <div className="grid justify-items-center gap-3 rounded-3xl border border-dashed border-slate-300 bg-white px-6 py-16 text-center">
                        <span className="flex h-14 w-14 items-center justify-center rounded-2xl bg-orange-50 text-2xl">
                            🔔
                        </span>
                        <p className="text-lg font-extrabold text-slate-900">Henüz bildiriminiz yok</p>
                        <p className="max-w-md text-sm text-slate-500">
                            Siparişlerinizin kargo ve teslimat durumları güncellendiğinde bildirimleriniz burada görünür.
                        </p>
                    </div>
                )}
            </section>
        </Layout>
    );
}
