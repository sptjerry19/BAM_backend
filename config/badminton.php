<?php

/** The badminton game served under /badminton/. Every number the game's account features use. */
return [
    // Shared with the match server; reports of finished matches must be signed with it. Empty: reports are refused.
    'server_key' => env('BADMINTON_SERVER_KEY', ''),
    // Level = 1 + floor(xp / xp_per_level).
    'xp_per_level' => 200,
    // Pictures a member can choose: the characters of the game's roster.
    'avatars' => ['kai', 'mai', 'jerry', 'bona'],
    // Shortest and longest name in the game, which is Jbam's username.
    'name_length' => [3, 20],
    // An open game page reports every `beat_seconds`; without a report for `online_seconds` its member is offline.
    // Browsers let a page in the background report only once a minute, so keep `online_seconds` above 60.
    'presence' => [
        'beat_seconds' => (int) env('BADMINTON_PRESENCE_BEAT_SECONDS', 30),
        'online_seconds' => (int) env('BADMINTON_PRESENCE_ONLINE_SECONDS', 90),
    ],
];
