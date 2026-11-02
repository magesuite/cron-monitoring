<?php

declare(strict_types=1);

namespace MageSuite\CronMonitoring\Service\Notification;

class DailyLimit
{
    public const FLAG_CODE = 'cron_monitoring_daily_notifications';
    public const KEY_DATE = 'date';
    public const KEY_COUNT = 'count';

    public function __construct(
        protected \Magento\Framework\FlagManager $flagManager,
        protected \Magento\Framework\Stdlib\DateTime\TimezoneInterface $timezone,
        protected \MageSuite\CronMonitoring\Helper\Configuration $configuration
    ) {
    }

    public function isReached(): bool
    {
        $limit = $this->configuration->getDailyNotificationLimit();

        return $limit > 0 && $this->getTodayCount() >= $limit;
    }

    public function isLastAllowed(): bool
    {
        $limit = $this->configuration->getDailyNotificationLimit();

        return $limit > 0 && $this->getTodayCount() === $limit - 1;
    }

    public function register(): void
    {
        $this->flagManager->saveFlag(self::FLAG_CODE, [self::KEY_DATE => $this->getToday(), self::KEY_COUNT => $this->getTodayCount() + 1]);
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
