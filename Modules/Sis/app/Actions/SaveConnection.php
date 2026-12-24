<?php

declare(strict_types=1);

namespace Modules\Sis\Actions;

use Illuminate\Validation\ValidationException;
use Modules\Courses\Data\SyncedTerm;
use Modules\Sis\Data\ConnectionFormData;
use Modules\Sis\Data\SystemAddress;
use Modules\Sis\Enums\SyncFailure;
use Modules\Sis\Exceptions\StudentSystemFailed;
use Modules\Sis\Models\SisConnection;
use Modules\Sis\Services\StudentSystems;

/**
 * Connects Kani to the student system. It tries the address and key first, and saves them only when they work.
 */
final readonly class SaveConnection
{
    public function __construct(private StudentSystems $systems) {}

    public function handle(ConnectionFormData $form, int $userId): void
    {
        $connection = SisConnection::query()->current();
        $baseUrl = mb_rtrim($form->baseUrl, '/');
        $key = $form->apiKey ?? $this->savedKey($connection, $form->driver, $baseUrl);

        try {
            $terms = $this->systems->get($form->driver)->terms(new SystemAddress($baseUrl, $key));
            $known = [];

            foreach ($terms as $term) {
                $known[] = $this->term($term);
            }
        } catch (StudentSystemFailed $studentSystemFailed) {
            $field = match ($studentSystemFailed->reason) {
                SyncFailure::KeyRefused => 'apiKey',
                SyncFailure::NoConnector => 'driver',
                default => 'baseUrl',
            };

            throw ValidationException::withMessages([$field => __("sis.failure.{$studentSystemFailed->reason->value}")]);
        }

        ($connection ?? new SisConnection)->fill([
            'driver' => $form->driver,
            'base_url' => $baseUrl,
            'api_key' => $key,
            'api_key_last4' => mb_strlen($key) >= 12 ? mb_substr($key, -4) : '',
            'known_terms' => $known,
            'updated_by' => $userId,
        ])->save();
    }

    /**
     * A saved key goes only to the address it was entered for. Otherwise a changed address could collect it.
     */
    private function savedKey(?SisConnection $connection, string $driver, string $baseUrl): string
    {
        if ($connection?->driver !== $driver || $connection->base_url !== $baseUrl) {
            throw ValidationException::withMessages(['apiKey' => __('sis.key_needed')]);
        }

        return $connection->api_key;
    }

    /**
     * @return array{code: string, name: array<string, string>, startsOn: string, endsOn: string}
     */
    private function term(SyncedTerm $term): array
    {
        return ['code' => $term->code, 'name' => $term->names, 'startsOn' => $term->startsOn, 'endsOn' => $term->endsOn];
    }
}
