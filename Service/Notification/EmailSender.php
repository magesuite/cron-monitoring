<?php

declare(strict_types=1);

namespace MageSuite\CronMonitoring\Service\Notification;

class EmailSender
{
    public function __construct(
        protected \Magento\Framework\Translate\Inline\StateInterface $inlineTranslation,
        protected \Magento\Framework\Mail\Template\TransportBuilder $transportBuilder,
        protected \Psr\Log\LoggerInterface $logger
    ) {
    }

    public function send(\MageSuite\CronMonitoring\Model\Notification\Email\AbstractEmailNotification $notification): void
    {
        foreach ($notification->getRecipients() as $recipient) {
            $this->sendToRecipient($notification, $recipient);
        }
    }

    protected function sendToRecipient(\MageSuite\CronMonitoring\Model\Notification\Email\AbstractEmailNotification $notification, string $email): void
    {
        $this->inlineTranslation->suspend();

        try {
            $this->transportBuilder
                ->setTemplateIdentifier($notification->getTemplateIdentifier())
                ->setTemplateOptions($notification->getTemplateOptions())
                ->setFromByScope($notification->getSenderData(), $notification->getStoreId())
                ->addTo($email)
                ->setTemplateVars($notification->getTemplateVariables());

            $this->transportBuilder->getTransport()->sendMessage();
        } catch (\Exception $e) {
            $this->logger->error(sprintf('Cron monitoring notification "%s" could not be sent: %s', $notification->getTemplateIdentifier(), $e->getMessage()));
        } finally {
            $this->inlineTranslation->resume();
        }
    }
}
