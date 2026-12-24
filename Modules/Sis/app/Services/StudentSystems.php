<?php

declare(strict_types=1);

namespace Modules\Sis\Services;

use Illuminate\Container\Attributes\Tag;
use Modules\Sis\Contracts\StudentSystem;
use Modules\Sis\Enums\SyncFailure;
use Modules\Sis\Exceptions\StudentSystemFailed;

/**
 * The connectors in this installation.
 */
final readonly class StudentSystems
{
    /**
     * @param  iterable<StudentSystem>  $systems
     */
    public function __construct(#[Tag(StudentSystem::class)] private iterable $systems) {}

    public function get(string $key): StudentSystem
    {
        foreach ($this->systems as $system) {
            if ($system->key() === $key) {
                return $system;
            }
        }

        throw new StudentSystemFailed(SyncFailure::NoConnector);
    }

    /**
     * @return array<string, string> names by key
     */
    public function names(): array
    {
        $names = [];

        foreach ($this->systems as $system) {
            $names[$system->key()] = $system->name();
        }

        return $names;
    }
}
