<?php

namespace App\Models;

use Database\Factories\AnimeFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Override;

/**
 * @property int $cat_id
 * @property string $cat_title
 * @property string|null $cat_desc
 * @property string|null $cat_tag
 * @property string|null $cat_image
 * @property int $cat_type
 * @property \Illuminate\Support\Carbon|null $cat_update
 * @property mixed $cat_disable
 * @property string|null $anime_type
 * @property int|null $episodes
 * @property string|null $anime_status
 * @property string|null $review_url
 * @property int|null $series_id
 * @property int|null $series_order
 * @property string|null $anime_slug
 * @property string|null $anime_tags
 * @property string|null $cat_banner
 * @property \Illuminate\Support\Carbon|null $deleted_at
 * @property-read string|null $banner_original
 * @property-read string|null $banner_md
 * @property-read string|null $banner_th
 * @property-read string|null $cover_original
 * @property-read string|null $cover_md
 * @property-read string|null $cover_th
 */
class Anime extends Model
{
    /** @use HasFactory<AnimeFactory> */
    use HasFactory;

    use SoftDeletes;

    protected $table = 'yu_anime_catagory';

    protected $primaryKey = 'cat_id';

    public $timestamps = false;

    protected $fillable = [
        'cat_title',
        'cat_desc',
        'cat_tag',
        'cat_image',
        'cat_type',
        'cat_update',
        'cat_disable',
        'anime_type',
        'episodes',
        'anime_status',
        'review_url',
        'series_id',
        'series_order',
        'anime_slug',
        'anime_tags',
        'cat_banner',
    ];

    /**
     * @return array<string, string>
     */
    #[Override]
    protected function casts(): array
    {
        return [
            'cat_type' => 'integer',
            'cat_update' => 'datetime',
            'episodes' => 'integer',
            'series_id' => 'integer',
            'series_order' => 'integer',
        ];
    }

    public function getBannerOriginalAttribute(): ?string
    {
        return $this->cat_banner;
    }

    public function getBannerMdAttribute(): ?string
    {
        return app(\App\Services\ImageVariantService::class)->getVariant($this->cat_banner, 'md');
    }

    public function getBannerThAttribute(): ?string
    {
        return app(\App\Services\ImageVariantService::class)->getVariant($this->cat_banner, 'th');
    }

    public function getCoverOriginalAttribute(): ?string
    {
        return $this->cat_image;
    }

    public function getCoverMdAttribute(): ?string
    {
        return app(\App\Services\ImageVariantService::class)->getVariant($this->cat_image, 'md');
    }

    public function getCoverThAttribute(): ?string
    {
        return app(\App\Services\ImageVariantService::class)->getVariant($this->cat_image, 'th');
    }

    /**
     * @return HasMany<Episode, $this>
     */
    public function episodeList(): HasMany
    {
        return $this->hasMany(Episode::class, 'catagory_id', 'cat_id');
    }

    /**
     * @return BelongsTo<Series, $this>
     */
    public function series(): BelongsTo
    {
        return $this->belongsTo(Series::class, 'series_id');
    }

    /**
     * @return BelongsToMany<Tag, $this>
     */
    public function genres(): BelongsToMany
    {
        return $this->belongsToMany(Tag::class, 'taggables', 'taggable_id', 'tag_id')
            ->where('tags.type', 'genre')
            ->wherePivot('taggable_type', self::class);
    }
}
