# AfroISO Institute & Consultants website

Public website and admin panel for AfroISO Institute & Consultants, Harare. Built on Laravel 13.

See [DEPLOY.md](DEPLOY.md) for setup and cPanel deployment.

## Scheduled reminders

Student reminders (an unpaid invoice three days after approval, and a course left untouched for seven days) are sent by `php artisan afroiso:reminders`. The server runs it once a day from one cron job, added in cPanel under Cron Jobs. The server clock is on India time, so 11:30 there is 08:00 in Harare:

```
30 11 * * * cd /home1/afroworld/repositories/afroiso-site && /opt/cpanel/ea-php83/root/usr/bin/php artisan afroiso:reminders >> /dev/null 2>&1
```

Use the `afroiso-uat` folder for the UAT site (already added there). The live site needs its own line when the student portal goes live. Without the cron job nothing breaks; the reminders are simply not sent.
