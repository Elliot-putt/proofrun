# Hosting on one Lightsail server

One server runs Caddy (HTTPS), PHP, two queue workers, the server-side rendering process, the scheduler and SQLite. The browser runner stays in Cloudflare.

## Cost

About $7 a month for the server and its address, plus snapshot storage. Turn `daily_snapshots` off to drop the backups, or set `bundle_id = "nano_3_0"` to pay $5 and risk running out of memory during builds.

## Create it

```bash
cp backend.hcl.example backend.hcl
echo 'admin_email = "you@example.com"' > terraform.tfvars
terraform init -backend-config=backend.hcl
terraform apply
```

The server installs itself from the branch on GitHub, so push first. It takes several minutes. Connect with the browser SSH button in the Lightsail console; progress is in `/var/log/proofrun-setup.log`.

## Before anyone uses it

1. Put real `MAIL_*` settings in `/var/www/proofrun/.env`, then run `sudo proofrun-update`. Email accounts cannot be verified without them.
2. Copy `APP_KEY` from that file somewhere safe. Stored keys and passwords cannot be read without it.
3. Register your admin account straight away. Sign-up is open to anyone who finds the address.
4. Set `runner_image`, or set `PROOFRUN_RUNNER_IMAGE` in `.env`.

## Update it

```bash
sudo proofrun-update
```

Changing `server.sh.tftpl` does not rebuild an existing server, and Terraform refuses to destroy it, because the database lives on it.
