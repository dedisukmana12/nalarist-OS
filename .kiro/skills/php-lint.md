# PHP Lint Skill

Verifikasi syntax PHP pada semua file yang dimodifikasi.

## Usage

```
/php-lint [path]
```

## Parameters

- `path` (optional): Path ke file atau folder PHP. Default: application/

## Examples

```
/php-lint application/controllers/
/php-lint application/config/routes.php
```

## What it does

1. Scans PHP files for syntax errors using `php -l`
2. Reports detailed error messages if found
3. Returns summary of files checked
4. Useful before committing PHP changes

## Related

- Build verification
- Code quality checks
