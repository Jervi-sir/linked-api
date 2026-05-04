# Domain & Nginx Configuration

## Domain: b-linked.jervi.dev

The application is served via an Nginx reverse proxy pointing to the local port `6040`.

- sudo ufw allow 6040/tcp

### 1. Nginx Configuration
Create a new Nginx configuration file at `/etc/nginx/sites-available/b-linked.jervi.dev`:

```nginx
server {
    listen 80;
    server_name b-linked.jervi.dev;

    location / {
        proxy_pass http://127.0.0.1:6040;
        proxy_http_version 1.1;
        proxy_set_header Upgrade $http_upgrade;
        proxy_set_header Connection 'upgrade';
        proxy_set_header Host $host;
        proxy_cache_bypass $http_upgrade;
        proxy_set_header X-Real-IP $remote_addr;
        proxy_set_header X-Forwarded-For $proxy_add_x_forwarded_for;
        proxy_set_header X-Forwarded-Proto $scheme;
    }

    # Increase upload size if necessary
    client_max_body_size 64M;
}
```

### 2. Enable the Site
Create a symbolic link to `sites-enabled`:

```bash
sudo ln -s /etc/nginx/sites-available/b-linked.jervi.dev /etc/nginx/sites-enabled/
```

### 3. Test and Restart Nginx
```bash
sudo nginx -t
sudo systemctl restart nginx
```

---

## SSL Configuration (Certbot)

To enable HTTPS for `b-linked.jervi.dev`, use Certbot.

### 1. Run Certbot
```bash
sudo certbot --nginx -d b-linked.jervi.dev
```

### 2. Verify Auto-Renewal
Certbot usually sets up a timer automatically. You can check it with:
```bash
sudo systemctl status certbot.timer
```

### 3. Firewall (UFW)
Ensure ports 80 and 443 are open (as seen in `ufw status`):
- `80/tcp` (HTTP)
- `443/tcp` (HTTPS)
- `6040/tcp` (Local only, but often allowed for direct testing)
