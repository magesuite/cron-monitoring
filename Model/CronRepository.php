<?php

declare(strict_types=1);

namespace MageSuite\CronMonitoring\Model;

class CronRepository implements \MageSuite\CronMonitoring\Api\CronRepositoryInterface
{
    public function __construct(
        protected \Magento\Cron\Model\ResourceModel\Schedule\CollectionFactory $collectionFactory,
        protected \Magento\Framework\Api\SearchCriteria\CollectionProcessorInterface $collectionProcessor,
        protected \Magento\Framework\Api\SearchResultsInterfaceFactory $searchResultFactory
    ) {
    }

    public function getList(\Magento\Framework\Api\SearchCriteriaInterface $searchCriteria): \Magento\Framework\Api\SearchResultsInterface
    {
        $collection = $this->collectionFactory->create();
        $this->collectionProcessor->process($searchCriteria, $collection);

        $searchResult = $this->searchResultFactory->create();
        $searchResult->setItems($collection->getItems());
        $searchResult->setTotalCount($collection->getSize());
        $searchResult->setSearchCriteria($searchCriteria);

        return $searchResult;
    }
}
