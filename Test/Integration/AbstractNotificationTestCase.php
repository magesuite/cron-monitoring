<?php

declare(strict_types=1);

namespace MageSuite\CronMonitoring\Test\Integration;

abstract class AbstractNotificationTestCase extends \PHPUnit\Framework\TestCase
{
    protected const JOB_CODE = 'cron_monitoring_test_job';
    protected const ERROR_MESSAGE = 'Test job failure';
    protected const SCHEDULED_AT = '2026-01-01 10:00:00';

    protected ?\Magento\TestFramework\ObjectManager $objectManager;
    protected ?\Magento\TestFramework\Mail\Template\TransportBuilderMock $transportBuilder;
    protected ?\Magento\Cron\Model\ScheduleFactory $scheduleFactory;
    protected ?\Magento\Cron\Model\ResourceModel\Schedule $scheduleResource;
    protected array $sentMessages = [];

    protected function setUp(): void
    {
        $this->objectManager = \Magento\TestFramework\Helper\Bootstrap::getObjectManager();
        $this->transportBuilder = $this->objectManager->get(\Magento\TestFramework\Mail\Template\TransportBuilderMock::class);
        $this->scheduleFactory = $this->objectManager->get(\Magento\Cron\Model\ScheduleFactory::class);
        $this->scheduleResource = $this->objectManager->get(\Magento\Cron\Model\ResourceModel\Schedule::class);

        $this->sentMessages = [];
        $this->transportBuilder->clean();
        $this->transportBuilder->setOnMessageSentCallback(function (\Magento\Framework\Mail\EmailMessageInterface $message): void {
            $this->sentMessages[] = $message;
        });

        $this->replaceEmailSender($this->objectManager->create(\MageSuite\CronMonitoring\Service\Notification\EmailSender::class, ['transportBuilder' => $this->transportBuilder]));
    }

    protected function tearDown(): void
    {
        $this->transportBuilder->clean();
        $this->removeNotificationSharedInstances();
    }

    protected function replaceEmailSender(\MageSuite\CronMonitoring\Service\Notification\EmailSender $emailSender): void
    {
        $this->removeNotificationSharedInstances();
        $this->objectManager->addSharedInstance($emailSender, \MageSuite\CronMonitoring\Service\Notification\EmailSender::class);
    }

    protected function removeNotificationSharedInstances(): void
    {
        $this->objectManager->removeSharedInstance(\MageSuite\CronMonitoring\Service\Notification\EmailSender::class);
        $this->objectManager->removeSharedInstance(\MageSuite\CronMonitoring\Service\Notification\CronJobErrorNotifier::class);
        $this->objectManager->removeSharedInstance(\MageSuite\CronMonitoring\Service\Notification\AbandonedJobNotifier::class);
        $this->objectManager->removeSharedInstance(\MageSuite\CronMonitoring\Service\Notification\DailyLimit::class);
    }

    protected function saveSchedule(string $status, string $jobCode = self::JOB_CODE): \Magento\Cron\Model\Schedule
    {
        $schedule = $this->scheduleFactory->create();
        $schedule->setJobCode($jobCode);
        $schedule->setStatus($status);
        $schedule->setMessages(self::ERROR_MESSAGE);
        $schedule->setScheduledAt(self::SCHEDULED_AT);

        $this->scheduleResource->save($schedule);

        return $schedule;
    }

    protected function insertSchedule(string $status, array $data = []): int
    {
        $resourceConnection = $this->objectManager->get(\Magento\Framework\App\ResourceConnection::class);
        $connection = $resourceConnection->getConnection();
        $connection->insert($resourceConnection->getTableName('cron_schedule'), array_merge([
            'job_code' => self::JOB_CODE,
            'status' => $status,
            'scheduled_at' => self::SCHEDULED_AT
        ], $data));

        return (int)$connection->lastInsertId();
    }

    protected function getSentRecipients(): array
    {
        $recipients = [];

        foreach ($this->sentMessages as $message) {
            $recipients[] = $message->getTo()[0]->getEmail();
        }

        return $recipients;
    }
}
