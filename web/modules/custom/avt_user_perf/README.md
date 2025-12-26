# AVT User Performance

Logs end-to-end time for POST requests to the admin user create route (`/admin/people/create`).

## Enable

```bash
cd web
../vendor/bin/drush en avt_user_perf -y
../vendor/bin/drush cr
```

## View timings
Check Recent log messages at `/admin/reports/dblog` for entries under channel `user_perf` like:

```
Admin user create POST took 3.241 sec
```

Use with Webprofiler to drill into exact code hotspots.
