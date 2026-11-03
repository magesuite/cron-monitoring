<?php

declare(strict_types=1);

namespace MageSuite\CronMonitoring\Test\Integration\Plugin\Magento\Cron\Model\ResourceModel\Schedule;

class SendCronJobErrorNotificationTest extends \MageSuite\CronMonitoring\Test\Integration\AbstractNotificationTestCase
{
    protected const EXCLUDED_JOB_CODE = 'cron_monitoring_excluded_test_job';

    #[\Magento\TestFramework\Fixture\DbIsolation(true)]
    #[\Magento\TestFramework\Fixture\Config('cron_monitoring/general/notifications_enabled', '1')]
    #[\Magento\TestFramework\Fixture\Config('cron_monitoring/general/cron_error_notification_recipients', "first@example.com,\nsecond@example.com")]
    public function testItSendsNotificationToEveryRecipientWhenJobFails(): void
    {
        $schedule = $this->saveSchedule(\Magento\Cron\Model\Schedule::STATUS_ERROR);

        $this->assertSame(['first@example.com', 'second@example.com'], $this->getSentRecipients());

        foreach ($this->sentMessages as $message) {
            $body = $message->getBodyText();
            $this->assertStringContainsString(self::JOB_CODE, $body);
            $this->assertStringContainsString(self::ERROR_MESSAGE, $body);
            $this->assertStringContainsString((string)$schedule->getId(), $body);
        }
    }

    #[\Magento\TestFramework\Fixture\DbIsolation(true)]
    #[\Magento\TestFramework\Fixture\Config('cron_monitoring/general/notifications_enabled', '1')]
    #[\Magento\TestFramework\Fixture\Config('cron_monitoring/general/cron_error_notification_recipients', 'first@example.com')]
    public function testItDoesNotSendNotificationWhenJobSucceeds(): void
    {
        $this->saveSchedule(\Magento\Cron\Model\Schedule::STATUS_SUCCESS);

        $this->assertSame([], $this->sentMessages);
    }

    #[\Magento\TestFramework\Fixture\DbIsolation(true)]
    #[\Magento\TestFramework\Fixture\Config('cron_monitoring/general/notifications_enabled', '0')]
    #[\Magento\TestFramework\Fixture\Config('cron_monitoring/general/cron_error_notification_recipients', 'first@example.com')]
    public function testItDoesNotSendNotificationWhenNotificationsAreDisabled(): void
    {
        $this->saveSchedule(\Magento\Cron\Model\Schedule::STATUS_ERROR);

        $this->assertSame([], $this->sentMessages);
    }

    #[\Magento\TestFramework\Fixture\DbIsolation(true)]
    #[\Magento\TestFramework\Fixture\Config('cron_monitoring/general/notifications_enabled', '1')]
    #[\Magento\TestFramework\Fixture\Config('cron_monitoring/general/cron_error_notification_recipients', 'first@example.com')]
    public function testItDoesNotSendNotificationAgainWhenFailedJobIsSavedAgain(): void
    {
        $schedule = $this->saveSchedule(\Magento\Cron\Model\Schedule::STATUS_ERROR);
        $this->sentMessages = [];

        $reloadedSchedule = $this->scheduleFactory->create();
        $this->scheduleResource->load($reloadedSchedule, $schedule->getId());
        $reloadedSchedule->setMessages('Updated message');
        $this->scheduleResource->save($reloadedSchedule);

        $this->assertSame([], $this->sentMessages);
    }

    #[\Magento\TestFramework\Fixture\DbIsolation(true)]
    #[\Magento\TestFramework\Fixture\Config('cron_monitoring/general/notifications_enabled', '1')]
    #[\Magento\TestFramework\Fixture\Config('cron_monitoring/general/cron_error_notification_recipients', 'first@example.com')]
    public function testItDoesNotSendNotificationAgainWhenSameFailedJobInstanceIsSavedAgain(): void
    {
        $schedule = $this->saveSchedule(\Magento\Cron\Model\Schedule::STATUS_ERROR);

        $schedule->setMessages('Updated message');
        $this->scheduleResource->save($schedule);

        $this->assertCount(1, $this->sentMessages);
    }

    #[\Magento\TestFramework\Fixture\DbIsolation(true)]
    #[\Magento\TestFramework\Fixture\Config('cron_monitoring/general/notifications_enabled', '1')]
    #[\Magento\TestFramework\Fixture\Config('cron_monitoring/general/cron_error_notification_recipients', 'broken@example.com,second@example.com')]
    public function testItSendsNotificationToRemainingRecipientsWhenOneRecipientFails(): void
    {
        $this->transportBuilder->setOnMessageSentCallback(function (\Magento\Framework\Mail\EmailMessageInterface $message): void {
            if ($message->getTo()[0]->getEmail() === 'broken@example.com') {
                throw new \Magento\Framework\Exception\MailException(__('Mailbox is unavailable'));
            }

            $this->sentMessages[] = $message;
        });

        $this->saveSchedule(\Magento\Cron\Model\Schedule::STATUS_ERROR);

        $this->assertSame(['second@example.com'], $this->getSentRecipients());
    }

    #[\Magento\TestFramework\Fixture\DbIsolation(true)]
    #[\Magento\TestFramework\Fixture\Config('cron_monitoring/general/notifications_enabled', '1')]
    #[\Magento\TestFramework\Fixture\Config('cron_monitoring/general/cron_error_notification_recipients', " ,\n, ")]
    public function testItDoesNotSendNotificationWhenNoRecipientIsConfigured(): void
    {
        $emailSender = $this->createMock(\MageSuite\CronMonitoring\Service\Notification\EmailSender::class);
        $emailSender->expects($this->never())->method('send');
        $this->replaceEmailSender($emailSender);

        $this->saveSchedule(\Magento\Cron\Model\Schedule::STATUS_ERROR);
    }

    #[\Magento\TestFramework\Fixture\DbIsolation(true)]
    #[\Magento\TestFramework\Fixture\Config('cron_monitoring/general/notifications_enabled', '1')]
    #[\Magento\TestFramework\Fixture\Config('cron_monitoring/general/cron_error_notification_recipients', 'first@example.com')]
    #[\Magento\TestFramework\Fixture\Config('cron_monitoring/general/daily_notification_limit', '2')]
    public function testItInformsAboutReachedDailyLimitAndStopsSendingAfterIt(): void
    {
        $this->saveDailyNotificationCount($this->getToday(), 1);

        $this->saveSchedule(\Magento\Cron\Model\Schedule::STATUS_ERROR);
        $this->saveSchedule(\Magento\Cron\Model\Schedule::STATUS_ERROR);

        $this->assertCount(1, $this->sentMessages);
        $this->assertStringContainsString('daily limit', $this->sentMessages[0]->getBodyText());
    }

    #[\Magento\TestFramework\Fixture\DbIsolation(true)]
    #[\Magento\TestFramework\Fixture\Config('cron_monitoring/general/notifications_enabled', '1')]
    #[\Magento\TestFramework\Fixture\Config('cron_monitoring/general/cron_error_notification_recipients', 'first@example.com')]
    #[\Magento\TestFramework\Fixture\Config('cron_monitoring/general/daily_notification_limit', '2')]
    public function testItDoesNotMentionDailyLimitBeforeLastAllowedNotification(): void
    {
        $this->saveSchedule(\Magento\Cron\Model\Schedule::STATUS_ERROR);

        $this->assertCount(1, $this->sentMessages);
        $this->assertStringNotContainsString('daily limit', $this->sentMessages[0]->getBodyText());
    }

    #[\Magento\TestFramework\Fixture\DbIsolation(true)]
    #[\Magento\TestFramework\Fixture\Config('cron_monitoring/general/notifications_enabled', '1')]
    #[\Magento\TestFramework\Fixture\Config('cron_monitoring/general/cron_error_notification_recipients', 'first@example.com')]
    #[\Magento\TestFramework\Fixture\Config('cron_monitoring/general/daily_notification_limit', '0')]
    public function testItSendsNotificationWhenDailyLimitIsDisabled(): void
    {
        $this->saveDailyNotificationCount($this->getToday(), 100);

        $this->saveSchedule(\Magento\Cron\Model\Schedule::STATUS_ERROR);

        $this->assertCount(1, $this->sentMessages);
    }

    #[\Magento\TestFramework\Fixture\DbIsolation(true)]
    #[\Magento\TestFramework\Fixture\Config('cron_monitoring/general/notifications_enabled', '1')]
    #[\Magento\TestFramework\Fixture\Config('cron_monitoring/general/cron_error_notification_recipients', 'first@example.com')]
    #[\Magento\TestFramework\Fixture\Config('cron_monitoring/general/daily_notification_limit', '2')]
    public function testItDoesNotCountNotificationsFromPreviousDay(): void
    {
        $this->saveDailyNotificationCount($this->getYesterday(), 2);

        $this->saveSchedule(\Magento\Cron\Model\Schedule::STATUS_ERROR);

        $this->assertCount(1, $this->sentMessages);
    }

    #[\Magento\TestFramework\Fixture\DbIsolation(true)]
    #[\Magento\TestFramework\Fixture\Config('cron_monitoring/general/notifications_enabled', '1')]
    #[\Magento\TestFramework\Fixture\Config('cron_monitoring/general/cron_error_notification_recipients', 'first@example.com')]
    #[\Magento\TestFramework\Fixture\Config('cron_monitoring/general/daily_notification_limit', '1')]
    #[\Magento\TestFramework\Fixture\Config('cron_monitoring/general/excluded_job_codes', 'cron_monitoring_other_job,cron_monitoring_excluded_test_job')]
    public function testItSkipsExcludedJobWithoutUsingDailyLimit(): void
    {
        $this->saveSchedule(\Magento\Cron\Model\Schedule::STATUS_ERROR, self::EXCLUDED_JOB_CODE);
        $this->saveSchedule(\Magento\Cron\Model\Schedule::STATUS_ERROR);

        $this->assertCount(1, $this->sentMessages);
        $this->assertStringContainsString(self::JOB_CODE, $this->sentMessages[0]->getBodyText());
        $this->assertStringNotContainsString(self::EXCLUDED_JOB_CODE, $this->sentMessages[0]->getBodyText());
    }

    #[\Magento\TestFramework\Fixture\DbIsolation(true)]
    #[\Magento\TestFramework\Fixture\Config('cron_monitoring/general/notifications_enabled', '1')]
    #[\Magento\TestFramework\Fixture\Config('cron_monitoring/general/cron_error_notification_recipients', 'first@example.com')]
    #[\Magento\TestFramework\Fixture\Config('cron_monitoring/general/daily_notification_limit', '2')]
    public function testItDoesNotSendNotificationWhenDailyLimitLockIsHeldByAnotherProcess(): void
    {
        $lockManager = $this->createMock(\Magento\Framework\Lock\LockManagerInterface::class);
        $lockManager->method('lock')->willReturn(false);
        $lockManager->expects($this->never())->method('unlock');
        $this->replaceDailyLimitLockManager($lockManager);

        $this->saveSchedule(\Magento\Cron\Model\Schedule::STATUS_ERROR);

        $this->assertSame([], $this->sentMessages);
        $this->assertNull($this->objectManager->get(\Magento\Framework\FlagManager::class)->getFlagData(\MageSuite\CronMonitoring\Service\Notification\DailyLimit::FLAG_CODE));
    }

    #[\Magento\TestFramework\Fixture\DbIsolation(true)]
    #[\Magento\TestFramework\Fixture\Config('cron_monitoring/general/notifications_enabled', '1')]
    #[\Magento\TestFramework\Fixture\Config('cron_monitoring/general/cron_error_notification_recipients', 'first@example.com')]
    #[\Magento\TestFramework\Fixture\Config('cron_monitoring/general/daily_notification_limit', '1')]
    public function testItReleasesDailyLimitLockAfterReservingAndAfterDenying(): void
    {
        $lockManager = $this->createMock(\Magento\Framework\Lock\LockManagerInterface::class);
        $lockManager->expects($this->exactly(2))->method('lock')->with(\MageSuite\CronMonitoring\Service\Notification\DailyLimit::LOCK_NAME)->willReturn(true);
        $lockManager->expects($this->exactly(2))->method('unlock')->with(\MageSuite\CronMonitoring\Service\Notification\DailyLimit::LOCK_NAME)->willReturn(true);
        $this->replaceDailyLimitLockManager($lockManager);

        $this->saveSchedule(\Magento\Cron\Model\Schedule::STATUS_ERROR);
        $this->saveSchedule(\Magento\Cron\Model\Schedule::STATUS_ERROR);

        $this->assertCount(1, $this->sentMessages);
    }

    protected function replaceDailyLimitLockManager(\Magento\Framework\Lock\LockManagerInterface $lockManager): void
    {
        $dailyLimit = $this->objectManager->create(\MageSuite\CronMonitoring\Service\Notification\DailyLimit::class, ['lockManager' => $lockManager]);
        $this->objectManager->addSharedInstance($dailyLimit, \MageSuite\CronMonitoring\Service\Notification\DailyLimit::class);
    }

    protected function saveDailyNotificationCount(string $date, int $count): void
    {
        $flagManager = $this->objectManager->get(\Magento\Framework\FlagManager::class);
        $flagManager->saveFlag(\MageSuite\CronMonitoring\Service\Notification\DailyLimit::FLAG_CODE, [
            \MageSuite\CronMonitoring\Service\Notification\DailyLimit::KEY_DATE => $date,
            \MageSuite\CronMonitoring\Service\Notification\DailyLimit::KEY_COUNT => $count
        ]);
    }

    protected function getToday(): string
    {
        return $this->objectManager->get(\Magento\Framework\Stdlib\DateTime\TimezoneInterface::class)->date()->format('Y-m-d');
    }

    protected function getYesterday(): string
    {
        return $this->objectManager->get(\Magento\Framework\Stdlib\DateTime\TimezoneInterface::class)->date()->modify('-1 day')->format('Y-m-d');
    }
}
