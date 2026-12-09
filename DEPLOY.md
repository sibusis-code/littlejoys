# Deploying Little Joys to xneelo

Every push to `main` uploads the changed files to the **development** site.
The live site is deployed by hand: **Actions → Deploy to xneelo → Run workflow → production**.

The workflow checks every PHP file for syntax errors first, so a broken file never reaches the server.
Only files changed since the last deploy are uploaded. The deployed commit is kept in a small `.deploy-rev` file on the server (hidden from the web); if it's deleted, the next deploy uploads everything. Files deleted from the repo are not deleted from the server — remove those by FTP.

## Online bookings (database)

Bookings are saved in a MySQL database so clients can see which stylist is fully booked. Until the database is set up, the booking form still works but sends bookings on WhatsApp only.

1. In the xneelo control panel, create a MySQL database and a database user with full rights on it. Note the database name, user, password and the database host (often `localhost`; xneelo shows it next to the database).
2. In GitHub → repo → Settings → Secrets and variables → Actions, add these secrets:

| Secret | Value |
|---|---|
| `DB_HOST` | database host (leave out if it's `localhost`) |
| `DB_NAME` | database name |
| `DB_USER` | database user |
| `DB_PASSWORD` | database user's password |
| `ADMIN_PASSWORD` | password the salon uses to log in to the bookings admin page |

3. Push any change (or re-run the workflow). The deploy writes `includes/db.local.php` on the server from these secrets; the tables are created automatically on the first booking.
4. The salon manages bookings at `/admin/` on the site: confirm a booking once the payment reflects, cancel it to free the time, and block time off (leave, breaks, salon closed).

How it works: a new online booking is "awaiting payment" and already holds the stylist's time. It stays that way until the salon confirms or cancels it, so cancel unpaid bookings to free the slot. Estimated times per service are in `includes/data.php` (`minutes`).

## One-time setup (GitHub → repo → Settings → Environments)

Create two environments, `development` and `production`. In each, add:

| Type | Name | development | production |
|---|---|---|---|
| Secret | `FTP_SERVER` | FTP host of the mplai.co.za account | FTP host of the littlejoyssalon.co.za account |
| Secret | `FTP_USER` | FTP user | FTP user |
| Secret | `FTP_PASSWORD` | FTP password | FTP password |
| Variable | `FTP_SERVER_DIR` | folder of the preview, ending in `/` (e.g. the dev subdomain's folder + `little-joys/`) | `public_html/` |

The FTP host, user and password are in the xneelo control panel under the site's FTP settings.
Tip: create a separate FTP user for GitHub, limited to that site's folder, so you can revoke it any time.

Optional: on `production`, tick **Required reviewers** and add yourself, so a live deploy waits for your approval.

## First production deploy

1. Back up `public_html` in cPanel.
2. Run the workflow with `production`.
3. Check https://littlejoyssalon.co.za, then uncomment the HTTPS redirect in `.htaccess` once AutoSSL is active and push again.
