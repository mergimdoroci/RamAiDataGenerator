<?php declare(strict_types=1);

namespace Ram\AiDataGenerator\Command;

use Ram\AiDataGenerator\Core\Content\GenerationItem\GenerationItemEntity;
use Ram\AiDataGenerator\Core\Content\GenerationItem\GenerationItemStatus;
use Ram\AiDataGenerator\Service\Generation\ApplyException;
use Ram\AiDataGenerator\Service\Generation\DescriptionApplier;
use Ram\AiDataGenerator\Service\Generation\JobCreator;
use Ram\AiDataGenerator\Service\Generation\JobRunner;
use Shopware\Core\Defaults;
use Shopware\Core\Framework\Context;
use Shopware\Core\Framework\DataAbstractionLayer\EntityRepository;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Criteria;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Filter\EqualsFilter;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(
    name: 'ram-ai:generate',
    description: 'Generates a description for one product and stores it as a generation item',
)]
class GenerateCommand extends Command
{
    public function __construct(
        private readonly JobCreator $jobCreator,
        private readonly JobRunner $jobRunner,
        private readonly EntityRepository $itemRepository,
        private readonly DescriptionApplier $applier,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addArgument('productId', InputArgument::REQUIRED, 'The product ID');
        $this->addOption('language', null, InputOption::VALUE_REQUIRED, 'The language ID', Defaults::LANGUAGE_SYSTEM);
        $this->addOption('apply', null, InputOption::VALUE_NONE, 'Apply the text to the product right away');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $context = Context::createCLIContext();

        try {
            $jobId = $this->jobCreator->createProductDescriptionJob(
                [(string) $input->getArgument('productId')],
                (string) $input->getOption('language'),
                $context,
            );
        } catch (\InvalidArgumentException $e) {
            $io->error($e->getMessage());

            return Command::FAILURE;
        }

        $this->jobRunner->run($jobId, $context);

        // A single-product job has exactly one item
        $item = $this->itemRepository
            ->search((new Criteria())->addFilter(new EqualsFilter('jobId', $jobId)), $context)
            ->first();

        if (!$item instanceof GenerationItemEntity) {
            $io->error('The item disappeared.');

            return Command::FAILURE;
        }

        $itemId = $item->getId();
        $succeeded = $item->getStatus() === GenerationItemStatus::GENERATED;

        $io->table(['Field', 'Value'], [
            ['Job ID', $jobId],
            ['Item ID', $itemId],
            ['Status', $item->getStatus()],
            ['Model', $item->getModel() ?? '—'],
            ['Tokens (in / out)', \sprintf('%d / %d', $item->getPromptTokens() ?? 0, $item->getCompletionTokens() ?? 0)],
            ['Error', $item->getErrorMessage() ?? '—'],
        ]);

        if (!$succeeded) {
            $io->error('No description was generated.');

            return Command::FAILURE;
        }

        $io->section('Generated text');
        $io->writeln((string) $item->getGeneratedText(), OutputInterface::OUTPUT_RAW);

        if (!$input->getOption('apply')) {
            $io->success(\sprintf('Description generated. Review it with: bin/console ram-ai:review %s [--discard]', $itemId));

            return Command::SUCCESS;
        }

        try {
            $this->applier->apply($itemId, $context);
        } catch (ApplyException $e) {
            $io->warning('Generated, but not applied: ' . $e->getMessage());

            return Command::SUCCESS;
        }

        $io->success('Description generated and applied to the product.');

        return Command::SUCCESS;
    }
}
