<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <div class="flex items-center gap-2.5">
                    <h2 class="font-bold text-2xl text-white leading-tight">
                        {{ $profileUser->name }}
                    </h2>
                    @if(auth()->id() === $profileUser->id)
                        <span class="px-2 py-0.5 rounded-full text-xs font-semibold bg-indigo-500/15 text-indigo-300 border border-indigo-500/30">
                            C'est vous
                        </span>
                    @endif
                </div>
                <p class="text-xs text-slate-400 mt-0.5">
                    Membre depuis {{ $profileUser->created_at->format('d/m/Y') }}
                </p>
            </div>

            <div class="flex items-center gap-4">
                @if(auth()->id() === $profileUser->id)
                    <a href="{{ route('dashboard') }}"
                       class="text-sm font-medium text-slate-300 hover:text-white transition">
                        Mon tableau de bord
                    </a>
                @endif
                <a href="{{ route('games.index') }}"
                   class="text-sm font-medium text-indigo-400 hover:text-indigo-300 transition">
                    Explorer le catalogue →
                </a>
            </div>
        </div>
    </x-slot>

    <div class="py-10">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-8">
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div class="bg-slate-900 border border-slate-800 rounded-2xl p-6 shadow-lg">
                    <div class="text-sm text-slate-400">Jeux notés</div>
                    <div class="mt-2 flex items-baseline gap-2">
                        <span class="text-3xl font-extrabold text-indigo-400">{{ $ratings->count() }}</span>
                        @if($averageUserRating !== null)
                            <span class="text-xs text-slate-400">moy. {{ $averageUserRating }} / 5</span>
                        @endif
                    </div>
                </div>

                <div class="bg-slate-900 border border-slate-800 rounded-2xl p-6 shadow-lg">
                    <div class="text-sm text-slate-400">Avis publiés</div>
                    <div class="mt-2 text-3xl font-extrabold text-white">{{ $reviews->count() }}</div>
                </div>

                <div class="bg-slate-900 border border-slate-800 rounded-2xl p-6 shadow-lg">
                    <div class="text-sm text-slate-400">Jeux suivis (Hype)</div>
                    <div class="mt-2 text-3xl font-extrabold text-amber-400">{{ $hypes->count() }}</div>
                </div>
            </div>

            <div class="bg-slate-900 border border-slate-800 rounded-2xl p-6 shadow-lg space-y-4">
                <h3 class="text-lg font-bold text-white">Jeux suivis (Hype)</h3>

                @forelse($hypes as $hype)
                    @if($hype->game)
                        <a href="{{ route('games.show', $hype->game->slug) }}"
                           class="flex flex-wrap items-center justify-between gap-3 p-4 rounded-xl bg-slate-950/70 border border-slate-800 hover:border-amber-500/60 transition">
                            <div>
                                <div class="font-semibold text-white">{{ $hype->game->title }}</div>
                                <div class="text-xs text-slate-400 mt-0.5">
                                    {{ $hype->is_post_release ? 'Après sortie' : 'Avant sortie' }}
                                </div>
                            </div>

                            <span class="text-xs font-semibold px-2.5 py-1 rounded-lg bg-amber-500/15 text-amber-400 border border-amber-500/20">
                                @if($hype->hype_level === 3)
                                    3 - Très attendu
                                @elseif($hype->hype_level === 2)
                                    2 - Attendu
                                @else
                                    1 - Curieux
                                @endif
                            </span>
                        </a>
                    @endif
                @empty
                    <p class="text-sm text-slate-400">
                        Aucun jeu suivi pour le moment.
                    </p>
                @endforelse
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                <div class="bg-slate-900 border border-slate-800 rounded-2xl p-6 shadow-lg space-y-4">
                    <h3 class="text-lg font-bold text-white">Dernières notes</h3>

                    @forelse($ratings->take(6) as $rating)
                        @if($rating->game)
                            <a href="{{ route('games.show', $rating->game->slug) }}"
                               class="flex items-center justify-between gap-3 p-3.5 rounded-xl bg-slate-950/70 border border-slate-800 hover:border-indigo-500/60 transition">
                                <span class="font-medium text-slate-200">{{ $rating->game->title }}</span>
                                <span class="text-sm font-bold text-indigo-400">★ {{ $rating->score }} / 5</span>
                            </a>
                        @endif
                    @empty
                        <p class="text-sm text-slate-400">Aucune note enregistrée pour le moment.</p>
                    @endforelse
                </div>

                <div class="bg-slate-900 border border-slate-800 rounded-2xl p-6 shadow-lg space-y-4">
                    <h3 class="text-lg font-bold text-white">Derniers avis</h3>

                    @forelse($reviews->take(6) as $review)
                        @if($review->game)
                            <a href="{{ route('games.show', $review->game->slug) }}"
                               class="block p-4 rounded-xl bg-slate-950/70 border border-slate-800 hover:border-indigo-500/60 transition space-y-1.5">
                                <div class="flex items-center justify-between gap-2">
                                    <span class="font-semibold text-white">{{ $review->game->title }}</span>
                                    <div class="flex items-center gap-2">
                                        @if($review->contains_spoilers)
                                            <span class="px-2 py-0.5 rounded-full text-[11px] font-semibold bg-amber-500/10 text-amber-400 border border-amber-500/20">
                                                Spoiler
                                            </span>
                                        @endif
                                        <span class="text-xs text-slate-500">{{ $review->created_at->format('d/m/Y') }}</span>
                                    </div>
                                </div>
                                @if($review->contains_spoilers)
                                    <div class="p-3 rounded-lg bg-black border border-slate-800 text-xs text-slate-400">
                                        Avis masqué (Spoiler)
                                    </div>
                                @else
                                    @if($review->title)
                                        <div class="text-sm font-medium text-indigo-300">{{ $review->title }}</div>
                                    @endif
                                    <p class="text-sm text-slate-400 line-clamp-2">{{ $review->content }}</p>
                                @endif
                            </a>
                        @endif
                    @empty
                        <p class="text-sm text-slate-400">Aucun avis publié pour le moment.</p>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
