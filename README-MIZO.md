# Mizo E-Book Store

Laravel, Blade leh Tailwind CSS hmanga PDF e-book marketplace.

## Roles

- **Admin**: Seller upload book approve/reject theitu.
- **Seller**: Book details, cover image leh PDF upload theitu.
- **Buyer**: Book lei hnuah anmahni Library atangin PDF download theitu.

## Run dan

1. MySQL-ah database siam: `CREATE DATABASE mizo_ebook_store;`
2. `.env` ah DB username/password hi i MySQL nena inmil rawh.
3. Dependencies install: `composer install`
4. App key siam: `php artisan key:generate`
5. Tables leh sample categories siam: `php artisan migrate --seed`
6. Public cover image storage link: `php artisan storage:link`
7. Server run: `php artisan serve`

Browser-ah `http://127.0.0.1:8000` open rawh.

Admin account atan user pakhat register hnuah database `users` table-ah `role` chu `admin` ah update rawh.

> Payment function chu demo purchase a ni. Online payment gateway (Razorpay/Stripe) belh hma chuan PDF download hi paid payment confirm hnuah chauh enable tur a ni.
