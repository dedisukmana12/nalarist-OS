# Database Migration Skill

Manage database migrations for NOS multi-tenant system.

## Usage

```
/database-migrate [command]
```

## Commands

- `status` - Show migration status
- `latest` - Run pending migrations
- `rollback` - Rollback last migration batch
- `refresh` - Rollback all and re-run migrations
- `seed` - Seed demo data
- `check-schema` - Verify database schema

## Examples

```
/database-migrate status
/database-migrate latest
/database-migrate rollback
```

## What it does

### status
- Lists all migrations
- Shows which have been applied
- Reports current schema version

### latest
- Runs all pending migrations
- Updates all tenant databases
- Maintains consistency across multi-tenant system

### rollback
- Reverts last batch of migrations
- Useful for fixing broken deployments
- One-step undo

### refresh
- Complete database reset
- Re-runs all migrations from scratch
- Used for testing and development

### seed
- Populates demo data
- Creates sample school tenants
- Useful for demos and testing

## Related

- Deployment
- System setup
- Data management

## Notes

- For multi-tenant systems, migrations apply to all tenants
- Backup database before running migrations
- Run from project root
