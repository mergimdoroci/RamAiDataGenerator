<?php declare(strict_types=1);

namespace Ram\AiDataGenerator\Command;

use Ram\AiDataGenerator\Service\Generation\ApplyException;
use Ram\AiDataGenerator\Service\Generation\DescriptionApplier;
use Shopware\Core\Framework\Context;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(
    name: 'ram-ai:review',
    description: 'Applies a generated text to its product, or discards it',
)]
class ReviewCommand extends Command
{
    public function __construct(
        private readonly DescriptionApplier $applier,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addArgument('itemId', InputArgument::REQUIRED, 'The generation item ID');
        $this->addOption('discard', null, InputOption::VALUE_NONE, 'Reject the text instead of applying it');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $itemId = strtolower((string) $input->getArgument('itemId'));
        $context = Context::createCLIContext();

        try {
            if ($input->getOption('discard')) {
                $this->applier->discard($itemId, $context);
                $io->success('Text discarded. The product was not changed.');
            } else {
                $this->applier->apply($itemId, $context);
                $io->success('Text applied to the product.');
            }
        } catch (ApplyException $e) {
            $io->error($e->getMessage());

            return Command::FAILURE;
        }

        return Command::SUCCESS;
    }
}
