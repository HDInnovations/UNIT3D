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

namespace App\Http\Controllers;

use App\Bots\IRCAnnounceBot;
use App\Models\Chatroom;
use App\Models\FeaturedTorrent;
use App\Models\FreeleechToken;
use App\Models\Scopes\ApprovedScope;
use App\Models\Torrent;
use App\Models\User;
use App\Notifications\Chatbox\TorrentBump;
use App\Notifications\Chatbox\TorrentDoubleUploadGrant;
use App\Notifications\Chatbox\TorrentDoubleUploadRevoke;
use App\Notifications\Chatbox\TorrentDoubleUploadTemporaryGrant;
use App\Notifications\Chatbox\TorrentFeatureGrant;
use App\Notifications\Chatbox\TorrentFeatureRevoke;
use App\Notifications\Chatbox\TorrentFreeleechGrant;
use App\Notifications\Chatbox\TorrentFreeleechRevoke;
use App\Notifications\Chatbox\TorrentFreeleechTemporaryGrant;
use App\Notifications\Chatbox\TorrentRefundableGrant;
use App\Notifications\Chatbox\TorrentRefundableRevoke;
use App\Services\Unit3dAnnounce;
use Illuminate\Http\Request;

/**
 * @see \Tests\Todo\Feature\Http\Controllers\TorrentControllerTest
 */
class TorrentBuffController extends Controller
{
    /**
     * Bump A Torrent.
     */
    public function bumpTorrent(Request $request, int $id): \Illuminate\Http\RedirectResponse
    {
        $user = $request->user();

        abort_unless($user->group->is_modo || $user->internals()->exists(), 403);
        $torrent = Torrent::query()->withoutGlobalScope(ApprovedScope::class)->findOrFail($id);
        $torrent->bumped_at = now();
        $torrent->save();

        // Announce To Chat
        Chatroom::systemChatroom()->notify(new TorrentBump($torrent, $user));

        // Announce To IRC
        if (config('irc-bot.enabled')) {
            (new IRCAnnounceBot())
                ->to(config('irc-bot.channel'))
                ->say('['.config('app.name').'] User '.$user->username.' has bumped '.$torrent->name.' , it could use more seeds!')
                ->say('[Category: '.$torrent->category->name.'] [Type: '.$torrent->type->name.'] [Size:'.$torrent->getSize().']')
                ->say(\sprintf('[Link: %s]', href_torrent($torrent)));
        }

        return to_route('torrents.show', ['id' => $torrent->id])
            ->with('success', 'Torrent has been bumped to the top successfully!');
    }

    /**
     * Sticky A Torrent.
     */
    public function sticky(Request $request, int $id): \Illuminate\Http\RedirectResponse
    {
        $user = $request->user();

        abort_unless($user->group->is_modo || $user->internals()->exists(), 403);
        $torrent = Torrent::query()->withoutGlobalScope(ApprovedScope::class)->findOrFail($id);
        $torrent->sticky = !$torrent->sticky;
        $torrent->save();

        return to_route('torrents.show', ['id' => $torrent->id])
            ->with('success', 'Torrent sticky status has been adjusted!');
    }

    /**
     * Freeleech A Torrent (1% to 100% Free).
     */
    public function grantFL(Request $request, int $id): \Illuminate\Http\RedirectResponse
    {
        $user = $request->user();

        abort_unless($user->group->is_modo || $user->internals()->exists(), 403);
        $torrent = Torrent::query()->withoutGlobalScope(ApprovedScope::class)->findOrFail($id);

        $request->validate([
            'freeleech' => 'numeric|min:0|max:100',
            'fl_until'  => 'nullable|numeric'
        ]);

        if ($request->integer('freeleech') != 0) {
            if ($request->filled('fl_until')) {
                $torrent->fl_until = now()->addDays($request->integer('fl_until'));
                Chatroom::systemChatroom()->notify(new TorrentFreeleechTemporaryGrant($torrent, $request->integer('freeleech'), $request->integer('fl_until')));
            } else {
                Chatroom::systemChatroom()->notify(new TorrentFreeleechGrant($torrent, $request->integer('freeleech')));
            }
        } elseif ($torrent->free != 0) {
            Chatroom::systemChatroom()->notify(new TorrentFreeleechRevoke($torrent, $torrent->free));
        }

        $torrent->free = $request->integer('freeleech');
        $torrent->save();

        cache()->forget('announce-torrents:by-infohash:'.$torrent->info_hash);

        Unit3dAnnounce::addTorrent($torrent);

        return to_route('torrents.show', ['id' => $torrent->id])
            ->with('success', 'Torrent FL has been adjusted!');
    }

    /**
     * Feature A Torrent.
     */
    public function grantFeatured(Request $request, int $id): \Illuminate\Http\RedirectResponse
    {
        $user = $request->user();

        abort_unless($user->group->is_modo || $user->internals()->exists(), 403);
        $torrent = Torrent::query()->withoutGlobalScope(ApprovedScope::class)->findOrFail($id);

        if ($torrent->featured()->doesntExist()) {
            Unit3dAnnounce::addFeaturedTorrent($torrent->id);

            $featured = new FeaturedTorrent();
            $featured->user_id = $user->id;
            $featured->torrent_id = $torrent->id;
            $featured->save();

            cache()->forget('featured-torrent-ids');

            Chatroom::systemChatroom()->notify(new TorrentFeatureGrant($featured));

            return to_route('torrents.show', ['id' => $torrent->id])
                ->with('success', 'Torrent is now featured!');
        }

        return to_route('torrents.show', ['id' => $torrent->id])
            ->withErrors('Torrent is already featured!');
    }

    /**
     * UnFeature A Torrent.
     */
    public function revokeFeatured(Request $request, int $id): \Illuminate\Http\RedirectResponse
    {
        $user = $request->user();

        abort_unless($user->group->is_modo, 403);

        $featured_torrent = FeaturedTorrent::query()->where('torrent_id', '=', $id)->sole();

        $torrent = Torrent::query()->withoutGlobalScope(ApprovedScope::class)->findOrFail($id);

        Unit3dAnnounce::removeFeaturedTorrent($torrent->id);

        Chatroom::systemChatroom()->notify(new TorrentFeatureRevoke($torrent));

        $featured_torrent->delete();

        cache()->forget('featured-torrent-ids');

        return to_route('torrents.show', ['id' => $torrent->id])
            ->with('success', 'Revoked featured from Torrent!');
    }

    /**
     * Double Upload A Torrent.
     */
    public function grantDoubleUp(Request $request, int $id): \Illuminate\Http\RedirectResponse
    {
        $user = $request->user();

        abort_unless($user->group->is_modo || $user->internals()->exists(), 403);
        $torrent = Torrent::query()->withoutGlobalScope(ApprovedScope::class)->findOrFail($id);

        if (!$torrent->doubleup) {
            $torrent->doubleup = true;
            $du_until = $request->input('du_until');

            if ($du_until !== null) {
                $torrent->du_until = now()->addDays($request->integer('du_until'));
                Chatroom::systemChatroom()->notify(new TorrentDoubleUploadTemporaryGrant($torrent, $request->integer('du_until')));
            } else {
                Chatroom::systemChatroom()->notify(new TorrentDoubleUploadGrant($torrent));
            }
        } else {
            $torrent->doubleup = false;
            Chatroom::systemChatroom()->notify(new TorrentDoubleUploadRevoke($torrent));
        }

        $torrent->save();

        cache()->forget('announce-torrents:by-infohash:'.$torrent->info_hash);

        Unit3dAnnounce::addTorrent($torrent);

        return to_route('torrents.show', ['id' => $torrent->id])
            ->with('success', 'Torrent DoubleUpload has been adjusted!');
    }

    /**
     * Use Freeleech Token On A Torrent.
     */
    public function freeleechToken(Request $request, int $id): \Illuminate\Http\RedirectResponse
    {
        $user = $request->user();
        $torrent = Torrent::query()->withoutGlobalScope(ApprovedScope::class)->findOrFail($id);

        $activeToken = FreeleechToken::query()
            ->where('user_id', '=', $user->id)
            ->where('torrent_id', '=', $torrent->id)
            ->exists();

        if (!$activeToken && User::query()->whereKey($user->id)->where('fl_tokens', '>=', 1)->decrement('fl_tokens') === 1) {
            $freeleechToken = new FreeleechToken();
            $freeleechToken->user_id = $user->id;
            $freeleechToken->torrent_id = $torrent->id;
            $freeleechToken->save();

            Unit3dAnnounce::addFreeleechToken($user->id, $torrent->id);

            cache()->forget('freeleech_token:'.$user->id.':'.$torrent->id);

            $torrent->searchable();

            return to_route('torrents.show', ['id' => $torrent->id])
                ->with('success', 'You have successfully activated a freeleech token for this torrent!');
        }

        return to_route('torrents.show', ['id' => $torrent->id])
            ->withErrors('You don\'t have enough freeleech tokens or already have one activated on this torrent.');
    }

    /**
     * Set Torrents Refundable Status.
     */
    public function setRefundable(Request $request, int $id): \Illuminate\Http\RedirectResponse
    {
        $user = $request->user();
        abort_unless($user->group->is_modo || $user->internals()->exists(), 403);

        $torrent = Torrent::query()->withoutGlobalScope(ApprovedScope::class)->findOrFail($id);

        if (!$torrent->refundable) {
            $torrent->refundable = true;

            Chatroom::systemChatroom()->notify(new TorrentRefundableGrant($torrent));
        } else {
            $torrent->refundable = false;

            Chatroom::systemChatroom()->notify(new TorrentRefundableRevoke($torrent));
        }

        $torrent->save();

        return to_route('torrents.show', ['id' => $torrent->id])
            ->with('success', 'Torrent\'s Refundable Status Has Been Adjusted!');
    }
}
