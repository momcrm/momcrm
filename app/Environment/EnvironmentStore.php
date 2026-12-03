<?php

declare(strict_types=1);

namespace App\Environment;

use App\Environment\Exceptions\CouldNotReachHost;
use App\Environment\Exceptions\CouldNotWriteEnvironmentFile;

/**
 * Where this installation's variables are kept and changed: the `.env` file,
 * or the host MomCRM runs on (Coolify, Railway) when there is no file and
 * MomCRM was given a token for it.
 */
interface EnvironmentStore
{
    /**
     * Where the variables live, as the Environment page names it.
     *
     * @return array{kind: 'file'|'coolify'|'railway', name: string}
     */
    public function source(): array;

    /**
     * Every variable, in the order the store keeps them. A null value is one
     * the store never sends back.
     *
     * @return list<array{key: string, value: ?string}>
     *
     * @throws CouldNotReachHost
     */
    public function variables(): array;

    /**
     * @throws CouldNotReachHost
     */
    public function has(string $key): bool;

    /**
     * @throws CouldNotReachHost
     */
    public function get(string $key): ?string;

    /**
     * Saves the value without restarting anything: it reaches the running app
     * once applied.
     *
     * @throws CouldNotReachHost
     * @throws CouldNotWriteEnvironmentFile
     */
    public function set(string $key, string $value): void;

    /**
     * @throws CouldNotReachHost
     * @throws CouldNotWriteEnvironmentFile
     */
    public function unset(string $key): void;

    /**
     * Makes the running app use the saved values, and says what happens next.
     *
     * @throws CouldNotReachHost
     */
    public function apply(): string;
}
