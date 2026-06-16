# Contributing to WPZylos Model

Thank you for considering contributing to the WPZylos Model package! This document provides guidelines and instructions for contributing.

## Development Setup

### Prerequisites

- PHP 8.0 or higher
- Composer 2.x

### Installation

```bash
git clone https://github.com/KYNetCode/wpzylos-model.git
cd wpzylos-model
composer install
```

### Running Quality Tools

```bash
# Run tests
composer test

# Run static analysis
composer analyze

# Check code style
composer cs

# Fix code style
composer cs-fix

# Run all quality checks
composer qa
```

## Code Quality Standards

### PHP Standards

- All files must use `declare(strict_types=1)`
- Follow PSR-12 coding standards
- Use type declarations for parameters and return types
- Write comprehensive PHPDoc blocks for all public methods

### Testing

- Write unit tests for all new features
- Maintain or improve code coverage
- Use mocked WordPress functions (no real WP dependency in tests)
- Test edge cases and error conditions

### Static Analysis

- Code must pass PHPStan level 5 analysis
- No ignored errors in production code

## Pull Request Guidelines

### Before Submitting

1. Fork the repository and create a feature branch from `main`
2. Write or update tests for your changes
3. Ensure all quality checks pass: `composer qa`
4. Update documentation if applicable
5. Add a changelog entry under `[Unreleased]`

### PR Requirements

- **One feature/fix per PR** — keep changes focused
- **Descriptive title** — summarize the change clearly
- **Description** — explain what and why, not just how
- **Tests** — include tests for new functionality
- **Documentation** — update docs for API changes

### Commit Messages

Use clear, descriptive commit messages:

```
feat: add belongsToMany relationship support
fix: resolve attribute casting for null values
docs: update relationship examples
test: add ModelCollection filter tests
```

## Reporting Issues

- Use GitHub Issues for bug reports and feature requests
- Include PHP version, package version, and reproduction steps
- Provide minimal code examples that demonstrate the issue

## Code of Conduct

Be respectful and constructive in all interactions. We are committed to providing a welcoming and inclusive environment for everyone.

## License

By contributing, you agree that your contributions will be licensed under the MIT License.
