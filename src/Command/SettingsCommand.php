<?php declare(strict_types=1);

namespace Ram\AiDataGenerator\Command;

use Ram\AiDataGenerator\Service\GenerationSettings;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(
    name: 'ram-ai:settings',
    description: 'Shows the current AI generator settings',
)]
class SettingsCommand extends Command
{
    public function __construct(
        private readonly GenerationSettings $generationSettings
    ) {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);

        $io->title('RamAiDataGenerator settings');

        $io->table(
            ['Setting', 'Value'],
            [
                ['Model', $this->generationSettings->getModel()],
                ['Api Key', $this->generationSettings->getApiKey() !== '' ? 'set' : 'missing'],
                ['Tone', $this->generationSettings->getTone()],
                ['Max Words', (string)$this->generationSettings->getMaxWords()],
                ['Extra Instructions', $this->generationSettings->getExtraInstructions()],
                ['Overwrite Existing', $this->generationSettings->shouldOverwriteExisting() ? 'yes' : 'no'],
            ]
        );

        return Command::SUCCESS;
    }
}