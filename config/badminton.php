<?php

/** The badminton game served under /badminton/. Every number the game's account features use. */
return [
    // Shared with the match server; reports of finished matches must be signed with it. Empty: reports are refused.
    'server_key' => env('BADMINTON_SERVER_KEY', ''),
    // Level = 1 + floor(xp / xp_per_level).
    'xp_per_level' => 200,
    // The shared text channel.
    'channel' => [
        // off: nobody. group: the user ids in `members`, and Jbam administrators. open: every signed-in member.
        'mode' => env('BADMINTON_CHANNEL', 'off'),
        'members' => array_map('intval', array_filter(explode(',', (string) env('BADMINTON_CHANNEL_MEMBERS', '')))),
        'max_length' => 300,
        // At most this many messages per sender in any window of this length, like the rooms of the game.
        'count' => 3,
        'window_seconds' => 10,
        // How many of the newest messages, and of the oldest open reports, one answer holds.
        'page' => 50,
    ],
];
