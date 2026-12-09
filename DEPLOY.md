# Deploying Little Joys to xneelo

Every push to `main` deploys to the live site, **https://littlejoyssalon.co.za** (`public_html/` on xneelo).
To redeploy without a change: **Actions → Deploy to littlejoyssalon.co.za → Run workflow**.

The workflow checks every PHP file for syntax errors first, so a broken file never reaches the server.
Only files changed since the last deploy are uploaded. The deployed commit is kept in a small `.deploy-rev` file on the server (hidden from the web); if it's deleted, the next deploy uploads everything. Files deleted from the repo are not deleted from the server — remove those by FTP.

Because pushes go straight to the live site, check changes locally before pushing to `main`.

## Settings (GitHub → repo → Settings → Secrets and variables → Actions → Secrets)

| Secret | Value |
|---|---|
| `FTP_SERVER` | FTP host of the littlejoyssalon.co.za account (the hostname on xneelo's FTP certificate, not `ftp.littlejoyssalon.co.za`) |
| `FTP_USER` | FTP user |
| `FTP_PASSWORD` | FTP password |
| `FTP_SERVER_DIR` | `public_html/` |
| `DB_HOST` | database host (leave out if it's `localhost`) |
| `DB_NAME` | database name |
| `DB_USER` | database user |
| `DB_PASSWORD` | database user's password |
| `ADMIN_PASSWORD` | password the salon uses to log in to the bookings admin page |

The FTP and database details are in the xneelo control panel.
Tip: use a separate FTP user for GitHub, limited to the site's folder, so you can revoke it any time.

## Online bookings (database)

Bookings are saved in a MySQL database so clients can see which stylist is fully booked. Without the `DB_*` secrets the booking form still works but sends bookings on WhatsApp only.

- The deploy writes `includes/db.local.php` on the server from the secrets above (never in git; blocked from the web). The tables are created automatically.
- The salon manages bookings at https://littlejoyssalon.co.za/admin/: confirm a booking once the payment reflects, cancel it to free the time, and block time off (leave, breaks, salon closed).
- A new online booking is "awaiting payment" and already holds the stylist's time until the salon confirms or cancels it, so cancel unpaid bookings to free the slot.
- Each new booking is emailed to `info@littlejoyssalon.co.za` (change `alert_to` in `includes/config.php`; several addresses separated by commas). Reply to the email to reach the parent if they gave an email address.
- Estimated times per service are in `includes/data.php` (`minutes`).

## HTTPS redirect

Once AutoSSL is active on the domain, uncomment the HTTPS redirect in `.htaccess` and push.
