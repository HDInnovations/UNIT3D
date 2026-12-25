<?php

declare(strict_types=1);

namespace App\View\Composers;

use App\Enums\ModerationStatus;
use App\Models\Donation;
use App\Models\Giveaway;
use App\Models\Report;
use App\Models\Scopes\ApprovedScope;
use App\Models\Ticket;
use App\Models\Torrent;
use App\Models\UploadContest;
use Illuminate\View\View;

class TopNavComposer
{
    /**
     * Bind data to the view.
     */
    public function compose(View $view): void
    {
        $user = auth()->user()->load('group');

        $view->with([
            'hasUnreadTicket' => Ticket::query()
                ->when(
                    $user->group->is_modo,
                    fn ($query) => $query
                        ->whereNull('closed_at')
                        ->whereNull('staff_id')
                        ->orWhere(
                            fn ($query) => $query
                                ->where('staff_id', '=', $user->id)
                                ->where('staff_read', '=', false)
                        ),
                    fn ($query) => $query
                        ->where('user_id', '=', $user->id)
                        ->where('user_read', '=', false),
                )
                ->exists(),
            'hasUnreadReport' => Report::query()
                ->when(
                    $user->group->is_modo,
                    fn ($query) => $query
                        ->where(fn ($query) => $query->whereNull('snoozed_until')->orWhere('snoozed_until', '<', now()))
                        ->whereNull('solved_at')
                        ->whereNull('staff_id')
                        ->orWhere(
                            fn ($query) => $query
                                ->where('staff_id', '=', $user->id)
                                ->where('staff_read', '=', false)
                        ),
                    fn ($query) => $query
                        ->where('reporter_id', '=', $user->id)
                        ->where('user_read', '=', false)
                )
                ->exists(),
            'giveaways' => cache()->flexible(
                'top-nav:giveaways',
                [60, 60 * 2],
                fn () => Giveaway::query()->where('active', '=', true)->get(),
            )->loadExists([
                'claimedPrizes' => fn ($query) => $query
                    ->where('created_at', '>', now()->startOfDay())
                    ->where('user_id', '=', $user->id),
            ]),
            'uploadContests' => cache()->flexible(
                'top-nav:upload-contests',
                [60, 60 * 2],
                fn () => UploadContest::query()->where('active', '=', true)->get(),
            ),
            'donationPercentage' => config('donation.is_enabled') ? cache()->flexible(
                'top-nav:donation-percentage',
                [60, 60 * 2],
                function (): int|string {
                    $sum = Donation::query()
                        ->join('donation_packages', 'donations.package_id', '=', 'donation_packages.id')
                        ->where('donations.created_at', '>=', now()->startOfMonth())
                        ->where('donations.status', ModerationStatus::APPROVED)
                        ->sum('donation_packages.cost');

                    return $sum ? min(100, number_format(($sum / config('donation.monthly_goal')) * 100)) : 0;
                },
            ) : 0,
            // Generally sites have more seeders than leechers, so it ends up being faster (by approximately 50%) to compute these stats instead of computing them individually
            'peerCount' => cache()->flexible(
                "users:{$user->id}:peer-count",
                [60, 60 * 2],
                fn () => $user->peers()->where('active', '=', 1)->count(),
            ),
            'leechCount' => cache()->flexible(
                "users:{$user->id}:leech-count",
                [60, 60 * 2],
                fn () => $user->peers()->where('active', '=', 1)->where('seeder', '=', false)->count(),
            ),
            'hasActiveWarning'      => $user->warnings()->where('active', '=', true)->exists(),
            'hasUnmoderatedTorrent' => $user->group->is_torrent_modo && Torrent::query()
                ->withoutGlobalScope(ApprovedScope::class)
                ->where('status', '=', ModerationStatus::PENDING)
                ->exists(),
            'hasUnreadPm'           => $user->participations()->where('read', '=', false)->exists(),
            'hasUnreadNotification' => $user->unreadNotifications()->exists(),
            'uploadCount'           => cache()->flexible(
                "users:{$user->id}:upload-count",
                [60, 60 * 2],
                fn () => $user->torrents()->count(),
            ),
            'downloadCount' => cache()->flexible(
                "users:{$user->id}:download-count",
                [60, 60 * 2],
                fn () => $user->history()->withoutGlobalScopes()->where('actual_downloaded', '>', 0)->count(),
            ),
            'user' => $user,
        ]);
    }
}
