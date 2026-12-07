<x-guest-layout>
    <div class="mb-6">
        <h1 class="text-xl font-bold text-white">Connexion</h1>
        <p class="mt-1 text-sm text-slate-400">Accède à ton compte SpieleHub.</p>
    </div>

    <!-- Session Status -->
    <x-auth-session-status class="mb-4" :status="session('status')" />

    <form method="POST" action="{{ route('login') }}">
        @csrf

        <!-- Email Address -->
        <div>
            <x-input-label for="email" value="Adresse e-mail" />
            <x-text-input id="email" class="block mt-1 w-full" type="email" name="email" :value="old('email')" required autofocus autocomplete="username" />
            <x-input-error :messages="$errors->get('email')" class="mt-2" />
        </div>

        <!-- Password -->
        <div class="mt-4">
            <x-input-label for="password" value="Mot de passe" />

            <x-text-input id="password" class="block mt-1 w-full"
                            type="password"
                            name="password"
                            required autocomplete="current-password" />

            <x-input-error :messages="$errors->get('password')" class="mt-2" />
        </div>

        <!-- Remember Me -->
        <div class="block mt-4">
            <label for="remember_me" class="inline-flex items-center">
                <input id="remember_me" type="checkbox" class="rounded bg-slate-950 border-slate-700 text-indigo-600 shadow-sm focus:ring-indigo-500 focus:ring-offset-slate-900" name="remember">
                <span class="ms-2 text-sm text-slate-400">Se souvenir de moi</span>
            </label>
        </div>

        <div class="flex items-center justify-end mt-6">
            <x-primary-button>
                Se connecter
            </x-primary-button>
        </div>

        @if (Route::has('register'))
            <div class="mt-6 pt-5 border-t border-slate-800 text-center text-sm text-slate-400">
                Pas encore de compte ?
                <a href="{{ route('register') }}" class="font-medium text-indigo-400 hover:text-indigo-300 transition">
                    Inscription
                </a>
            </div>
        @endif
    </form>
</x-guest-layout>
