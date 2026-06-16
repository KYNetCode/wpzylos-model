# WPZylos Model

**Lightweight ORM/Model layer for the WPZylos Framework.**

WPZylos Model provides an elegant Active Record implementation for WordPress, built on top of `$wpdb` through the `wpzylos-database` query builder. Define expressive model classes, use attribute casting, relationships, soft deletes, and lifecycle events — all without leaving WordPress.

## Quick Start

```php
use WPZylos\Framework\Model\Model;

class Post extends Model
{
    protected static string $table = 'posts';
    protected array $fillable = ['title', 'body', 'status'];
    protected array $casts = ['views' => 'integer'];
}

// CRUD
$post = Post::create(['title' => 'Hello World', 'body' => '...', 'status' => 'draft']);
$post = Post::find(1);
$post->update(['status' => 'published']);
$post->delete();

// Query
$published = Post::where('status', 'published')->get();
```

## What You Get

| Feature | Description |
|---------|-------------|
| **Base Model** | Abstract class with Active Record pattern — `find()`, `create()`, `save()`, `update()`, `delete()` |
| **Attribute Casting** | Auto-cast to `int`, `float`, `bool`, `string`, `array`, `json`, `datetime` |
| **Accessors & Mutators** | Custom `getXxxAttribute` / `setXxxAttribute` methods |
| **Relationships** | `hasOne`, `hasMany`, `belongsTo` with lazy loading |
| **Soft Deletes** | `SoftDeletes` trait — `delete()`, `restore()`, `forceDelete()` |
| **Timestamps** | Auto-managed `created_at` / `updated_at` columns |
| **Model Events** | Lifecycle hooks: creating, created, updating, updated, deleting, deleted |
| **Query Scopes** | Reusable `scopeXxx()` local scopes |
| **ModelCollection** | `pluck`, `map`, `filter`, `each`, `contains`, iterable |
| **Mass Assignment** | `$fillable` / `$guarded` protection |
| **JSON Serialization** | `toArray()`, `toJson()`, `$hidden` attributes |

## Documentation

- [Overview](overview.md) — Architecture and design patterns
- [Installation](installation.md) — Requirements and setup
- [Usage](usage.md) — Detailed usage guide
- [Configuration](configuration.md) — Configuration options
- [API Reference](api-reference.md) — Complete class/method reference
- [Examples](examples.md) — Real-world usage examples
- [Testing](testing.md) — How to test with this package
- [Security](security.md) — Security considerations
- [Troubleshooting](troubleshooting.md) — Common issues and solutions
