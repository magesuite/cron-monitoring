<?php

declare(strict_types=1);

namespace MageSuite\CronMonitoring\Controller\Adminhtml\Cron;

class Monitor extends \Magento\Backend\App\Action implements \Magento\Framework\App\Action\HttpGetActionInterface
{
    public const ADMIN_RESOURCE = 'MageSuite_CronMonitoring::cron_monitoring_settings';

    public function __construct(
        \Magento\Backend\App\Action\Context $context,
        protected \Magento\Framework\View\Result\PageFactory $resultPageFactory
    ) {
        parent::__construct($context);
    }

    public function execute(): \Magento\Framework\View\Result\Page
    {
        $resultPage = $this->resultPageFactory->create();
        $resultPage->getConfig()->getTitle()->prepend(__('Cron Jobs Monitor'));

        return $resultPage;
    }
}
