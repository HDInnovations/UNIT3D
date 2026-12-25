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

use App\Http\Requests\StoreRequestFillRequest;
use App\Models\Torrent;
use App\Models\TorrentRequest;
use App\Notifications\NewRequestFill;
use App\Notifications\NewRequestFillReject;
use Illuminate\Http\Request;

/**
 * @see \Tests\Todo\Feature\Http\Controllers\RequestControllerTest
 */
class RequestFillController extends Controller
{
    /**
     * Fill A Torrent Request.
     */
    public function store(StoreRequestFillRequest $request, TorrentRequest $torrentRequest): \Illuminate\Http\RedirectResponse
    {
        if (Torrent::query()->whereKey($request->torrentId)->doesntExist()) {
            return to_route('requests.show', ['torrentRequest' => $torrentRequest])
                ->withErrors("Submitted torrent link not found or not yet approved.");
        }

        $filled = TorrentRequest::query()
            ->whereKey($torrentRequest->id)
            ->whereNull('filled_by')
            ->whereNull('approved_when')
            ->where(fn ($query) => $query->whereDoesntHave('claim')->orWhereRelation('claim', 'user_id', '=', $request->filledBy))
            ->update([
                ...$request->toArray(),
                'filled_when' => now(),
            ]);

        if ($filled === 0) {
            return to_route('requests.show', ['torrentRequest' => $torrentRequest])
                ->withErrors('This request has already been filled or is claimed by another user.');
        }

        $torrentRequest->refresh();

        // Send Private Message
        $requester = $torrentRequest->user;

        $requester->notify(new NewRequestFill($torrentRequest));

        return to_route('requests.show', ['torrentRequest' => $torrentRequest])
            ->with('success', trans('request.pending-approval'));
    }

    /**
     * Reject A Torrent Request Fill.
     */
    public function destroy(Request $request, TorrentRequest $torrentRequest): \Illuminate\Http\RedirectResponse
    {
        abort_unless($request->user()->id === $torrentRequest->user_id || $request->user()->group->is_modo, 403);

        $filler = $torrentRequest->filler;
        $requester = $torrentRequest->user;
        $approver = $request->user();

        $torrentRequest->update([
            'filled_by'   => null,
            'filled_when' => null,
            'torrent_id'  => null,
        ]);

        $filler->notify(new NewRequestFillReject('torrent', $approver->is($requester) ? ($torrentRequest->anon ? 'Anonymous' : $requester->username) : $approver->username, $torrentRequest));

        return to_route('requests.show', ['torrentRequest' => $torrentRequest])
            ->with('success', trans('request.request-reset'));
    }
}
