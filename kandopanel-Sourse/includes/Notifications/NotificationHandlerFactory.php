<?php

namespace samyar\Notifications;

// It's good practice to import all handler classes you will create.
// This also helps IDEs with autocompletion.
use emailController;
use samyar\Notifications\Handlers\AddCreditNotificationHandler;
use samyar\Notifications\Handlers\ChangeCreditInAdminNotificationHandler;
use samyar\Notifications\Handlers\CreditNotEnoughNotificationHandler;
use samyar\Notifications\Handlers\CreditThresholdNotificationHandler;
use samyar\Notifications\Handlers\DecreasePriceNotificationHandler;
use samyar\Notifications\Handlers\EnableDisableServiceNotificationHandler;
use samyar\Notifications\Handlers\ErrorInSmsNotificationHandler;
use samyar\Notifications\Handlers\IncreasePriceNotificationHandler;
use samyar\Notifications\Handlers\KandoAffiliateSendToAdminNotificationHandler;
use samyar\Notifications\Handlers\KandoAuthApproveAccountNotificationHandler;
use samyar\Notifications\Handlers\KandoAuthSendToAdminPatternNotificationHandler;
use samyar\Notifications\Handlers\NewAnswerToAdminNotificationHandler;
use samyar\Notifications\Handlers\NewAnswerToUserNotificationHandler;
use samyar\Notifications\Handlers\NewStatusNotificationHandler;
use samyar\Notifications\Handlers\NewTicketToAdminNotificationHandler;
use samyar\Notifications\Handlers\NewTicketToUserNotificationHandler;
use samyar\Notifications\Handlers\OrderToAdminNotificationHandler;
use samyar\Notifications\Handlers\OrderToUserNotificationHandler;
use samyar\Notifications\Handlers\ProviderCreditNotEnoughNotificationHandler;
use samyar\Notifications\Handlers\ProviderCircuitBreakerOpenNotificationHandler;
use samyar\Notifications\Handlers\RegisterNotificationHandler;
use samyar\Notifications\Handlers\SendOrderToAdminByApiNotificationHandler;
use samyar\Notifications\Handlers\SendUserPassNotificationHandler;
use samyar\Notifications\Handlers\WelcomeNotificationHandler;
use samyar\Notifications\Handlers\BalepayStatusNotificationHandler;
use samyar\smsController;


class NotificationHandlerFactory
{
	/**
	 * Map notification types to their handler classes.
	 * @var array
	 */
	private const HANDLER_MAP = [
		'register'                               => RegisterNotificationHandler::class,
		'send_user_pass'                         => SendUserPassNotificationHandler::class,
		'welcome'                                => WelcomeNotificationHandler::class,
		'credit-not-enough'                      => CreditNotEnoughNotificationHandler::class,
		'credit-threshold'                       => CreditThresholdNotificationHandler::class,
		'provider-credit-not-enough'             => ProviderCreditNotEnoughNotificationHandler::class,
		'send-order-to-admin-by-api'             => SendOrderToAdminByApiNotificationHandler::class,
		'new-status'                             => NewStatusNotificationHandler::class,
		'order-to-admin'                         => OrderToAdminNotificationHandler::class,
		'order-to-user'                          => OrderToUserNotificationHandler::class,
		'new-ticket-to-admin'                    => NewTicketToAdminNotificationHandler::class,
		'new-ticket-to-user'                     => NewTicketToUserNotificationHandler::class,
		'new-answer-to-user'                     => NewAnswerToUserNotificationHandler::class,
		'new-answer-to-admin'                    => NewAnswerToAdminNotificationHandler::class,
		'add-credit'                             => AddCreditNotificationHandler::class,
		'increase-price'                         => IncreasePriceNotificationHandler::class,
		'decrease-price'                         => DecreasePriceNotificationHandler::class,
		'enable-disable-service'                 => EnableDisableServiceNotificationHandler::class,
		'kando_auth_approve_account'             => KandoAuthApproveAccountNotificationHandler::class,
		'kando_auth_send_to_admin_pattern'       => KandoAuthSendToAdminPatternNotificationHandler::class,
		'kando_affiliate_send_to_admin'          => KandoAffiliateSendToAdminNotificationHandler::class,
		'error-in-sms'                           => ErrorInSmsNotificationHandler::class,
		'change-credit-in-admin'                 => ChangeCreditInAdminNotificationHandler::class,
		'provider-circuit-breaker-open'          => ProviderCircuitBreakerOpenNotificationHandler::class,
		'balepay-status'                         => BalepayStatusNotificationHandler::class,
	];

	/**
	 * Creates a notification handler instance for the given type.
	 *
	 * @param string $type The notification type.
	 * @return NotificationHandlerInterface|null Returns the handler instance or null if not found.
	 */
	public static function make(string $type): ?NotificationHandlerInterface
	{
		if (!isset(self::HANDLER_MAP[$type])) {
			return null;
		}

		$handlerClass = self::HANDLER_MAP[$type];

		// This is a simple form of Dependency Injection.
		// It creates instances of the services that our handlers will need.
		$smsController = smsController::getInstance();
		$emailController = emailController::getInstance();

		// Create a new instance of the handler class and pass its dependencies.
		// NOTE: If a handler needs more or different services, you may need to adjust this logic.
		return new $handlerClass($smsController, $emailController);
	}
}
