<?php

defined('ABSPATH') || exit;

declare(strict_types=1);

namespace WPZylos\Framework\Model\Tests\Unit;

use PHPUnit\Framework\TestCase;
use WPZylos\Framework\Model\ModelCollection;

/**
 * Unit tests for ModelCollection.
 *
 * Tests the collection wrapper without any database or WordPress dependencies.
 */
class ModelCollectionTest extends TestCase
{
    public function test_constructor_creates_empty_collection(): void
    {
        $collection = new ModelCollection();

        $this->assertCount(0, $collection);
        $this->assertTrue($collection->isEmpty());
        $this->assertFalse($collection->isNotEmpty());
    }

    public function test_constructor_accepts_items(): void
    {
        $items = ['a', 'b', 'c'];
        $collection = new ModelCollection($items);

        $this->assertCount(3, $collection);
        $this->assertFalse($collection->isEmpty());
        $this->assertTrue($collection->isNotEmpty());
    }

    public function test_all_returns_plain_array(): void
    {
        $items = ['x', 'y', 'z'];
        $collection = new ModelCollection($items);

        $this->assertSame($items, $collection->all());
    }

    public function test_first_returns_first_item(): void
    {
        $collection = new ModelCollection(['first', 'second', 'third']);

        $this->assertSame('first', $collection->first());
    }

    public function test_first_returns_null_for_empty_collection(): void
    {
        $collection = new ModelCollection();

        $this->assertNull($collection->first());
    }

    public function test_last_returns_last_item(): void
    {
        $collection = new ModelCollection(['first', 'second', 'last']);

        $this->assertSame('last', $collection->last());
    }

    public function test_last_returns_null_for_empty_collection(): void
    {
        $collection = new ModelCollection();

        $this->assertNull($collection->last());
    }

    public function test_count_returns_item_count(): void
    {
        $collection = new ModelCollection([1, 2, 3, 4, 5]);

        $this->assertSame(5, $collection->count());
        $this->assertCount(5, $collection);
    }

    public function test_pluck_extracts_key_from_objects(): void
    {
        $items = [
            (object) ['name' => 'Alice', 'age' => 30],
            (object) ['name' => 'Bob', 'age' => 25],
            (object) ['name' => 'Charlie', 'age' => 35],
        ];

        $collection = new ModelCollection($items);
        $names = $collection->pluck('name');

        $this->assertSame(['Alice', 'Bob', 'Charlie'], $names);
    }

    public function test_pluck_extracts_key_from_arrays(): void
    {
        $items = [
            ['name' => 'Alice'],
            ['name' => 'Bob'],
        ];

        $collection = new ModelCollection($items);
        $names = $collection->pluck('name');

        $this->assertSame(['Alice', 'Bob'], $names);
    }

    public function test_map_transforms_items(): void
    {
        $collection = new ModelCollection([1, 2, 3]);
        $doubled = $collection->map(fn($item) => $item * 2);

        $this->assertSame([2, 4, 6], $doubled->all());
        $this->assertInstanceOf(ModelCollection::class, $doubled);
    }

    public function test_filter_removes_items_by_callback(): void
    {
        $collection = new ModelCollection([1, 2, 3, 4, 5]);
        $evens = $collection->filter(fn($item) => $item % 2 === 0);

        $this->assertSame([2, 4], $evens->all());
        $this->assertInstanceOf(ModelCollection::class, $evens);
    }

    public function test_filter_without_callback_removes_falsy_values(): void
    {
        $collection = new ModelCollection([0, 1, '', 'hello', null, false, true]);
        $truthy = $collection->filter();

        $this->assertSame([1, 'hello', true], $truthy->all());
    }

    public function test_each_iterates_all_items(): void
    {
        $collection = new ModelCollection([10, 20, 30]);
        $sum = 0;

        $result = $collection->each(function ($item) use (&$sum) {
            $sum += $item;
        });

        $this->assertSame(60, $sum);
        $this->assertSame($collection, $result);
    }

    public function test_each_stops_on_false_return(): void
    {
        $collection = new ModelCollection([1, 2, 3, 4, 5]);
        $visited = [];

        $collection->each(function ($item) use (&$visited) {
            $visited[] = $item;
            if ($item === 3) {
                return false;
            }
        });

        $this->assertSame([1, 2, 3], $visited);
    }

    public function test_contains_returns_true_for_matching_item(): void
    {
        $collection = new ModelCollection([1, 2, 3]);

        $this->assertTrue($collection->contains(fn($item) => $item === 2));
    }

    public function test_contains_returns_false_when_no_match(): void
    {
        $collection = new ModelCollection([1, 2, 3]);

        $this->assertFalse($collection->contains(fn($item) => $item === 99));
    }

    public function test_to_array_converts_objects(): void
    {
        $items = [
            (object) ['name' => 'Alice'],
            (object) ['name' => 'Bob'],
        ];

        $collection = new ModelCollection($items);
        $array = $collection->toArray();

        $this->assertSame([['name' => 'Alice'], ['name' => 'Bob']], $array);
    }

    public function test_to_json_serializes_collection(): void
    {
        $items = [
            (object) ['id' => 1, 'name' => 'Test'],
        ];

        $collection = new ModelCollection($items);
        $json = $collection->toJson();

        $this->assertJson($json);
        $decoded = json_decode($json, true);
        $this->assertSame(1, $decoded[0]['id']);
        $this->assertSame('Test', $decoded[0]['name']);
    }

    public function test_json_serialize_works(): void
    {
        $collection = new ModelCollection([(object) ['id' => 1]]);

        $encoded = json_encode($collection);
        $this->assertJson($encoded);
    }

    public function test_array_access_offset_exists(): void
    {
        $collection = new ModelCollection(['a', 'b', 'c']);

        $this->assertTrue(isset($collection[0]));
        $this->assertTrue(isset($collection[2]));
        $this->assertFalse(isset($collection[3]));
    }

    public function test_array_access_offset_get(): void
    {
        $collection = new ModelCollection(['a', 'b', 'c']);

        $this->assertSame('a', $collection[0]);
        $this->assertSame('c', $collection[2]);
        $this->assertNull($collection[99]);
    }

    public function test_array_access_offset_set(): void
    {
        $collection = new ModelCollection(['a', 'b']);

        $collection[1] = 'z';
        $this->assertSame('z', $collection[1]);

        $collection[] = 'new';
        $this->assertCount(3, $collection);
    }

    public function test_array_access_offset_unset(): void
    {
        $collection = new ModelCollection(['a', 'b', 'c']);

        unset($collection[1]);

        // After unset, items are re-indexed
        $this->assertCount(2, $collection);
        $this->assertSame('a', $collection[0]);
        $this->assertSame('c', $collection[1]);
    }

    public function test_iterable(): void
    {
        $collection = new ModelCollection([10, 20, 30]);
        $values = [];

        foreach ($collection as $item) {
            $values[] = $item;
        }

        $this->assertSame([10, 20, 30], $values);
    }

    public function test_reindexes_on_creation(): void
    {
        // Pass an associative array — keys should be reset to 0-based
        $collection = new ModelCollection([5 => 'a', 10 => 'b', 15 => 'c']);

        $this->assertSame(['a', 'b', 'c'], $collection->all());
        $this->assertSame('a', $collection[0]);
    }
}
