<?php

declare(strict_types=1);

namespace App\Team;

use Illuminate\Validation\Rule;

/**
 * The order of a team's sidebar: its sections, each a titled list of links
 * or a block such as Favorites, and what the team has hidden.
 *
 * A saved sidebar is read leniently. Keys that no longer exist are dropped,
 * and anything the saved sidebar neither places nor hides (such as a page
 * added since) goes back where the default sidebar has it, so a new feature
 * never goes missing.
 *
 * @phpstan-type SidebarSection array{type: 'links', title: ?string, items: list<string>}|array{type: 'block', key: string}
 * @phpstan-type Sidebar array{sections: list<SidebarSection>, hidden: list<string>}
 */
final class TeamSidebar
{
    /**
     * The sidebar every team starts with.
     *
     * @return Sidebar
     */
    public static function default(): array
    {
        return [
            'sections' => [
                self::links(null, SidebarItemEnum::Home, SidebarItemEnum::Inbox, SidebarItemEnum::MyTickets),
                self::block(SidebarItemEnum::FavoritesBlock),
                self::links('Workspace', SidebarItemEnum::Overview, SidebarItemEnum::Projects, SidebarItemEnum::Tickets, SidebarItemEnum::Calendar, SidebarItemEnum::Timeline, SidebarItemEnum::KnowledgeBase, SidebarItemEnum::Attendance, SidebarItemEnum::Members),
                self::links('CRM', SidebarItemEnum::Customers, SidebarItemEnum::Contacts, SidebarItemEnum::Leads, SidebarItemEnum::Deals, SidebarItemEnum::Segments, SidebarItemEnum::Broadcasts, SidebarItemEnum::Sequences, SidebarItemEnum::Services),
                self::links('Billing', SidebarItemEnum::Invoices, SidebarItemEnum::Payments, SidebarItemEnum::BankFeeds),
                self::block(SidebarItemEnum::RecentProjectsBlock),
                self::block(SidebarItemEnum::GroupsBlock),
                self::block(SidebarItemEnum::ObjectsBlock),
            ],
            'hidden' => [],
        ];
    }

    /** The longest a section's heading may be. */
    public const int MAX_TITLE_LENGTH = 40;

    /**
     * The rules for a sidebar sent from Settings. What they let through is
     * still read leniently by resolve().
     *
     * @return array<string, array<int, mixed>>
     */
    public static function rules(): array
    {
        $links = array_values(array_filter(SidebarItemEnum::cases(), fn (SidebarItemEnum $item): bool => ! $item->isBlock()));
        $blocks = array_values(array_filter(SidebarItemEnum::cases(), fn (SidebarItemEnum $item): bool => $item->isBlock()));

        return [
            'sections' => ['required', 'array', 'max:50'],
            'sections.*' => ['required', 'array'],
            'sections.*.type' => ['required', Rule::in(['links', 'block'])],
            'sections.*.title' => ['nullable', 'string', 'max:'.self::MAX_TITLE_LENGTH],
            'sections.*.items' => ['array'],
            'sections.*.items.*' => ['string', Rule::in(array_map(fn (SidebarItemEnum $item): string => $item->value, $links))],
            'sections.*.key' => ['required_if:sections.*.type,block', 'nullable', 'string', Rule::in(array_map(fn (SidebarItemEnum $item): string => $item->value, $blocks))],
            'hidden' => ['array'],
            'hidden.*' => ['string', Rule::in(SidebarItemEnum::values())],
        ];
    }

    /**
     * A team's sidebar from what it saved, or the default when it saved
     * nothing usable.
     *
     * @return Sidebar
     */
    public static function resolve(mixed $saved): array
    {
        if (! is_array($saved) || ! is_array($saved['sections'] ?? null)) {
            return self::default();
        }

        $hidden = array_values(array_unique(array_filter(
            is_array($saved['hidden'] ?? null) ? $saved['hidden'] : [],
            fn (mixed $key): bool => is_string($key) && SidebarItemEnum::tryFrom($key) !== null,
        )));
        $placed = $hidden;
        $sections = [];

        foreach ($saved['sections'] as $section) {
            if (! is_array($section)) {
                continue;
            }

            if (($section['type'] ?? null) === 'block') {
                $item = is_string($section['key'] ?? null) ? SidebarItemEnum::tryFrom($section['key']) : null;

                if ($item?->isBlock() && ! in_array($item->value, $placed, true)) {
                    $sections[] = ['type' => 'block', 'key' => $item->value];
                    $placed[] = $item->value;
                }

                continue;
            }

            if (($section['type'] ?? null) !== 'links') {
                continue;
            }

            $items = [];

            foreach (is_array($section['items'] ?? null) ? $section['items'] : [] as $key) {
                $item = is_string($key) ? SidebarItemEnum::tryFrom($key) : null;

                if ($item !== null && ! $item->isBlock() && ! in_array($item->value, $placed, true)) {
                    $items[] = $item->value;
                    $placed[] = $item->value;
                }
            }

            $title = is_string($section['title'] ?? null) ? trim($section['title']) : '';
            $sections[] = ['type' => 'links', 'title' => $title === '' ? null : $title, 'items' => $items];
        }

        return [
            'sections' => self::placeMissing($sections, $placed),
            'hidden' => $hidden,
        ];
    }

    /**
     * Puts back what a saved sidebar neither places nor hides: a link into
     * the section titled as its default one (added at the end if there is
     * none), and a block at the end.
     *
     * @param  list<SidebarSection>  $sections
     * @param  list<string>  $placed
     * @return list<SidebarSection>
     */
    private static function placeMissing(array $sections, array $placed): array
    {
        foreach (self::default()['sections'] as $default) {
            if ($default['type'] === 'block') {
                if (! in_array($default['key'], $placed, true)) {
                    $sections[] = $default;
                }

                continue;
            }

            foreach ($default['items'] as $key) {
                if (in_array($key, $placed, true)) {
                    continue;
                }

                $index = self::indexOfLinks($sections, $default['title']);

                if ($index === null) {
                    $sections[] = ['type' => 'links', 'title' => $default['title'], 'items' => []];
                    $index = array_key_last($sections);
                }

                $section = $sections[$index];

                if ($section['type'] === 'links') {
                    $section['items'][] = $key;
                    $sections[$index] = $section;
                }
            }
        }

        return $sections;
    }

    /**
     * @return array{type: 'links', title: ?string, items: list<string>}
     */
    private static function links(?string $title, SidebarItemEnum ...$items): array
    {
        return [
            'type' => 'links',
            'title' => $title,
            'items' => array_values(array_map(fn (SidebarItemEnum $item): string => $item->value, $items)),
        ];
    }

    /**
     * @return array{type: 'block', key: string}
     */
    private static function block(SidebarItemEnum $item): array
    {
        return ['type' => 'block', 'key' => $item->value];
    }

    /**
     * @param  list<SidebarSection>  $sections
     */
    private static function indexOfLinks(array $sections, ?string $title): ?int
    {
        foreach ($sections as $index => $section) {
            if ($section['type'] === 'links' && $section['title'] === $title) {
                return $index;
            }
        }

        return null;
    }
}
