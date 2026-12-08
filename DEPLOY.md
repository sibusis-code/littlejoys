# Deploying Little Joys to xneelo

Every push to `main` uploads the changed files to the **development** site.
The live site is deployed by hand: **Actions → Deploy to xneelo → Run workflow → production**.

The workflow checks every PHP file for syntax errors first, so a broken file never reaches the server.
Only changed files are uploaded; the action keeps a small `.ftp-deploy-sync-state.json` on the server to track this. Don't delete it.

## One-time setup (GitHub → repo → Settings → Environments)

Create two environments, `development` and `production`. In each, add:

| Type | Name | development | production |
|---|---|---|---|
| Secret | `FTP_SERVER` | FTP host of the mplai.co.za account | FTP host of the littlejoyssalon.co.za account |
| Secret | `FTP_USERNAME` | FTP user | FTP user |
| Secret | `FTP_PASSWORD` | FTP password | FTP password |
| Variable | `FTP_SERVER_DIR` | folder of the preview, ending in `/` (e.g. the dev subdomain's folder + `little-joys/`) | `public_html/` |

The FTP host, user and password are in the xneelo control panel under the site's FTP settings.
Tip: create a separate FTP user for GitHub, limited to that site's folder, so you can revoke it any time.

Optional: on `production`, tick **Required reviewers** and add yourself, so a live deploy waits for your approval.

## First production deploy

1. Back up `public_html` in cPanel.
2. Run the workflow with `production`.
3. Check https://littlejoyssalon.co.za, then uncomment the HTTPS redirect in `.htaccess` once AutoSSL is active and push again.
