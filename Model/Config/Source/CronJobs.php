<?php

declare(strict_types=1);

namespace MageSuite\CronMonitoring\Model\Config\Source;

class CronJobs implements \Magento\Framework\Data\OptionSourceInterface
{
    public function __construct(
        protected \Magento\Cron\Model\ConfigInterface $cronConfig
    ) {
    }

    public function toOptionArray(): array
    {
        $jobsByGroup = $this->cronConfig->getJobs();
        ksort($jobsByGroup);

        $options = [];

        foreach ($jobsByGroup as $groupId => $jobs) {
            $options[] = ['label' => $groupId, 'value' => $this->getJobOptions(array_keys($jobs))];
        }

        return $options;
    }

    protected function getJobOptions(array $jobCodes): array
    {
        sort($jobCodes);

        return array_map(fn(string $jobCode): array => ['value' => $jobCode, 'label' => $jobCode], $jobCodes);
    }
}
