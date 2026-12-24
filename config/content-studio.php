<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Feature flags (fail closed: everything is off by default)
    |--------------------------------------------------------------------------
    */
    'enabled' => (bool) env('CONTENT_STUDIO_ENABLED', false),
    'autopublish_enabled' => (bool) env('CONTENT_AUTOPUBLISH_ENABLED', false),

    // Emergency kill switch from the environment. The admin API can also pause
    // automation at runtime (content_settings.automation_paused).
    'automation_paused' => (bool) env('CONTENT_AUTOMATION_PAUSED', false),

    /*
    |--------------------------------------------------------------------------
    | Scheduler scope
    |--------------------------------------------------------------------------
    | all     - social:* and content:* (default, keeps existing behaviour)
    | content - only content:* (used by the content-scheduler container so it
    |           does not switch on the social:* schedule that is currently off)
    | social  - only social:*
    */
    'schedule_scope' => env('CONTENT_SCHEDULE_SCOPE', 'all'),

    'timezone' => 'Asia/Ho_Chi_Minh',

    'channel' => [
        'platform' => 'tiktok',
        'handle' => env('CONTENT_CHANNEL_HANDLE', 'jerrybadminton'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Queues
    |--------------------------------------------------------------------------
    | `media` uses its own connection (config/queue.php) with a longer
    | retry_after so that long video jobs are not handed out twice.
    */
    'queues' => [
        'connection' => 'redis',
        'default' => 'content',
        'media_connection' => 'redis-media',
        'media' => 'content-media',
    ],

    /*
    |--------------------------------------------------------------------------
    | Pipeline steps
    |--------------------------------------------------------------------------
    */
    'steps' => [
        'max_attempts' => 3,
        'lease_seconds' => 300,
        // Added on top of a job timeout when computing a lease.
        'lease_grace_seconds' => 60,
    ],

    'recover' => [
        // An unfinished run that has been idle this long gets its next job re-sent.
        'stale_after_minutes' => 10,

        // Disks a step may name in input_json.expected_output (see StepOutputProbe).
        'probe_disks' => ['s3', 'local', 'public'],
    ],

    /*
    |--------------------------------------------------------------------------
    | Daily content mix (docs: plan §2.1). The planner never pads to reach a quota.
    |--------------------------------------------------------------------------
    | max = upper bound per plan date. A slot that cannot be produced with good
    | quality is reported as a shortfall, not filled with weak content.
    */
    'slots' => [
        'news' => ['max' => 1, 'publish_at' => '11:30'],
        'equipment' => ['max' => 1, 'publish_at' => '12:30'],
        'tutorial' => ['max' => 1, 'publish_at' => '17:30'],
        'meme' => ['max' => 1, 'publish_at' => '20:30'],
    ],

    /*
    |--------------------------------------------------------------------------
    | OpenAI (Responses API). Fail closed: disabled until explicitly enabled AND a key exists.
    |--------------------------------------------------------------------------
    */
    'ai' => [
        'enabled' => (bool) env('CONTENT_AI_ENABLED', false),
        // Model ids are NOT hard-coded in code; verify them in your OpenAI project.
        'models' => [
            'planner' => env('OPENAI_MODEL_PLANNER', 'gpt-6-luna'),
            'editor' => env('OPENAI_MODEL_EDITOR', 'gpt-6.1-sol'),
            // Media roles. Empty = not configured (nothing calls them yet; image/video generation is a later phase).
            'image' => env('OPENAI_MODEL_IMAGE') ?: null,
            'video' => env('OPENAI_MODEL_VIDEO') ?: null,
        ],
        'timeout_seconds' => (int) env('OPENAI_HTTP_TIMEOUT_SEC', 90),
        'max_output_tokens' => (int) env('CONTENT_AI_MAX_OUTPUT_TOKENS', 4000),
        'max_calls_per_run' => (int) env('CONTENT_AI_MAX_CALLS_PER_RUN', 12),
        'max_retries' => 2,

        // Application-side budget (OpenAI Platform limits are separate and still needed).
        'daily_budget_usd' => (float) env('CONTENT_AI_DAILY_BUDGET_USD', 0.50),
        // Used when prices are unknown, so the guard never silently becomes a no-op.
        'daily_token_budget' => (int) env('CONTENT_AI_DAILY_TOKEN_BUDGET', 300000),
        // USD per 1M tokens. Leave null until you have checked current pricing.
        'pricing' => [
            // An EMPTY value (`OPENAI_PRICE_INPUT_PER_MTOK=`) means "not set", never "0 dollars".
            'input_per_mtok' => ($p = env('OPENAI_PRICE_INPUT_PER_MTOK')) === null || $p === '' ? null : (float) $p,
            'output_per_mtok' => ($p = env('OPENAI_PRICE_OUTPUT_PER_MTOK')) === null || $p === '' ? null : (float) $p,
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Editorial limits enforced in code (Structured Outputs only checks the shape)
    |--------------------------------------------------------------------------
    */
    'editorial' => [
        'title_max' => 100,
        'hook_max' => 120,
        'caption_max' => 2200,
        'hashtags_min' => 3,
        'hashtags_max' => 5,
        'hashtag_max_length' => 30,
        'slides_min' => 4,
        'slides_max' => 6,
        'slide_heading_max' => 60,
        'slide_body_max' => 220,
        // Similarity (0..1 token overlap) above which a title counts as a repeat.
        'duplicate_similarity' => 0.8,
        'duplicate_window_days' => 30,
        // Claims the skill forbids without evidence (matched case-insensitively, accent-insensitive).
        'forbidden_phrases' => [
            'đã test', 'mình đã dùng', 'mình đã thử', 'tôi đã dùng', 'tốt nhất', 'số 1', 'số một',
            'chắc chắn viral', 'chắc chắn thắng', 'cam kết', '100%', 'hàng đầu thế giới',
            'chữa', 'điều trị', 'hết đau', 'ngừa chấn thương',
        ],
        // Only legitimate for news built on a verified source.
        'news_only_phrases' => ['breaking', 'tin nóng', 'vừa xác nhận'],
        // Set CONTENT_DISCLOSURE_REQUIRED=true when posts carry affiliate / own-brand promotion.
        'disclosure_required' => (bool) env('CONTENT_DISCLOSURE_REQUIRED', false),
        'disclosure_text' => env('CONTENT_DISCLOSURE_TEXT', '#quangcao'),
        // Topics the planner may rotate through when no verified source drives the slot.
        'equipment_topics' => [
            'Vợt 3U hay 4U: chọn theo lực tay và trình độ',
            'Cách đọc thông số vợt cầu lông (trọng lượng, điểm cân bằng, độ cứng)',
            'Điểm cân bằng nặng đầu hay nhẹ đầu: khác nhau thế nào khi chơi',
            'Lỗi hay gặp khi chọn vợt đầu tiên',
            'Chọn vợt theo ngân sách: nên ưu tiên điều gì',
            'Độ cứng thân vợt: người mới nên chọn thế nào',
        ],
        'tutorial_topics' => [
            'Smash: 3 lỗi phổ biến làm mất lực',
            'Backhand clear cho người mới',
            'Bước chân (footwork) về vị trí giữa sân',
            'Đánh đôi: quy tắc xoay vị trí cơ bản',
            'Cầm vợt đúng cách và chuyển cầm vợt',
            'Phát cầu thấp: sai lầm thường gặp',
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | News discovery. Only feeds listed here are ever fetched (allow-list).
    |--------------------------------------------------------------------------
    | Checked on 2026-11-07: bwfbadminton.com answers 403 and its /feed/ is an empty
    | "fansite" feed, so there is NO official BWF feed here. Add feeds you are
    | allowed to use. trust: official | press.
    */
    'news' => [
        'feeds' => [
            ['name' => 'Badminton Asia', 'url' => 'https://www.badmintonasia.org/feed/', 'trust' => 'official'],
        ],
        'recent_days' => (int) env('CONTENT_NEWS_RECENT_DAYS', 7),
        // Items older than this are not even stored (a feed backlog is not news).
        'retention_days' => 30,
        'min_summary_chars' => 80,
        'max_items_per_feed' => 20,
        'fetch' => [
            'timeout_seconds' => 15,
            'max_bytes' => 2 * 1024 * 1024,
            'max_redirects' => 3,
            'user_agent' => 'JBAM-ContentStudio/1.0 (+https://jbam.id.vn)',
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Equipment
    |--------------------------------------------------------------------------
    | products.price / stock come from a retailer import and age quickly: a price is
    | shown only when it is younger than price_max_age_days. Specs come only from the
    | product's own data or the manufacturer page linked to it (SpecMatcher, only
    | unambiguous name matches); the planner may not invent any.
    */
    /*
    |--------------------------------------------------------------------------
    | Racket specs from manufacturers' own sites (content:import-specs)
    |--------------------------------------------------------------------------
    | Checked 08/11/2026: both robots.txt files allow product pages. Li-Ning (en.lining.com)
    | answers with a Cloudflare challenge, which we do not work around, so it is not listed.
    */
    'specs' => [
        'delay_seconds' => 3,
        'brands' => [
            'yonex' => [
                'host' => 'www.yonex.com',
                'sitemaps' => ['https://www.yonex.com/sitemap.xml'],
                // product pages are one path segment, e.g. /astrox-99-pro-ax99-p
                'path_pattern' => '#^/[a-z0-9-]+$#',
            ],
            'victor' => [
                'host' => 'www.victorsport.com',
                'sitemaps' => ['https://www.victorsport.com/sitemap_products.xml'],
                'path_pattern' => '#^/product/#',
            ],
        ],
    ],

    'equipment' => [
        'price_max_age_days' => 7,
        // Facts (weight, balance, flex, length, material) required before a slide may talk about one product.
        'min_facts_for_product_mode' => 3,
    ],

    /*
    |--------------------------------------------------------------------------
    | Carousel rendering
    |--------------------------------------------------------------------------
    */
    'render' => [
        // gd (runs in content-queue, no extra image) | playwright (content-media container)
        'driver' => env('CONTENT_RENDER_DRIVER', 'gd'),
        'width' => 1080,
        'height' => 1920,
        'fonts' => [
            'regular' => resource_path('fonts/BeVietnamPro-Regular.ttf'),
            'bold' => resource_path('fonts/BeVietnamPro-Bold.ttf'),
        ],
        'python' => env('CONTENT_MEDIA_PYTHON', 'python3'),
        'script' => env('CONTENT_MEDIA_RENDER_SCRIPT', base_path('content-media/render_carousel.py')),
        'timeout_seconds' => 300,
    ],

    /*
    |--------------------------------------------------------------------------
    | Source videos ("reup" store, phase 3)
    |--------------------------------------------------------------------------
    | Only two ways in: a file the rights holder gave us (content:ingest-video), or a
    | public https link that serves the video file itself. Platform pages are never
    | scraped: there is no permitted download method for them here. Nothing from this
    | store is published without rights evidence (RightsGate).
    */
    'reup' => [
        'max_bytes' => (int) env('CONTENT_REUP_MAX_BYTES', 500 * 1024 * 1024),
        'max_duration_seconds' => 600,
        'sources_per_run' => (int) env('CONTENT_REUP_SOURCES_PER_RUN', 3),
        // files of sources that never got publishing rights are deleted after this; metadata stays
        'retention_days' => (int) env('CONTENT_REUP_RETENTION_DAYS', 30),
        'download_timeout_seconds' => 600,
        // the channel promotes products, so a licence that excludes commercial use is not enough
        'require_commercial' => (bool) env('CONTENT_REUP_REQUIRE_COMMERCIAL', true),
        // pages of these platforms are recorded as download_blocked without being fetched
        'platform_hosts' => ['tiktok.com', 'douyin.com', 'youtube.com', 'youtu.be', 'bilibili.com', 'facebook.com', 'instagram.com'],
    ],

    /*
    |--------------------------------------------------------------------------
    | Video production (queue content-media; translation runs on queue content)
    |--------------------------------------------------------------------------
    */
    'video' => [
        'ffmpeg' => env('CONTENT_FFMPEG', 'ffmpeg'),
        'ffprobe' => env('CONTENT_FFPROBE', 'ffprobe'),
        'python' => env('CONTENT_MEDIA_PYTHON', 'python3'),
        'width' => 1080,
        'height' => 1920,
        'fps' => 30,
        'threads' => (int) env('CONTENT_FFMPEG_THREADS', 4),
        'max_clip_seconds' => (int) env('CONTENT_VIDEO_MAX_CLIP_SECONDS', 180),
        'render_timeout_seconds' => 1500,
        // volume of the source's own audio under the voice-over, when the licence covers it
        'original_audio_volume' => 0.15,
        'whisper' => [
            'script' => base_path('content-media/transcribe.py'),
            // benchmark on the laptop before raising this (content:benchmark-video)
            'model' => env('CONTENT_WHISPER_MODEL', 'small'),
            'compute_type' => env('CONTENT_WHISPER_COMPUTE', 'int8'),
            'timeout_seconds' => 1500,
            // above this "probably not speech" score a segment is dropped
            'max_no_speech_prob' => 0.6,
            // below this average log probability the transcript is flagged for review
            'min_avg_logprob' => -1.0,
        ],
        'tts' => [
            'script' => base_path('content-media/tts.py'),
            // edge-tts (Microsoft online voices): chosen by the channel owner on 26/11/2026
            'voice' => env('CONTENT_TTS_VOICE', 'vi-VN-HoaiMyNeural'),
            // a line is sped up at most this much to fit its slot; beyond that it is flagged
            'max_speedup' => 1.25,
            'timeout_seconds' => 600,
        ],
        'subtitle' => [
            'font' => 'Be Vietnam Pro',
            'font_dir' => resource_path('fonts'),
            'size' => 62,
            // keep clear of TikTok's own buttons and caption area
            'margin_side' => 110,
            'margin_bottom' => 440,
            'chars_per_line' => 28,
            'max_lines' => 2,
        ],
        'script_limits' => ['segments_max' => 120, 'segment_chars_max' => 220],
        // one OpenAI request for a whole script; three tries must fit in TranslateVideo's timeout
        'script_timeout_seconds' => 150,
    ],

    /*
    |--------------------------------------------------------------------------
    | Publishing to TikTok (Content Posting API, Direct Post), phase 4
    |--------------------------------------------------------------------------
    | Contract read from developers.tiktok.com on 27/11/2026. TikTok has no "post
    | later" parameter: we keep the time and send when it is due. Its guidelines
    | require the creator's express consent for every post, so there is no
    | automatic publishing. Off until enabled AND fully configured.
    */
    'tiktok' => [
        'enabled' => (bool) env('CONTENT_TIKTOK_ENABLED', false),
        'api_base' => 'https://open.tiktokapis.com',
        'authorize_url' => 'https://www.tiktok.com/v2/auth/authorize/',
        // must equal a redirect URI registered in Login Kit
        'redirect_uri' => env('TIKTOK_REDIRECT_URI'),
        // only ask for scopes the app was approved for; video.list and user.info.stats add metrics
        'scopes' => array_values(array_filter(array_map('trim', explode(',', (string) env('TIKTOK_SCOPES', 'user.info.basic,video.publish'))))),
        // public https origin whose /api/content-media/ prefix is verified in "URL properties"
        'media_base_url' => env('TIKTOK_MEDIA_BASE_URL'),
        // where the browser is sent after authorising (the admin page)
        'return_url' => env('TIKTOK_RETURN_URL', '/admin/content-studio'),
        'timeout_seconds' => 30,
    ],

    'publish' => [
        // a post later than this (machine was off, automation paused) is not sent, never back-dated
        'max_delay_minutes' => 120,
        'max_schedule_days' => 30,
        // TikTok may take an hour to pull the files
        'media_url_ttl_minutes' => 130,
        'stuck_sending_minutes' => 15,
        'processing_timeout_hours' => 24,
        // how long to keep asking for the public post id (moderation can take hours)
        'post_id_wait_hours' => 48,
        'max_attempts' => 5,
    ],

    'analytics' => [
        'sync_days' => 30,
        // below this many posts a comparison between groups says nothing
        'min_sample' => 5,
    ],

    // the skill's daily delivery contract ("3 + 3"), reported as target / actual / missing
    'report' => ['target_originals' => 3, 'target_downloads' => 3],

    'storage' => [
        // Where generated slides / manifests / export packages are written.
        // `?:` so an empty CONTENT_STORAGE_DISK= falls back instead of naming a disk called ""
        'disk' => env('CONTENT_STORAGE_DISK') ?: env('FILESYSTEM_DISK', 'local'),
        'prefix' => 'content-studio',
    ],
];
