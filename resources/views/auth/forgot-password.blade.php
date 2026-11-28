<x-auth-layout title="Recuperare parolă" description="Îți trimitem un link securizat pentru a alege o parolă nouă.">
    @if (session('status'))
        <div role="status" class="mb-5 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">Dacă adresa este asociată unui cont, vei primi în curând instrucțiunile pentru resetarea parolei.</div>
    @endif

    <form method="POST" action="{{ route('password.email') }}" class="space-y-5">
        @csrf
        <x-auth-field label="Adresa de email" name="email" type="email" autocomplete="email" placeholder="nume@exemplu.ro" required />
        <button type="submit" class="inline-flex w-full items-center justify-center rounded-xl bg-slate-950 px-4 py-3 text-sm font-semibold text-white shadow-lg shadow-slate-950/10 transition hover:-translate-y-0.5 hover:bg-slate-800 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-indigo-600 active:translate-y-0">Trimite linkul de resetare</button>
    </form>

    <p class="mt-7 text-center text-sm text-slate-500"><a href="{{ route('login') }}" class="font-semibold text-indigo-600 hover:text-indigo-700">Înapoi la autentificare</a></p>
</x-auth-layout>
