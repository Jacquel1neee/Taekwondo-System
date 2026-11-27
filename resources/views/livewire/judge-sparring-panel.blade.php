<div class="mx-auto max-w-2xl space-y-4 p-3 sm:p-6" wire:poll.5s="syncState">
    <x-toast-stack :flash="session('toast')" />

    @if (! $ring)
        <div class="rounded-xl bg-white p-12 text-center text-lg text-gray-500 shadow">Ring not found.</div>
    @else
        <header class="flex items-center justify-between gap-3">
            <div class="min-w-0">
                <h1 class="truncate text-2xl font-bold text-gray-900">{{ $ring->name }}</h1>
                <p class="truncate text-sm text-gray-500">Judge · {{ $judgeName }}</p>
            </div>
            <span class="rounded-full bg-white px-3 py-1 text-xs text-gray-500 shadow">Live</span>
        </header>

        @if (! $bout)
            <div class="rounded-xl bg-white p-10 text-center text-lg text-gray-500 shadow">No match is scheduled.</div>
        @elseif ($isPattern)
            <section class="rounded-2xl bg-white p-4 text-center shadow">
                <div class="text-sm uppercase text-gray-500">{{ $bout->category_label }}</div>
                <div class="text-xl font-bold">{{ $bout->redCompetitor->name }}</div>
                <div class="text-xs text-gray-500">{{ $statusLabel }}</div>
            </section>

            <section class="space-y-3 rounded-2xl bg-white p-4 shadow">
                <h2 class="text-center text-sm font-semibold uppercase text-gray-500">Your overall score</h2>
                <div class="grid grid-cols-3 gap-2">
                    @foreach ($allowedScores as $value)
                        <button type="button" wire:click="submitPatternScore({{ $value }})" wire:loading.attr="disabled"
                                @disabled(! $canPatternScore)
                                class="min-h-16 rounded-xl text-xl font-extrabold shadow transition active:scale-95 disabled:opacity-40
                                       {{ $ownScore === (float) $value ? 'bg-indigo-600 text-white' : 'bg-gray-100 text-gray-900' }}">
                            {{ rtrim(rtrim(number_format($value, 1, '.', ''), '0'), '.') }}
                        </button>
                    @endforeach
                </div>
                @if ($ownScore !== null)
                    <p class="text-center text-sm text-gray-500">Submitted: {{ $ownScore }} (you can change it until the score is locked)</p>
                @endif
            </section>

            @if ($blockedReason)
                <div class="rounded-xl bg-amber-100 p-4 text-center text-lg font-semibold text-amber-900">{{ $blockedReason }}</div>
            @endif
        @else
            <section class="rounded-2xl bg-gray-900 p-3 text-center text-white shadow"
                     wire:key="timer-{{ $timerRemaining }}-{{ $timerRunning ? 'run' : 'stop' }}-{{ $roundNumber }}"
                     x-data="{ left: {{ $timerRemaining }}, running: {{ $timerRunning ? 'true' : 'false' }},
                               fmt() { const m = Math.floor(this.left / 60), s = this.left % 60;
                                       return String(m).padStart(2, '0') + ':' + String(s).padStart(2, '0'); } }"
                     x-init="if (running) { setInterval(() => { if (left > 0) left--; }, 1000); }">
                <div class="text-xs uppercase tracking-widest text-gray-300">Round {{ $roundNumber }} / {{ $roundCount }}</div>
                <div class="font-mono text-5xl font-extrabold" x-text="fmt()">
                    {{ str_pad((string) intdiv($timerRemaining, 60), 2, '0', STR_PAD_LEFT) }}:{{ str_pad((string) ($timerRemaining % 60), 2, '0', STR_PAD_LEFT) }}
                </div>
            </section>

            <section class="grid grid-cols-2 gap-3">
                <div class="rounded-2xl bg-red-600 p-4 text-center text-white shadow">
                    <div class="truncate text-sm font-semibold">{{ $bout->redCompetitor->name }}</div>
                    <div class="text-sm uppercase opacity-80">Score</div>
                    <div class="text-6xl font-extrabold">{{ $redScore }}</div>
                    <div class="mt-1 text-xs opacity-90">Your points: {{ $ownRed }}</div>
                </div>
                <div class="rounded-2xl bg-blue-600 p-4 text-center text-white shadow">
                    <div class="truncate text-sm font-semibold">{{ $bout->blueCompetitor?->name }}</div>
                    <div class="text-sm uppercase opacity-80">Score</div>
                    <div class="text-6xl font-extrabold">{{ $blueScore }}</div>
                    <div class="mt-1 text-xs opacity-90">Your points: {{ $ownBlue }}</div>
                </div>
            </section>

            <section class="grid grid-cols-2 gap-3">
                <button type="button" wire:click="score('red')" wire:loading.attr="disabled" @disabled(! $canScore)
                        class="min-h-20 rounded-2xl bg-red-600 text-3xl font-extrabold text-white shadow-lg transition active:scale-95 disabled:cursor-not-allowed disabled:opacity-40">
                    RED +1
                </button>
                <button type="button" wire:click="score('blue')" wire:loading.attr="disabled" @disabled(! $canScore)
                        class="min-h-20 rounded-2xl bg-blue-600 text-3xl font-extrabold text-white shadow-lg transition active:scale-95 disabled:cursor-not-allowed disabled:opacity-40">
                    BLUE +1
                </button>
            </section>

            <button type="button" wire:click="undoLast" wire:loading.attr="disabled" wire:confirm="Undo your last point?" @disabled(! $canScore)
                    class="min-h-14 w-full rounded-xl border border-gray-300 bg-white text-lg font-semibold text-gray-800 shadow transition active:scale-95 disabled:opacity-40">
                Undo Last Point
            </button>

            @if ($blockedReason)
                <div class="rounded-xl bg-amber-100 p-4 text-center text-lg font-semibold text-amber-900">{{ $blockedReason }}</div>
            @endif
        @endif

        <div wire:loading class="text-center text-sm text-gray-500">Sending…</div>
    @endif

    @script
    <script>
        const ringId = @js($ringId);

        if (window.Echo) {
            window.Echo.channel(`ring.${ringId}.live`)
                .listen('.score-updated', () => $wire.$dispatch('judge-panel-sync'));

            window.Echo.private(`ring.${ringId}`)
                .listen('.judge-approved', () => $wire.$dispatch('judge-panel-sync'))
                .listen('.judge-rejected', () => $wire.$dispatch('judge-panel-sync'));
        }
    </script>
    @endscript
</div>
