<?php

declare(strict_types=1);

namespace MageSuite\CronMonitoring\Test\Integration\Model\ResourceModel;

class AbandonedScheduleTest extends \MageSuite\CronMonitoring\Test\Integration\AbstractNotificationTestCase
{
    #[\Magento\TestFramework\Fixture\DbIsolation(true)]
    public function testItReturnsOnlyRunningSchedulesOlderThanOneDayAsStale(): void
    {
        $twoDaysAgo = gmdate('Y-m-d H:i:s', strtotime('-2 days'));
        $staleRunningScheduleId = $this->insertSchedule(\Magento\Cron\Model\Schedule::STATUS_RUNNING, ['scheduled_at' => $twoDaysAgo]);
        $freshRunningScheduleId = $this->insertSchedule(\Magento\Cron\Model\Schedule::STATUS_RUNNING, ['scheduled_at' => gmdate('Y-m-d H:i:s')]);
        $staleFailedScheduleId = $this->insertSchedule(\Magento\Cron\Model\Schedule::STATUS_ERROR, ['scheduled_at' => $twoDaysAgo]);

        $staleScheduleIds = $this->objectManager->get(\MageSuite\CronMonitoring\Model\ResourceModel\AbandonedSchedule::class)->getStaleRunningScheduleIds();

        $this->assertContains($staleRunningScheduleId, $staleScheduleIds);
        $this->assertNotContains($freshRunningScheduleId, $staleScheduleIds);
        $this->assertNotContains($staleFailedScheduleId, $staleScheduleIds);
    }
}
