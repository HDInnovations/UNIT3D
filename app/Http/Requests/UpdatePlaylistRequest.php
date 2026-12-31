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
 * @author     Roardom <roardom@protonmail.com>
 * @license    https://www.gnu.org/licenses/agpl-3.0.en.html/ GNU Affero General Public License v3.0
 */

namespace App\Http\Requests;

use App\Models\PlaylistCategory;
use Illuminate\Http\UploadedFile;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Attributes\Validation\Exists;
use Spatie\LaravelData\Attributes\Validation\File;
use Spatie\LaravelData\Attributes\Validation\Image;
use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Data;

/**
 * @see \Tests\Todo\Unit\Http\Requests\VoteOnPollTest
 */
class UpdatePlaylistRequest extends Data
{
    public function __construct(
        #[Max(255)]
        public string $name,
        #[Exists(PlaylistCategory::class, 'id')]
        public int $playlistCategoryId,
        #[Max(65535)]
        public string $description,
        public bool $isPrivate,
        #[File, Image, Hidden]
        public ?UploadedFile $coverImage,
    ) {
    }
}
