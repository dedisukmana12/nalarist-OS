# Routing Test Skill

Test and verify domain-aware routing for NOS SaaS platform.

## Usage

```
/routing-test [test-type]
```

## Test Types

- `saas-landing` - Test SaaS landing page routing
- `saas-owner` - Test SaaS owner cockpit access
- `school-domain` - Test school domain routing
- `public-routes` - Test public routes without auth
- `assets` - Test static asset loading
- `all` - Run all tests (default)

## Examples

```
/routing-test all
/routing-test saas-landing
/routing-test assets
```

## What it does

### saas-landing
- Tests root `/` → `/app/public/landing` redirect on SaaS domain
- Verifies landing page loads without auth
- Checks for Nalarist branding

### saas-owner
- Tests `/app/saasowner` access without login
- Verifies 3-role cockpit page loads
- Tests multi-segment paths like `/app/saasowner/dashboard`

### school-domain
- Tests that school domains redirect to auth
- Verifies tenant isolation
- Checks session handling

### public-routes
- Tests `/app/public/*` routes
- Verifies no auth requirement
- Checks content loading

### assets
- Tests JavaScript bundle loading (445KB)
- Tests CSS bundle loading
- Tests favicon and static resources

## Related

- Domain separation
- Multi-tenant routing
- Quality assurance

## Notes

- Requires HTTPS and valid SSL certificates
- Uses Host header override for testing
- Tests run against localhost with Host headers
