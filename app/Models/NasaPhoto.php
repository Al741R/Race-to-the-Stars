<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * A saved copy of one NASA photo's metadata (never the image itself).
 * Used as the last fallback when the NASA API cannot be reached.
 *
 * @property string $nasa_id
 * @property string|null $moment
 * @property array<string, mixed> $payload
 */
class NasaPhoto extends Model
{
    protected $fillable = ['nasa_id', 'moment', 'payload'];

    protected function casts(): array
    {
        return ['payload' => 'array'];
    }
}
