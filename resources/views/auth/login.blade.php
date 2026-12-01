<x-auth-layout title="Autentificare" description="Conectează-te pentru a-ți gestiona contul în siguranță.">
    @if (session('status') === 'account-deleted')
        <div role="status" class="mb-5 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">Contul și datele asociate au fost șterse.</div>
    @elseif (session('status'))
        <div role="status" class="mb-5 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">Parola a fost resetată. Te poți autentifica folosind parola nouă.</div>
    @endif

    <form method="POST" action="{{ route('login.store') }}" class="space-y-5">
        @csrf
        <x-auth-field label="Adresa de email" name="email" type="email" autocomplete="username" placeholder="nume@exemplu.ro" required />
        <x-auth-field label="Parolă" name="password" type="password" autocomplete="current-password" placeholder="Introdu parola" required />
        <div class="-mt-2 text-right">
            <a href="{{ route('password.request') }}" class="rounded text-xs font-semibold text-indigo-600 hover:text-indigo-700 focus-visible:outline-2 focus-visible:outline-indigo-600">Ai uitat parola?</a>
        </div>
        <label for="remember" class="flex cursor-pointer items-center gap-3 text-sm text-slate-600">
            <input id="remember" name="remember" type="checkbox" value="1" @checked(old('remember')) class="size-4 rounded border-slate-300 text-indigo-600 focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2">
            Ține-mă minte pe acest dispozitiv
        </label>
        <button type="submit" class="inline-flex w-full items-center justify-center rounded-xl bg-slate-950 px-4 py-3 text-sm font-semibold text-white shadow-lg shadow-slate-950/10 transition hover:-translate-y-0.5 hover:bg-slate-800 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-indigo-600 active:translate-y-0">Intră în cont</button>
    </form>

    <p class="mt-7 text-center text-sm text-slate-500">Nu ai încă un cont? <a href="{{ route('register') }}" class="font-semibold text-indigo-600 hover:text-indigo-700">Creează unul</a></p>
</x-auth-layout>
