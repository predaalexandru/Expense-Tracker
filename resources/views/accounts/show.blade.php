<x-app-layout :title="$account->name">
    @if (session('status') === 'account-updated')
        <div role="status" class="mb-6 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">Contul a fost actualizat.</div>
    @endif
    @if (session('status') === 'account-deactivated')
        <div role="status" class="mb-6 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">Contul a fost dezactivat. Istoricul și datele sale au fost păstrate.</div>
    @endif
    @if (session('status') === 'account-reactivated')
        <div role="status" class="mb-6 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">Contul a fost reactivat. Regulile recurente rămân în starea lor actuală.</div>
    @endif
    @if (session('error'))
        <div role="alert" class="mb-6 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">{{ session('error') }}</div>
    @endif

    <section class="max-w-2xl rounded-2xl border border-slate-200 bg-white p-5 shadow-sm shadow-slate-950/[0.02] sm:p-7">
        <div class="flex items-start justify-between gap-4">
            <div>
                <p class="text-sm text-slate-500">{{ $account->account_type->label() }}</p>
                <h2 class="mt-1 text-2xl font-semibold tracking-tight text-slate-950">{{ $account->name }}</h2>
            </div>
            <span @class(['rounded-full px-2.5 py-1 text-xs font-semibold', 'bg-emerald-50 text-emerald-700' => $account->is_active, 'bg-slate-100 text-slate-600' => ! $account->is_active])>{{ $account->is_active ? 'Activ' : 'Dezactivat' }}</span>
        </div>

        <dl class="mt-7 divide-y divide-slate-100">
            <div class="flex items-center justify-between gap-4 py-4">
                <dt class="text-sm text-slate-500">Monedă</dt>
                <dd class="text-sm font-semibold text-slate-900">{{ $account->currency }}</dd>
            </div>
            <div class="flex items-center justify-between gap-4 py-4">
                <dt class="text-sm text-slate-500">Sold inițial</dt>
                <dd class="text-sm font-semibold text-slate-900">{{ $openingBalance }} {{ $account->currency }}</dd>
            </div>
            <div class="flex items-center justify-between gap-4 py-4">
                <dt class="text-sm text-slate-500">Sold curent</dt>
                <dd class="text-sm font-semibold text-slate-900">{{ $currentBalance }} {{ $account->currency }}</dd>
            </div>
            @if ($account->account_type->value === 'credit_card')
                <div class="py-3 text-xs text-slate-500">Soldul negativ reprezintă datoria cardului de credit.</div>
            @endif
            <div class="flex items-center justify-between gap-4 py-4">
                <dt class="text-sm text-slate-500">Creat</dt>
                <dd class="text-sm font-medium text-slate-800">{{ $account->created_at->format('d.m.Y') }}</dd>
            </div>
        </dl>

        <div class="mt-6 flex flex-wrap gap-3 border-t border-slate-100 pt-6">
            <a href="{{ route('accounts.edit', $account) }}" class="inline-flex items-center justify-center rounded-xl border border-slate-300 px-5 py-3 text-sm font-semibold text-slate-700 transition hover:bg-slate-50">Editează contul</a>
            @if ($account->is_active)
                <form method="POST" action="{{ route('accounts.deactivate', $account) }}">
                    @csrf
                    @method('PATCH')
                    <button type="submit" class="inline-flex items-center justify-center rounded-xl border border-rose-200 px-5 py-3 text-sm font-semibold text-rose-700 transition hover:bg-rose-50">Dezactivează contul</button>
                </form>
            @else
                <form method="POST" action="{{ route('accounts.reactivate', $account) }}">
                    @csrf
                    @method('PATCH')
                    <button type="submit" class="inline-flex items-center justify-center rounded-xl bg-emerald-700 px-5 py-3 text-sm font-semibold text-white transition hover:bg-emerald-800 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-emerald-700">Reactivează contul</button>
                </form>
            @endif
            <a href="{{ route('accounts.index') }}" class="inline-flex items-center justify-center rounded-xl border border-slate-300 px-5 py-3 text-sm font-semibold text-slate-700 transition hover:bg-slate-50">Înapoi la conturi</a>
        </div>
    </section>
</x-app-layout>
