<?php

declare(strict_types=1);

namespace MageSuite\CronMonitoring\Service\Notification;

class AbandonedJobNotifier
{
    public const TERMINATED_JOB_MESSAGE = 'Cron job was terminated unexpectedly, e.g. by a fatal error or a killed process.';

    public function __construct(
        protected \MageSuite\CronMonitoring\Model\ResourceModel\AbandonedSchedule $abandonedSchedule,
        protected \Magento\Cron\Model\ResourceModel\Schedule\CollectionFactory $scheduleCollectionFactory,
        protected \MageSuite\CronMonitoring\Service\Notification\CronJobErrorNotifier $cronJobErrorNotifier
    ) {
    }

    public function notifyTerminatedJobs(array $scheduleIds): void
    {
        foreach ($this->getFailedSchedules($scheduleIds) as $schedule) {
            $this->cronJobErrorNotifier->notify($schedule, self::TERMINATED_JOB_MESSAGE);
        }
    }

    public function notifyTimedOutJobs(array $scheduleIds): void
    {
        $claimedScheduleIds = array_filter($scheduleIds, fn(int $scheduleId): bool => $this->abandonedSchedule->claimTimedOutSchedule($scheduleId));

        foreach ($this->getFailedSchedules($claimedScheduleIds) as $schedule) {
            $this->cronJobErrorNotifier->notify($schedule);
        }
    }

    protected function getFailedSchedules(array $scheduleIds): array
    {
        if ($scheduleIds === []) {
            return [];
        }

        $scheduleCollection = $this->scheduleCollectionFactory->create();
        $scheduleCollection->addFieldToFilter('schedule_id', ['in' => $scheduleIds]);
        $scheduleCollection->addFieldToFilter('status', \Magento\Cron\Model\Schedule::STATUS_ERROR);

        return $scheduleCollection->getItems();
    }
}
