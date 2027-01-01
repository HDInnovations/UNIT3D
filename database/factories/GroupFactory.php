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

use App\Models\Group;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;
use Override;

/** @extends Factory<Group> */
class GroupFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     */
    protected $model = Group::class;

    /**
     * Define the model's default state.
     */
    #[Override]
    public function definition(): array
    {
        $name = $this->faker->unique()->name();

        return [
            'name'             => $name,
            'slug'             => Str::slug($name),
            'position'         => $this->faker->randomNumber(),
            'level'            => $this->faker->randomNumber(),
            'download_slots'   => $this->faker->randomNumber(),
            'color'            => $this->faker->word(),
            'icon'             => $this->faker->word(),
            'effect'           => $this->faker->word(),
            'is_uploader'      => false,
            'is_internal'      => false,
            'is_owner'         => false,
            'is_admin'         => false,
            'is_modo'          => false,
            'is_torrent_modo'  => false,
            'is_editor'        => false,
            'is_trusted'       => false,
            'is_immune'        => false,
            'is_freeleech'     => false,
            'is_double_upload' => false,
            'is_refundable'    => false,
            'can_chat'         => true,
            'can_comment'      => true,
            'can_invite'       => true,
            'can_request'      => true,
            'can_upload'       => true,
            'is_incognito'     => false,
            'autogroup'        => false,
            'system_required'  => false,
        ];
    }

    public function owner(): GroupFactory
    {
        return $this->state(fn (array $_attributes) => [
            'is_owner' => true,
            'is_admin' => true,
            'is_modo'  => true,
        ]);
    }

    public function moderator(): GroupFactory
    {
        return $this->state([
            'is_modo' => true,
        ]);
    }
}
