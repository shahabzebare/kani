<?php

declare(strict_types=1);

namespace Modules\Questions\Import;

use RuntimeException;

/**
 * A file on this server that goes away with this object, also when something fails in between.
 */
final readonly class TemporaryFile
{
    public string $path;

    /** @var resource */
    private mixed $handle;

    public function __construct()
    {
        $handle = tmpfile();
        $path = $handle === false ? null : (stream_get_meta_data($handle)['uri'] ?? null);

        throw_if($handle === false || $path === null, RuntimeException::class, 'There is no room for a temporary file.');

        $this->handle = $handle;
        $this->path = $path;
    }

    public function __destruct()
    {
        fclose($this->handle);
    }
}
