<x-app-layout title="Notificări">
    @if (session('status') === 'notification-read' || session('status') === 'notifications-read')
        <div role="status" class="mb-5 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">Notificările au fost actualizate.</div>
    @endif

    <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm shadow-slate-950/[0.02] sm:p-7">
        <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="text-base font-semibold text-slate-950">Căsuța de notificări</h2>
                <p class="mt-1 text-sm text-slate-500">{{ $unreadCount }} necitite</p>
            </div>
            @if ($unreadCount > 0)
                <form method="POST" action="{{ route('notifications.read-all') }}">
                    @csrf
                    @method('PATCH')
                    <button type="submit" class="rounded-lg border border-slate-300 px-3 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">Marchează toate ca citite</button>
                </form>
            @endif
        </div>

        <nav aria-label="Filtrare notificări" class="mb-3 flex gap-2 text-sm">
            <a href="{{ route('notifications.index') }}" @class(['rounded-lg px-3 py-2', 'bg-slate-900 text-white' => $filter === 'all', 'text-slate-600 hover:bg-slate-100' => $filter !== 'all'])>Toate</a>
            <a href="{{ route('notifications.index', ['filter' => 'unread']) }}" @class(['rounded-lg px-3 py-2', 'bg-slate-900 text-white' => $filter === 'unread', 'text-slate-600 hover:bg-slate-100' => $filter !== 'unread'])>Necitite</a>
            <a href="{{ route('notifications.index', ['filter' => 'read']) }}" @class(['rounded-lg px-3 py-2', 'bg-slate-900 text-white' => $filter === 'read', 'text-slate-600 hover:bg-slate-100' => $filter !== 'read'])>Citite</a>
        </nav>

        <ul class="divide-y divide-slate-100">
            @forelse ($notifications as $notification)
                @php
                    $message = match ($notification->data['event'] ?? '') {
                        'budget_threshold_80' => 'Un buget a ajuns la cel puțin 80% din limită ('.$notification->data['currency'].').',
                        'budget_exceeded_100' => 'Un buget a fost depășit ('.$notification->data['currency'].').',
                        'recurring_transactions_generated' => $notification->data['count'].' tranzacții recurente au fost generate pentru perioada '.$notification->data['from_date'].' – '.$notification->data['through_date'].'.',
                        default => 'Ai primit o notificare nouă.',
                    };
                @endphp
                <li class="flex flex-wrap items-center justify-between gap-4 py-4 {{ $notification->read_at === null ? 'bg-indigo-50/40' : '' }}">
                    <div>
                        <p class="text-sm {{ $notification->read_at === null ? 'font-semibold text-slate-900' : 'font-medium text-slate-700' }}">{{ $message }}</p>
                        <p class="mt-1 text-xs text-slate-500">{{ $notification->created_at->format('d.m.Y H:i') }}</p>
                    </div>
                    @if ($notification->read_at === null)
                        <form method="POST" action="{{ route('notifications.read', $notification->id) }}">
                            @csrf
                            @method('PATCH')
                            <button type="submit" class="text-sm font-medium text-indigo-700 hover:text-indigo-900">Marchează ca citită</button>
                        </form>
                    @else
                        <span class="text-xs text-slate-500">Citită</span>
                    @endif
                </li>
            @empty
                <li class="py-10 text-center text-sm text-slate-500">Nu ai notificări încă.</li>
            @endforelse
        </ul>

        <div class="mt-5">{{ $notifications->links() }}</div>
    </section>
</x-app-layout>
