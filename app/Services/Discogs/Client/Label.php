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

namespace App\Services\Discogs\Client;

use App\Exceptions\MetaFetchNotFoundException;
use Illuminate\Http\Client\RequestException;
use Throwable;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;

class Label
{
    /**
     * @var array<string, mixed>|null
     */
    public null|array $data;

    /**
     * @throws \Illuminate\Http\Client\ConnectionException
     * @throws MetaFetchNotFoundException
     */
    public function __construct(int $id)
    {
        $token = config('services.discogs.token');

        $response = Http::acceptJson()
            ->retry(
                [1000, 5000, 15000],
                when: fn (Throwable $exception) => !($exception instanceof RequestException && $exception->response->notFound()),
                throw: false,
            )
            ->withHeaders([
                'User-Agent'    => config('unit3d.codebase').' '.config('unit3d.version'),
                'Authorization' => $token !== '' ? 'Discogs token='.$token : '',
            ])
            ->withUrlParameters(['id' => $id])
            ->get('https://api.discogs.com/labels/{id}')
            ->throwIf(fn (Response $response) => !$response->notFound());

        if ($response->notFound()) {
            throw new MetaFetchNotFoundException(
                $response->toException()->getMessage(),
                $response->toException()->getCode()
            );
        }

        $this->data = $response->json();
    }

    /**
     * @return ?array{
     *     id: ?int,
     *     name: ?string,
     *     profile: ?string,
     *     contact_info: ?string,
     *     image: ?string,
     *     url: ?string,
     * }
     */
    public function getLabel(): ?array
    {
        if ($this->data === null || !isset($this->data['id'])) {
            return null;
        }

        return [
            'id'           => $this->data['id'],
            'name'         => $this->data['name'] ?? null,
            'profile'      => \is_string($this->data['profile'] ?? null) ? trim((string) preg_replace(['/\[url=[^\]]*\](.*?)\[\/url\]/si', '/\[[almr]=?\d+\]/i', '/\[[alm]=([^\]]*)\]/i', '/\[\/?[biu]\]/i'], ['$1', '', '$1', ''], $this->data['profile'])) : null,
            'contact_info' => $this->data['contact_info'] ?? null,
            'image'        => $this->data['images'][0]['uri'] ?? null,
            'url'          => $this->data['uri'] ?? 'https://www.discogs.com/label/'.$this->data['id'],
        ];
    }
}
