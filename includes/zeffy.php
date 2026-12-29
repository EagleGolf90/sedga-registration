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
