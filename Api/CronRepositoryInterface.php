<?php

declare(strict_types=1);

namespace MageSuite\CronMonitoring\Api;

interface CronRepositoryInterface
{
    public function getList(\Magento\Framework\Api\SearchCriteriaInterface $searchCriteria): \Magento\Framework\Api\SearchResultsInterface;
}
