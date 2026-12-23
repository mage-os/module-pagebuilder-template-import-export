<?php
declare(strict_types=1);

namespace MageOS\PageBuilderTemplateImportExport\Test\Unit\Console\Command;

use Magento\Framework\Console\Cli;
use Magento\PageBuilder\Api\Data\TemplateInterface;
use MageOS\PageBuilderTemplateImportExport\Api\TemplateManagementInterface;
use MageOS\PageBuilderTemplateImportExport\Console\Command\ImportTemplate;
use MageOS\PageBuilderTemplateImportExport\Model\TemplateManagement;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Console\Tester\CommandTester;

class ImportTemplateTest extends TestCase
{
    public function testMissingFilePathReturnsFailure(): void
    {
        $this->assertFilePathIsRequired([]);
    }

    public function testEmptyFilePathReturnsFailure(): void
    {
        $this->assertFilePathIsRequired(['--filePath' => '']);
    }

    public function testSuppliedFilePathIsImported(): void
    {
        $this->assertFilePathIsImported('template.zip');
    }

    public function testZeroFilePathIsImported(): void
    {
        $this->assertFilePathIsImported('0');
    }

    private function assertFilePathIsRequired(array $options): void
    {
        $templateManagement = $this->createMock(TemplateManagementInterface::class);
        $templateManagement->expects($this->never())->method('importTemplateFromArchive');
        $tester = new CommandTester(new ImportTemplate($templateManagement));

        $this->assertSame(Cli::RETURN_FAILURE, $tester->execute($options));
        $this->assertStringContainsString('The --filePath option is required.', $tester->getDisplay());
    }

    private function assertFilePathIsImported(string $filePath): void
    {
        $template = $this->createStub(TemplateInterface::class);
        $template->method('getId')->willReturn(1);
        $template->method('getTemplate')->willReturn('<div>Template</div>');
        $templateManagement = $this->createMock(TemplateManagement::class);
        $templateManagement->expects($this->once())
            ->method('importTemplateFromArchive')
            ->with($filePath)
            ->willReturn($template);
        $templateManagement->expects($this->once())
            ->method('doSecurityScanForTemplate')
            ->with('<div>Template</div>')
            ->willReturn([]);
        $tester = new CommandTester(new ImportTemplate($templateManagement));

        $this->assertSame(Cli::RETURN_SUCCESS, $tester->execute(['--filePath' => $filePath]));
        $this->assertStringContainsString('Template archive imported correctly', $tester->getDisplay());
    }
}
