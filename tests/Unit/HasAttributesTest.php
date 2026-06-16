<?php

defined('ABSPATH') || exit;

declare(strict_types=1);

namespace WPZylos\Framework\Model\Tests\Unit;

use PHPUnit\Framework\TestCase;
use WPZylos\Framework\Model\Concerns\HasAttributes;

/**
 * Unit tests for the HasAttributes trait.
 *
 * Tests attribute casting, accessors/mutators, dirty tracking, and serialization
 * without any database dependency.
 */
class HasAttributesTest extends TestCase
{
    /**
     * Create a concrete stub using the HasAttributes trait.
     */
    private function createAttributeStub(array $casts = []): object
    {
        return new class ($casts) {
            use HasAttributes;

            protected array $casts;

            public function __construct(array $casts = [])
            {
                $this->casts = $casts;
            }

            // Expose protected methods for testing
            public function publicSetAttribute(string $key, mixed $value): static
            {
                return $this->setAttribute($key, $value);
            }

            public function publicGetAttribute(string $key): mixed
            {
                return $this->getAttribute($key);
            }

            public function publicSyncOriginal(): static
            {
                return $this->syncOriginal();
            }

            public function publicFillFromRow(object $row): static
            {
                return $this->fillFromRow($row);
            }

            public function publicSerializeAttributes(): array
            {
                return $this->serializeAttributes();
            }

            public function publicSerializeDirty(): array
            {
                return $this->serializeDirty();
            }
        };
    }

    public function test_set_and_get_attribute(): void
    {
        $model = $this->createAttributeStub();
        $model->publicSetAttribute('name', 'John');

        $this->assertSame('John', $model->publicGetAttribute('name'));
    }

    public function test_get_returns_null_for_missing_attribute(): void
    {
        $model = $this->createAttributeStub();

        $this->assertNull($model->publicGetAttribute('nonexistent'));
    }

    public function test_get_attributes_returns_all(): void
    {
        $model = $this->createAttributeStub();
        $model->publicSetAttribute('a', 1);
        $model->publicSetAttribute('b', 2);

        $this->assertSame(['a' => 1, 'b' => 2], $model->getAttributes());
    }

    public function test_cast_integer(): void
    {
        $model = $this->createAttributeStub(['age' => 'int']);
        $model->publicSetAttribute('age', '25');

        $this->assertSame(25, $model->publicGetAttribute('age'));
    }

    public function test_cast_float(): void
    {
        $model = $this->createAttributeStub(['price' => 'float']);
        $model->publicSetAttribute('price', '19.99');

        $this->assertSame(19.99, $model->publicGetAttribute('price'));
    }

    public function test_cast_boolean(): void
    {
        $model = $this->createAttributeStub(['active' => 'bool']);
        $model->publicSetAttribute('active', '1');

        $this->assertTrue($model->publicGetAttribute('active'));
    }

    public function test_cast_string(): void
    {
        $model = $this->createAttributeStub(['code' => 'string']);
        $model->publicSetAttribute('code', 123);

        $this->assertSame('123', $model->publicGetAttribute('code'));
    }

    public function test_cast_json(): void
    {
        $model = $this->createAttributeStub(['meta' => 'json']);
        $model->publicSetAttribute('meta', '{"key":"value"}');

        $result = $model->publicGetAttribute('meta');
        $this->assertIsArray($result);
        $this->assertSame('value', $result['key']);
    }

    public function test_cast_array(): void
    {
        $model = $this->createAttributeStub(['tags' => 'array']);
        $model->publicSetAttribute('tags', '["php","wordpress"]');

        $result = $model->publicGetAttribute('tags');
        $this->assertIsArray($result);
        $this->assertSame(['php', 'wordpress'], $result);
    }

    public function test_cast_datetime(): void
    {
        $model = $this->createAttributeStub(['created_at' => 'datetime']);
        $model->publicSetAttribute('created_at', '2025-01-15 10:30:00');

        $result = $model->publicGetAttribute('created_at');
        $this->assertInstanceOf(\DateTimeImmutable::class, $result);
        $this->assertSame('2025-01-15', $result->format('Y-m-d'));
    }

    public function test_cast_null_returns_null(): void
    {
        $model = $this->createAttributeStub(['age' => 'int']);
        $model->publicSetAttribute('age', null);

        $this->assertNull($model->publicGetAttribute('age'));
    }

    public function test_dirty_tracking(): void
    {
        $model = $this->createAttributeStub();
        $model->publicSetAttribute('name', 'John');
        $model->publicSyncOriginal();

        $this->assertFalse($model->isDirty());
        $this->assertFalse($model->isDirty('name'));

        $model->publicSetAttribute('name', 'Jane');

        $this->assertTrue($model->isDirty());
        $this->assertTrue($model->isDirty('name'));
        $this->assertSame(['name' => 'Jane'], $model->getDirty());
    }

    public function test_sync_original_clears_dirty(): void
    {
        $model = $this->createAttributeStub();
        $model->publicSetAttribute('name', 'John');
        $model->publicSyncOriginal();

        $model->publicSetAttribute('name', 'Jane');
        $this->assertTrue($model->isDirty());

        $model->publicSyncOriginal();
        $this->assertFalse($model->isDirty());
    }

    public function test_get_original(): void
    {
        $model = $this->createAttributeStub();
        $model->publicSetAttribute('name', 'John');
        $model->publicSyncOriginal();

        $model->publicSetAttribute('name', 'Jane');

        $this->assertSame(['name' => 'John'], $model->getOriginal());
    }

    public function test_fill_from_row(): void
    {
        $model = $this->createAttributeStub();
        $row = (object) ['id' => 1, 'name' => 'Alice', 'email' => 'alice@test.com'];

        $model->publicFillFromRow($row);

        $this->assertSame(1, $model->publicGetAttribute('id'));
        $this->assertSame('Alice', $model->publicGetAttribute('name'));
        $this->assertSame('alice@test.com', $model->publicGetAttribute('email'));
        $this->assertFalse($model->isDirty());
    }

    public function test_serialize_attributes(): void
    {
        $model = $this->createAttributeStub(['active' => 'bool', 'meta' => 'json']);
        $model->publicSetAttribute('name', 'Test');
        $model->publicSetAttribute('active', true);
        $model->publicSetAttribute('meta', ['key' => 'value']);

        $serialized = $model->publicSerializeAttributes();

        $this->assertSame('Test', $serialized['name']);
        $this->assertSame(1, $serialized['active']);
        $this->assertSame('{"key":"value"}', $serialized['meta']);
    }

    public function test_serialize_dirty(): void
    {
        $model = $this->createAttributeStub(['active' => 'bool']);
        $model->publicSetAttribute('name', 'Original');
        $model->publicSetAttribute('active', true);
        $model->publicSyncOriginal();

        $model->publicSetAttribute('active', false);

        $dirty = $model->publicSerializeDirty();

        $this->assertArrayHasKey('active', $dirty);
        $this->assertSame(0, $dirty['active']);
        $this->assertArrayNotHasKey('name', $dirty);
    }
}
