<?php

declare(strict_types=1);

namespace MageSuite\CronMonitoring\Plugin\Magento\Cron\Model\ResourceModel\Schedule;

class SendCronJobErrorNotification
{
    public function __construct(
        protected \MageSuite\CronMonitoring\Service\Notification\CronJobErrorNotifierFactory $cronJobErrorNotifierFactory
    ) {
    }

    public function afterSave(
        \Magento\Cron\Model\ResourceModel\Schedule $subject,
        \Magento\Cron\Model\ResourceModel\Schedule $result,
        \Magento\Cron\Model\Schedule $schedule
    ): \Magento\Cron\Model\ResourceModel\Schedule {
        if (!$this->hasStatusChangedToError($schedule)) {
            return $result;
        }

        $schedule->setOrigData('status', $schedule->getStatus());
        $this->cronJobErrorNotifierFactory->create()->notify($schedule);

        return $result;
    }

    protected function hasStatusChangedToError(\Magento\Cron\Model\Schedule $schedule): bool
    {
        return $schedule->getStatus() === \Magento\Cron\Model\Schedule::STATUS_ERROR && $schedule->dataHasChangedFor('status');
    }
}
