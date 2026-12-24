<?php

/** Coins, items, quests and events of the badminton game. Coins are play money: nothing here can be bought with real money. */
return [
    // Coins of a new wallet, as many as a guest starts with.
    'opening_coins' => 2450,

    // What one finished online match pays. The player who left or timed out gets nothing, and neither does
    // anybody when such a match was shorter than `min_seconds`, so nobody earns by quitting at once.
    'match' => ['xp' => 50, 'coins' => 20, 'min_seconds' => 60],

    'catalogue' => [
        // Raise it with every change below; each purchase notes the version it was made under.
        'version' => 1,
        // A price of 0 means everybody has it. `retired`: no longer sold or worn; keep the line, the ledger names it.
        'items' => [
            'racket-a' => ['slot' => 'racket', 'price' => 0],
            'racket-b' => ['slot' => 'racket', 'price' => 0],
            'racket-c' => ['slot' => 'racket', 'price' => 1200],
            'racket-d' => ['slot' => 'racket', 'price' => 1400],
            'shoes-a' => ['slot' => 'shoes', 'price' => 0],
            'shoes-b' => ['slot' => 'shoes', 'price' => 0],
            'shoes-c' => ['slot' => 'shoes', 'price' => 900],
            'pants-a' => ['slot' => 'pants', 'price' => 0],
            'pants-b' => ['slot' => 'pants', 'price' => 0],
            'pants-c' => ['slot' => 'pants', 'price' => 600],
            'shirt-a' => ['slot' => 'shirt', 'price' => 0],
            'shirt-b' => ['slot' => 'shirt', 'price' => 0],
            'shirt-c' => ['slot' => 'shirt', 'price' => 850],
            'shirt-preview' => ['slot' => 'shirt', 'price' => 850],
            'wristband-a' => ['slot' => 'wristband', 'price' => 300],
            'headband-a' => ['slot' => 'headband', 'price' => 400],
            'socks-a' => ['slot' => 'socks', 'price' => 350],
            'trail-a' => ['slot' => 'trail', 'price' => 900],
        ],
        // Slots that are never empty. Any other slot may be.
        'defaults' => ['racket' => 'racket-a', 'shoes' => 'shoes-a', 'pants' => 'pants-a', 'shirt' => 'shirt-a'],
    ],

    // Online wins since 00:00 UTC (daily) or Monday 00:00 UTC (weekly). An unclaimed reward ends with its day or week.
    'quests' => [
        'daily' => ['wins' => 1, 'coins' => 30],
        'weekly' => ['wins' => 3, 'coins' => 100],
    ],

    // ['id' => 'tet-2027', 'title' => '…', 'text' => '…', 'opens_at' => '2027-02-06T02:00:00Z', 'closes_at' => '2027-02-06T14:00:00Z']
    // Open from `opens_at` until just before `closes_at`. An id is never used again.
    'events' => [],
];
