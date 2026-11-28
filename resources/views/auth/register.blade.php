<x-auth-layout title="Creează cont" description="Configurează-ți accesul personal în mai puțin de un minut.">
    <form method="POST" action="{{ route('register.store') }}" class="space-y-4">
        @csrf
        <x-auth-field label="Nume complet" name="name" autocomplete="name" placeholder="Alex Popescu" required />
        <x-auth-field label="Adresa de email" name="email" type="email" autocomplete="email" placeholder="nume@exemplu.ro" required />
        <x-auth-field label="Parolă" name="password" type="password" autocomplete="new-password" placeholder="Cel puțin 8 caractere" required />
        <x-auth-field label="Confirmă parola" name="password_confirmation" type="password" autocomplete="new-password" placeholder="Reintrodu parola" required />

        <div class="pt-1">
            <label for="terms" class="flex cursor-pointer items-start gap-3 text-sm leading-6 text-slate-600">
                <input id="terms" name="terms" type="checkbox" value="1" @checked(old('terms')) required aria-describedby="terms-description" @if ($errors->has('terms')) aria-invalid="true" @endif class="mt-1 size-4 shrink-0 rounded border-slate-300 text-indigo-600 focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2">
                <span id="terms-description">Accept termenii de utilizare.</span>
            </label>
            @error('terms')
                <p role="alert" class="ml-7 mt-1 text-sm text-rose-600">{{ $message }}</p>
            @enderror
        </div>

        <button type="submit" class="inline-flex w-full items-center justify-center rounded-xl bg-slate-950 px-4 py-3 text-sm font-semibold text-white shadow-lg shadow-slate-950/10 transition hover:-translate-y-0.5 hover:bg-slate-800 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-indigo-600 active:translate-y-0">Creează contul</button>
    </form>

    <p class="mt-7 text-center text-sm text-slate-500">Ai deja un cont? <a href="{{ route('login') }}" class="font-semibold text-indigo-600 hover:text-indigo-700">Autentifică-te</a></p>
</x-auth-layout>
