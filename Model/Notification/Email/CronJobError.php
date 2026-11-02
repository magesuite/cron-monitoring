<?php

declare(strict_types=1);

namespace MageSuite\CronMonitoring\Model\Notification\Email;

class CronJobError extends \MageSuite\CronMonitoring\Model\Notification\Email\AbstractEmailNotification
{
    public function getStoreId(): ?int
    {
        return null;
    }

    public function getTemplateIdentifier(): string
    {
        return 'cron_job_error_notification';
    }

    public function getTemplateOptions(): array
    {
        return [
            'area' => \Magento\Framework\App\Area::AREA_ADMINHTML,
            'store' => \Magento\Store\Model\Store::DEFAULT_STORE_ID
        ];
    }
}
