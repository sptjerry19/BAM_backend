<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ProductCatalogFilterTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['database.default' => 'catalog_test', 'database.connections.catalog_test' => ['driver' => 'sqlite', 'database' => ':memory:', 'prefix' => ''], 'cache.default' => 'array', 'scout.driver' => 'null']);
        foreach (['2024_01_01_000002_create_products_table', '2026_08_03_000005_add_images_to_products_table', '2026_08_09_145514_add_column_sold_to_products_table'] as $migration) {
            (require database_path('migrations/'.$migration.'.php'))->up();
        }
        foreach ([
            ['Budget Yonex', 'racket', 100, null, false, 90],
            ['Mid Yonex', 'racket', 200, 300, true, 10],
            ['Premium Yonex', 'racket', 300, 300, false, 40],
            ['Shoes Yonex', 'shoes', 200, 400, true, 120],
            ['Free item', 'racket', 0, null, false, 0],
        ] as [$name, $category, $price, $original, $featured, $sold]) {
            DB::table('products')->insert(['name' => $name, 'brand' => 'Yonex', 'category' => $category, 'price' => $price, 'original_price' => $original, 'featured' => $featured, 'sold_count' => $sold]);
        }
    }

    private function names(string $query): array
    {
        return array_column($this->getJson('/api/products?'.$query)->assertOk()->json('data'), 'name');
    }

    public function test_price_bounds_are_optional_and_inclusive(): void
    {
        $this->assertSame(['Shoes Yonex', 'Premium Yonex', 'Mid Yonex'], $this->names('min_price=200'));
        $this->assertSame(['Free item', 'Budget Yonex'], $this->names('max_price=100'));
        $this->assertSame(['Shoes Yonex', 'Mid Yonex'], $this->names('min_price=200&max_price=200'));
        $this->assertSame(['Free item'], $this->names('max_price=0'));
        $this->assertSame([], $this->names('min_price=301'));
    }

    public function test_filtered_counts_do_not_reuse_unfiltered_cache(): void
    {
        $this->getJson('/api/products?category=racket')->assertOk()->assertJsonPath('meta.pagination.total', 4);
        $this->getJson('/api/products?category=racket&min_price=100&max_price=200&per_page=1&page=2')
            ->assertOk()->assertJsonPath('meta.pagination.total', 2)
            ->assertJsonPath('data.0.name', 'Budget Yonex');
        $this->getJson('/api/products?category=racket&max_price=0')->assertOk()->assertJsonPath('meta.pagination.total', 1);
        $this->getJson('/api/products?category=racket')->assertOk()->assertJsonPath('meta.pagination.total', 4);
    }

    public function test_hot_and_promotions_can_be_combined_with_search_and_category(): void
    {
        $this->assertSame(['Shoes Yonex', 'Mid Yonex'], $this->names('hot=1'));
        $this->assertSame(['Free item', 'Premium Yonex', 'Budget Yonex'], $this->names('hot=0'));
        $this->assertSame(['Shoes Yonex', 'Mid Yonex'], $this->names('on_sale=1'));
        $this->assertSame(['Free item', 'Premium Yonex', 'Budget Yonex'], $this->names('on_sale=0'));
        $this->assertSame(['Mid Yonex'], $this->names('search=Yonex&category=racket&min_price=100&hot=1&on_sale=1'));
    }

    public function test_sorts_are_stable_and_composable(): void
    {
        $this->assertSame(['Free item', 'Budget Yonex', 'Shoes Yonex', 'Mid Yonex', 'Premium Yonex'], $this->names('sort=price_asc'));
        $this->assertSame(['Premium Yonex', 'Shoes Yonex', 'Mid Yonex', 'Budget Yonex', 'Free item'], $this->names('sort=price_desc'));
        $this->assertSame(['Shoes Yonex', 'Mid Yonex', 'Budget Yonex', 'Premium Yonex', 'Free item'], $this->names('sort=hot'));
        $this->assertSame(['Shoes Yonex', 'Budget Yonex', 'Premium Yonex', 'Mid Yonex', 'Free item'], $this->names('sort=bestselling'));
        $this->assertSame(['Mid Yonex', 'Budget Yonex'], $this->names('category=racket&min_price=100&max_price=200&sort=price_desc'));
    }

    public function test_invalid_filter_inputs_are_rejected(): void
    {
        foreach (['min_price=-1', 'max_price=1.5', 'min_price=300&max_price=100', 'max_price=abc', 'hot=maybe', 'on_sale=2', 'sort=unsupported'] as $query) {
            $this->getJson('/api/products?'.$query)->assertStatus(422);
        }
    }
}
