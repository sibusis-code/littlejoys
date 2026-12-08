# Little Joys – Luxury Kids Salon (frontend v1)

Built by MPL AI. PHP + HTML/CSS/vanilla JS, no build step. For xneelo shared hosting.

## Deploy
Automatic via GitHub Actions: push to `main` → development site; run the workflow with `production` → live site.
Setup and details: [DEPLOY.md](DEPLOY.md).

## Where to change things
- Phone, WhatsApp, email, address, hours, bank details, deposit %: `includes/config.php`
- Services and prices (feed both the price list and the booking form): `includes/data.php`
- Styles: `assets/css/style.css`
- Booking form logic: `assets/js/booking.js`

## Pages
index.php · services.php · gallery.php · booking.php · about.php · contact.php

## Bookings (phase 2, backend)
For now the form works out the total and 40% deposit, shows the bank details and a booking reference,
then opens WhatsApp with the booking pre-filled so the client sends proof of payment.
Phase 2: `booking-submit.php` → MySQL `bookings` table, admin page to view and confirm bookings,
email notification to info@<domain>. Swap `showConfirmation()` in booking.js for a fetch() POST.
