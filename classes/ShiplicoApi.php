<?php

/**
 * Calls the API of Shiplico.
 */
class ShiplicoApi
{
    private const URL = 'https://api.shiplico.example';

    private $key;
    private $language;

    /**
     * @param string $language the language of the explanations, such as "en"
     */
    public function __construct(string $key, string $language = 'en')
    {
        $this->key = $key;
        $this->language = $language;
    }

    /**
     * @return array[] the delivery modes that the merchant offers at the checkout
     *
     * @throws ShiplicoApiException
     */
    public function getDeliveryModes(): array
    {
        return $this->request('GET', 'delivery-modes')['member'] ?? [];
    }

    /**
     * Creates an address that receives the events. Only this answer contains the secret.
     *
     * @throws ShiplicoApiException
     */
    public function createWebhook(string $url, array $events): array
    {
        return $this->request('POST', 'webhook-endpoints', ['url' => $url, 'events' => $events]);
    }

    /**
     * Replaces an address that receives the events. A paused address starts again.
     *
     * @throws ShiplicoApiException
     */
    public function updateWebhook(string $id, string $url, array $events): void
    {
        $this->request('PUT', 'webhook-endpoints/'.rawurlencode($id), ['url' => $url, 'events' => $events]);
    }

    /**
     * @throws ShiplicoApiException
     */
    public function deleteWebhook(string $id): void
    {
        $this->request('DELETE', 'webhook-endpoints/'.rawurlencode($id));
    }

    /**
     * @throws ShiplicoApiException
     */
    private function request(string $method, string $path, ?array $body = null): array
    {
        // The tests define another address.
        $curl = curl_init((defined('SHIPLICO_API_URL') ? SHIPLICO_API_URL : self::URL).'/'.$path);
        // cURL does not follow the redirects, so the key never goes to another site.
        curl_setopt_array($curl, [
            CURLOPT_CUSTOMREQUEST => $method,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 3,
            CURLOPT_TIMEOUT => 8,
            CURLOPT_USERAGENT => 'shiplico-prestashop',
            CURLOPT_HTTPHEADER => [
                'Authorization: Bearer '.$this->key,
                'Accept: application/ld+json',
                'Accept-Language: '.$this->language,
                'Content-Type: application/ld+json',
            ],
        ]);
        if (null !== $body) {
            curl_setopt($curl, CURLOPT_POSTFIELDS, json_encode($body));
        }

        $response = curl_exec($curl);
        if (false === $response) {
            throw new ShiplicoApiException(curl_error($curl));
        }

        $status = (int) curl_getinfo($curl, CURLINFO_RESPONSE_CODE);
        $answer = json_decode($response, true);
        $answer = is_array($answer) ? $answer : [];
        if ($status < 200 || $status >= 300) {
            throw new ShiplicoApiException((string) ($answer['detail'] ?? $answer['description'] ?? ''), $status);
        }

        return $answer;
    }
}
