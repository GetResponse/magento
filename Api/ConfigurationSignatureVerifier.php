<?php

declare(strict_types=1);

namespace GetResponse\GetResponseIntegration\Api;

use Exception;
use GetResponse\GetResponseIntegration\Domain\Magento\RequestValidationException;
use Magento\Framework\HTTP\Client\Curl;

/**
 * Accepts only configuration signed by GetResponse.
 */
class ConfigurationSignatureVerifier
{
    public const VERIFY_URL = 'https://app.getresponse.com/integrations/verify-configuration-signature';
    public const SIGNATURE_HEADER = 'X-Configuration-Signature';
    public const INTEGRATION_NAME = 'magentohybrid';
    private const HTTP_TIMEOUT = 10;
    private const HTTP_CONNECTION_TIMEOUT = 5;

    /** @var Curl */
    private $curl;

    /**
     * @param Curl $curl
     */
    public function __construct(Curl $curl)
    {
        $this->curl = $curl;
    }

    /**
     * Verify the configuration signature.
     *
     * @param string $rawBody request body exactly as received
     * @param string $signature value of the X-Configuration-Signature header
     * @throws RequestValidationException
     */
    public function verify(string $rawBody, string $signature): void
    {
        if ($signature === '') {
            throw RequestValidationException::create('Missing configuration signature.');
        }

        try {
            $this->curl->setHeaders([
                'Content-Type' => 'application/json',
                self::SIGNATURE_HEADER => $signature,
                'X-Integration-Name' => self::INTEGRATION_NAME,
            ]);
            $this->curl->setOptions([
                CURLOPT_TIMEOUT => self::HTTP_TIMEOUT,
                CURLOPT_CONNECTTIMEOUT => self::HTTP_CONNECTION_TIMEOUT,
            ]);
            $this->curl->post(self::VERIFY_URL, $rawBody);
            $response = json_decode($this->curl->getBody(), true);
        } catch (Exception $e) {
            throw RequestValidationException::create('Configuration signature could not be verified.');
        }

        if ($this->curl->getStatus() !== 200 || ($response['verification_status'] ?? null) !== 'success') {
            throw RequestValidationException::create('Invalid configuration signature.');
        }
    }
}
