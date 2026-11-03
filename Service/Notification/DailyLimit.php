<?php

declare(strict_types=1);

namespace MageSuite\CronMonitoring\Service\Notification;

class DailyLimit
{
    public const FLAG_CODE = 'cron_monitoring_daily_notifications';
    public const KEY_DATE = 'date';
    public const KEY_COUNT = 'count';
    public const LOCK_NAME = 'cron_monitoring_daily_notification_limit';
    public const LOCK_TIMEOUT = 10;

    public function __construct(
        protected \Magento\Framework\FlagManager $flagManager,
        protected \Magento\Framework\Stdlib\DateTime\TimezoneInterface $timezone,
        protected \MageSuite\CronMonitoring\Helper\Configuration $configuration,
        protected \Magento\Framework\Lock\LockManagerInterface $lockManager,
        protected \Psr\Log\LoggerInterface $logger
    ) {
    }

    public function reserve(): \MageSuite\CronMonitoring\Model\Notification\DailyLimitReservation
    {
        $limit = $this->configuration->getDailyNotificationLimit();

        if ($limit <= 0) {
            return \MageSuite\CronMonitoring\Model\Notification\DailyLimitReservation::Granted;
        }

        if (!$this->lockManager->lock(self::LOCK_NAME, self::LOCK_TIMEOUT)) {
            $this->logger->warning(sprintf('Cron monitoring notification skipped, the daily limit lock "%s" could not be acquired.', self::LOCK_NAME));

            return \MageSuite\CronMonitoring\Model\Notification\DailyLimitReservation::Denied;
        }

        try {
            return $this->reserveWithinLimit($limit);
        } finally {
            $this->lockManager->unlock(self::LOCK_NAME);
        }
    }

    protected function reserveWithinLimit(int $limit): \MageSuite\CronMonitoring\Model\Notification\DailyLimitReservation
    {
        $todayCount = $this->getTodayCount();

        if ($todayCount >= $limit) {
            return \MageSuite\CronMonitoring\Model\Notification\DailyLimitReservation::Denied;
        }

        $reservedCount = $todayCount + 1;
        $this->flagManager->saveFlag(self::FLAG_CODE, [self::KEY_DATE => $this->getToday(), self::KEY_COUNT => $reservedCount]);

        if ($reservedCount === $limit) {
            return \MageSuite\CronMonitoring\Model\Notification\DailyLimitReservation::LastGranted;
        }

        return \MageSuite\CronMonitoring\Model\Notification\DailyLimitReservation::Granted;
    }

    protected function getTodayCount(): int
    {
        $flagData = $this->flagManager->getFlagData(self::FLAG_CODE);

        if (!is_array($flagData) || ($flagData[self::KEY_DATE] ?? null) !== $this->getToday()) {
            return 0;
        }

        return (int)$flagData[self::KEY_COUNT];
    }

    protected function getToday(): string
    {
        return $this->timezone->date()->format('Y-m-d');
    }
}
