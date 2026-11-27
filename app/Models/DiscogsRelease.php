<?php

declare(strict_types=1);

/**
 * NOTICE OF LICENSE.
 *
 * UNIT3D Community Edition is open-sourced software licensed under the GNU Affero General Public License v3.0
 * The details is bundled with this project in the file LICENSE.txt.
 *
 * @project    UNIT3D Community Edition
 *
 * @author     HDVinnie <hdinnovations@protonmail.com>
 * @license    https://www.gnu.org/licenses/agpl-3.0.en.html/ GNU Affero General Public License v3.0
 */

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use AllowDynamicProperties;

/**
 * App\Models\DiscogsRelease.
 *
 * @property int                             $id
 * @property int|null                        $master_id
 * @property string                          $title
 * @property int|null                        $year
 * @property string|null                     $country
 * @property string|null                     $notes
 * @property string|null                     $cover_image
 * @property string|null                     $url
 * @property string|null                     $released
 * @property int|null                        $format_quantity
 * @property string|null                     $data_quality
 * @property float|null                      $community_rating_average
 * @property int|null                        $community_rating_count
 * @property int|null                        $community_have
 * @property int|null                        $community_want
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 */
#[AllowDynamicProperties]
final class DiscogsRelease extends Model
{
    protected $guarded = [];

    public $incrementing = false;

    /**
     * Get the artists that belong to the release.
     *
     * @return BelongsToMany<DiscogsArtist, $this>
     */
    public function artists(): BelongsToMany
    {
        return $this->belongsToMany(DiscogsArtist::class)->withPivot('anv', 'join_field', 'role');
    }

    /**
     * Get the extra artists (credits) that belong to the release.
     *
     * @return BelongsToMany<DiscogsArtist, $this>
     */
    public function extraartists(): BelongsToMany
    {
        return $this->belongsToMany(DiscogsArtist::class, 'discogs_extraartist_discogs_release')->withPivot('anv', 'role');
    }

    /**
     * Get the labels that belong to the release.
     *
     * @return BelongsToMany<DiscogsLabel, $this>
     */
    public function labels(): BelongsToMany
    {
        return $this->belongsToMany(DiscogsLabel::class)->withPivot('catno');
    }

    /**
     * Get the genres that belong to the release.
     *
     * @return BelongsToMany<DiscogsGenre, $this>
     */
    public function genres(): BelongsToMany
    {
        return $this->belongsToMany(DiscogsGenre::class);
    }

    /**
     * Get the styles that belong to the release.
     *
     * @return BelongsToMany<DiscogsStyle, $this>
     */
    public function styles(): BelongsToMany
    {
        return $this->belongsToMany(DiscogsStyle::class);
    }

    /**
     * Get the companies that belong to the release.
     *
     * @return BelongsToMany<DiscogsCompany, $this>
     */
    public function companies(): BelongsToMany
    {
        return $this->belongsToMany(DiscogsCompany::class)->withPivot('catno', 'entity_type', 'entity_type_name');
    }

    /**
     * Get the tracks for the release.
     *
     * @return HasMany<DiscogsTrack, $this>
     */
    public function tracks(): HasMany
    {
        return $this->hasMany(DiscogsTrack::class);
    }

    /**
     * Get the formats for the release.
     *
     * @return HasMany<DiscogsFormat, $this>
     */
    public function formats(): HasMany
    {
        return $this->hasMany(DiscogsFormat::class);
    }

    /**
     * Get the identifiers for the release.
     *
     * @return HasMany<DiscogsIdentifier, $this>
     */
    public function identifiers(): HasMany
    {
        return $this->hasMany(DiscogsIdentifier::class);
    }

    /**
     * Get the videos for the release.
     *
     * @return HasMany<DiscogsVideo, $this>
     */
    public function videos(): HasMany
    {
        return $this->hasMany(DiscogsVideo::class);
    }

    /**
     * Get the torrents associated with the release.
     *
     * @return HasMany<Torrent, $this>
     */
    public function torrents(): HasMany
    {
        return $this->hasMany(Torrent::class, 'discogs_id');
    }

    /**
     * Get the comments for the release.
     *
     * @return MorphMany<Comment, $this>
     */
    public function comments(): MorphMany
    {
        return $this->morphMany(Comment::class, 'commentable');
    }
}
