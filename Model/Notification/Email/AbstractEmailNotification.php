<?php

declare(strict_types=1);

namespace MageSuite\CronMonitoring\Model\Notification\Email;

abstract class AbstractEmailNotification
{
    protected array $templateVariables = [];
    protected array $recipients = [];

    public function __construct(
        protected \MageSuite\CronMonitoring\Helper\Configuration $configuration
    ) {
    }

    abstract public function getStoreId(): ?int;

    abstract public function getTemplateIdentifier(): string;

    abstract public function getTemplateOptions(): array;

    public function getSenderData(): array
    {
        return [
            'name' => $this->configuration->getStoreName(),
            'email' => $this->configuration->getGeneralContactEmail()
        ];
    }

    public function setTemplateVariables(array $variables): void
    {
        $this->templateVariables = $variables;
    }

    public function getTemplateVariables(): array
    {
        return $this->templateVariables;
    }

    public function setRecipients(array $recipients): void
    {
        $this->recipients = $recipients;
    }

    public function getRecipients(): array
    {
        return $this->recipients;
    }
}
