<?php

declare(strict_types=1);

use App\Shared\HtmlDepth;

it('says HTML is too deep when elements sit inside elements further down than the limit', function (): void {
    $nested = fn (int $levels): string => str_repeat('<div>', $levels).'x'.str_repeat('</div>', $levels);

    expect(HtmlDepth::isTooDeep($nested(HtmlDepth::LIMIT)))->toBeFalse()
        ->and(HtmlDepth::isTooDeep($nested(HtmlDepth::LIMIT + 1)))->toBeTrue()
        ->and(HtmlDepth::isTooDeep(str_repeat('<blockquote>', 20_000).'x'))->toBeTrue();
});

it('does not count a long email as a deep one', function (): void {
    $newsletter = '<html><body><table><tbody>'
        .str_repeat('<tr><td><p>Hello <b>there</b><br><img src="x.png"><a href="https://acme.test">Read</a></p></td></tr>', 5_000)
        .'</tbody></table></body></html>';

    expect(HtmlDepth::isTooDeep($newsletter))->toBeFalse()
        ->and(HtmlDepth::isTooDeep(str_repeat('<p>One<li>Two<br>', 5_000)))->toBeFalse();
});
