<?php

declare(strict_types=1);

namespace Modules\Sis\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;
use Modules\Sis\Actions\SaveConnection;
use Modules\Sis\Actions\SaveSyncOptions;
use Modules\Sis\Data\ConnectionFormData;
use Modules\Sis\Data\SyncOptionsData;
use Modules\Sis\Models\SisConnection;
use Modules\Sis\Services\StudentSystems;
use Modules\Users\Contracts\CurrentUser;
use Modules\Users\Enums\Ability;

final readonly class ConnectionController
{
    public function __construct(private CurrentUser $me) {}

    public function edit(StudentSystems $systems): Response
    {
        $this->me->authorize(Ability::ConfigureSis);

        $connection = SisConnection::query()->current();
        $names = $systems->names();

        return Inertia::render('Sis::Connection', [
            'systems' => array_map(fn (string $key, string $name): array => ['value' => $key, 'label' => $name], array_keys($names), $names),
            'connection' => $connection instanceof SisConnection ? [
                'driver' => $connection->driver,
                'baseUrl' => $connection->base_url,
                // Never the key itself.
                'keyEnd' => $connection->api_key_last4,
                'terms' => $connection->known_terms,
                'termCodes' => $connection->active_term_codes,
                'updatesTitles' => $connection->settings['updatesTitles'] ?? true,
                'closesMissing' => $connection->settings['closesMissing'] ?? false,
            ] : null,
        ]);
    }

    public function update(ConnectionFormData $form, SaveConnection $save): RedirectResponse
    {
        $this->me->authorize(Ability::ConfigureSis);
        $save->handle($form, $this->me->id());
        Inertia::flash('toast', __('sis.connected'));

        return to_route('sis.connection.edit');
    }

    public function options(SyncOptionsData $form, SaveSyncOptions $save): RedirectResponse
    {
        $this->me->authorize(Ability::ConfigureSis);
        $save->handle($form, $this->me->id());
        Inertia::flash('toast', __('sis.saved'));

        return to_route('sis.connection.edit');
    }
}
