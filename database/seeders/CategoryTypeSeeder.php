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

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class CategoryTypeSeeder extends Seeder
{
    public function run(): void
    {
        DB::table('category_type')->insertOrIgnore([
            // Movies and TV
            ['category_id' => 1, 'type_id' => 1],
            ['category_id' => 1, 'type_id' => 2],
            ['category_id' => 1, 'type_id' => 3],
            ['category_id' => 1, 'type_id' => 4],
            ['category_id' => 1, 'type_id' => 5],
            ['category_id' => 1, 'type_id' => 6],
            ['category_id' => 2, 'type_id' => 1],
            ['category_id' => 2, 'type_id' => 2],
            ['category_id' => 2, 'type_id' => 3],
            ['category_id' => 2, 'type_id' => 4],
            ['category_id' => 2, 'type_id' => 5],
            ['category_id' => 2, 'type_id' => 6],
            // Games
            ['category_id' => 3, 'type_id' => 16],
            ['category_id' => 3, 'type_id' => 17],
            ['category_id' => 3, 'type_id' => 18],
            ['category_id' => 3, 'type_id' => 19],
            // Music
            ['category_id' => 4, 'type_id' => 7],
            ['category_id' => 4, 'type_id' => 8],
            ['category_id' => 4, 'type_id' => 9],
            ['category_id' => 4, 'type_id' => 10],
            ['category_id' => 4, 'type_id' => 11],
            ['category_id' => 4, 'type_id' => 12],
            ['category_id' => 4, 'type_id' => 13],
            ['category_id' => 4, 'type_id' => 14],
            ['category_id' => 4, 'type_id' => 15],
        ]);
    }
}
