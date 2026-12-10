<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
            <div>
                <h2 class="font-extrabold text-2xl text-white tracking-tight">
                    Membres
                </h2>
                <p class="text-sm text-slate-400 mt-1">
                    Recherche des joueurs de la communauté et consulte leur activité.
                </p>
            </div>
        </div>
    </x-slot>

    <div class="py-10">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-8">

            <div class="bg-slate-900 border border-slate-800 rounded-2xl p-6 shadow-lg">
                <form method="GET" action="{{ route('users.index') }}" class="flex flex-col sm:flex-row gap-3">
                    <div class="flex-1">
                        <label for="search" class="sr-only">Rechercher un utilisateur</label>
                        <input id="search"
                               type="text"
                               name="search"
                               value="{{ $search }}"
                               placeholder="Rechercher par pseudo..."
                               class="w-full rounded-xl bg-slate-950 border-slate-800 text-slate-100 placeholder-slate-500 text-sm focus:border-indigo-500 focus:ring-indigo-500" />
                    </div>

                    <div class="flex items-center gap-2">
                        <button type="submit"
                                class="px-5 py-2.5 bg-indigo-600 hover:bg-indigo-500 text-white text-sm font-semibold rounded-xl shadow transition">
                            Rechercher
                        </button>

                        @if($search !== '')
                            <a href="{{ route('users.index') }}"
                               class="px-4 py-2.5 bg-slate-800 hover:bg-slate-700 text-slate-200 text-sm font-medium rounded-xl transition">
                                Réinitialiser
                            </a>
                        @endif
                    </div>
                </form>
            </div>

            @if($users->isEmpty())
                <div class="bg-slate-900 border border-slate-800 rounded-2xl p-10 text-center">
                    <p class="text-slate-300 font-medium">
                        @if($search !== '')
                            Aucun utilisateur trouvé pour « {{ $search }} ».
                        @else
                            Aucun utilisateur inscrit pour le moment.
                        @endif
                    </p>
                </div>
            @else
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
                    @foreach($users as $user)
                        <a href="{{ route('users.show', $user) }}"
                           class="block p-5 rounded-2xl bg-slate-900 border border-slate-800 hover:border-indigo-500/60 transition shadow-lg group">
                            <div class="min-w-0">
                                <h3 class="font-bold text-white truncate group-hover:text-indigo-400 transition">
                                    {{ $user->name }}
                                </h3>
                                <p class="text-xs text-slate-400">
                                    Membre depuis {{ $user->created_at->format('m/Y') }}
                                </p>
                            </div>

                            <div class="mt-3 flex flex-wrap items-center gap-3 text-xs text-slate-400">
                                <span><strong class="text-slate-200">{{ $user->ratings_count }}</strong> note(s)</span>
                                <span>|</span>
                                <span><strong class="text-slate-200">{{ $user->reviews_count }}</strong> avis</span>
                                <span>|</span>
                                <span><strong class="text-slate-200">{{ $user->hypes_count }}</strong> hype(s)</span>
                            </div>
                        </a>
                    @endforeach
                </div>

                <div>
                    {{ $users->links() }}
                </div>
            @endif
        </div>
    </div>
</x-app-layout>
