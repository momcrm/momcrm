<?php

declare(strict_types=1);

use App\Release\InstalledVersion;

it('reads the newest release heading, skipping Unreleased', function (): void {
    $changelog = "# Changelog\n\n## [Unreleased]\n\n- Something new.\n\n## [0.10.0] - 2026-12-20\n\n## [0.9.1] - 2026-12-10\n";

    expect(InstalledVersion::fromChangelog($changelog))->toBe('0.10.0');
});

it('reads a pre-release heading', function (): void {
    expect(InstalledVersion::fromChangelog("## [1.0.0-rc.1] - 2027-01-04\n"))->toBe('1.0.0-rc.1');
});

it('knows no version before the first release', function (): void {
    expect(InstalledVersion::fromChangelog("# Changelog\n\n## [Unreleased]\n\n- Everything so far.\n"))->toBeNull();
});

it('reads the changelog file it is given, and knows no version without one', function (): void {
    $path = sys_get_temp_dir().'/momcrm-changelog-'.bin2hex(random_bytes(4)).'.md';
    file_put_contents($path, "## [Unreleased]\n\n## [0.1.0] - 2026-12-03\n");

    expect((new InstalledVersion($path))->version())->toBe('0.1.0')
        ->and((new InstalledVersion($path.'.missing'))->version())->toBeNull();
});
