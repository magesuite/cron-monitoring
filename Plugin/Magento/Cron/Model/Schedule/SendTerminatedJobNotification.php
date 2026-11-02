<?php

declare(strict_types=1);

namespace MageSuite\CronMonitoring\Plugin\Magento\Cron\Model\Schedule;

class SendTerminatedJobNotification
{
    public function __construct(
        protected \MageSuite\CronMonitoring\Model\ResourceModel\AbandonedSchedule $abandonedSchedule,
        protected \MageSuite\CronMonitoring\Service\Notification\AbandonedJobNotifierFactory $abandonedJobNotifierFactory
    ) {
    }

    public function aroundTryLockJob(\Magento\Cron\Model\Schedule $subject, callable $proceed): bool
    {
        $runningScheduleIds = $this->abandonedSchedule->getRunningScheduleIds((string)$subject->getJobCode());
        $result = $proceed();

        if ($runningScheduleIds !== []) {
            $this->abandonedJobNotifierFactory->create()->notifyTerminatedJobs($runningScheduleIds);
        }

        return $result;
    }
}
