<?php

declare(strict_types=1);

namespace MageSuite\CronMonitoring\Helper;

class Configuration
{
    public const GENERAL_STORE_NAME_PATH = 'general/store_information/name';
    public const GENERAL_EMAIL_PATH = 'trans_email/ident_general/email';
    public const CRON_NOTIFICATIONS_ENABLED_CONFIG_PATH = 'cron_monitoring/general/notifications_enabled';
    public const CRON_ERROR_NOTIFICATION_RECIPIENTS_CONFIG_PATH = 'cron_monitoring/general/cron_error_notification_recipients';
    public const DAILY_NOTIFICATION_LIMIT_CONFIG_PATH = 'cron_monitoring/general/daily_notification_limit';
    public const EXCLUDED_JOB_CODES_CONFIG_PATH = 'cron_monitoring/general/excluded_job_codes';

    public function __construct(
        protected \Magento\Framework\App\Config\ScopeConfigInterface $scopeConfig,
        protected \MageSuite\CronMonitoring\Service\Notification\RecipientList $recipientList
    ) {
    }

    public function getStoreName(int $storeId = 0): string
    {
        return (string)$this->scopeConfig->getValue(self::GENERAL_STORE_NAME_PATH, \Magento\Store\Model\ScopeInterface::SCOPE_STORE, $storeId);
    }

    public function getGeneralContactEmail(int $storeId = 0): string
    {
        return (string)$this->scopeConfig->getValue(self::GENERAL_EMAIL_PATH, \Magento\Store\Model\ScopeInterface::SCOPE_STORE, $storeId);
    }

    public function isNotificationEnabled(): bool
    {
        return $this->scopeConfig->isSetFlag(self::CRON_NOTIFICATIONS_ENABLED_CONFIG_PATH);
    }

    public function getErrorNotificationRecipientsList(): array
    {
        return $this->recipientList->parse((string)$this->scopeConfig->getValue(self::CRON_ERROR_NOTIFICATION_RECIPIENTS_CONFIG_PATH));
    }

    public function getDailyNotificationLimit(): int
    {
        return (int)$this->scopeConfig->getValue(self::DAILY_NOTIFICATION_LIMIT_CONFIG_PATH);
    }

    public function getExcludedJobCodes(): array
    {
        $value = (string)$this->scopeConfig->getValue(self::EXCLUDED_JOB_CODES_CONFIG_PATH);

        if (empty($value)) {
            return [];
        }

        return array_values(array_filter(explode(',', $value)));
    }
}
