<x-app-layout title="Profilul meu">
    @if (session('status') === 'profile-information-updated')
        <div role="status" class="mb-6 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">Datele profilului au fost actualizate.</div>
    @endif
    @if (session('status') === 'password-updated')
        <div role="status" class="mb-6 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">Parola a fost schimbată.</div>
    @endif

    <div class="grid gap-6 xl:grid-cols-[1.2fr_0.8fr]">
        <div class="space-y-6">
            <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm shadow-slate-950/[0.02] sm:p-7">
                <div class="mb-6">
                    <h2 class="text-base font-semibold text-slate-950">Date personale</h2>
                    <p class="mt-1 text-sm text-slate-500">Actualizează numele și adresa asociate contului.</p>
                </div>
                <form method="POST" action="{{ route('user-profile-information.update') }}" class="space-y-5">
                    @csrf
                    @method('PUT')
                    <x-auth-field label="Nume complet" name="name" autocomplete="name" :value="auth()->user()->name" error-bag="updateProfileInformation" required />
                    <x-auth-field label="Adresa de email" name="email" type="email" autocomplete="email" :value="auth()->user()->email" error-bag="updateProfileInformation" required />
                    @if ($errors->getBag('updateProfileInformation')->any())
                        <div role="alert" class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700">Verifică datele introduse și încearcă din nou.</div>
                    @endif
                    @if (! auth()->user()->hasVerifiedEmail())
                        <p class="rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm leading-6 text-amber-800">Adresa de email nu este verificată. Dacă o modifici, va trebui să confirmi noua adresă.</p>
                    @endif
                    <button type="submit" class="inline-flex items-center justify-center rounded-xl bg-slate-950 px-5 py-3 text-sm font-semibold text-white transition hover:bg-slate-800 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-indigo-600">Salvează modificările</button>
                </form>
            </section>

            <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm shadow-slate-950/[0.02] sm:p-7">
                <div class="mb-6">
                    <h2 class="text-base font-semibold text-slate-950">Schimbă parola</h2>
                    <p class="mt-1 text-sm text-slate-500">Pentru siguranță, confirmă mai întâi parola actuală.</p>
                </div>
                <form method="POST" action="{{ route('user-password.update') }}" class="space-y-5">
                    @csrf
                    @method('PUT')
                    <x-auth-field label="Parola actuală" name="current_password" type="password" autocomplete="current-password" error-bag="updatePassword" required />
                    <x-auth-field label="Parola nouă" name="password" type="password" autocomplete="new-password" error-bag="updatePassword" required />
                    <x-auth-field label="Confirmă parola nouă" name="password_confirmation" type="password" autocomplete="new-password" error-bag="updatePassword" required />
                    @if ($errors->getBag('updatePassword')->any())
                        <div role="alert" class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700">Verifică parola actuală și datele parolei noi.</div>
                    @endif
                    <button type="submit" class="inline-flex items-center justify-center rounded-xl border border-slate-300 bg-white px-5 py-3 text-sm font-semibold text-slate-700 transition hover:border-slate-400 hover:bg-slate-50 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-indigo-600">Actualizează parola</button>
                </form>
            </section>
        </div>

        <aside class="h-fit rounded-2xl border border-slate-200 bg-white p-5 shadow-sm shadow-slate-950/[0.02] sm:p-7">
            <h2 class="text-base font-semibold text-slate-950">Informații cont</h2>
            <p class="mt-1 text-sm text-slate-500">Detalii de bază despre contul tău.</p>
            <dl class="mt-6 divide-y divide-slate-100">
                <div class="flex items-center justify-between gap-4 py-4">
                    <dt class="text-sm text-slate-500">Stare email</dt>
                    <dd @class(['rounded-full px-2.5 py-1 text-xs font-semibold', 'bg-emerald-50 text-emerald-700' => auth()->user()->hasVerifiedEmail(), 'bg-amber-50 text-amber-700' => ! auth()->user()->hasVerifiedEmail()])>{{ auth()->user()->hasVerifiedEmail() ? 'Verificat' : 'Neverificat' }}</dd>
                </div>
                <div class="flex items-center justify-between gap-4 py-4">
                    <dt class="text-sm text-slate-500">Creat</dt>
                    <dd class="text-right text-sm font-medium text-slate-800">{{ auth()->user()->created_at->format('d.m.Y') }}</dd>
                </div>
                <div class="flex items-center justify-between gap-4 py-4">
                    <dt class="text-sm text-slate-500">Ultima actualizare</dt>
                    <dd class="text-right text-sm font-medium text-slate-800">{{ auth()->user()->updated_at->format('d.m.Y') }}</dd>
                </div>
            </dl>
        </aside>
    </div>
</x-app-layout>
