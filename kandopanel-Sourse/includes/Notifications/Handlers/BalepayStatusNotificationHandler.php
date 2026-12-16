<?php
namespace samyar\Notifications\Handlers;

use samyar\Notifications\NotificationHandlerInterface;
use samyar\smsController;
use emailController;

class BalepayStatusNotificationHandler implements NotificationHandlerInterface
{
	private $smsController;
	private $emailController;

	public function __construct(smsController $sms, emailController $email)
	{
		$this->smsController = $sms;
		$this->emailController = $email;
	}

	public function handle(array $info): void
	{
		$status = $info['status'] ?? '';

		// تشخیص پترن بر اساس وضعیت
		if ($status === 'approve') {
			$pattern = kando_get_option('balepay-sms-approve-pattern');
			$input_data = [
				'amount' => $info['amount'] ?? ''
			];
		} elseif ($status === 'reject') {
			$pattern = kando_get_option('balepay-sms-reject-pattern');
			$input_data = [
				'amount' => $info['amount'] ?? '',
				'reason' => $info['reason'] ?? 'نامشخص'
			];
		} else {
			return;
		}

		if (empty($pattern) || empty($info['user_id'])) {
			return;
		}

		$mobile = get_user_meta($info['user_id'], 'mobile', true);
		if (empty($mobile)) {
			return;
		}

		$this->smsController->addToQueue($mobile, $pattern, $input_data);
	}
}