<?php

namespace App\Models;

use Database\Factories\MissionLogFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * One saved NASA photo in a user's Mission Log, with their note and rating.
 *
 * Title and image URLs are copied from the API when the entry is created,
 * so the log still shows something if NASA later removes the photo.
 *
 * @property int $id
 * @property int $user_id
 * @property string $nasa_id
 * @property string $title
 * @property string|null $thumb_url
 * @property string|null $image_url
 * @property string|null $date_created
 * @property string|null $chapter
 * @property string|null $note
 * @property int $rating
 * @property Carbon|null $missing_since
 * @property Carbon|null $checked_at
 */
class MissionLog extends Model
{
    /** @use HasFactory<MissionLogFactory> */
    use HasFactory;

    protected $fillable = [
        'nasa_id', 'title', 'thumb_url', 'image_url', 'date_created',
        'chapter', 'note', 'rating', 'missing_since', 'checked_at',
    ];

    protected function casts(): array
    {
        return [
            'rating' => 'integer',
            'missing_since' => 'datetime',
            'checked_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
