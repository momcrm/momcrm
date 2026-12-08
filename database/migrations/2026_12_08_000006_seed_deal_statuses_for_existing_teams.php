<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Gives teams that existed before deals the deal statuses new teams start
 * with (App\Choice\ChoiceListEnum::defaults()), each with its probability.
 * A team that already has some is left as it is.
 */
return new class extends Migration
{
    /**
     * Name, hue, category, default and probability, top to bottom.
     *
     * @var list<array{0: string, 1: ?int, 2: string, 3: bool, 4: int}>
     */
    private const array STATUSES = [
        ['Qualification', null, 'open', true, 10],
        ['Demo', 240, 'open', false, 25],
        ['Proposal', 270, 'open', false, 50],
        ['Negotiation', 90, 'open', false, 70],
        ['Ready to close', 60, 'open', false, 90],
        ['Won', 150, 'won', true, 100],
        ['Lost', 30, 'lost', true, 0],
    ];

    /**
     * Run the migrations.
     */
    public function up(): void
    {
        $now = now();

        DB::table('teams')
            ->whereNotExists(fn (Builder $query) => $query->selectRaw('1')->from('choices')->whereColumn('choices.team_id', 'teams.id')->where('choices.list', 'deal_status'))
            ->orderBy('id')
            ->each(function (object $team) use ($now): void {
                $rows = [];

                foreach (self::STATUSES as $position => [$name, $hue, $category, $isDefault, $probability]) {
                    $rows[] = [
                        'id' => Str::uuid7()->toString(),
                        'team_id' => $team->id,
                        'list' => 'deal_status',
                        'name' => $name,
                        'hue' => $hue,
                        'icon' => null,
                        'category' => $category,
                        'position' => $position,
                        'probability' => $probability,
                        'is_default' => $isDefault,
                        'archived_at' => null,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ];
                }

                DB::table('choices')->insert($rows);
            });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::table('choices')->where('list', 'deal_status')->delete();
    }
};
