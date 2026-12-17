<p align="center"><a href="https://laravel.com" target="_blank"><img src="https://raw.githubusercontent.com/laravel/art/master/logo-lockup/5%20SVG/2%20CMYK/1%20Full%20Color/laravel-logolockup-cmyk-red.svg" width="400" alt="Laravel Logo"></a></p>

<p align="center">
<a href="https://github.com/laravel/framework/actions"><img src="https://github.com/laravel/framework/workflows/tests/badge.svg" alt="Build Status"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/dt/laravel/framework" alt="Total Downloads"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/v/laravel/framework" alt="Latest Stable Version"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/l/laravel/framework" alt="License"></a>
</p>

## About Laravel

Laravel is a web application framework with expressive, elegant syntax. We believe development must be an enjoyable and creative experience to be truly fulfilling. Laravel takes the pain out of development by easing common tasks used in many web projects, such as:

- [Simple, fast routing engine](https://laravel.com/docs/routing).
- [Powerful dependency injection container](https://laravel.com/docs/container).
- Multiple back-ends for [session](https://laravel.com/docs/session) and [cache](https://laravel.com/docs/cache) storage.
- Expressive, intuitive [database ORM](https://laravel.com/docs/eloquent).
- Database agnostic [schema migrations](https://laravel.com/docs/migrations).
- [Robust background job processing](https://laravel.com/docs/queues).
- [Real-time event broadcasting](https://laravel.com/docs/broadcasting).

Laravel is accessible, powerful, and provides tools required for large, robust applications.

## Scheduled appointment reminders

The application sends reminders for approved appointments one day before their appointment date, at 9:00 AM in the configured application timezone. Configure the system cron to run Laravel's scheduler every minute:

```cron
* * * * * cd /path-to-project && php artisan schedule:run >> /dev/null 2>&1
```

## Contact form API

Submit the website contact form with `POST /api/v1/contact-requests`. The endpoint is public and rate-limited to 10 requests per minute per IP. Configure `RECAPTCHA_SECRET_KEY` with the Google reCAPTCHA secret; the submitted `g-recaptcha-response` is verified server-side and is never stored.

Required JSON fields are `full_name`, `email`, `message`, and `g-recaptcha-response`. Names are limited to 150 characters, email addresses to 254, and messages to 10 to 5,000 characters. Optional phone numbers may contain 7 to 15 digits and common formatting characters; `service` is limited to 150 characters. A successful request returns HTTP 201; invalid form data or an unsuccessful CAPTCHA verification returns HTTP 422.

## Quote API

Authenticated non-customer users can manage quotes at `/api/v1/quotes`: `GET` lists quotes, `POST` creates, `GET /{id}` views, `PUT` or `PATCH /{id}` replaces the quote and its items, and `DELETE /{id}` deletes it (administrator only). `GET /api/v1/quotes/next-number` previews the next quote number. List filters are `quote_number`, `quote_date` (`YYYY-MM-DD`), `customer_name`, `customer_phone`, and `per_page` (1–100).

Create and update requests use `quote_date`, `customer_name`, `customer_phone`, `service_id`, `discount_type` (`percentage` or `fixed`), `discount_value`, and an `items` array. Customer ID/email, brand, vehicle, pricing tier, and notes are optional. Each item requires `package_type` (`base`, `addon`, or `custom`), `package_name`, `unit_price`, and `quantity`; `package_id`, `pricing_tier_id`, `pricing_tier_name`, and `pricing_tier_price` are optional. The server calculates line totals, subtotal, discount, GST (5% by default), and final total; GST is charged after discount. Catalog values and quote details are stored as snapshots.

Example itemized quote:

```json
{
  "quote_date": "2026-11-26",
  "customer_name": "Kayleen Mitchell",
  "customer_phone": "+14039015199",
  "service_id": 1,
  "discount_type": "percentage",
  "discount_value": 0,
  "items": [
    {
      "package_type": "base",
      "package_name": "Full Detailing",
      "unit_price": 250,
      "quantity": 1
    }
  ]
}
```

## Learning Laravel

Laravel has the most extensive and thorough [documentation](https://laravel.com/docs) and video tutorial library of all modern web application frameworks, making it a breeze to get started with the framework.

In addition, [Laracasts](https://laracasts.com) contains thousands of video tutorials on a range of topics including Laravel, modern PHP, unit testing, and JavaScript. Boost your skills by digging into our comprehensive video library.

You can also watch bite-sized lessons with real-world projects on [Laravel Learn](https://laravel.com/learn), where you will be guided through building a Laravel application from scratch while learning PHP fundamentals.

## Agentic Development

Laravel's predictable structure and conventions make it ideal for AI coding agents like Claude Code, Cursor, and GitHub Copilot. Install [Laravel Boost](https://laravel.com/docs/ai) to supercharge your AI workflow:

```bash
composer require laravel/boost --dev

php artisan boost:install
```

Boost provides your agent 15+ tools and skills that help agents build Laravel applications while following best practices.

## Contributing

Thank you for considering contributing to the Laravel framework! The contribution guide can be found in the [Laravel documentation](https://laravel.com/docs/contributions).

## Code of Conduct

In order to ensure that the Laravel community is welcoming to all, please review and abide by the [Code of Conduct](https://laravel.com/docs/contributions#code-of-conduct).

## Security Vulnerabilities

If you discover a security vulnerability within Laravel, please send an e-mail to Taylor Otwell via [taylor@laravel.com](mailto:taylor@laravel.com). All security vulnerabilities will be promptly addressed.

## License

The Laravel framework is open-sourced software licensed under the [MIT license](https://opensource.org/licenses/MIT).
