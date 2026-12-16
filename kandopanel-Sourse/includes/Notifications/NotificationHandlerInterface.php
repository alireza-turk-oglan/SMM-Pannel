<?php


namespace samyar\Notifications;

interface NotificationHandlerInterface
{
    /**
     * Handles the notification logic.
     *
     * @param array $info Data required for the notification.
     * @return void
     */
    public function handle(array $info): void;
}