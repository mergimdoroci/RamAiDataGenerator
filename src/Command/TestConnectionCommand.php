<?php declare(strict_types=1);

namespace Ram\AiDataGenerator\Command;

use Ram\AiDataGenerator\Service\OpenAi\OpenAiClient;
use Ram\AiDataGenerator\Service\OpenAi\OpenAiException;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(
    name: 'ram-ai:test-connection',
    description: 'Sends a short test prompt to OpenAI',
)]
class TestConnectionCommand extends Command
{
    public function __construct(
        private readonly OpenAiClient $client,
    ) {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $io->title('OpenAI connection test');

        try {
            $result = $this->client->generate(
                'You are a connection test. Answer in one short sentence.',
                'Reply with: Connection OK',
            );
        } catch (OpenAiException $e) {
            $io->error($e->getMessage());

            return Command::FAILURE;
        }

        $io->table(
            ['Field', 'Value'],
            [
                ['Answer', $result->text],
                ['Model', $result->model],
                ['Input tokens', (string) $result->inputTokens],
                ['Output tokens', (string) $result->outputTokens],
            ]
        );

        $io->success('Connection works.');

        return Command::SUCCESS;
    }
}