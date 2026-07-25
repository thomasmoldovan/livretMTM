# Livret MEMS - Online Training Tracking System

An online management system for "Livret de Suivi" (training tracking documents) for the "Manager d'Établissement Marchand" professional title (Level 5) by ICF Atlantique Formation.

## Project Overview

This system enables multiple stakeholders (students, tutors, trainers, and administrators) to collaborate on training livrets through an online platform with role-based access control.

- **Scale**: ~50 livrets per year (~200+ individual accounts)
- **Architecture**: Custom PHP 8.2 (no framework), TailwindCSS, jQuery, MySQL
- **Deployment**: Standalone with .env configuration for portability

## Quick Start

### Prerequisites
- PHP 8.2+
- MySQL 5.7+
- Composer

### Setup

1. Clone the repository
2. Copy `.env.example` to `.env` and configure
3. Run database migrations
4. Start development server

## Environment Configuration

See `.env.example` for available configuration options.

Default XAMPP setup:
```
DB_HOST=localhost
DB_USER=root
DB_PASSWORD=
DB_NAME=livret_mems
```

## Project Structure

See [PLAN.md](PLAN.md) §2 for the planned directory layout and §4 for the database schema.

## Development

- **Language**: PHP 8.2
- **Frontend**: TailwindCSS, jQuery
- **Database**: MySQL
- **Dependencies**: Managed via Composer

## Tests

```bash
composer test              # PHPUnit, against <DB_NAME>_test
composer test:coverage     # + HTML report at build/coverage/index.html
```

The suite rebuilds the test schema from `database/migrations/` on every run and
never touches the development database. Coverage needs pcov or Xdebug. See
[tests/README.md](tests/README.md) for the harness, the layout, and what the
security suite asserts.

## Documentation

- `REQUIREMENTS.md` - Build-ready functional spec (roles, sections, permissions, features)
- `PLAN.md` - Implementation plan (architecture, database schema, build milestones)
- `SUMMARY.md` - Project overview, source-document analysis, and key decisions
- `QUESTIONS.md` - Decision log (all questions answered, marked ✅)
