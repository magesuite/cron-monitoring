<?php

declare(strict_types=1);

namespace MageSuite\CronMonitoring\Service\Notification;

class RecipientList
{
    public function __construct(
        protected \Magento\Framework\Validator\EmailAddress $emailAddressValidator
    ) {
    }

    public function parse(string $value): array
    {
        return preg_split('/[\s,]+/', $value, -1, PREG_SPLIT_NO_EMPTY) ?: [];
    }

    public function getInvalidAddresses(string $value): array
    {
        return array_values(array_filter($this->parse($value), fn(string $email): bool => !$this->emailAddressValidator->isValid($email)));
    }
}
