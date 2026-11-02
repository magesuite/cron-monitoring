<?php

declare(strict_types=1);

namespace MageSuite\CronMonitoring\Test\Integration\Service\Notification;

class AbandonedJobNotifierTest extends \MageSuite\CronMonitoring\Test\Integration\AbstractNotificationTestCase
{
    #[\Magento\TestFramework\Fixture\DbIsolation(true)]
    #[\Magento\TestFramework\Fixture\Config('cron_monitoring/general/notifications_enabled', '1')]
    #[\Magento\TestFramework\Fixture\Config('cron_monitoring/general/cron_error_notification_recipients', 'first@example.com')]
    public function testItNotifiesAboutTimedOutJobOnlyOnceAcrossProcesses(): void
    {
        $timedOutMessage = \MageSuite\CronMonitoring\Model\ResourceModel\AbandonedSchedule::TIMED_OUT_MESSAGE;
        $timedOutScheduleId = $this->insertSchedule(\Magento\Cron\Model\Schedule::STATUS_ERROR, ['messages' => $timedOutMessage]);
        $stillRunningScheduleId = $this->insertSchedule(\Magento\Cron\Model\Schedule::STATUS_RUNNING);

        $this->createAbandonedJobNotifier()->notifyTimedOutJobs([$timedOutScheduleId, $stillRunningScheduleId]);
        $this->createAbandonedJobNotifier()->notifyTimedOutJobs([$timedOutScheduleId, $stillRunningScheduleId]);

        $this->assertCount(1, $this->sentMessages);
        $this->assertStringContainsString((string)$timedOutScheduleId, $this->sentMessages[0]->getBodyText());
        $this->assertStringContainsString($timedOutMessage, $this->sentMessages[0]->getBodyText());
    }

    protected function createAbandonedJobNotifier(): \MageSuite\CronMonitoring\Service\Notification\AbandonedJobNotifier
    {
        return $this->objectManager->create(\MageSuite\CronMonitoring\Service\Notification\AbandonedJobNotifier::class);
    }
}
