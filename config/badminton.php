<?php

/** The badminton game served under /badminton/. Every number the game's account features use. */
return [
    // Shared with the match server; reports of finished matches must be signed with it. Empty: reports are refused.
    'server_key' => env('BADMINTON_SERVER_KEY', ''),
    // Level = 1 + floor(xp / xp_per_level).
    'xp_per_level' => 200,
];
