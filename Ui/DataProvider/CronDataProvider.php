<?php

declare(strict_types=1);

namespace MageSuite\CronMonitoring\Ui\DataProvider;

class CronDataProvider extends \Magento\Framework\View\Element\UiComponent\DataProvider\DataProvider
{
    public const FULLTEXT_FIELD = 'fulltext';
    public const SEARCH_FIELD = 'job_code';

    public function addFilter(\Magento\Framework\Api\Filter $filter): void
    {
        if ($filter->getField() === self::FULLTEXT_FIELD) {
            $filter->setField(self::SEARCH_FIELD);
            $filter->setConditionType('like');
            $filter->setValue(sprintf('%%%s%%', str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], (string)$filter->getValue())));
        }

        parent::addFilter($filter);
    }
}
