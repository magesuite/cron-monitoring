<?php

declare(strict_types=1);

namespace MageSuite\CronMonitoring\Test\Integration\Ui\DataProvider;

class CronDataProviderTest extends \MageSuite\CronMonitoring\Test\Integration\AbstractNotificationTestCase
{
    protected const DATA_SOURCE_NAME = 'cron_monitoring_cron_job_listing_data_source';

    #[\Magento\TestFramework\Fixture\DbIsolation(true)]
    public function testItFiltersByJobCodeFragmentForKeywordSearch(): void
    {
        $this->insertSchedule(\Magento\Cron\Model\Schedule::STATUS_SUCCESS, ['job_code' => 'cron_monitoring_search_alpha_job']);
        $this->insertSchedule(\Magento\Cron\Model\Schedule::STATUS_SUCCESS, ['job_code' => 'cron_monitoring_searchxalpha_job']);
        $this->insertSchedule(\Magento\Cron\Model\Schedule::STATUS_SUCCESS, ['job_code' => 'cron_monitoring_search_beta_job']);

        $cronDataProvider = $this->objectManager->create(\MageSuite\CronMonitoring\Ui\DataProvider\CronDataProvider::class, [
            'name' => self::DATA_SOURCE_NAME,
            'primaryFieldName' => 'schedule_id',
            'requestFieldName' => 'schedule_id'
        ]);
        $cronDataProvider->addFilter($this->createKeywordFilter('search_alpha'));

        $this->assertSame(['cron_monitoring_search_alpha_job'], $this->getJobCodes($cronDataProvider->getSearchResult()));
    }

    protected function createKeywordFilter(string $keyword): \Magento\Framework\Api\Filter
    {
        $filterBuilder = $this->objectManager->create(\Magento\Framework\Api\FilterBuilder::class);
        $filterBuilder->setField(\MageSuite\CronMonitoring\Ui\DataProvider\CronDataProvider::FULLTEXT_FIELD);
        $filterBuilder->setConditionType('fulltext');
        $filterBuilder->setValue($keyword);

        return $filterBuilder->create();
    }

    protected function getJobCodes(\Magento\Framework\Api\Search\SearchResultInterface $searchResult): array
    {
        $jobCodes = [];

        foreach ($searchResult->getItems() as $item) {
            $jobCodes[] = $item->getData('job_code');
        }

        return $jobCodes;
    }
}
