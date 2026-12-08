<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Gives teams that existed before leads the lead statuses, lead sources and
 * lost reasons new teams start with (App\Choice\ChoiceListEnum::defaults()).
 * Each list is added only to teams that don't have it yet. Written out here
 * so later changes to the defaults don't change what this migration did.
 */
return new class extends Migration
{
    /**
     * @var array<string, list<array{0: string, 1: ?int, 2: ?string, 3: bool}>>
     */
    private const array DEFAULTS = [
        'lead_status' => [
            ['New', null, 'open', true],
            ['Contacted', 60, 'open', false],
            ['Nurture', 240, 'open', false],
            ['Qualified', 150, 'won', true],
            ['Unqualified', 30, 'lost', true],
            ['Junk', 300, 'lost', false],
        ],
        'lead_source' => [
            ['Website', 240, null, false],
            ['Web form', 210, null, false],
            ['Referral', 150, null, false],
            ['Existing customer', 270, null, false],
            ['Cold call', 90, null, false],
            ['Email', 180, null, false],
            ['Advertisement', 330, null, false],
            ['Event', 300, null, false],
        ],
        'lost_reason' => [
            ['Pricing', null, null, false],
            ['Competition', null, null, false],
            ['Budget', null, null, false],
            ['Missing features', null, null, false],
            ['No decision maker', null, null, false],
            ['Unresponsive', null, null, false],
            ['Poor fit', null, null, false],
            ['Other', null, null, false],
        ],
    ];

    /**
     * Run the migrations.
     */
    public function up(): void
    {
        $now = now();

        foreach (self::DEFAULTS as $list => $choices) {
            DB::table('teams')
                ->whereNotExists(fn (Builder $query) => $query->selectRaw('1')->from('choices')->whereColumn('choices.team_id', 'teams.id')->where('choices.list', $list))
                ->orderBy('id')
                ->each(function (object $team) use ($list, $choices, $now): void {
                    $rows = [];

                    foreach ($choices as $position => [$name, $hue, $category, $isDefault]) {
                        $rows[] = [
                            'id' => Str::uuid7()->toString(),
                            'team_id' => $team->id,
                            'list' => $list,
                            'name' => $name,
                            'hue' => $hue,
                            'icon' => null,
                            'category' => $category,
                            'position' => $position,
                            'is_default' => $isDefault,
                            'archived_at' => null,
                            'created_at' => $now,
                            'updated_at' => $now,
                        ];
                    }

                    DB::table('choices')->insert($rows);
                });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::table('choices')->whereIn('list', array_keys(self::DEFAULTS))->delete();
    }
};
