# Little Joys – Luxury Kids Salon (frontend v1)

Built by MPL AI. PHP + HTML/CSS/vanilla JS, no build step. For xneelo shared hosting.

## Deploy
Automatic via GitHub Actions: push to `main` → live site (littlejoyssalon.co.za).
Setup and details: [DEPLOY.md](DEPLOY.md).

## Where to change things
- Phone, WhatsApp, email, address, hours, bank details, deposit %: `includes/config.php`
- Services and prices (feed both the price list and the booking form): `includes/data.php`
- Styles: `assets/css/style.css`
- Booking form logic: `assets/js/booking.js`

## Pages
index.php · services.php · gallery.php · booking.php · about.php · contact.php

## Bookings
- Client picks service + extras, date, stylist (Thuli, Yongama, Zosuliwe, Qaqambile; barber services go to Matthew) and a free time.
  Fully booked stylists are greyed out. Times use the estimated `minutes` per service in `includes/data.php`.
- `api/availability.php` returns free times; `api/book.php` saves the booking (prices recalculated on the server) and holds the time.
- `admin/` — password-protected page to confirm/cancel bookings and block time off.
- Backend code: `includes/booking.php`. Database setup: see DEPLOY.md, "Online bookings".
- Without a database the form falls back to WhatsApp-only bookings (no availability shown).
- Each new online booking emails the salon (`alert_to` in `includes/config.php`), with a link to the admin page.
