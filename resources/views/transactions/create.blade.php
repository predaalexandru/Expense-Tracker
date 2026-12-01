<x-app-layout title="Adaugă o tranzacție">
    @if ($accounts->isEmpty())
        <section class="max-w-2xl rounded-2xl border border-amber-200 bg-amber-50 p-6"><h2 class="font-semibold text-amber-950">Ai nevoie de un cont activ</h2><p class="mt-2 text-sm text-amber-900">Asociază tranzacția unui cont personal activ.</p><a href="{{ route('accounts.create') }}" class="mt-4 inline-flex rounded-xl bg-slate-950 px-4 py-2.5 text-sm font-semibold text-white">Adaugă un cont</a></section>
    @else
        @include('transactions.form')
    @endif
</x-app-layout>
