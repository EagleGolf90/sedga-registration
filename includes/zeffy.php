<?php
/**
 * Zeffy payment handoff. Requires includes/env.php to be loaded first.
 * Setting ZEFFY_FORM_URL in .env switches it on; leaving it blank keeps the legacy payment section.
 */

function zeffy_form_url()
{
	$url = trim((string) ($_ENV['ZEFFY_FORM_URL'] ?? ''));
	return preg_match('#^https://([a-z0-9-]+\.)*zeffy\.com/#i', $url) ? $url : '';
}

function zeffy_payment_url($registrationId)
{
	$url = zeffy_form_url();
	if ($url === '') {
		return '';
	}

	$formName = trim((string) ($_ENV['ZEFFY_FORM_NAME'] ?? ''));
	$query = http_build_query([
		'registrationId' => $registrationId,
		'formName' => $formName !== '' ? $formName : 'SEDGA Registration'
	]);

	return $url . (strpos($url, '?') === false ? '?' : '&') . $query;
}

function zeffy_package_url($packageCode)
{
	if (!isset($GLOBALS['db_host'], $GLOBALS['db_username'], $GLOBALS['db_password'], $GLOBALS['db_name'])) {
		return '';
	}

	$mysqli = new mysqli(
		$GLOBALS['db_host'],
		$GLOBALS['db_username'],
		$GLOBALS['db_password'],
		$GLOBALS['db_name']
	);
	if ($mysqli->connect_error) {
		return '';
	}
	$mysqli->set_charset('utf8mb4');

	$stmt = $mysqli->prepare('SELECT CheckoutUrl FROM ZeffyPaymentPackages WHERE PackageCode = ? LIMIT 1');
	if (!$stmt) {
		$mysqli->close();
		return '';
	}
	$stmt->bind_param('s', $packageCode);
	$stmt->execute();
	$stmt->bind_result($checkoutUrl);
	$url = $stmt->fetch() ? trim((string) $checkoutUrl) : '';
	$stmt->close();
	$mysqli->close();

	return preg_match('#^https://([a-z0-9-]+\.)*zeffy\.com/#i', $url) ? $url : '';
}

function zeffy_payment_urls($registrationId, $cart)
{
	if (zeffy_form_url() === '') {
		return [
			'main' => '',
			'luncheon' => '',
			'luncheonCount' => 0
		];
	}

	$cart = is_array($cart) ? $cart : [];
	$isTwoDay = false;
	$hasLuncheon = false;
	$luncheonCount = 0;
	$hasSkins = false;

	foreach ($cart as $item) {
		if (!is_array($item)) {
			continue;
		}
		$type = strtolower(trim((string) ($item['type'] ?? $item['service'] ?? $item['id'] ?? '')));
		$name = strtolower(trim((string) ($item['name'] ?? $item['title'] ?? '')));

		if ($type === 'super-seniors-two-day' || strpos($name, 'super seniors (two-day)') !== false) {
			$isTwoDay = true;
		}
		if ($type === 'banquet' || strpos($name, 'luncheon') !== false) {
			$hasLuncheon = true;
			$luncheonCount = max(1, (int) ($item['quantity'] ?? $item['peopleCount'] ?? 1));
		}
		if ($type === 'skins_3days' || strpos($name, 'skins') !== false) {
			$hasSkins = true;
		}
	}

	$prefix = $isTwoDay ? '2D' : '3D';
	if ($hasLuncheon && $hasSkins) {
		$packageCode = $prefix . '-ALL';
	} elseif ($hasLuncheon) {
		$packageCode = $prefix . '-LUN';
	} elseif ($hasSkins) {
		$packageCode = $prefix . '-SKN';
	} else {
		$packageCode = $prefix . '-REG';
	}

	$mainUrl = zeffy_package_url($packageCode);
	if ($mainUrl === '') {
		$mainUrl = zeffy_payment_url($registrationId);
	}

	$formName = trim((string) ($_ENV['ZEFFY_FORM_NAME'] ?? ''));
	$query = http_build_query([
		'registrationId' => $registrationId,
		'formName' => $formName !== '' ? $formName : 'SEDGA Registration'
	]);

	$mainUrl = $mainUrl === '' ? '' : $mainUrl . (strpos($mainUrl, '?') === false ? '?' : '&') . $query;
	$extraLuncheonCount = $hasLuncheon ? max(0, $luncheonCount - 1) : 0;
	$luncheonUrl = '';

	if ($extraLuncheonCount > 0) {
		$luncheonUrl = zeffy_package_url('NG-LUN');
		if ($luncheonUrl !== '') {
			$luncheonQuery = http_build_query([
				'registrationId' => $registrationId,
				'formName' => $formName !== '' ? $formName : 'SEDGA Registration',
				'luncheonCount' => $extraLuncheonCount
			]);
			$luncheonUrl .= (strpos($luncheonUrl, '?') === false ? '?' : '&') . $luncheonQuery;
		}
	}

	return [
		'main' => $mainUrl,
		'luncheon' => $luncheonUrl,
		'luncheonCount' => $extraLuncheonCount
	];
}
