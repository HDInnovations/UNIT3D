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
use Illuminate\Support\Str;

class Release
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
            ->get('https://api.discogs.com/releases/{id}')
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
     *     master_id: ?int,
     *     title: ?string,
     *     year: ?int,
     *     country: ?string,
     *     notes: ?string,
     *     cover_image: ?string,
     *     url: ?string,
     *     released: ?string,
     *     format_quantity: ?int,
     *     data_quality: ?string,
     *     community_rating_average: ?float,
     *     community_rating_count: ?int,
     *     community_have: ?int,
     *     community_want: ?int,
     * }
     */
    public function getRelease(): ?array
    {
        if ($this->data === null || !isset($this->data['title'])) {
            return null;
        }

        return [
            'master_id'                => $this->data['master_id'] ?? null,
            'title'                    => Str::limit($this->data['title'], 200),
            'year'                     => $this->data['year'] ?? null,
            'country'                  => $this->data['country'] ?? null,
            'notes'                    => \is_string($this->data['notes'] ?? null) ? trim((string) preg_replace(['/\[url=[^\]]*\](.*?)\[\/url\]/si', '/\[[almr]=?\d+\]/i', '/\[[alm]=([^\]]*)\]/i', '/\[\/?[biu]\]/i'], ['$1', '', '$1', ''], $this->data['notes'])) : null,
            'cover_image'              => $this->data['images'][0]['uri'] ?? $this->data['thumb'] ?? null,
            'url'                      => $this->data['uri'] ?? null,
            'released'                 => $this->data['released'] ?? null,
            'format_quantity'          => $this->data['format_quantity'] ?? null,
            'data_quality'             => $this->data['data_quality'] ?? null,
            'community_rating_average' => $this->data['community']['rating']['average'] ?? null,
            'community_rating_count'   => $this->data['community']['rating']['count'] ?? null,
            'community_have'           => $this->data['community']['have'] ?? null,
            'community_want'           => $this->data['community']['want'] ?? null,
        ];
    }

    /**
     * @return array<int, array{
     *     id: int,
     *     name: string,
     *     anv: string,
     *     join_field: string,
     *     role: string,
     * }>
     */
    public function getArtists(): array
    {
        $artists = [];

        foreach ($this->data['artists'] ?? [] as $artist) {
            if (($artist['id'] ?? null) === null || ($artist['name'] ?? null) === null) {
                continue;
            }

            $artists[] = [
                'id'         => $artist['id'],
                'name'       => $artist['name'],
                'anv'        => $artist['anv'] ?? '',
                'join_field' => $artist['join'] ?? '',
                'role'       => $artist['role'] ?? '',
            ];
        }

        return $artists;
    }

    /**
     * @return array<int, array{
     *     id: int,
     *     name: string,
     *     anv: string,
     *     role: string,
     * }>
     */
    public function getExtraArtists(): array
    {
        $extraartists = [];

        foreach ($this->data['extraartists'] ?? [] as $artist) {
            if (($artist['id'] ?? null) === null || ($artist['name'] ?? null) === null) {
                continue;
            }

            $extraartists[] = [
                'id'   => $artist['id'],
                'name' => $artist['name'],
                'anv'  => $artist['anv'] ?? '',
                'role' => $artist['role'] ?? '',
            ];
        }

        return $extraartists;
    }

    /**
     * @return array<int, array{
     *     id: int,
     *     name: string,
     *     catno: string,
     * }>
     */
    public function getLabels(): array
    {
        $labels = [];

        foreach ($this->data['labels'] ?? [] as $label) {
            if (($label['id'] ?? null) === null || ($label['name'] ?? null) === null) {
                continue;
            }

            $labels[] = [
                'id'    => $label['id'],
                'name'  => $label['name'],
                'catno' => $label['catno'] ?? '',
            ];
        }

        return $labels;
    }

    /**
     * @return array<int, array{
     *     name: string,
     * }>
     */
    public function getGenres(): array
    {
        $genres = [];

        foreach ($this->data['genres'] ?? [] as $genre) {
            $genres[] = [
                'name' => $genre,
            ];
        }

        return $genres;
    }

    /**
     * @return array<int, array{
     *     name: string,
     * }>
     */
    public function getStyles(): array
    {
        $styles = [];

        foreach ($this->data['styles'] ?? [] as $style) {
            $styles[] = [
                'name' => $style,
            ];
        }

        return $styles;
    }

    /**
     * @return array<int, array{
     *     id: int,
     *     name: string,
     *     entity_type: string,
     *     entity_type_name: string,
     *     catno: string,
     * }>
     */
    public function getCompanies(): array
    {
        $companies = [];

        foreach ($this->data['companies'] ?? [] as $company) {
            if (($company['id'] ?? null) === null || ($company['name'] ?? null) === null) {
                continue;
            }

            $companies[] = [
                'id'               => $company['id'],
                'name'             => $company['name'],
                'entity_type'      => $company['entity_type'] ?? '',
                'entity_type_name' => $company['entity_type_name'] ?? '',
                'catno'            => $company['catno'] ?? '',
            ];
        }

        return $companies;
    }

    /**
     * @return array<int, array{
     *     discogs_release_id: int,
     *     position: string,
     *     title: string,
     *     duration: string,
     *     type: string,
     * }>
     */
    public function getTracks(): array
    {
        $tracks = [];

        foreach ($this->data['tracklist'] ?? [] as $track) {
            if (($track['title'] ?? null) === null) {
                continue;
            }

            $tracks[] = [
                'discogs_release_id' => $this->data['id'],
                'position'           => $track['position'] ?? '',
                'title'              => $track['title'],
                'duration'           => $track['duration'] ?? '',
                'type'               => $track['type_'] ?? 'track',
            ];
        }

        return $tracks;
    }

    /**
     * @return array<int, array{
     *     discogs_release_id: int,
     *     name: string,
     *     qty: string,
     *     descriptions: string,
     * }>
     */
    public function getFormats(): array
    {
        $formats = [];

        foreach ($this->data['formats'] ?? [] as $format) {
            if (($format['name'] ?? null) === null) {
                continue;
            }

            $formats[] = [
                'discogs_release_id' => $this->data['id'],
                'name'               => $format['name'],
                'qty'                => $format['qty'] ?? '',
                'descriptions'       => implode(', ', $format['descriptions'] ?? []),
            ];
        }

        return $formats;
    }

    /**
     * @return array<int, array{
     *     discogs_release_id: int,
     *     type: string,
     *     value: string,
     * }>
     */
    public function getIdentifiers(): array
    {
        $identifiers = [];

        foreach ($this->data['identifiers'] ?? [] as $identifier) {
            if (($identifier['type'] ?? null) === null || ($identifier['value'] ?? null) === null) {
                continue;
            }

            $identifiers[] = [
                'discogs_release_id' => $this->data['id'],
                'type'               => $identifier['type'],
                'value'              => $identifier['value'],
            ];
        }

        return $identifiers;
    }

    /**
     * @return array<int, array{
     *     discogs_release_id: int,
     *     title: ?string,
     *     uri: ?string,
     *     duration: ?int,
     * }>
     */
    public function getVideos(): array
    {
        $videos = [];

        foreach ($this->data['videos'] ?? [] as $video) {
            $videos[] = [
                'discogs_release_id' => $this->data['id'],
                'title'              => $video['title'] ?? null,
                'uri'                => $video['uri'] ?? null,
                'duration'           => $video['duration'] ?? null,
            ];
        }

        return $videos;
    }
}
