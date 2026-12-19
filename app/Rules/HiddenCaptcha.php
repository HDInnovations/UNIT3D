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

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Contracts\Validation\ValidatorAwareRule;
use Illuminate\Validation\Validator;

class HiddenCaptcha implements ValidationRule, ValidatorAwareRule
{
    protected ?Validator $validator = null;

    public function __construct(
        protected int $minLimit = 0,
        protected int $maxLimit = 1200,
    ) {
    }

    public function setValidator(Validator $validator): static
    {
        $this->validator = $validator;

        return $this;
    }

    public function validate(
        string $attribute,
        mixed $value,
        Closure $fail
    ): void {
        if (! \App\Helpers\HiddenCaptcha::check(
            $this->validator,
            $this->minLimit,
            $this->maxLimit
        )) {
            $fail('Captcha error');
        }
    }
}
