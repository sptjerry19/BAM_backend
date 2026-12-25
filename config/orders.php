<?php

return [
    // How long an order keeps its goods without being confirmed. Then it is cancelled and the goods are for sale again.
    'hold_hours' => max(1, (int) env('ORDER_HOLD_HOURS', 24)),

    // Limits of one order: pieces of one product, and different products. The web's cart uses the same number of pieces.
    'max_quantity' => max(1, (int) env('ORDER_MAX_QUANTITY', 10)),
    'max_products' => max(1, (int) env('ORDER_MAX_PRODUCTS', 20)),
];
