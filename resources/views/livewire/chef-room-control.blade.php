<div class="mx-auto max-w-6xl space-y-5 p-4 sm:p-6" wire:poll.5s="syncRingState">
    <x-toast-stack :flash="$ring ? null : ['message' => 'Ring not found.', 'type' => 'error']" />

    @if (! $ring)
        <div class="rounded-xl bg-white p-12 text-center text-lg text-gray-500 shadow">Ring not found.</div>
    @else
        @if ($bout && $isSparring)
            <section class="rounded-2xl bg-gray-900 p-4 text-center text-white shadow"
                     wire:key="timer-{{ $timerRemaining }}-{{ $timerRunning ? 'run' : 'stop' }}-{{ $roundNumber }}"
                     x-data="{ left: {{ $timerRemaining }}, running: {{ $timerRunning ? 'true' : 'false' }},
                               fmt() { const m = Math.floor(this.left / 60), s = this.left % 60;
                                       return String(m).padStart(2, '0') + ':' + String(s).padStart(2, '0'); } }"
                     x-init="if (running) { setInterval(() => { if (left > 0) left--; }, 1000); }">
                <div class="text-sm uppercase tracking-widest text-gray-300">Round {{ $roundNumber }} · {{ $roundLabel }}</div>
                <div class="font-mono text-6xl font-extrabold sm:text-7xl" x-text="fmt()">
                    {{ str_pad((string) intdiv($timerRemaining, 60), 2, '0', STR_PAD_LEFT) }}:{{ str_pad((string) ($timerRemaining % 60), 2, '0', STR_PAD_LEFT) }}
                </div>
                <div class="text-sm text-gray-300">{{ $timerRunning ? 'Timer running' : 'Timer stopped' }} · {{ $roundSeconds }}s round</div>
            </section>
        @endif

        <header class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h1 class="text-2xl font-bold text-gray-900">{{ $ring->name }} · Arena Control</h1>
                @if ($bout)
                    <p class="text-sm text-gray-500">
                        Match #{{ $bout->sequence_no }} · {{ $isPattern ? 'Pattern' : 'Sparring' }} · {{ $statusLabel }}
                    </p>
                @endif
            </div>
            <span class="rounded-full bg-white px-3 py-1 text-xs text-gray-500 shadow">Live · Reverb</span>
        </header>

        @if (! $bout)
            <div class="rounded-xl bg-white p-12 text-center text-lg text-gray-500 shadow">No match is scheduled for this ring.</div>
        @else
            {{-- 比赛资料 --}}
            <section class="grid grid-cols-2 gap-3 rounded-xl bg-white p-4 text-sm shadow sm:grid-cols-4">
                <div><div class="text-gray-500">Category</div><div class="font-semibold">{{ $bout->category_label ?? '—' }}</div></div>
                <div><div class="text-gray-500">Gender / Belt</div><div class="font-semibold">{{ ucfirst((string) $bout->redCompetitor->gender) }} · {{ $bout->redCompetitor->belt ?? '—' }}</div></div>
                <div><div class="text-gray-500">Red</div><div class="font-semibold">{{ $bout->redCompetitor->name }} <span class="text-gray-500">({{ $bout->redCompetitor->team?->name }})</span></div></div>
                <div><div class="text-gray-500">Blue</div><div class="font-semibold">{{ $bout->blueCompetitor?->name ?? '—' }} <span class="text-gray-500">({{ $bout->blueCompetitor?->team?->name }})</span></div></div>
            </section>

            @if ($isSparring)
                {{-- 比分板 --}}
                <section class="grid grid-cols-2 gap-4 text-center">
                    <div class="rounded-2xl bg-red-600 p-5 text-white shadow">
                        <div class="text-sm uppercase">Red</div>
                        <div class="text-7xl font-extrabold">{{ $scores['red'] }}</div>
                        @if ($penalties['red'] > 0)<div class="text-sm">Deduction −{{ $penalties['red'] }}</div>@endif
                    </div>
                    <div class="rounded-2xl bg-blue-600 p-5 text-white shadow">
                        <div class="text-sm uppercase">Blue</div>
                        <div class="text-7xl font-extrabold">{{ $scores['blue'] }}</div>
                        @if ($penalties['blue'] > 0)<div class="text-sm">Deduction −{{ $penalties['blue'] }}</div>@endif
                    </div>
                </section>

                {{-- 比赛控制 --}}
                <section class="rounded-xl bg-white p-4 shadow">
                    <h2 class="mb-3 text-sm font-semibold uppercase text-gray-500">Match Control</h2>
                    <div class="grid grid-cols-2 gap-3 sm:grid-cols-4">
                        <button type="button" wire:click="startMatch" wire:loading.attr="disabled" @disabled(! $canStart)
                                class="min-h-14 rounded-lg bg-emerald-600 font-semibold text-white disabled:opacity-40">Start</button>
                        <button type="button" wire:click="pauseMatch" wire:loading.attr="disabled" @disabled(! $canPause)
                                class="min-h-14 rounded-lg bg-amber-500 font-semibold text-white disabled:opacity-40">Pause</button>
                        <button type="button" wire:click="resumeMatch" wire:loading.attr="disabled" @disabled(! $canResume)
                                class="min-h-14 rounded-lg bg-sky-600 font-semibold text-white disabled:opacity-40">Resume</button>
                        <button type="button" wire:click="endMatch" wire:loading.attr="disabled" @disabled(! $canFinish)
                                wire:confirm="Finish this match? Judges may only add final points afterwards."
                                class="min-h-14 rounded-lg bg-red-600 font-semibold text-white disabled:opacity-40">End Match</button>
                        <button type="button" wire:click="nextRound" wire:loading.attr="disabled" @disabled(! $canNextRound)
                                class="min-h-14 rounded-lg bg-indigo-600 font-semibold text-white disabled:opacity-40">Next Round</button>
                        <button type="button" wire:click="confirmResult" wire:loading.attr="disabled" @disabled(! $canConfirm)
                                wire:confirm="Confirm the majority result and lock this match?"
                                class="min-h-14 rounded-lg bg-gray-900 font-semibold text-white disabled:opacity-40">Confirm Result</button>
                        <button type="button" wire:click="nextMatch" wire:loading.attr="disabled" @disabled(! $canNext)
                                class="min-h-14 rounded-lg bg-gray-700 font-semibold text-white disabled:opacity-40">Next Match</button>
                    </div>
                </section>

                {{-- 判罚（Chef） --}}
                <section class="grid grid-cols-2 gap-4">
                    @foreach (['red' => $bout->redCompetitor->name, 'blue' => $bout->blueCompetitor?->name] as $side => $name)
                        <div class="space-y-2 rounded-xl bg-white p-3 shadow">
                            <h3 class="text-center text-sm font-semibold uppercase text-gray-600">{{ ucfirst($side) }} · {{ $name }}</h3>
                            <button type="button" @disabled(! $canPenalise) wire:loading.attr="disabled"
                                    x-on:click="const r = prompt('Warning reason (optional)'); if (r !== null) $wire.issueWarning('{{ $side }}', r || null)"
                                    class="min-h-12 w-full rounded-lg bg-amber-100 py-2 font-semibold text-amber-900 disabled:opacity-40">Warning</button>
                            <button type="button" @disabled(! $canPenalise) wire:loading.attr="disabled"
                                    x-on:click="const r = prompt('Foul reason (optional)'); if (r !== null) $wire.issueFoul('{{ $side }}', r || null)"
                                    class="min-h-12 w-full rounded-lg bg-gray-900 py-2 font-semibold text-white disabled:opacity-40">Foul / Deduction</button>
                            <button type="button" @disabled(! $canDecideGolden) wire:loading.attr="disabled"
                                    x-on:click="const r = prompt('Golden Kick decision — reason (required)'); if (r && r.trim().length >= 3) $wire.decideGoldenKick('{{ $side }}', r)"
                                    class="min-h-12 w-full rounded-lg border-2 border-amber-500 py-2 font-bold text-amber-800 disabled:opacity-40">Golden Kick Win</button>
                            <button type="button" @disabled(! $canOverride) wire:loading.attr="disabled"
                                    x-on:click="const r = prompt('Winner override — reason (required)'); if (r && r.trim().length >= 3) $wire.overrideWinner('{{ $side }}', r)"
                                    class="min-h-12 w-full rounded-lg bg-emerald-700 py-2 font-semibold text-white disabled:opacity-40">{{ ucfirst($side) }} Win (Override)</button>
                            <button type="button" @disabled(! $canOverride) wire:loading.attr="disabled"
                                    x-on:click="const r = prompt('Disqualification — reason (required)'); if (r && r.trim().length >= 3) $wire.disqualify('{{ $side }}', r)"
                                    class="min-h-12 w-full rounded-lg bg-red-700 py-2 font-semibold text-white disabled:opacity-40">Disqualify {{ ucfirst($side) }}</button>
                        </div>
                    @endforeach
                </section>

                {{-- 裁判分布（仅 Chef 可见，不对外展示） --}}
                <section class="rounded-xl bg-white p-4 shadow">
                    <h2 class="mb-3 text-sm font-semibold uppercase text-gray-500">Judge Contribution (Chef only)</h2>
                    @forelse ($breakdown as $judge)
                        <div class="flex justify-between border-b py-2 text-sm last:border-b-0">
                            <span>Judge {{ $loop->iteration }}</span>
                            <span>Red {{ $judge['red_raw'] }} → {{ $judge['red'] }}</span>
                            <span>Blue {{ $judge['blue_raw'] }} → {{ $judge['blue'] }}</span>
                        </div>
                    @empty
                        <p class="py-4 text-center text-gray-400">No judge has scored yet.</p>
                    @endforelse
                </section>
            @endif

            @if ($isPattern)
                <section class="rounded-2xl bg-white p-6 text-center shadow">
                    <div class="text-sm uppercase text-gray-500">Final score (sum of judges)</div>
                    <div class="text-6xl font-extrabold text-indigo-700">{{ number_format($patternTotal, 1) }}</div>
                </section>

                <section class="grid grid-cols-2 gap-3 sm:grid-cols-4">
                    <button type="button" wire:click="startMatch" wire:loading.attr="disabled" @disabled(! $canStart)
                            class="min-h-14 rounded-lg bg-emerald-600 font-semibold text-white disabled:opacity-40">Start Performance</button>
                    <button type="button" wire:click="endMatch" wire:loading.attr="disabled" @disabled(! $canFinish)
                            class="min-h-14 rounded-lg bg-red-600 font-semibold text-white disabled:opacity-40">End Performance</button>
                    <button type="button" wire:click="confirmResult" wire:loading.attr="disabled" @disabled(! $canPatternLock)
                            wire:confirm="Lock this performance score?"
                            class="min-h-14 rounded-lg bg-gray-900 font-semibold text-white disabled:opacity-40">Lock Score</button>
                    <button type="button" wire:click="nextMatch" wire:loading.attr="disabled" @disabled(! $canNext)
                            class="min-h-14 rounded-lg bg-gray-700 font-semibold text-white disabled:opacity-40">Next Performance</button>
                </section>

                <section class="rounded-xl bg-white p-4 shadow">
                    <h2 class="mb-3 text-sm font-semibold uppercase text-gray-500">Judge Scores (Chef only)</h2>
                    @forelse ($patternBreakdown as $judgeId => $score)
                        <div class="flex justify-between border-b py-2 text-sm last:border-b-0">
                            <span>Judge {{ $loop->iteration }}</span>
                            <span class="font-semibold">{{ $score }}</span>
                        </div>
                    @empty
                        <p class="py-4 text-center text-gray-400">No judge has submitted a score yet.</p>
                    @endforelse
                </section>

                @if ($categoryRanking)
                    <section class="rounded-xl bg-white p-4 shadow">
                        <h2 class="mb-3 text-sm font-semibold uppercase text-gray-500">Provisional Category Ranking · Top 3</h2>
                        @forelse ($categoryRanking['top'] as $row)
                            <div class="flex justify-between border-b py-2 text-sm last:border-b-0">
                                <span>{{ $loop->iteration }}. {{ $row['name'] }}</span>
                                <span class="font-semibold">{{ number_format($row['total'], 1) }}</span>
                            </div>
                        @empty
                            <p class="py-4 text-center text-gray-400">No locked performances yet.</p>
                        @endforelse
                        @if ($categoryRanking['playoff'])
                            <div class="mt-3 rounded-lg bg-amber-100 p-3 text-center font-semibold text-amber-900">
                                Tie affecting the top three. A playoff is required.
                            </div>
                        @endif
                    </section>
                @endif
            @endif
        @endif

        {{-- 裁判入场 --}}
        <section class="space-y-4">
            <div class="rounded-xl bg-white p-6 text-center shadow">
                <h2 class="mb-3 text-lg font-semibold text-gray-700">Judge PIN</h2>
                @if ($pinActive)
                    <div class="font-mono text-5xl font-extrabold tracking-[0.3em] text-indigo-600">{{ $ring->current_pin }}</div>
                    <p class="mt-2 text-xs text-gray-500">Valid until {{ $ring->pin_expires_at->format('Y-m-d H:i') }}</p>
                @else
                    <div class="text-lg text-gray-400">No active PIN</div>
                @endif
                <button type="button" wire:click="generatePin" wire:loading.attr="disabled"
                        class="mt-4 rounded-lg bg-indigo-600 px-6 py-2 font-semibold text-white disabled:opacity-40">
                    {{ $pinActive ? 'Regenerate PIN' : 'Generate PIN' }}
                </button>
            </div>

            <div class="rounded-xl bg-white p-6 shadow">
                <h2 class="mb-4 text-lg font-semibold text-gray-700">
                    Pending Judges
                    <span class="ml-2 rounded-full bg-amber-100 px-2 py-0.5 text-sm text-amber-700">{{ $pendingJudges->count() }}</span>
                </h2>
                @forelse ($pendingJudges as $judge)
                    <div wire:key="judge-{{ $judge['id'] }}" class="flex flex-wrap items-center justify-between gap-4 border-b py-3 last:border-b-0">
                        <div class="min-w-0">
                            <div class="font-semibold text-gray-900">{{ $judge['name'] }}</div>
                            <div class="truncate font-mono text-xs text-gray-500">{{ $judge['id'] }}</div>
                            <div class="text-xs text-gray-500">Joined at {{ $judge['joinedAt'] }}</div>
                        </div>
                        <div class="flex gap-2">
                            <button type="button" wire:click="approveJudge('{{ $judge['id'] }}')" wire:loading.attr="disabled"
                                    class="rounded-md bg-emerald-600 px-4 py-2 text-sm font-semibold text-white disabled:opacity-40">Approve</button>
                            <button type="button" wire:click="rejectJudge('{{ $judge['id'] }}')" wire:loading.attr="disabled"
                                    class="rounded-md bg-red-600 px-4 py-2 text-sm font-semibold text-white disabled:opacity-40">Reject</button>
                        </div>
                    </div>
                @empty
                    <p class="py-6 text-center text-gray-400">No judges waiting for approval.</p>
                @endforelse
            </div>

            <div class="rounded-xl bg-white p-6 shadow">
                <h2 class="mb-4 text-lg font-semibold text-gray-700">
                    Approved Judges
                    <span class="ml-2 rounded-full bg-emerald-100 px-2 py-0.5 text-sm text-emerald-700">{{ $approvedJudges->count() }}</span>
                </h2>
                @forelse ($approvedJudges as $judge)
                    <div wire:key="approved-{{ $judge->judge_id }}" class="flex items-center justify-between border-b py-2 last:border-b-0">
                        <span class="font-semibold text-gray-900">{{ $judge->name }}</span>
                        <span class="text-xs text-gray-500">Approved {{ $judge->decided_at?->format('H:i:s') }}</span>
                    </div>
                @empty
                    <p class="py-6 text-center text-gray-400">No approved judges yet.</p>
                @endforelse
            </div>
        </section>

        @script
        <script>
            const ringId = @js($ring->id);

            if (window.Echo) {
                window.Echo.channel(`ring.${ringId}.live`)
                    .listen('.score-updated', () => $wire.$dispatch('ring-state-changed'));

                window.Echo.private(`ring.${ringId}`)
                    .listen('.judge-requested-join', () => $wire.$dispatch('ring-state-changed'))
                    .listen('.judge-approved', () => $wire.$dispatch('ring-state-changed'))
                    .listen('.judge-rejected', () => $wire.$dispatch('ring-state-changed'));
            }
        </script>
        @endscript
    @endif
</div>
