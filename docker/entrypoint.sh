#!/bin/sh
set -e

# Configuration comes from the environment, so it is cached when the container starts, not when the image is built.
php artisan optimize

exec "$@"
