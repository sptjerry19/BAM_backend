<?php

namespace App\Services\Badminton;

/** What the game sells and what may be worn, from config/badminton_economy.php. */
class Catalogue
{
    public function version(): int
    {
        return (int) config('badminton_economy.catalogue.version');
    }

    /** @return array<string, int> Price of every item that can be bought now. */
    public function prices(): array
    {
        return array_map(fn (array $item) => $item['price'], array_filter($this->items(), fn (array $item) => $item['price'] > 0 && empty($item['retired'])));
    }

    /**
     * Keep what the member may wear. A slot that is never empty falls back to its default, any other one is left out.
     *
     * @param  array<mixed>  $outfit  Untrusted: slot => item id.
     * @param  list<string>  $owned
     * @return array{0: array<string, string>, 1: list<string>} The outfit, and the slots that were changed.
     */
    public function repair(array $outfit, array $owned): array
    {
        $items = $this->items();
        $defaults = config('badminton_economy.catalogue.defaults');
        $kept = $repaired = [];
        foreach (array_keys($defaults + array_column($items, null, 'slot')) as $slot) {
            $id = $outfit[$slot] ?? null;
            $item = is_string($id) ? $items[$id] ?? null : null;
            if ($item && $item['slot'] === $slot && empty($item['retired']) && ($item['price'] === 0 || in_array($id, $owned, true))) {
                $kept[$slot] = $id;

                continue;
            }
            if (isset($defaults[$slot])) {
                $kept[$slot] = $defaults[$slot];
            }
            if ($id !== null || isset($defaults[$slot])) {
                $repaired[] = $slot;
            }
        }

        return [$kept, $repaired];
    }

    /** @return array<string, array{slot: string, price: int, retired?: bool}> */
    private function items(): array
    {
        return config('badminton_economy.catalogue.items');
    }
}
