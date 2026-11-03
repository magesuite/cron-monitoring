<?php

declare(strict_types=1);

namespace MageSuite\CronMonitoring\Model\Notification;

enum DailyLimitReservation
{
    case Denied;
    case Granted;
    case LastGranted;
}
