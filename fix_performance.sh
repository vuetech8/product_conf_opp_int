#!/bin/bash
# Performance fix script for iist_opportunity

echo "=== Fixing Database Locks and Performance Issues ==="

# 1. Kill any stuck cron jobs
echo "1. Checking for stuck cron jobs..."
lando drush state:delete system.cron_last

# 2. Clear all locks
echo "2. Clearing database locks..."
lando drush sql-query "DELETE FROM semaphore WHERE name LIKE 'cron%';"
lando drush sql-query "DELETE FROM semaphore WHERE expire < UNIX_TIMESTAMP();"

# 3. Truncate cache tables (faster than cache rebuild)
echo "3. Truncating cache tables..."
lando drush sql-query "TRUNCATE TABLE cache_bootstrap;"
lando drush sql-query "TRUNCATE TABLE cache_config;"
lando drush sql-query "TRUNCATE TABLE cache_container;"
lando drush sql-query "TRUNCATE TABLE cache_data;"
lando drush sql-query "TRUNCATE TABLE cache_default;"
lando drush sql-query "TRUNCATE TABLE cache_discovery;"
lando drush sql-query "TRUNCATE TABLE cache_dynamic_page_cache;"
lando drush sql-query "TRUNCATE TABLE cache_entity;"
lando drush sql-query "TRUNCATE TABLE cache_menu;"
lando drush sql-query "TRUNCATE TABLE cache_page;"
lando drush sql-query "TRUNCATE TABLE cache_render;"

# 4. Clear tempstore (causing lock issues)
echo "4. Clearing tempstore..."
lando drush sql-query "TRUNCATE TABLE key_value_expire;"

# 5. Clear watchdog (database bloat)
echo "5. Clearing watchdog logs..."
lando drush sql-query "TRUNCATE TABLE watchdog;"

# 6. Optimize database tables
echo "6. Optimizing database tables..."
lando drush sql-query "OPTIMIZE TABLE cache_config, cache_bootstrap, cache_container, semaphore, key_value_expire;"

# 7. Rebuild cache
echo "7. Rebuilding Drupal cache..."
lando drush cr

echo "=== Performance fixes complete! ==="
echo ""
echo "Additional recommendations:"
echo "- Disable stage_file_proxy if not needed for local dev"
echo "- Check MySQL configuration for innodb_lock_wait_timeout"
echo "- Monitor database for long-running queries"
