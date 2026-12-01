<?php

namespace App\Services;

use App\Models\Bout;
use App\Models\Bracket;
use App\Models\BracketMatch;
use App\Models\Category;
use App\Models\Ring;
use App\Models\User;
use Carbon\CarbonInterface;
use DomainException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class BracketService
{
    public function __construct(
        private readonly AuditLogger $audit,
        private readonly CompetitorSnapshotService $competitors,
    ) {}

    /** Approved athletes whose latest weigh-in approved them for this category. */
    public function eligibleEntries(Category $category): Collection
    {
        return $category->entries()
            ->with(['athlete.club', 'latestWeight'])
            ->where('status', 'approved')
            ->get()
            ->filter(fn ($entry) => $entry->latestWeight?->category_approved)
            ->values();
    }

    /** Single elimination draw with byes for the top seeds, then ring and time assignment. */
    public function generate(Category $category, User $by, ?CarbonInterface $startAt = null, int $minutesPerMatch = 5): Bracket
    {
        if ($category->type !== 'sparring') {
            throw new DomainException('Brackets are only generated for sparring categories.');
        }

        if ($category->entries()->where('status', 'pending')->exists()) {
            throw new DomainException('Review all pending registrations before generating a draw.');
        }

        $entries = $this->eligibleEntries($category)->shuffle()->values();
        $count = $entries->count();

        if ($count < 2) {
            throw new DomainException('At least 2 weighed and approved athletes are needed to generate a draw.');
        }

        $existing = $category->bracket()->first();

        if ($existing && ! $this->canRegenerate($existing)) {
            throw new DomainException('This draw has scheduled or completed matches and cannot be regenerated.');
        }

        return DB::transaction(function () use ($category, $by, $entries, $count, $startAt, $minutesPerMatch, $existing) {
            $existing?->delete();

            $size = 2;
            while ($size < $count) {
                $size *= 2;
            }

            $rounds = (int) log($size, 2);
            $bracket = Bracket::query()->create([
                'category_id' => $category->id,
                'size' => $size,
                'generated_by' => $by->id,
            ]);

            $grid = [];
            foreach (range(1, $rounds) as $round) {
                foreach (range(1, $size / (2 ** $round)) as $position) {
                    $grid[$round][$position] = BracketMatch::query()->create([
                        'bracket_id' => $bracket->id,
                        'round' => $round,
                        'round_name' => $this->roundName($size / (2 ** ($round - 1))),
                        'position' => $position,
                    ]);
                }
            }

            foreach ($grid as $round => $matches) {
                foreach ($matches as $position => $match) {
                    if ($round < $rounds) {
                        $match->next_match_id = $grid[$round + 1][intdiv($position + 1, 2)]->id;
                        $match->next_slot = $position % 2 === 1 ? 'red' : 'blue';
                    }
                }
            }

            $order = $this->seedOrder($size);

            foreach ($grid[1] as $position => $match) {
                $red = $order[($position - 1) * 2];
                $blue = $order[($position - 1) * 2 + 1];
                $match->red_entry_id = $red <= $count ? $entries[$red - 1]->id : null;
                $match->blue_entry_id = $blue <= $count ? $entries[$blue - 1]->id : null;
            }

            $number = 1;
            foreach ($grid as $matches) {
                foreach ($matches as $match) {
                    $isBye = $match->round === 1 && ($match->red_entry_id === null || $match->blue_entry_id === null);
                    $match->status = $isBye ? 'bye' : ($match->red_entry_id && $match->blue_entry_id ? 'ready' : 'waiting');
                    $match->match_number = $isBye ? null : $number++;
                    $match->save();
                }
            }

            foreach ($grid[1] as $match) {
                if ($match->status === 'bye') {
                    $this->advance($match, $match->red_entry_id ?? $match->blue_entry_id, 'bye');
                }
            }

            $this->assignSchedule($bracket, $category, $startAt, $minutesPerMatch);

            foreach ($bracket->matches()->where('status', 'ready')->get() as $match) {
                $this->scheduleBout($match);
            }

            $this->audit->log('draw.generated', $category, new: ['size' => $size, 'athletes' => $count], actor: $by);

            return $bracket;
        });
    }

    /** Sets the winner of a match and places them in the next round. */
    public function advance(BracketMatch $match, int $winnerEntryId, string $status = 'completed'): void
    {
        DB::transaction(function () use ($match, $winnerEntryId, $status) {
            $match = BracketMatch::query()->lockForUpdate()->findOrFail($match->id);

            if (! in_array($winnerEntryId, [$match->red_entry_id, $match->blue_entry_id], true)) {
                throw new DomainException('The winner must be a participant in this match.');
            }

            if (($status === 'completed' && $match->status !== 'ready')
                || ($status === 'bye' && $match->status !== 'bye')
                || ! in_array($status, ['completed', 'bye'], true)
                || $match->winner_entry_id !== null) {
                throw new DomainException('This draw match cannot be advanced.');
            }

            $match->update(['winner_entry_id' => $winnerEntryId, 'status' => $status]);

            if (! $match->next_match_id) {
                if ($status === 'completed') {
                    $match->bracket()->update(['status' => 'completed']);
                }

                return;
            }

            $next = BracketMatch::query()->lockForUpdate()->findOrFail($match->next_match_id);
            $next->{$match->next_slot.'_entry_id'} = $winnerEntryId;

            if ($next->status === 'waiting' && $next->red_entry_id && $next->blue_entry_id) {
                $next->status = 'ready';
            }

            $next->save();

            if ($next->status === 'ready') {
                $this->scheduleBout($next);
            }
        });
    }

    public function medals(Bracket $bracket): ?array
    {
        $final = $bracket->matches()->with(['red.athlete.club', 'blue.athlete.club'])
            ->reorder('round', 'desc')->first();

        if (! $final || $final->status !== 'completed') {
            return null;
        }

        if (! $final->red || ! $final->blue || ! in_array($final->winner_entry_id, [$final->red_entry_id, $final->blue_entry_id], true)) {
            throw new \LogicException('The completed final has an invalid result.');
        }

        $semifinals = $bracket->matches()->where('round', $final->round - 1)
            ->where('status', 'completed')
            ->with(['red.athlete.club', 'blue.athlete.club'])
            ->orderBy('position')
            ->get();

        $bronze = $semifinals->map(function (BracketMatch $match) {
            if (! $match->red || ! $match->blue || ! in_array($match->winner_entry_id, [$match->red_entry_id, $match->blue_entry_id], true)) {
                throw new \LogicException('A completed semifinal has an invalid result.');
            }

            return $match->winner_entry_id === $match->red_entry_id ? $match->blue : $match->red;
        });

        return [
            'gold' => $final->winner_entry_id === $final->red_entry_id ? $final->red : $final->blue,
            'silver' => $final->winner_entry_id === $final->red_entry_id ? $final->blue : $final->red,
            'bronze' => $bronze,
        ];
    }

    public function canRegenerate(Bracket $bracket): bool
    {
        return ! $bracket->matches()
            ->where(fn ($query) => $query->where('status', 'completed')->orWhereHas('bout'))
            ->exists();
    }

    private function scheduleBout(BracketMatch $match): void
    {
        if ($match->status !== 'ready' || ! $match->ring_id || $match->bout()->exists()) {
            return;
        }

        $ring = Ring::query()->lockForUpdate()->findOrFail($match->ring_id);
        $red = $this->competitors->create($match->red()->with('athlete.club')->firstOrFail());
        $blue = $this->competitors->create($match->blue()->with('athlete.club')->firstOrFail());

        Bout::query()->create([
            'ring_id' => $ring->id,
            'bracket_match_id' => $match->id,
            'red_competitor_id' => $red->id,
            'blue_competitor_id' => $blue->id,
            'status' => 'pending',
            'round_type' => 'main',
            'rule_key' => 'sparring_gtf',
            'round_number' => 1,
            'sequence_no' => ((int) Bout::query()->where('ring_id', $ring->id)->max('sequence_no')) + 1,
            'category_label' => $match->bracket->category->name,
        ]);
    }

    /** Standard seeding order: seed 1 meets the last seed, and top seeds meet late. */
    public function seedOrder(int $size): array
    {
        $order = [1];

        while (count($order) < $size) {
            $total = count($order) * 2 + 1;
            $order = collect($order)->flatMap(fn ($seed) => [$seed, $total - $seed])->all();
        }

        return $order;
    }

    private function roundName(int $participants): string
    {
        return match ($participants) {
            2 => 'Final',
            4 => 'Semi Final',
            8 => 'Quarter Final',
            default => "Round of {$participants}",
        };
    }

    private function assignSchedule(Bracket $bracket, Category $category, ?CarbonInterface $startAt, int $minutes): void
    {
        $rings = Ring::query()
            ->where('tournament_id', $category->tournament_id)
            ->where(fn ($q) => $q->where('discipline', 'sparring')->orWhereNull('discipline'))
            ->orderBy('id')
            ->get();

        $slots = [];

        foreach ($bracket->matches()->whereNotNull('match_number')->orderBy('match_number')->get() as $index => $match) {
            $ring = $rings->isNotEmpty() ? $rings[$index % $rings->count()] : null;
            $slot = $ring ? ($slots[$ring->id] = ($slots[$ring->id] ?? -1) + 1) : $index;

            $match->update([
                'ring_id' => $ring?->id,
                'scheduled_at' => $startAt?->copy()->addMinutes($slot * $minutes),
            ]);
        }
    }
}
