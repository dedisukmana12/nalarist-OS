# Docker Management Skill

Manage NOS application containers and services.

## Usage

```
/docker-manage [action]
```

## Actions

- `up` - Start all services
- `down` - Stop all services
- `logs` - View service logs
- `restart` - Restart services
- `shell-php` - Open PHP container shell
- `shell-nginx` - Open Nginx container shell
- `health` - Check services health

## Examples

```
/docker-manage up
/docker-manage logs
/docker-manage shell-php
```

## What it does

### up
- Starts PHP-FPM, Nginx, MySQL, Redis
- Mounts workspace volume
- Configures networking

### down
- Gracefully stops all services
- Preserves data volumes
- Cleans up containers

### logs
- Shows real-time service logs
- Useful for debugging
- Shows PHP errors, Nginx access/errors

### restart
- Restarts specific or all services
- Minimal downtime
- Maintains session data

### shell-*
- Opens interactive shell in container
- For debugging and manual tasks
- Access to service logs and config

### health
- Checks all service statuses
- Verifies connectivity between services
- Reports any issues

## Related

- Deployment
- Local development
- Troubleshooting

## Notes

- Requires Docker and Docker Compose installed
- Assumes docker-compose.yml in project root
- Production deployment may differ
