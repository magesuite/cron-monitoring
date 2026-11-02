<?php

declare(strict_types=1);

namespace MageSuite\CronMonitoring\Plugin\Magento\Cron\Observer\ProcessCronQueueObserver;

class SendTimedOutJobNotification
{
    public function __construct(
        protected \MageSuite\CronMonitoring\Model\ResourceModel\AbandonedSchedule $abandonedSchedule,
        protected \MageSuite\CronMonitoring\Service\Notification\AbandonedJobNotifierFactory $abandonedJobNotifierFactory
    ) {
    }

    public function aroundExecute(\Magento\Cron\Observer\ProcessCronQueueObserver $subject, callable $proceed, \Magento\Framework\Event\Observer $observer): void
    {
        $staleRunningScheduleIds = $this->abandonedSchedule->getStaleRunningScheduleIds();
        $proceed($observer);

        if ($staleRunningScheduleIds !== []) {
            $this->abandonedJobNotifierFactory->create()->notifyTimedOutJobs($staleRunningScheduleIds);
        }
    }
}
