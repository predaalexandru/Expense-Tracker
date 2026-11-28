<x-auth-layout title="Alege o parolă nouă" description="Linkul este valabil pentru o perioadă limitată. Alege o parolă sigură.">
    <form method="POST" action="{{ route('password.update') }}" class="space-y-5">
        @csrf
        <input type="hidden" name="token" value="{{ request()->route('token') }}">
        <x-auth-field label="Adresa de email" name="email" type="email" autocomplete="email" :value="request()->email" required />
        <x-auth-field label="Parolă nouă" name="password" type="password" autocomplete="new-password" placeholder="Introdu parola nouă" required />
        <x-auth-field label="Confirmă parola nouă" name="password_confirmation" type="password" autocomplete="new-password" placeholder="Reintrodu parola nouă" required />
        <button type="submit" class="inline-flex w-full items-center justify-center rounded-xl bg-slate-950 px-4 py-3 text-sm font-semibold text-white shadow-lg shadow-slate-950/10 transition hover:-translate-y-0.5 hover:bg-slate-800 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-indigo-600 active:translate-y-0">Salvează parola nouă</button>
    </form>
</x-auth-layout>
