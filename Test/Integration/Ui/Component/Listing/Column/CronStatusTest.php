<?php

declare(strict_types=1);

namespace MageSuite\CronMonitoring\Test\Integration\Ui\Component\Listing\Column;

class CronStatusTest extends \PHPUnit\Framework\TestCase
{
    protected ?\Magento\Framework\ObjectManagerInterface $objectManager = null;

    protected function setUp(): void
    {
        $this->objectManager = \Magento\TestFramework\Helper\Bootstrap::getObjectManager();
    }

    public function testItRendersErrorStatusAsCriticalBadge(): void
    {
        $this->assertSame('<span class="grid-severity-critical"><span>Error</span></span>', $this->renderStatus(\Magento\Cron\Model\Schedule::STATUS_ERROR));
    }

    public function testItEscapesUnknownStatusAndRendersItWithoutBadge(): void
    {
        $this->assertSame('&lt;b&gt;custom&lt;/b&gt;', $this->renderStatus('<b>custom</b>'));
    }

    protected function renderStatus(string $status): string
    {
        $cronStatusColumn = $this->objectManager->create(\MageSuite\CronMonitoring\Ui\Component\Listing\Column\CronStatus::class, [
            'data' => ['name' => 'status']
        ]);
        $dataSource = $cronStatusColumn->prepareDataSource(['data' => ['items' => [['status' => $status]]]]);

        return $dataSource['data']['items'][0]['status'];
    }
}
