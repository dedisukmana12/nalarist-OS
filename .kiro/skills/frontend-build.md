# Frontend Build & Test Skill

Build and test the React frontend application with comprehensive verification.

## Usage

```
/frontend-build [action]
```

## Actions

- `typecheck` - Run TypeScript type checking
- `lint` - Run ESLint on source code
- `build` - Build production bundle
- `test` - Run test suite
- `verify` - Run all checks (typecheck + lint + build)
- `clean` - Clean build artifacts

## Examples

```
/frontend-build typecheck
/frontend-build build
/frontend-build verify
```

## What it does

### typecheck
- Runs `npm run typecheck`
- Catches TypeScript compilation errors early
- No runtime overhead

### build
- Compiles React app with Vite
- Generates optimized bundles
- Output: `/app/assets/`

### verify
- Runs all checks in sequence
- Ensures code quality before deployment
- Full validation pipeline

## Related

- Deployment verification
- Quality assurance
- Production readiness

## Notes

- Must be run from `/var/www/nos/frontend/`
- Requires Node.js and npm installed
- Takes ~4-5 seconds for full build
