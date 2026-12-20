<?php

namespace App\Models;

use App\Models\Concerns\LogsModelActivity;
use Database\Factories\AlbumPhotoFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['album_id', 'image', 'youtube_url', 'caption', 'sort'])]
class AlbumPhoto extends Model
{
    /** @use HasFactory<AlbumPhotoFactory> */
    use HasFactory, LogsModelActivity;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'sort' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<Album, $this>
     */
    public function album(): BelongsTo
    {
        return $this->belongsTo(Album::class);
    }

    public function isVideo(): bool
    {
        return ! $this->isYoutube() && strtolower(pathinfo($this->image, PATHINFO_EXTENSION)) === 'mp4';
    }

    public function isYoutube(): bool
    {
        return filled($this->youtube_url);
    }

    public function youtubeVideoId(): ?string
    {
        return $this->isYoutube() ? self::parseYoutubeVideoId($this->youtube_url) : null;
    }

    /**
     * shortcut: hanya format umum (watch, youtu.be, shorts, embed, live); playlist ditolak, upgrade bila perlu.
     */
    public static function parseYoutubeVideoId(string $url): ?string
    {
        $parts = parse_url(trim($url));
        $host = strtolower($parts['host'] ?? '');
        $path = $parts['path'] ?? '';

        if ($host === 'youtu.be') {
            $id = trim($path, '/');
        } elseif (in_array($host, ['youtube.com', 'www.youtube.com', 'm.youtube.com'], true)) {
            parse_str($parts['query'] ?? '', $query);
            $id = $query['v'] ?? null;

            if (! is_string($id) && preg_match('#^/(shorts|embed|live)/([^/]+)$#', $path, $matches)) {
                $id = $matches[2];
            }
        } else {
            return null;
        }

        return is_string($id) && preg_match('/^[A-Za-z0-9_-]{11}$/', $id) === 1 ? $id : null;
    }
}
