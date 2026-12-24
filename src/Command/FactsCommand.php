<?php declare(strict_types=1);

namespace Ram\AiDataGenerator\Command;

use Ram\AiDataGenerator\Service\Generation\GenerationContextFactory;
use Ram\AiDataGenerator\Service\Generation\ProductFactsCollector;
use Ram\AiDataGenerator\Service\Generation\PromptBuilder;
use Shopware\Core\Defaults;
use Shopware\Core\Framework\Context;
use Shopware\Core\Framework\DataAbstractionLayer\EntityRepository;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Criteria;
use Shopware\Core\System\Language\LanguageEntity;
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
        private readonly PromptBuilder $promptBuilder,
        private readonly EntityRepository $languageRepository,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addArgument('productId', InputArgument::REQUIRED, 'The product ID');
        $this->addOption('language', null, InputOption::VALUE_REQUIRED, 'The language ID', Defaults::LANGUAGE_SYSTEM);
        $this->addOption('prompt', null, InputOption::VALUE_NONE, 'Also show the prompt that would be sent to the AI');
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

        if (!$input->getOption('prompt')) {
            $io->writeln((string) json_encode(
                $facts,
                \JSON_PRETTY_PRINT | \JSON_UNESCAPED_UNICODE | \JSON_UNESCAPED_SLASHES
            ));

            return Command::SUCCESS;
        }

        $locale = $this->findLocaleCode($languageId, $context);

        if ($locale === null) {
            $io->error('Language not found.');

            return Command::FAILURE;
        }

        $prompt = $this->promptBuilder->buildProductPrompt($facts, $locale);

        $io->section('Instructions');
        $io->writeln($prompt->instructions);
        $io->section('Input');
        $io->writeln($prompt->input);

        return Command::SUCCESS;
    }

    private function findLocaleCode(string $languageId, Context $context): ?string
    {
        $criteria = new Criteria([strtolower($languageId)]);
        $criteria->addAssociation('locale');

        $language = $this->languageRepository->search($criteria, $context)->first();

        if (!$language instanceof LanguageEntity) {
            return null;
        }

        return $language->getLocale()?->getCode();
    }
}
