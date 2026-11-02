<?php

declare(strict_types=1);

namespace MageSuite\CronMonitoring\Model\Config\Source;

class CronStatus implements \Magento\Framework\Data\OptionSourceInterface
{
    public function toOptionArray(): array
    {
        $options = [];

        foreach ($this->getLabels() as $status => $label) {
            $options[] = ['value' => $status, 'label' => $label];
        }

        return $options;
    }

    public function getLabels(): array
    {
        return [
            \Magento\Cron\Model\Schedule::STATUS_PENDING => __('Pending'),
            \Magento\Cron\Model\Schedule::STATUS_RUNNING => __('Running'),
            \Magento\Cron\Model\Schedule::STATUS_SUCCESS => __('Success'),
            \Magento\Cron\Model\Schedule::STATUS_MISSED => __('Missed'),
            \Magento\Cron\Model\Schedule::STATUS_ERROR => __('Error'),
        ];
    }
}
