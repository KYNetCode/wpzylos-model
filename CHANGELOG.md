# Changelog

All notable changes to this project will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## v1.0.0 - 2026-06-16

First stable release of wpzylos-model

## [Unreleased]

### Added

- Base `Model` abstract class with Active Record pattern
- `HasAttributes` trait with attribute casting, accessors, mutators, and dirty tracking
- `HasTimestamps` trait with automatic `created_at` / `updated_at` management
- `HasEvents` trait with model lifecycle events (creating, created, updating, updated, deleting, deleted, saving, saved)
- `HasRelationships` trait with `hasOne`, `hasMany`, and `belongsTo` relationships
- `SoftDeletes` trait with soft delete, restore, and force delete
- `ModelCollection` with pluck, map, filter, each, contains, and iteration
- `ModelServiceProvider` for container registration
- `ModelResolver` factory singleton for model resolution
- Local query scopes via `scopeXxx()` convention
- Mass assignment protection with `$fillable` / `$guarded`
- JSON serialization with hidden attributes support
