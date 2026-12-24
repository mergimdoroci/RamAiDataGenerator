<?php declare(strict_types=1);

namespace Ram\AiDataGenerator\Command;

use Ram\AiDataGenerator\Service\Generation\GenerationContextFactory;
use Ram\AiDataGenerator\Service\Generation\ProductFactsCollector;
use Shopware\Core\Defaults;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(
    name: 'ram-ai:facts',
    description: 'Shows the facts the AI would see for a product',
)]
class FactsCommand extends Command
{
    public function __construct(
        private readonly ProductFactsCollector $productFactsCollector,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addArgument('productId', InputArgument::REQUIRED, 'The product ID');
        $this->addOption('language', null, InputOption::VALUE_REQUIRED, 'The language ID', Defaults::LANGUAGE_SYSTEM);
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);

        $productId = (string) $input->getArgument('productId');
        $languageId = (string) $input->getOption('language');

        $context = GenerationContextFactory::forLanguage($languageId);

        $facts = $this->productFactsCollector->collect($productId, $context);
        if ($facts === null) {
            $io->error('Product not found');
            return Command::FAILURE;
        }

        $io->writeln((string) json_encode(
            $facts,
            \JSON_PRETTY_PRINT | \JSON_UNESCAPED_UNICODE | \JSON_UNESCAPED_SLASHES
        ));

        return Command::SUCCESS;
    }
}