# Deployment Documentation

## Supervisor Configuration

To ensure the Laravel application stays running on port `10020`, create a Supervisor configuration file.

### 1. Create Configuration File
Create a new file at `/etc/supervisor/conf.d/b-linked.conf`:

```ini
[program:b-linked]
process_name=%(program_name)s_%(process_num)02d
command=php /home/jervi/projects/linked-api/artisan serve --port=10020
autostart=true
autorestart=true
user=jervi
numprocs=1
redirect_stderr=true
stdout_logfile=/home/jervi/projects/linked-api/storage/logs/b-linked-supervisor.log
stopwaitsecs=3600
```

### 2. Update and Start Supervisor
Run the following commands to apply the configuration:

```bash
sudo supervisorctl reread
sudo supervisorctl update
sudo supervisorctl start b-linked:*
```

### 3. Check Status
Verify that the process is running:

```bash
sudo supervisorctl status
```

---

## Queue Worker (Optional but Recommended)
If you use queues, add another program to the Supervisor config:

```ini
[program:b-linked-worker]
process_name=%(program_name)s_%(process_num)02d
command=php /home/jervi/projects/linked-api/artisan queue:work --sleep=3 --tries=3 --max-time=3600
autostart=true
autorestart=true
user=jervi
numprocs=1
redirect_stderr=true
stdout_logfile=/home/jervi/projects/linked-api/storage/logs/b-linked-worker.log
stopwaitsecs=3600
```
