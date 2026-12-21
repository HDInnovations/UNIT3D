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

use App\Helpers\HiddenCaptcha;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Validator;
use Tests\TestCase;

final class HiddenCaptchaTest extends TestCase
{
    public function test_hides_default_captcha_field_from_screen_readers_and_password_managers(): void
    {
        $html = HiddenCaptcha::render();

        $this->assertStringContainsString('aria-hidden="true"', $html);
        $this->assertStringContainsString('style="position: fixed; transform: translateX(-10000px)"', $html);
        $this->assertStringContainsString('<label for="website">Leave empty</label>', $html);
        $this->assertStringContainsString('id="website"', $html);
        $this->assertStringContainsString('name="website"', $html);
        $this->assertStringContainsString('tabindex="-1"', $html);
        $this->assertStringContainsString('autocomplete="off"', $html);
        $this->assertStringNotContainsString('_username', $html);
    }

    public function test_renders_hiddencaptcha_blade_directive_with_accessible_default_field(): void
    {
        $html = Blade::render('@hiddencaptcha');

        $this->assertStringContainsString('aria-hidden="true"', $html);
        $this->assertStringContainsString('name="website"', $html);
        $this->assertStringContainsString('tabindex="-1"', $html);
        $this->assertStringContainsString('autocomplete="off"', $html);
        $this->assertStringNotContainsString('_username', $html);
    }

    public function test_accepts_empty_default_website_field_and_rejects_filled_one(): void
    {
        request()->headers->set('User-Agent', 'PhpUnitTestAgent');
        session()->start();

        $html = HiddenCaptcha::render();

        preg_match('/name="_captcha" value="([^"]+)"/', $html, $captchaMatch);
        $token = unserialize(Crypt::decrypt($captchaMatch[1]));

        $validData = [
            '_captcha'                  => $captchaMatch[1],
            'website'                   => '',
            $token['random_field_name'] => (string) $token['timestamp'],
        ];

        $this->assertTrue(HiddenCaptcha::check(Validator::make($validData, [])));

        $filledData = [
            '_captcha'                  => $captchaMatch[1],
            'website'                   => 'bot@example.com',
            $token['random_field_name'] => (string) $token['timestamp'],
        ];

        $this->assertFalse(HiddenCaptcha::check(Validator::make($filledData, [])));
    }
}
