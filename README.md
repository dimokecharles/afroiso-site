# AfroISO Institute & Consultants website

Public website and admin panel for AfroISO Institute & Consultants, Harare. Built on Laravel 13.

See [DEPLOY.md](DEPLOY.md) for setup and cPanel deployment.

## Scheduled reminders

Student reminders (an unpaid invoice three days after approval, and a course left untouched for seven days) are sent by `php artisan afroiso:reminders`, which the Laravel scheduler runs every day at 08:00 Harare time. For that to happen the server needs one cron job, added once in cPanel under Cron Jobs, running every minute:

```
* * * * * cd /home1/afroworld/repositories/afroiso-site && /opt/cpanel/ea-php83/root/usr/bin/php artisan schedule:run >> /dev/null 2>&1
```

Use the `afroiso-uat` folder for the UAT site. Without the cron job nothing breaks; the reminders are simply not sent.
