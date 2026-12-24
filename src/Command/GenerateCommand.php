<?php declare(strict_types=1);

namespace Ram\AiDataGenerator\Command;

use Ram\AiDataGenerator\Core\Content\GenerationItem\GenerationItemEntity;
use Ram\AiDataGenerator\Core\Content\GenerationItem\GenerationItemStatus;
use Ram\AiDataGenerator\Service\Generation\ProductDescriptionGenerator;
use Shopware\Core\Defaults;
use Shopware\Core\Framework\Context;
use Shopware\Core\Framework\DataAbstractionLayer\EntityRepository;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Criteria;
use Shopware\Core\Framework\Uuid\Uuid;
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
        private readonly EntityRepository $jobRepository,
        private readonly EntityRepository $itemRepository,
        private readonly ProductDescriptionGenerator $generator,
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
        $context = Context::createCLIContext();

        $productId = strtolower((string) $input->getArgument('productId'));
        $jobId = Uuid::randomHex();
        $itemId = Uuid::randomHex();

        // One job with one item, written in a single call (nested write)
        $this->jobRepository->create([[
            'id' => $jobId,
            'type' => 'product_description',
            'sourceType' => 'single',
            'sourceIds' => [$productId],
            'languageId' => strtolower((string) $input->getOption('language')),
            'status' => 'running',
            'totalCount' => 1,
            'items' => [[
                'id' => $itemId,
                'productId' => $productId,
                'status' => GenerationItemStatus::PENDING,
            ]],
        ]], $context);

        $this->generator->process($itemId, $context);

        $item = $this->itemRepository->search(new Criteria([$itemId]), $context)->first();

        if (!$item instanceof GenerationItemEntity) {
            $io->error('The item disappeared.');

            return Command::FAILURE;
        }

        $succeeded = $item->getStatus() === GenerationItemStatus::GENERATED;

        $this->jobRepository->update([[
            'id' => $jobId,
            'status' => 'finished',
            'doneCount' => $succeeded ? 1 : 0,
            'failedCount' => $succeeded ? 0 : 1,
        ]], $context);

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
        $io->writeln((string) $item->getGeneratedText());
        $io->success('Description generated. The product itself is unchanged until the text is applied.');

        return Command::SUCCESS;
    }
}
