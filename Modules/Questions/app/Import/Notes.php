<?php

declare(strict_types=1);

namespace Modules\Questions\Import;

use Modules\Questions\Enums\ImportNote;

/**
 * Collects what a teacher has to know about one question.
 */
final class Notes
{
    /** @var array<string, array{code: string, params: array<string, string>}> */
    private array $notes = [];

    private bool $hasWarning = false;

    /**
     * @param  array<string, string>  $params  fill the placeholders of the text
     */
    public function add(ImportNote $note, array $params = []): void
    {
        $this->notes[$note->value.json_encode($params)] = ['code' => $note->value, 'params' => $params];
        $this->hasWarning = $this->hasWarning || $note->isWarning();
    }

    public function hasWarning(): bool
    {
        return $this->hasWarning;
    }

    /**
     * @return list<array{code: string, params: array<string, string>}>
     */
    public function all(): array
    {
        return array_values($this->notes);
    }
}
