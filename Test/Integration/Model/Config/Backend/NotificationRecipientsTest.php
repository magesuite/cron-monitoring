<?php

declare(strict_types=1);

namespace MageSuite\CronMonitoring\Test\Integration\Model\Config\Backend;

class NotificationRecipientsTest extends \PHPUnit\Framework\TestCase
{
    protected ?\Magento\Framework\ObjectManagerInterface $objectManager;

    protected function setUp(): void
    {
        $this->objectManager = \Magento\TestFramework\Helper\Bootstrap::getObjectManager();
    }

    public function testItRejectsListContainingInvalidAddress(): void
    {
        $notificationRecipients = $this->createNotificationRecipients("valid@example.com\nnot-an-email");

        $this->expectException(\Magento\Framework\Exception\ValidatorException::class);
        $this->expectExceptionMessage('not-an-email');

        $notificationRecipients->beforeSave();
    }

    public function testItAcceptsValidAddressesSeparatedByCommasSpacesAndNewLines(): void
    {
        $value = "first@example.com, second@example.com\nthird@example.com";
        $notificationRecipients = $this->createNotificationRecipients($value);

        $notificationRecipients->beforeSave();

        $this->assertSame($value, $notificationRecipients->getValue());
    }

    protected function createNotificationRecipients(string $value): \MageSuite\CronMonitoring\Model\Config\Backend\NotificationRecipients
    {
        $notificationRecipients = $this->objectManager->create(\MageSuite\CronMonitoring\Model\Config\Backend\NotificationRecipients::class);
        $notificationRecipients->setPath(\MageSuite\CronMonitoring\Helper\Configuration::CRON_ERROR_NOTIFICATION_RECIPIENTS_CONFIG_PATH);
        $notificationRecipients->setValue($value);

        return $notificationRecipients;
    }
}
