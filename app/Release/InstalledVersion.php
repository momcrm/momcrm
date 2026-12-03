<?php

declare(strict_types=1);

namespace App\Release;

use Illuminate\Container\Attributes\Singleton;

/**
 * The release this copy of MomCRM is: the newest version with its own heading
 * in CHANGELOG.md. A release renames `[Unreleased]` to its version before it
 * is tagged, so the file says the same in a release's Docker image, in a git
 * checkout and on a build of main (which is that release plus what is listed
 * under Unreleased).
 */
#[Singleton]
final class InstalledVersion
{
    public const string VERSION_PATTERN = '\d+\.\d+\.\d+(?:-[0-9A-Za-z.-]+)?';

    private ?string $version = null;

    private bool $isRead = false;

    public function __construct(private readonly ?string $changelogPath = null) {}

    /**
     * Null when the changelog is missing or names no release yet.
     */
    public function version(): ?string
    {
        if (! $this->isRead) {
            $path = $this->changelogPath ?? base_path('CHANGELOG.md');
            $markdown = is_readable($path) ? (string) file_get_contents($path) : '';
            $this->version = self::fromChangelog($markdown);
            $this->isRead = true;
        }

        return $this->version;
    }

    /**
     * The first `## [X.Y.Z]` heading, skipping `## [Unreleased]`.
     */
    public static function fromChangelog(string $markdown): ?string
    {
        return preg_match('/^## \[('.self::VERSION_PATTERN.')\]/m', $markdown, $matches) === 1 ? $matches[1] : null;
    }
}
