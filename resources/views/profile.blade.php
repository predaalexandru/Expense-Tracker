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
                    <p class="mt-1 text-sm text-slate-500">Actualizează datele personale și preferințele financiare.</p>
                </div>
                <form method="POST" action="{{ route('user-profile-information.update') }}" class="space-y-5">
                    @csrf
                    @method('PUT')
                    <x-auth-field label="Nume complet" name="name" autocomplete="name" :value="auth()->user()->name" error-bag="updateProfileInformation" required />
                    <x-auth-field label="Adresa de email" name="email" type="email" autocomplete="email" :value="auth()->user()->email" error-bag="updateProfileInformation" required />
                    <div class="space-y-2">
                        <label for="default_currency" class="block text-sm font-medium text-slate-700">Monedă implicită</label>
                        <select id="default_currency" name="default_currency" required class="block w-full rounded-xl border border-slate-200 bg-white px-4 py-3 text-sm text-slate-900 shadow-sm shadow-slate-950/[0.02] outline-none transition focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/10">
                            @foreach (array_keys(config('currencies.supported')) as $currency)
                                <option value="{{ $currency }}" @selected(old('default_currency', auth()->user()->default_currency) === $currency)>{{ $currency }}</option>
                            @endforeach
                        </select>
                        @if ($errors->getBag('updateProfileInformation')->has('default_currency'))
                            <p role="alert" class="text-sm text-rose-600">{{ $errors->getBag('updateProfileInformation')->first('default_currency') }}</p>
                        @endif
                    </div>
                    <x-auth-field label="Fus orar" name="timezone" autocomplete="off" :value="auth()->user()->timezone" error-bag="updateProfileInformation" required />
                    <div class="space-y-2">
                        <label for="locale" class="block text-sm font-medium text-slate-700">Limbă</label>
                        <select id="locale" name="locale" required class="block w-full rounded-xl border border-slate-200 bg-white px-4 py-3 text-sm text-slate-900 shadow-sm shadow-slate-950/[0.02] outline-none transition focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/10">
                            @foreach (config('user_preferences.supported_locales') as $locale => $label)
                                <option value="{{ $locale }}" @selected(old('locale', auth()->user()->locale) === $locale)>{{ $label }}</option>
                            @endforeach
                        </select>
                        @if ($errors->getBag('updateProfileInformation')->has('locale'))
                            <p role="alert" class="text-sm text-rose-600">{{ $errors->getBag('updateProfileInformation')->first('locale') }}</p>
                        @endif
                    </div>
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
    <section class="mt-6 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm shadow-slate-950/[0.02] sm:p-7">
        <div class="mb-5">
            <h2 class="text-base font-semibold text-slate-950">Preferințe notificări</h2>
            <p class="mt-1 text-sm text-slate-500">Alege ce actualizări vrei să primești în aplicație.</p>
        </div>
        @if (session('status') === 'notification-preferences-updated')
            <div role="status" class="mb-4 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">Preferințele notificărilor au fost actualizate.</div>
        @endif
        <form method="POST" action="{{ route('profile.notification-preferences.update') }}" class="space-y-4">
            @csrf
            @method('PATCH')
            <label class="flex items-start gap-3 text-sm text-slate-700">
                <input type="hidden" name="notifications_budget_enabled" value="0">
                <input type="checkbox" name="notifications_budget_enabled" value="1" @checked(auth()->user()->notifications_budget_enabled) class="mt-0.5 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500">
                <span><span class="block font-medium text-slate-900">Alerte de buget</span><span class="text-slate-500">Avertizare la 80% și notificare la depășire.</span></span>
            </label>
            <label class="flex items-start gap-3 text-sm text-slate-700">
                <input type="hidden" name="notifications_recurring_enabled" value="0">
                <input type="checkbox" name="notifications_recurring_enabled" value="1" @checked(auth()->user()->notifications_recurring_enabled) class="mt-0.5 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500">
                <span><span class="block font-medium text-slate-900">Tranzacții recurente generate</span><span class="text-slate-500">Rezumat după procesarea aparițiilor scadente.</span></span>
            </label>
            @error('notifications_budget_enabled')<p role="alert" class="text-sm text-rose-600">{{ $message }}</p>@enderror
            @error('notifications_recurring_enabled')<p role="alert" class="text-sm text-rose-600">{{ $message }}</p>@enderror
            <button type="submit" class="inline-flex items-center justify-center rounded-xl bg-slate-950 px-5 py-3 text-sm font-semibold text-white transition hover:bg-slate-800 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-indigo-600">Salvează preferințele</button>
        </form>
    </section>
    <section class="mt-6 rounded-2xl border border-rose-200 bg-white p-5 shadow-sm shadow-slate-950/[0.02] sm:p-7">
        <div class="mb-5">
            <h2 class="text-base font-semibold text-rose-800">Ștergerea contului</h2>
            <p class="mt-1 text-sm text-slate-600">Ștergerea este definitivă și elimină datele financiare, notificările și sesiunile asociate contului.</p>
        </div>
        <form method="POST" action="{{ route('profile.destroy') }}" class="space-y-4">
            @csrf
            @method('DELETE')
            <x-auth-field label="Parola curentă" name="current_password" type="password" autocomplete="current-password" error-bag="default" required />
            <label class="flex items-start gap-3 text-sm text-slate-700">
                <input type="checkbox" name="confirm_deletion" value="1" required class="mt-0.5 rounded border-rose-300 text-rose-700 focus:ring-rose-500">
                <span>Confirm că doresc ștergerea definitivă a contului și a tuturor datelor asociate.</span>
            </label>
            @error('confirm_deletion')
                <p role="alert" class="text-sm text-rose-600">{{ $message }}</p>
            @enderror
            <button type="submit" class="inline-flex items-center justify-center rounded-xl bg-rose-700 px-5 py-3 text-sm font-semibold text-white transition hover:bg-rose-800 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-rose-700">Șterge contul definitiv</button>
        </form>
    </section>
</x-app-layout>
