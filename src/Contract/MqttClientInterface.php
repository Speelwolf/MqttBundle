<?php

namespace Mattia\MqttBundle\Contract;

interface MqttClientInterface
{
    /**
     * Get the client ID.
     */
    public function getClientId(): string;

    /**
     * Check if the client is connected to the broker.
     */
    public function isConnected(): bool;

    /**
     * Publish a message to a topic.
     *
     * @param string $topic   The topic to publish to
     * @param string $message The message to publish
     * @param int    $qos     Quality of Service level (0, 1, or 2)
     * @param bool   $retain  Whether the message should be retained
     *
     * @throws \Exception If publishing fails
     */
    public function publish(string $topic, string $message, int $qos = 0, bool $retain = false): void;

    /**
     * Subscribe to a topic.
     *
     * @param string   $topic    The topic to subscribe to
     * @param callable $callback Callback function to handle received messages
     * @param int      $qos      Quality of Service level (0, 1, or 2)
     *
     * @throws \Exception If subscription fails
     */
    public function subscribe(string $topic, callable $callback, int $qos = 0): void;

    /**
     * Unsubscribe from a topic.
     *
     * @param string $topic The topic to unsubscribe from
     *
     * @throws \Exception If unsubscription fails
     */
    public function unsubscribe(string $topic): void;

    /**
     * Disconnect from the MQTT broker.
     *
     * @throws \Exception If disconnection fails
     */
    public function disconnect(): void;
}
