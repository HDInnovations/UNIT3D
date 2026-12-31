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

namespace App\Http\Requests\Staff;

use App\Models\Category;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Attributes\MergeValidationRules;
use Spatie\LaravelData\Attributes\Validation\Exists;
use Spatie\LaravelData\Attributes\Validation\ValidationAttribute;
use Spatie\LaravelData\Data;

#[MergeValidationRules]
class UpdateTypeRequest extends Data
{
    public function __construct(
        public string $name,
        public int $position,
        /** @var list<int> */
        #[Hidden]
        public array $categoryIds = [],
    ) {
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, array<int, ValidationAttribute|string>>
     */
    public static function rules(): array
    {
        return [
            'category_ids.*' => [
                'integer',
                new Exists(Category::class, 'id'),
            ],
        ];
    }
}
