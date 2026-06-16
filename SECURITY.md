# Security Policy

## Supported Versions

| Version | Supported          |
| ------- | ------------------ |
| 1.x     | ✅ Yes             |
| < 1.0   | ❌ No              |

## Reporting a Vulnerability

We take security seriously. If you discover a security vulnerability in this package, please report it responsibly.

### How to Report

**Email**: [diggerwp@gmail.com](mailto:diggerwp@gmail.com)

Please include:
- Description of the vulnerability
- Steps to reproduce
- Potential impact assessment
- Suggested fix (if any)

### What to Expect

- **Acknowledgment**: Within 48 hours of your report
- **Initial Assessment**: Within 1 week
- **Resolution Timeline**: Critical issues within 2 weeks, others within 30 days
- **Disclosure**: Coordinated disclosure after fix is released

### Scope

The following are in scope:
- SQL injection via model attributes or query building
- Mass assignment bypass vulnerabilities
- Authentication/authorization bypass through model manipulation
- Data leakage through serialization or hidden attributes
- Remote code execution through attribute casting

### Out of Scope

- Vulnerabilities in WordPress core
- Vulnerabilities in PHP itself
- Issues requiring physical access
- Social engineering attacks

## Security Best Practices

When using this package:
- Always define `$fillable` or `$guarded` on your models
- Use `$hidden` to prevent sensitive data in JSON output
- Validate input before passing to model methods
- Keep the package updated to the latest version

## Recognition

We appreciate security researchers who help keep WPZylos secure. Contributors will be acknowledged in our security advisories (unless they prefer to remain anonymous).
