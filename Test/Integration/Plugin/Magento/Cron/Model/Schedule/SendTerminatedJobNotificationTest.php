<?php

declare(strict_types=1);

namespace MageSuite\CronMonitoring\Test\Integration\Plugin\Magento\Cron\Model\Schedule;

class SendTerminatedJobNotificationTest extends \MageSuite\CronMonitoring\Test\Integration\AbstractNotificationTestCase
{
    protected const OTHER_JOB_CODE = 'cron_monitoring_other_test_job';

    #[\Magento\TestFramework\Fixture\AppArea('crontab')]
    #[\Magento\TestFramework\Fixture\DbIsolation(true)]
    #[\Magento\TestFramework\Fixture\Config('cron_monitoring/general/notifications_enabled', '1')]
    #[\Magento\TestFramework\Fixture\Config('cron_monitoring/general/cron_error_notification_recipients', 'first@example.com')]
    public function testItNotifiesAboutTerminatedRunWhenSameJobIsLockedAgain(): void
    {
        $terminatedScheduleId = $this->insertSchedule(\Magento\Cron\Model\Schedule::STATUS_RUNNING);
        $this->insertSchedule(\Magento\Cron\Model\Schedule::STATUS_RUNNING, ['job_code' => self::OTHER_JOB_CODE]);
        $pendingSchedule = $this->saveSchedule(\Magento\Cron\Model\Schedule::STATUS_PENDING);

        $this->assertTrue($pendingSchedule->tryLockJob());

        $this->assertCount(1, $this->sentMessages);
        $body = $this->sentMessages[0]->getBodyText();
        $this->assertStringContainsString(self::JOB_CODE, $body);
        $this->assertStringContainsString((string)$terminatedScheduleId, $body);
        $this->assertStringContainsString('terminated unexpectedly', $body);
    }
}
