<?php

declare(strict_types=1);

namespace MageSuite\CronMonitoring\Model\ResourceModel;

class AbandonedSchedule
{
    public const TIMED_OUT_MESSAGE = 'Time out';

    public function __construct(
        protected \Magento\Framework\App\ResourceConnection $resourceConnection
    ) {
    }

    public function getRunningScheduleIds(string $jobCode): array
    {
        $connection = $this->resourceConnection->getConnection();
        $select = $connection->select()
            ->from($this->resourceConnection->getTableName('cron_schedule'), ['schedule_id'])
            ->where('job_code = ?', $jobCode)
            ->where('status = ?', \Magento\Cron\Model\Schedule::STATUS_RUNNING);

        return array_map('intval', $connection->fetchCol($select));
    }

    public function getStaleRunningScheduleIds(): array
    {
        $connection = $this->resourceConnection->getConnection();
        $select = $connection->select()
            ->from($this->resourceConnection->getTableName('cron_schedule'), ['schedule_id'])
            ->where('status = ?', \Magento\Cron\Model\Schedule::STATUS_RUNNING)
            ->where('scheduled_at < UTC_TIMESTAMP() - INTERVAL 1 DAY');

        return array_map('intval', $connection->fetchCol($select));
    }

    public function claimTimedOutSchedule(int $scheduleId): bool
    {
        $affectedRows = $this->resourceConnection->getConnection()->update(
            $this->resourceConnection->getTableName('cron_schedule'),
            ['finished_at' => new \Magento\Framework\DB\Sql\Expression('UTC_TIMESTAMP()')],
            [
                'schedule_id = ?' => $scheduleId,
                'status = ?' => \Magento\Cron\Model\Schedule::STATUS_ERROR,
                'messages = ?' => self::TIMED_OUT_MESSAGE,
                'finished_at IS NULL'
            ]
        );

        return $affectedRows === 1;
    }
}
