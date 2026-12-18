<?php

declare(strict_types=1);

/**
 * Write appinfo/signature.json the way `occ integrity:sign-app` does.
 *
 * Nextcloud verifies RSA-PSS (SHA-1, MGF1-SHA-512, salt length 0) over
 * json_encode(ksort(hashes)), and the certificate embedded in signature.json
 * must chain to resources/codesigning/root.crt.
 */

use phpseclib3\Crypt\RSA;
use phpseclib3\Crypt\RSA\PrivateKey;
use phpseclib3\Crypt\RSA\PublicKey;
use phpseclib3\File\X509;

require dirname(__DIR__) . '/scripts/sign-tool/vendor/autoload.php';

if ($argc !== 5) {
	fwrite(STDERR, "Usage: php scripts/sign-app.php <app-dir> <private-key> <certificate> <root-ca>\n");
	exit(1);
}

[, $appDir, $privateKeyPath, $certificatePath, $rootCaPath] = $argv;
$appDir = rtrim($appDir, '/');

$privateKeyPem = readFileOrFail($privateKeyPath, 'Private key');
$certificatePem = readFileOrFail($certificatePath, 'Certificate');
$rootCaPem = readFileOrFail($rootCaPath, 'Root CA bundle');

$privateKey = RSA::loadPrivateKey($privateKeyPem);
if (!$privateKey instanceof PrivateKey) {
	fwrite(STDERR, "Private key is not an RSA private key.\n");
	exit(1);
}

$signingCert = new X509();
if ($signingCert->loadX509($certificatePem) === false) {
	fwrite(STDERR, "Certificate could not be parsed.\n");
	exit(1);
}
$signingCert->setPrivateKey($privateKey);

$certPublic = $signingCert->getPublicKey();
if (!$certPublic instanceof PublicKey || $privateKey->getPublicKey()->toString('PKCS8') !== $certPublic->toString('PKCS8')) {
	fwrite(STDERR, "Private key does not match the certificate.\n");
	exit(1);
}

$appId = appIdFromInfo($appDir . '/appinfo/info.xml');
$certCn = $signingCert->getDN(X509::DN_OPENSSL)['CN'] ?? '';
if ($certCn !== $appId) {
	fwrite(STDERR, "Certificate CN is \"{$certCn}\", app id is \"{$appId}\".\n");
	exit(1);
}

$hashes = collectHashes($appDir);
$payload = json_encode($hashes);
if ($payload === false) {
	fwrite(STDERR, 'Could not encode file hashes: ' . json_last_error_msg() . "\n");
	exit(1);
}

$signature = $privateKey
	->withPadding(RSA::SIGNATURE_PSS)
	->withHash('sha1')
	->withMGFHash('sha512')
	->withSaltLength(0)
	->sign($payload);

$signatureData = [
	'hashes' => $hashes,
	'signature' => base64_encode($signature),
	'certificate' => $signingCert->saveX509($signingCert->getCurrentCert()),
];

$encoded = json_encode($signatureData, JSON_PRETTY_PRINT);
if ($encoded === false) {
	fwrite(STDERR, 'Could not encode signature.json: ' . json_last_error_msg() . "\n");
	exit(1);
}

$signaturePath = $appDir . '/appinfo/signature.json';
if (file_put_contents($signaturePath, $encoded) === false) {
	fwrite(STDERR, "Could not write {$signaturePath}\n");
	exit(1);
}

verifySignature($signaturePath, $appDir, $rootCaPem, $appId);
echo 'Signed ' . $appId . ' (' . count($hashes) . " files), verified against the Nextcloud code-signing CA\n";

function readFileOrFail(string $path, string $label): string {
	if (!is_file($path)) {
		fwrite(STDERR, "{$label} not found: {$path}\n");
		exit(1);
	}
	$contents = file_get_contents($path);
	if ($contents === false || $contents === '') {
		fwrite(STDERR, "{$label} is empty: {$path}\n");
		exit(1);
	}
	return $contents;
}

function appIdFromInfo(string $infoPath): string {
	$info = readFileOrFail($infoPath, 'info.xml');
	if (preg_match('/<id>([^<]+)<\/id>/', $info, $match) !== 1) {
		fwrite(STDERR, "No <id> in {$infoPath}\n");
		exit(1);
	}
	return $match[1];
}

/**
 * Same file set occ hashes: every file except signature.json and the junk names
 * Nextcloud's ExcludeFileByNameFilterIterator skips.
 *
 * @return array<string, string>
 */
function collectHashes(string $appDir): array {
	$iterator = new RecursiveIteratorIterator(
		new ExcludeFileByNameFilterIterator(
			new RecursiveDirectoryIterator($appDir, FilesystemIterator::SKIP_DOTS)
		),
		RecursiveIteratorIterator::SELF_FIRST
	);

	$hashes = [];
	$baseLength = strlen($appDir);
	foreach ($iterator as $filename => $file) {
		if ($file->isDir()) {
			continue;
		}
		$filename = (string) $filename;
		if (!str_starts_with($filename, $appDir . '/')) {
			fwrite(STDERR, "Directory iterator returned an unexpected path: {$filename}\n");
			exit(1);
		}
		$relative = ltrim(substr($filename, $baseLength), '/');
		if ($relative === 'appinfo/signature.json') {
			continue;
		}
		$hash = hash_file('sha512', $filename);
		if ($hash === false) {
			fwrite(STDERR, "Could not hash {$relative}\n");
			exit(1);
		}
		$hashes[$relative] = $hash;
	}

	ksort($hashes);
	return $hashes;
}

function verifySignature(string $signaturePath, string $appDir, string $rootCaPem, string $appId): void {
	$signatureData = json_decode((string) file_get_contents($signaturePath), true);
	if (!is_array($signatureData) || !isset($signatureData['hashes'], $signatureData['signature'], $signatureData['certificate'])) {
		fwrite(STDERR, "signature.json is missing hashes, signature, or certificate.\n");
		exit(1);
	}

	$expectedHashes = $signatureData['hashes'];
	ksort($expectedHashes);

	$x509 = new X509();
	foreach (splitCerts($rootCaPem) as $rootCert) {
		$x509->loadCA($rootCert);
	}
	if ($x509->loadX509($signatureData['certificate']) === false || !$x509->validateSignature()) {
		fwrite(STDERR, "Certificate is not valid for the Nextcloud code-signing CA.\n");
		exit(1);
	}

	$cn = $x509->getDN(X509::DN_OPENSSL)['CN'] ?? '';
	if ($cn !== $appId && $cn !== 'core') {
		fwrite(STDERR, "Certificate CN \"{$cn}\" is not valid for {$appId}.\n");
		exit(1);
	}

	$publicKey = $x509->getPublicKey();
	if (!$publicKey instanceof PublicKey) {
		fwrite(STDERR, "Certificate does not provide an RSA public key.\n");
		exit(1);
	}
	$publicKey = $publicKey
		->withPadding(RSA::SIGNATURE_PSS)
		->withHash('sha1')
		->withMGFHash('sha512')
		->withSaltLength(0);

	$payload = json_encode($expectedHashes);
	$rawSignature = base64_decode((string) $signatureData['signature'], true);
	if ($payload === false || $rawSignature === false || !$publicKey->verify($payload, $rawSignature)) {
		fwrite(STDERR, "Signature could not be verified.\n");
		exit(1);
	}

	$currentHashes = collectHashes($appDir);
	if ($currentHashes !== $expectedHashes) {
		fwrite(STDERR, "Signed hashes do not match the files in the package.\n");
		exit(1);
	}
}

/**
 * @return list<string>
 */
function splitCerts(string $cert): array {
	preg_match_all('([\-]{3,}[\S\ ]+?[\-]{3,}[\S\s]+?[\-]{3,}[\S\ ]+?[\-]{3,})', $cert, $matches);
	if ($matches[0] === []) {
		fwrite(STDERR, "Root CA bundle contains no certificates.\n");
		exit(1);
	}
	return $matches[0];
}

/**
 * Mirrors OC\IntegrityCheck\Iterator\ExcludeFileByNameFilterIterator.
 */
final class ExcludeFileByNameFilterIterator extends RecursiveFilterIterator {
	private array $excludedFilenames = [
		'.DS_Store',
		'.directory',
		'.rnd',
		'.webapp',
		'Thumbs.db',
		'nextcloud-init-sync.lock',
	];

	private array $excludedFilenamePatterns = [
		'/^\.webapp-nextcloud-(\d+\.){2}(\d+)(-r\d+)?$/',
	];

	public function accept(): bool {
		$current = $this->current();
		if ($current->isDir()) {
			return true;
		}

		$name = $current->getFilename();
		if (in_array($name, $this->excludedFilenames, true)) {
			return false;
		}
		foreach ($this->excludedFilenamePatterns as $pattern) {
			if (preg_match($pattern, $name) > 0) {
				return false;
			}
		}
		return true;
	}
}
