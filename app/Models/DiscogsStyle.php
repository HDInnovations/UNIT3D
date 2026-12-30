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
use AllowDynamicProperties;

/**
 * App\Models\DiscogsStyle.
 *
 * @property int    $id
 * @property string $name
 */
#[AllowDynamicProperties]
final class DiscogsStyle extends Model
{
    protected $guarded = [];

    public $timestamps = false;

    /**
     * Get the releases that belong to the style.
     *
     * @return BelongsToMany<DiscogsRelease, $this>
     */
    public function releases(): BelongsToMany
    {
        return $this->belongsToMany(DiscogsRelease::class);
    }
}
