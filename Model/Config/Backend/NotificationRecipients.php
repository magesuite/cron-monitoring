<?php

declare(strict_types=1);

namespace MageSuite\CronMonitoring\Model\Config\Backend;

class NotificationRecipients extends \Magento\Framework\App\Config\Value
{
    public function __construct(
        \Magento\Framework\Model\Context $context,
        \Magento\Framework\Registry $registry,
        \Magento\Framework\App\Config\ScopeConfigInterface $config,
        \Magento\Framework\App\Cache\TypeListInterface $cacheTypeList,
        protected \MageSuite\CronMonitoring\Service\Notification\RecipientList $recipientList,
        ?\Magento\Framework\Model\ResourceModel\AbstractResource $resource = null,
        ?\Magento\Framework\Data\Collection\AbstractDb $resourceCollection = null,
        array $data = []
    ) {
        parent::__construct($context, $registry, $config, $cacheTypeList, $resource, $resourceCollection, $data);
    }

    public function beforeSave(): self
    {
        $invalidAddresses = $this->recipientList->getInvalidAddresses((string)$this->getValue());

        if ($invalidAddresses !== []) {
            throw new \Magento\Framework\Exception\ValidatorException(__('Invalid email address in Cron Error Notification Recipients: %1', implode(', ', $invalidAddresses)));
        }

        return parent::beforeSave();
    }
}
