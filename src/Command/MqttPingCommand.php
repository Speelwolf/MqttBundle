<?php

namespace Mattia\MqttBundle\Command;

use Mattia\MqttBundle\Service\MqttService;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(
    name: 'mqtt:ping',
    description: 'Check MQTT broker connectivity and configuration',
)]
class MqttPingCommand extends Command
{
    public function __construct(
        private MqttService $mqttService,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addOption(
                'details',
                'd',
                InputOption::VALUE_NONE,
                'Display detailed information including TLS configuration',
            );
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $details = $input->getOption('details');

        $io->title('MQTT Health Check');

        try {
            $client = $this->mqttService->getClient();

            if ($this->mqttService->isConnected()) {
                $io->success('✅ MQTT broker is connected');
            } else {
                $io->warning('⚠️  MQTT client created but not connected');
            }

            $io->section('Connection Information');
            $io->definitionList(
                ['Client ID' => $client->getClientId()],
                ['Connected' => $this->mqttService->isConnected() ? 'Yes' : 'No'],
            );

            if ($details) {
                $this->displayConfiguration($io);
            }

            return Command::SUCCESS;
        } catch (\Exception $e) {
            $io->error('❌ Failed to connect to MQTT broker');
            $io->text('Error: '.$e->getMessage());

            if ($details) {
                $this->displayConfiguration($io);
            }

            return Command::FAILURE;
        }
    }

    private function displayConfiguration(SymfonyStyle $io): void
    {
        $io->section('Configuration Details');

        $tlsConfig = $this->mqttService->getTlsConfiguration();

        $io->definitionList(
            ['TLS Enabled' => $tlsConfig['use_tls'] ? 'Yes' : 'No'],
            ['Verify Peer' => $tlsConfig['tls_verify_peer'] ? 'Yes' : 'No'],
            ['Verify Peer Name' => $tlsConfig['tls_verify_peer_name'] ? 'Yes' : 'No'],
            ['Self-Signed Allowed' => $tlsConfig['tls_self_signed_allowed'] ? 'Yes' : 'No'],
            ['CA File' => $tlsConfig['tls_ca_file'] ?: 'Not set'],
            ['CA Path' => $tlsConfig['tls_ca_path'] ?: 'Not set'],
            ['Client Cert File' => $tlsConfig['tls_client_cert_file'] ?: 'Not set'],
            ['Client Cert Key File' => $tlsConfig['tls_client_cert_key_file'] ?: 'Not set'],
        );
    }
}
