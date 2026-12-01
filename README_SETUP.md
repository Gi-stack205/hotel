# LORENCE — email, online payment, receipt, spatial design

## 1. Database
Existing database: nothing to import, missing tables/columns are added automatically. Brand-new install only: import `sql/lorence_setup.sql` (it wipes existing data).

## 2. config.php (new settings at the bottom)
- `SITE_URL` – the real address of the site (used in email links and payment redirects).
- `MAIL_DRIVER` – starts as `log`: emails are saved as .html files in `storage/mail/` so you can preview them.
  Set to `smtp` and fill `MAIL_HOST/PORT/SECURE/USER/PASS` to really send (Gmail needs an App Password).
- `PAYMONGO_SECRET_KEY` – paste your `sk_test_...` key to turn on online payment (GCash, Maya, GrabPay, cards).
  Leave empty to keep only the manual GCash/bank flow.
- `PAYMONGO_WEBHOOK_SECRET` – in the PayMongo dashboard create a webhook to
  `https://YOUR-DOMAIN/paymongo_webhook.php` for `checkout_session.payment.paid` and paste its `whsk_...` secret.
  On localhost the webhook can't reach you, but `payment_return.php` still confirms the payment when the guest comes back.

## 3. Flow
reserve -> email "complete payment" -> pay online (auto-confirmed + receipt email)
        or manual reference -> email "under review" -> admin MARK PAID -> receipt email.
Receipt page: `receipt.php` (print / save as PDF / email a copy).

## 4. Before going live
Change the default admin password, set a MySQL password (config.php uses root with none),
and generate a new BOOKING_TOKEN_SECRET (old links stop working when you change it).


UPGRADED FEATURES
- Real room availability filtering by dates and guest capacity
- Promo codes (WELCOME10 and LUXURY15)
- Discount-aware booking and PayMongo totals
- Guest reviews with admin moderation
- Published reviews displayed on the homepage


## Payment & capacity upgrade (optional settings)

Add any of these to `config.php` (all are optional):

```php
define('PAY_MAYA_NUMBER', '0918-000-0000');   // shows Maya as a payment choice
define('PAY_MAYA_NAME',   'LORENCE Grand Hotel');
define('PAY_HOLD_HOURS',  24);                // unpaid reservations release the room after this long (0 = never)
```

- QR codes: put `gcash-qr.png`, `maya-qr.png` or `bank-qr.png` in `images/payment/` and they appear on the payment page automatically.
- Room photos: put `<room id>.jpg` in `images/rooms/`.
- Guest capacity: Admin -> Rooms. Guests cannot book more people than a room allows.
- Rejecting a payment in Admin -> Reservations asks for a reason, which the guest sees on the payment page.
