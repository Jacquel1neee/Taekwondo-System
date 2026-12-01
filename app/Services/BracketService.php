<?php

namespace App\Services;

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
    public function __construct(private readonly AuditLogger $audit) {}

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

        $entries = $this->eligibleEntries($category)->shuffle()->values();
        $count = $entries->count();

        if ($count < 2) {
            throw new DomainException('At least 2 weighed and approved athletes are needed to generate a draw.');
        }

        $existing = $category->bracket()->first();

        if ($existing?->matches()->where('status', 'completed')->exists()) {
            throw new DomainException('Matches have already been completed, so the draw cannot be regenerated.');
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

            $this->audit->log('draw.generated', $category, new: ['size' => $size, 'athletes' => $count], actor: $by);

            return $bracket;
        });
    }

    /** Sets the winner of a match and places them in the next round. */
    public function advance(BracketMatch $match, int $winnerEntryId, string $status = 'completed'): void
    {
        $match->update(['winner_entry_id' => $winnerEntryId, 'status' => $status]);

        if (! $match->next_match_id) {
            return;
        }

        $next = BracketMatch::query()->findOrFail($match->next_match_id);
        $next->{$match->next_slot.'_entry_id'} = $winnerEntryId;

        if ($next->status === 'waiting' && $next->red_entry_id && $next->blue_entry_id) {
            $next->status = 'ready';
        }

        $next->save();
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
