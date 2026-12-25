<?php

namespace Tests\Unit;

use App\Services\Product\ProductService;
use ReflectionMethod;
use Tests\TestCase;

class ProductCatalogSearchTest extends TestCase
{
    public function test_search_range_and_featured_filter_are_combined_with_category(): void
    {
        $service = app(ProductService::class);
        $method = new ReflectionMethod(ProductService::class, 'searchQuery');
        $query = $method->invoke($service, 'Yonex', 'racket', 100, 200, true);
        $this->assertSame([
            ['term' => ['category' => 'racket']],
            ['range' => ['price' => ['gte' => 100, 'lte' => 200]]],
            ['term' => ['featured' => true]],
        ], $query['function_score']['query']['bool']['filter']);
        $this->assertNotEmpty($query['function_score']['query']['bool']['should']);
    }

    public function test_search_preserves_zero_and_false_filter_values(): void
    {
        $service = app(ProductService::class);
        $method = new ReflectionMethod(ProductService::class, 'searchQuery');
        $query = $method->invoke($service, 'Yonex', null, null, 0, false);
        $this->assertSame([
            ['range' => ['price' => ['lte' => 0]]],
            ['term' => ['featured' => false]],
        ], $query['function_score']['query']['bool']['filter']);
        $plain = $method->invoke($service, 'Yonex', null, null, null, null);
        $this->assertArrayNotHasKey('filter', $plain['function_score']['query']['bool']);
    }

    public function test_search_sorts_have_a_deterministic_tie_breaker(): void
    {
        $service = app(ProductService::class);
        $method = new ReflectionMethod(ProductService::class, 'searchSort');
        $this->assertSame([['price' => 'asc'], ['id' => 'desc']], $method->invoke($service, 'price_asc'));
        $this->assertSame([['price' => 'desc'], ['id' => 'desc']], $method->invoke($service, 'price_desc'));
        $this->assertSame([['featured' => 'desc'], ['sold_count' => 'desc'], ['id' => 'desc']], $method->invoke($service, 'hot'));
        $this->assertSame([['sold_count' => 'desc'], ['id' => 'desc']], $method->invoke($service, 'bestselling'));
        $this->assertNull($method->invoke($service, null));
    }
}
