<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema; 
use Carbon\Carbon;

class LinkTypesSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        Schema::disableForeignKeyConstraints();

        DB::table('link_types')->truncate();

        Schema::enableForeignKeyConstraints();

        $now = Carbon::now();

        $links = [
            // --- Social Links ---
            ['category' => 'Social Links', 'display' => 'LinkedIn', 'icon'     => 'social-icons/linkedin.svg', 'base_url' => 'https://linkedin.com/in/'],
            ['category' => 'Social Links', 'display' => 'WhatsApp', 'icon'     => 'social-icons/whatsapp-icon.svg', 'base_url' => 'https://wa.me/'],
            ['category' => 'Social Links', 'display' => 'Instagram','icon'     => 'social-icons/instagram-icon.svg', 'base_url' => 'https://instagram.com/'],
            ['category' => 'Social Links', 'display' => 'Facebook', 'icon'     => 'social-icons/facebook-icon.svg', 'base_url' => 'https://facebook.com/'],
            ['category' => 'Social Links', 'display' => 'MS Teams', 'icon'     => 'social-icons/microsoft-teams.svg', 'base_url' => 'https://teams.microsoft.com/l/chat/0/0?users='],
            ['category' => 'Social Links', 'display' => 'X (Twitter)', 'icon'  => 'social-icons/x.svg', 'base_url' => 'https://x.com/'],
            ['category' => 'Social Links', 'display' => 'Website', 'icon'      => 'social-icons/.svg', 'base_url' => ''],
            ['category' => 'Social Links', 'display' => 'PDF Document', 'icon' => 'social-icons/pdf.svg', 'base_url' => ''],
            ['category' => 'Social Links', 'display' => 'Image Gallery', 'icon'=> 'social-icons/pic.svg', 'base_url' => ''],
            ['category' => 'Social Links', 'display' => 'Video Link', 'icon'   => 'social-icons/video-call.svg', 'base_url' => ''],

            // --- Payment & Banking ---
            ['category' => 'Finance', 'display' => 'IBAN',   'icon' => 'social-icons/bank.svg', 'base_url' => ''],
            ['category' => 'Finance', 'display' => 'PayPal', 'icon' => 'social-icons/paypal.svg', 'base_url' => 'https://paypal.me/'],

            // --- Visual Media ---
            ['category' => 'Visual Media', 'display' => 'YouTube', 'icon' => 'social-icons/youtube.svg', 'base_url' => 'https://youtube.com/'],
            ['category' => 'Visual Media', 'display' => 'TikTok', 'icon'  => 'social-icons/tiktok-icon-light.svg', 'base_url' => 'https://tiktok.com/@'],
            ['category' => 'Visual Media', 'display' => 'Snapchat', 'icon'=> 'social-icons/snapchat.svg', 'base_url' => 'https://snapchat.com/add/'],

            // --- Messaging ---
            ['category' => 'Messaging', 'display' => 'Telegram', 'icon' => 'social-icons/telegram.svg', 'base_url' => 'https://t.me/'],
            ['category' => 'Messaging', 'display' => 'Reddit', 'icon'   => 'social-icons/reddit.svg', 'base_url' => 'https://reddit.com/user/'],
            ['category' => 'Messaging', 'display' => 'Discord', 'icon'  => 'social-icons/discord.svg', 'base_url' => 'https://discord.gg/'],

            // --- Portfolios ---
            ['category' => 'Portfolios', 'display' => 'Google Drive', 'icon' => 'social-icons/drive.svg', 'base_url' => ''],
            ['category' => 'Portfolios', 'display' => 'Dropbox', 'icon'      => 'social-icons/dropbox.svg', 'base_url' => ''],
            ['category' => 'Portfolios', 'display' => 'Behance', 'icon'      => 'social-icons/behance.svg', 'base_url' => 'https://behance.net/'],
            ['category' => 'Portfolios', 'display' => 'Dribbble', 'icon'     => 'social-icons/dribbble.svg', 'base_url' => 'https://dribbble.com/'],

            // --- Dev & Code ---
            ['category' => 'Dev & Code', 'display' => 'GitHub', 'icon'   => 'social-icons/github.svg', 'base_url' => 'https://github.com/'],
            ['category' => 'Dev & Code', 'display' => 'GitLab', 'icon'   => 'social-icons/gitlab.svg', 'base_url' => 'https://gitlab.com/'],
            ['category' => 'Dev & Code', 'display' => 'Medium', 'icon'   => 'social-icons/medium.svg', 'base_url' => 'https://medium.com/@'],
            ['category' => 'Dev & Code', 'display' => 'Substack', 'icon' => 'social-icons/substack.svg', 'base_url' => 'https://substack.com/@'],

            // --- Audio & Live ---
            ['category' => 'Audio & Live', 'display' => 'Spotify', 'icon'        => 'social-icons/spotify.svg', 'base_url' => 'https://open.spotify.com/user/'],
            ['category' => 'Audio & Live', 'display' => 'Apple Podcasts', 'icon' => 'social-icons/podcasts.svg', 'base_url' => ''],
            ['category' => 'Audio & Live', 'display' => 'Clubhouse', 'icon'      => 'social-icons/clubhouse-icon.svg', 'base_url' => 'https://clubhouse.com/@'],
            ['category' => 'Audio & Live', 'display' => 'Twitch', 'icon'         => 'social-icons/twitch.svg', 'base_url' => 'https://twitch.tv/'],
            ['category' => 'Audio & Live', 'display' => 'Zoom', 'icon'           => 'social-icons/zoom.svg', 'base_url' => ''],
            ['category' => 'Audio & Live', 'display' => 'Google Meet', 'icon'    => 'social-icons/google-meet.svg', 'base_url' => ''],

            // --- Aggregation ---
            ['category' => 'Aggregation', 'display' => 'Linktree', 'icon' => 'social-icons/linktree.svg', 'base_url' => 'https://linktr.ee/'],
            // ['category' => 'Aggregation', 'display' => 'Bio.site', 'icon' => 'social-icons/.svg', 'base_url' => 'https://bio.site/'],

            // --- Learning ---
            ['category' => 'Learning', 'display' => 'Coursera', 'icon'   => 'social-icons/coursera-icon.svg', 'base_url' => ''],
            ['category' => 'Learning', 'display' => 'Udemy', 'icon'      => 'social-icons/udemy.svg', 'base_url' => 'https://udemy.com/user/'],
            // ['category' => 'Learning', 'display' => 'Skillshare', 'icon' => 'social-icons/.svg', 'base_url' => 'https://skillshare.com/profile/'],
            // ['category' => 'Learning', 'display' => 'SlideShare', 'icon' => 'social-icons/.svg', 'base_url' => 'https://slideshare.net/'],

            // --- Blogging ---
            ['category' => 'Blogging', 'display' => 'WordPress', 'icon' => 'social-icons/wordpress.svg', 'base_url' => ''],
            ['category' => 'Blogging', 'display' => 'Blogger', 'icon'   => 'social-icons/blogger.svg', 'base_url' => ''],
            ['category' => 'Blogging', 'display' => 'Carrd', 'icon'     => 'social-icons/carrd.svg', 'base_url' => 'https://carrd.co/'],
            ['category' => 'Blogging', 'display' => 'Notion', 'icon'    => 'social-icons/notion.svg', 'base_url' => ''],
            
            // --- Other ---
            ['category' => 'Other', 'display' => 'Custom Link', 'icon' => 'social-icons/link.svg', 'base_url' => null],
        ];

        $dataWithTimestamps = array_map(function ($link) use ($now) {
            return array_merge($link, [
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }, $links);

        DB::table('link_types')->insert($dataWithTimestamps);
    }
}