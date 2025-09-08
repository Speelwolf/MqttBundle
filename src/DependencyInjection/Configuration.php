<?php

namespace Mattia\MqttBundle\DependencyInjection;

use Symfony\Component\Config\Definition\Builder\ArrayNodeDefinition;
use Symfony\Component\Config\Definition\Builder\NodeBuilder;
use Symfony\Component\Config\Definition\Builder\TreeBuilder;
use Symfony\Component\Config\Definition\ConfigurationInterface;

class Configuration implements ConfigurationInterface
{
    public function getConfigTreeBuilder(): TreeBuilder
    {
        $treeBuilder = new TreeBuilder('mattia_mqtt');

        /** @var ArrayNodeDefinition $rootNode */
        $rootNode = $treeBuilder->getRootNode();
        /** @var NodeBuilder $children */
        $children = $rootNode->children();
        /** @var ArrayNodeDefinition $mqttNode */
        $mqttNode = $children->arrayNode('mqtt');
        $mqttNode->addDefaultsIfNotSet();
        /** @var NodeBuilder $mqttChildren */
        $mqttChildren = $mqttNode->children();

        $mqttChildren->scalarNode('host')
                            ->defaultValue('localhost')
                            ->info('MQTT broker host')
                        ->end();

        $mqttChildren->integerNode('port')
                            ->defaultValue(1883)
                            ->info('MQTT broker port')
                        ->end();

        $mqttChildren->scalarNode('client_id')
                            ->defaultValue('symfony_mqtt_client')
                            ->info('MQTT client ID')
                        ->end();

        $mqttChildren->scalarNode('username')
                            ->defaultNull()
                            ->info('MQTT broker username')
                        ->end();

        $mqttChildren->scalarNode('password')
                            ->defaultNull()
                            ->info('MQTT broker password')
                        ->end();

        $mqttChildren->booleanNode('use_tls')
                            ->defaultFalse()
                            ->info('Use TLS connection')
                        ->end();

        $mqttChildren->booleanNode('tls_verify_peer')
                            ->defaultTrue()
                            ->info('Verify peer certificate when using TLS')
                        ->end();

        $mqttChildren->booleanNode('tls_verify_peer_name')
                            ->defaultTrue()
                            ->info('Verify peer name when using TLS')
                        ->end();

        $mqttChildren->booleanNode('tls_self_signed_allowed')
                            ->defaultFalse()
                            ->info('Allow self-signed certificates (security risk)')
                        ->end();

        $mqttChildren->scalarNode('tls_ca_file')
                            ->defaultNull()
                            ->info('Path to Certificate Authority file for TLS verification')
                        ->end();

        $mqttChildren->scalarNode('tls_ca_path')
                            ->defaultNull()
                            ->info('Path to directory containing CA certificates for TLS verification')
                        ->end();

        $mqttChildren->scalarNode('tls_client_cert_file')
                            ->defaultNull()
                            ->info('Path to client certificate file for TLS authentication')
                        ->end();

        $mqttChildren->scalarNode('tls_client_cert_key_file')
                            ->defaultNull()
                            ->info('Path to client certificate key file for TLS authentication')
                        ->end();

        $mqttChildren->scalarNode('tls_client_cert_key_passphrase')
                            ->defaultNull()
                            ->info('Passphrase for client certificate key file')
                        ->end();

        $mqttChildren->integerNode('connect_timeout')
                            ->defaultValue(10)
                            ->info('Connection timeout in seconds')
                        ->end();

        $mqttNode->end();
        $rootNode->end();

        return $treeBuilder;
    }
}
