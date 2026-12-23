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

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('peers', function (Blueprint $table): void {
            $table->index(['torrent_id', 'active', 'visible', 'seeder']);
        });

        Schema::table('peers', function (Blueprint $table): void {
            if (Schema::hasIndex('peers', 'peers_torrent_id_foreign')) {
                $table->dropIndex('peers_torrent_id_foreign');
            }
        });

        Schema::table('torrents', function (Blueprint $table): void {
            $table->dropIndex('name');
            $table->dropIndex('torrents_status_index');
            $table->dropIndex('torrents_idx_status_info_hash');
            $table->dropIndex('torrents_sticky_index');
            $table->dropIndex('fk_table1_categories1_idx');
        });

        Schema::table('history', function (Blueprint $table): void {
            $table->dropIndex('history_torrent_id_index');
        });

        Schema::table('password_reset_tokens', function (Blueprint $table): void {
            $table->dropIndex('password_resets_email_index');
        });

        Schema::table('warnings', function (Blueprint $table): void {
            $table->dropIndex('warnings_user_id_foreign');
        });
    }
};
