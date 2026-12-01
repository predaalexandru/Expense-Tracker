<x-auth-layout title="Confirmă parola" description="Reautentifică-te pentru a continua cu o acțiune sensibilă.">
    <form method="POST" action="{{ route('password.confirm.store') }}" class="space-y-5">
        @csrf
        <x-auth-field label="Parola curentă" name="password" type="password" autocomplete="current-password" placeholder="Introdu parola curentă" required />
        <button type="submit" class="inline-flex w-full items-center justify-center rounded-xl bg-slate-950 px-4 py-3 text-sm font-semibold text-white shadow-lg shadow-slate-950/10 transition hover:bg-slate-800 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-indigo-600">Confirmă parola</button>
    </form>

    <p class="mt-7 text-center text-sm text-slate-500"><a href="{{ route('profile.edit') }}" class="font-semibold text-indigo-600 hover:text-indigo-700">Înapoi la profil</a></p>
</x-auth-layout>
