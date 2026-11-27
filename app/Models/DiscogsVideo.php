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
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use AllowDynamicProperties;

/**
 * App\Models\DiscogsVideo.
 *
 * @property int         $id
 * @property int         $discogs_release_id
 * @property string|null $title
 * @property string|null $uri
 * @property int|null    $duration
 */
#[AllowDynamicProperties]
final class DiscogsVideo extends Model
{
    protected $guarded = [];

    public $timestamps = false;

    /**
     * Get the release that owns the video.
     *
     * @return BelongsTo<DiscogsRelease, $this>
     */
    public function release(): BelongsTo
    {
        return $this->belongsTo(DiscogsRelease::class);
    }
}
