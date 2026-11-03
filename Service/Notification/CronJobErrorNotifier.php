<?php

declare(strict_types=1);

namespace MageSuite\CronMonitoring\Service\Notification;

class CronJobErrorNotifier
{
    public function __construct(
        protected \MageSuite\CronMonitoring\Helper\Configuration $configuration,
        protected \MageSuite\CronMonitoring\Model\Notification\Email\CronJobErrorFactory $cronJobErrorFactory,
        protected \MageSuite\CronMonitoring\Service\Notification\EmailSender $emailSender,
        protected \MageSuite\CronMonitoring\Service\Notification\DailyLimit $dailyLimit
    ) {
    }

    public function notify(\Magento\Cron\Model\Schedule $schedule, ?string $message = null): void
    {
        if (!$this->configuration->isNotificationEnabled() || $this->isJobExcluded($schedule)) {
            return;
        }

        $recipients = $this->configuration->getErrorNotificationRecipientsList();

        if ($recipients === []) {
            return;
        }

        $reservation = $this->dailyLimit->reserve();

        if ($reservation === \MageSuite\CronMonitoring\Model\Notification\DailyLimitReservation::Denied) {
            return;
        }

        $cronJobErrorEmail = $this->cronJobErrorFactory->create();
        $cronJobErrorEmail->setTemplateVariables([
            'schedule' => $schedule,
            'message' => $message ?? $schedule->getMessages(),
            'is_limit_reached' => $reservation === \MageSuite\CronMonitoring\Model\Notification\DailyLimitReservation::LastGranted
        ]);
        $cronJobErrorEmail->setRecipients($recipients);

        $this->emailSender->send($cronJobErrorEmail);
    }

    protected function isJobExcluded(\Magento\Cron\Model\Schedule $schedule): bool
    {
        return in_array($schedule->getJobCode(), $this->configuration->getExcludedJobCodes(), true);
    }
}
