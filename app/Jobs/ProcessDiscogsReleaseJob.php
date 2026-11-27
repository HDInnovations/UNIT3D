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

namespace App\Jobs;

use App\Enums\GlobalRateLimit;
use App\Models\DiscogsArtist;
use App\Models\DiscogsCompany;
use App\Models\DiscogsFormat;
use App\Models\DiscogsGenre;
use App\Models\DiscogsIdentifier;
use App\Models\DiscogsLabel;
use App\Models\DiscogsRelease;
use App\Models\DiscogsStyle;
use App\Models\DiscogsTrack;
use App\Models\DiscogsVideo;
use App\Models\Torrent;
use App\Services\Discogs\Client;
use App\Exceptions\MetaFetchNotFoundException;
use DateTime;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\Middleware\RateLimited;
use Illuminate\Queue\Middleware\Skip;
use Illuminate\Queue\Middleware\WithoutOverlapping;
use Illuminate\Queue\SerializesModels;

class ProcessDiscogsReleaseJob implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    /**
     * ProcessDiscogsReleaseJob constructor.
     */
    public function __construct(public int $id)
    {
    }

    /**
     * Get the middleware the job should pass through.
     *
     * @return array<int, object>
     */
    public function middleware(): array
    {
        return [
            Skip::when(cache()->has("discogs-release-scraper:{$this->id}")),
            new WithoutOverlapping((string) $this->id)->dontRelease()->expireAfter(30),
            new RateLimited(GlobalRateLimit::DISCOGS),
        ];
    }

    /**
     * Determine the time at which the job should timeout.
     */
    public function retryUntil(): DateTime
    {
        return now()->addDay();
    }

    public function handle(): void
    {
        // Release

        $releaseScraper = new Client\Release($this->id);

        if ($releaseScraper->getRelease() === null) {
            return;
        }

        $release = DiscogsRelease::query()->updateOrCreate(['id' => $this->id], $releaseScraper->getRelease());

        // Genres (string-based, use firstOrCreate to get auto-increment IDs)

        $genreIds = [];

        foreach ($releaseScraper->getGenres() as $genreData) {
            $genre = DiscogsGenre::query()->firstOrCreate(['name' => $genreData['name']]);
            $genreIds[] = $genre->id;
        }

        $release->genres()->sync(array_unique($genreIds));

        // Styles (string-based, same pattern)

        $styleIds = [];

        foreach ($releaseScraper->getStyles() as $styleData) {
            $style = DiscogsStyle::query()->firstOrCreate(['name' => $styleData['name']]);
            $styleIds[] = $style->id;
        }

        $release->styles()->sync(array_unique($styleIds));

        // Artists (fetch each from dedicated endpoint, like TMDB does with Person)

        $artists = $releaseScraper->getArtists();
        $artistSync = [];

        foreach ($artists as $artist) {
            if (!cache()->has('discogs-artist-scraper:'.$artist['id'])) {
                try {
                    $artistClient = new Client\Artist($artist['id']);
                    $artistData = $artistClient->getArtist();

                    if ($artistData !== null) {
                        DiscogsArtist::query()->updateOrCreate(
                            ['id' => $artistData['id']],
                            $artistData,
                        );
                    }
                } catch (MetaFetchNotFoundException) {
                    DiscogsArtist::query()->updateOrCreate(
                        ['id' => $artist['id']],
                        [
                            'name' => $artist['name'],
                            'url'  => 'https://www.discogs.com/artist/'.$artist['id'],
                        ],
                    );
                }

                cache()->put('discogs-artist-scraper:'.$artist['id'], true, now()->addHours(8));
            } else {
                DiscogsArtist::query()->firstOrCreate(
                    ['id' => $artist['id']],
                    [
                        'name' => $artist['name'],
                        'url'  => 'https://www.discogs.com/artist/'.$artist['id'],
                    ],
                );
            }

            $artistSync[$artist['id']] = [
                'anv'        => $artist['anv'],
                'join_field' => $artist['join_field'],
                'role'       => $artist['role'],
            ];
        }

        $release->artists()->sync($artistSync);

        // Extra Artists (credits — producers, engineers, etc.)
        // Fetch from dedicated endpoint like main artists

        $extraartists = $releaseScraper->getExtraArtists();
        $extraSync = [];

        foreach ($extraartists as $artist) {
            if (!cache()->has('discogs-artist-scraper:'.$artist['id'])) {
                try {
                    $artistClient = new Client\Artist($artist['id']);
                    $artistData = $artistClient->getArtist();

                    if ($artistData !== null) {
                        DiscogsArtist::query()->updateOrCreate(
                            ['id' => $artistData['id']],
                            $artistData,
                        );
                    }
                } catch (MetaFetchNotFoundException) {
                    DiscogsArtist::query()->updateOrCreate(
                        ['id' => $artist['id']],
                        [
                            'name' => $artist['name'],
                            'url'  => 'https://www.discogs.com/artist/'.$artist['id'],
                        ],
                    );
                }

                cache()->put('discogs-artist-scraper:'.$artist['id'], true, now()->addHours(8));
            } else {
                DiscogsArtist::query()->firstOrCreate(
                    ['id' => $artist['id']],
                    [
                        'name' => $artist['name'],
                        'url'  => 'https://www.discogs.com/artist/'.$artist['id'],
                    ],
                );
            }

            $extraSync[] = [
                'discogs_artist_id'  => $artist['id'],
                'discogs_release_id' => $this->id,
                'anv'                => $artist['anv'],
                'role'               => $artist['role'],
            ];
        }

        // Extra artists use delete+insert (like tmdb_credits) because
        // the same artist can have multiple roles on the same release
        $release->extraartists()->detach();

        foreach ($extraSync as $extra) {
            $release->extraartists()->attach($extra['discogs_artist_id'], [
                'anv'  => $extra['anv'],
                'role' => $extra['role'],
            ]);
        }

        // Labels (fetch each from dedicated endpoint, like TMDB does with Company)

        $labels = $releaseScraper->getLabels();
        $labelSync = [];

        foreach ($labels as $label) {
            if (!cache()->has('discogs-label-scraper:'.$label['id'])) {
                try {
                    $labelClient = new Client\Label($label['id']);
                    $labelData = $labelClient->getLabel();

                    if ($labelData !== null) {
                        DiscogsLabel::query()->updateOrCreate(
                            ['id' => $labelData['id']],
                            $labelData,
                        );
                    }
                } catch (MetaFetchNotFoundException) {
                    DiscogsLabel::query()->updateOrCreate(
                        ['id' => $label['id']],
                        [
                            'name' => $label['name'],
                            'url'  => 'https://www.discogs.com/label/'.$label['id'],
                        ],
                    );
                }

                cache()->put('discogs-label-scraper:'.$label['id'], true, now()->addHours(8));
            } else {
                DiscogsLabel::query()->firstOrCreate(
                    ['id' => $label['id']],
                    [
                        'name' => $label['name'],
                        'url'  => 'https://www.discogs.com/label/'.$label['id'],
                    ],
                );
            }

            $labelSync[$label['id']] = [
                'catno' => $label['catno'],
            ];
        }

        $release->labels()->sync($labelSync);

        // Companies

        $companies = $releaseScraper->getCompanies();
        $companyUpserts = [];
        $companySync = [];

        foreach ($companies as $company) {
            $companyUpserts[] = [
                'id'               => $company['id'],
                'name'             => $company['name'],
                'entity_type_name' => $company['entity_type_name'],
                'url'              => 'https://www.discogs.com/label/'.$company['id'],
            ];

            $companySync[$company['id']] = [
                'catno'            => $company['catno'],
                'entity_type'      => $company['entity_type'],
                'entity_type_name' => $company['entity_type_name'],
            ];
        }

        if ($companyUpserts !== []) {
            DiscogsCompany::query()->upsert($companyUpserts, 'id');
        }

        $release->companies()->sync($companySync);

        // Tracks (child table — delete + insert)

        DiscogsTrack::query()->where('discogs_release_id', '=', $this->id)->delete();
        $tracks = $releaseScraper->getTracks();

        if ($tracks !== []) {
            DiscogsTrack::query()->insert($tracks);
        }

        // Formats (child table — delete + insert)

        DiscogsFormat::query()->where('discogs_release_id', '=', $this->id)->delete();
        $formats = $releaseScraper->getFormats();

        if ($formats !== []) {
            DiscogsFormat::query()->insert($formats);
        }

        // Identifiers (child table — delete + insert)

        DiscogsIdentifier::query()->where('discogs_release_id', '=', $this->id)->delete();
        $identifiers = $releaseScraper->getIdentifiers();

        if ($identifiers !== []) {
            DiscogsIdentifier::query()->insert($identifiers);
        }

        // Videos (child table — delete + insert)

        DiscogsVideo::query()->where('discogs_release_id', '=', $this->id)->delete();
        $videos = $releaseScraper->getVideos();

        if ($videos !== []) {
            DiscogsVideo::query()->insert($videos);
        }

        // Reindex torrents

        Torrent::query()
            ->where('discogs_id', '=', $this->id)
            ->whereRelation('category', 'music_meta', '=', true)
            ->searchable();

        // Discogs caches their api responses, so don't abuse them

        cache()->put("discogs-release-scraper:{$this->id}", now(), 8 * 3600);
    }
}
