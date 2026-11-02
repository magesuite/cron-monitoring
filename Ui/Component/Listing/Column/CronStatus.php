<?php

declare(strict_types=1);

namespace MageSuite\CronMonitoring\Ui\Component\Listing\Column;

class CronStatus extends \Magento\Ui\Component\Listing\Columns\Column
{
    protected const SEVERITY_CLASSES = [
        \Magento\Cron\Model\Schedule::STATUS_PENDING => 'grid-severity-minor cron-monitoring-status-pending',
        \Magento\Cron\Model\Schedule::STATUS_RUNNING => 'grid-severity-minor cron-monitoring-status-running',
        \Magento\Cron\Model\Schedule::STATUS_SUCCESS => 'grid-severity-notice',
        \Magento\Cron\Model\Schedule::STATUS_MISSED => 'grid-severity-minor cron-monitoring-status-missed',
        \Magento\Cron\Model\Schedule::STATUS_ERROR => 'grid-severity-critical',
    ];

    public function __construct(
        \Magento\Framework\View\Element\UiComponent\ContextInterface $context,
        \Magento\Framework\View\Element\UiComponentFactory $uiComponentFactory,
        protected \MageSuite\CronMonitoring\Model\Config\Source\CronStatus $cronStatusSource,
        protected \Magento\Framework\Escaper $escaper,
        array $components = [],
        array $data = []
    ) {
        parent::__construct($context, $uiComponentFactory, $components, $data);
    }

    public function prepareDataSource(array $dataSource): array
    {
        if (!isset($dataSource['data']['items'])) {
            return $dataSource;
        }

        $fieldName = $this->getData('name');

        foreach ($dataSource['data']['items'] as &$item) {
            $item[$fieldName] = $this->renderStatus((string)($item[$fieldName] ?? ''));
        }

        return $dataSource;
    }

    protected function renderStatus(string $status): string
    {
        $label = $this->escaper->escapeHtml((string)($this->cronStatusSource->getLabels()[$status] ?? $status));
        $severityClass = self::SEVERITY_CLASSES[$status] ?? null;

        if ($severityClass === null) {
            return $label;
        }

        return sprintf('<span class="%s"><span>%s</span></span>', $severityClass, $label);
    }
}
