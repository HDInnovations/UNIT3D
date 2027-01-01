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

namespace Database\Factories;

use App\Models\WhitelistedImageUrl;
use Illuminate\Database\Eloquent\Factories\Factory;
use Override;

/** @extends Factory<WhitelistedImageUrl> */
class WhitelistedImageUrlFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     */
    protected $model = WhitelistedImageUrl::class;

    /**
     * Define the model's default state.
     */
    #[Override]
    public function definition(): array
    {
        return [
            'pattern' => 'https://'.$this->faker->unique()->domainName().'/**',
        ];
    }
}
