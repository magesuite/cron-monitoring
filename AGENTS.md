# MageSuite_CronMonitoring

## Overview

- Module: `MageSuite_CronMonitoring`
- Namespace: `MageSuite\CronMonitoring`
- Package: `creativestyle/magesuite-cron-monitoring`
- GitLab repo: `magesuite/cron-monitoring`
- Project: reusable MageSuite module (MGS-5643)
- Depends on:
  - `Magento_Cron`: `cron_schedule` table, schedule model/resource model and `ProcessCronQueueObserver` the plugins hook into
  - `Magento_Email`: the error notification email template
- Admin config: MageSuite tab, section `cron_monitoring` (default scope only)
- ACL: `MageSuite_CronMonitoring::cron_monitoring_settings` (used by the grid, menu item, controller and config section)
- Config reader: `Helper/Configuration.php`

## Summary

Adds an admin grid of the `cron_schedule` table (System > Tools > Cron Monitoring) and emails a configurable list of recipients whenever a cron job ends in an error. Notifications cover jobs that throw, jobs terminated unexpectedly (fatal error, killed process) and jobs Magento marks as timed out, with a daily notification limit and a list of excluded job codes.

## Features

### 1. Cron jobs grid (MGS-5643)

- Entry: menu `MageSuite_CronMonitoring::cron_monitoring` under `Magento_Backend::system_tools`, action `cron_monitoring/cron/monitor` (`Controller/Adminhtml/Cron/Monitor.php`, GET), layout `view/adminhtml/layout/cron_monitoring_cron_monitor.xml`, UI listing `view/adminhtml/ui_component/cron_monitoring_cron_listing.xml`
- Logic:
  - data source `cron_monitoring_cron_job_listing_data_source` is a `SearchResult` virtual type over `cron_schedule`, registered in `etc/di.xml`
  - `Ui/DataProvider/CronDataProvider.php` turns the keyword search into an escaped `LIKE` on `job_code`
  - `Ui/Component/Listing/Column/CronStatus.php` renders status as severity badges; colours of pending/running/missed come from `view/adminhtml/web/css/source/_module.less`
- Gotchas:
  - read-only grid: no mass actions or buttons, nothing is deleted

### 2. Error notification for failed jobs (MGS-5643)

- Entry: `Plugin/Magento/Cron/Model/ResourceModel/Schedule/SendCronJobErrorNotification.php`, `afterSave` on `Magento\Cron\Model\ResourceModel\Schedule`, global `etc/di.xml`, sortOrder 10
- Config: `cron_monitoring/general/notifications_enabled` (no default, off), `cron_error_notification_recipients` (empty; comma/whitespace separated, validated on save by `Model/Config/Backend/NotificationRecipients.php`), `excluded_job_codes` (empty multiselect of all jobs from `Magento\Cron\Model\ConfigInterface`)
- Logic:
  - fires only when `status` changed to `error` in this save; it then sets `origData('status')` so a second save of the same instance does not notify again
  - `Service/Notification/CronJobErrorNotifier.php`: skip when disabled, job excluded or no recipients; then reserve the daily limit and send
  - `Service/Notification/EmailSender.php` sends one email per recipient (template `cron_job_error_notification`, adminhtml area, store 0, sender = store name + general contact at default scope); a failing recipient is logged and the others still get the email
- Gotchas:
  - `missed` jobs are not notified, only `error`
  - excluded jobs do not consume the daily limit

### 3. Terminated and timed-out jobs

- Why: Magento flips such jobs to `error` with a direct SQL update, so the resource model `afterSave` plugin never sees them
- Entry: `etc/crontab/di.xml` (crontab area only), sortOrder 10:
  - `Plugin/Magento/Cron/Model/Schedule/SendTerminatedJobNotification.php`, `aroundTryLockJob` on `Magento\Cron\Model\Schedule`
  - `Plugin/Magento/Cron/Observer/ProcessCronQueueObserver/SendTimedOutJobNotification.php`, `aroundExecute` on `ProcessCronQueueObserver`
- Logic:
  - terminated: before `tryLockJob()` collects `running` schedule ids of the same job code; core marks them `error` inside the call; afterwards the ones now in `error` are notified with a fixed "terminated unexpectedly" message
  - timed out: before the queue run collects `running` schedules older than 1 day (same condition as core `cleanupRunningJobs()`, message `Time out`); afterwards each one is "claimed" by setting `finished_at` where it is still `error` + `Time out` + `finished_at IS NULL`, and only claimed rows are notified
- Gotchas:
  - the claim via `finished_at` is what keeps parallel cron processes (one per group) from sending the same timeout twice; do not drop it
  - `Model/ResourceModel/AbandonedSchedule::TIMED_OUT_MESSAGE` must match the core message `Time out`

### 4. Daily notification limit (MGS-5643)

- Entry: `Service/Notification/DailyLimit.php`
- Config: `cron_monitoring/general/daily_notification_limit`, default `5`; `0` disables the limit
- DB: flag `cron_monitoring_daily_notifications` (`flag` table) storing `{date, count}`
- Logic:
  - one reservation per notification (not per recipient), under lock `cron_monitoring_daily_notification_limit` (10 s timeout)
  - the day is the store-timezone date (`TimezoneInterface`), so the counter resets at local midnight
  - the last allowed email carries `is_limit_reached`, and the template says further errors are suppressed until midnight
- Gotchas:
  - when the lock cannot be acquired the notification is dropped (logged as warning), not queued

## Dead code

- `Api/CronRepositoryInterface.php` and `Model/CronRepository.php` (preference in `etc/di.xml`): no caller found in `vendor/creativestyle` or `app/code`; the grid uses the UI data provider, not the repository

## Tests

- `Test/Integration/`: error notification plugin (send, no resend, disabled, no recipients, failing recipient, daily limit incl. previous day, lock held/released, excluded job), terminated jobs, timed-out jobs once across processes, stale schedule selection, recipient validation, status column, keyword search
- `vendor/bin/phing tests:integration -Dfolder=vendor/creativestyle/magesuite-cron-monitoring/Test/Integration/` (run as in `mgs-cli`)
- `etc/crontab/di.xml` plugins live in the crontab area; run `tests:cleanup` first when they seem not to intercept
