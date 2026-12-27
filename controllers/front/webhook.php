<?php

/**
 * Receives the messages of Shiplico.
 */
class ShiplicoWebhookModuleFrontController extends ModuleFrontController
{
    public function postProcess()
    {
        $body = (string) file_get_contents('php://input');
        if (!ShiplicoWebhook::isSigned((string) Configuration::getGlobalValue(Shiplico::SETTING_WEBHOOK_SECRET), $_SERVER, $body)) {
            $this->answer(401);
        }

        $event = json_decode($body, true);
        if (ShiplicoDeliveryModes::EVENT === ($event['type'] ?? null)) {
            try {
                ShiplicoDeliveryModes::refresh();
            } catch (ShiplicoApiException $exception) {
                // Shiplico sends the message again later.
                $this->answer(503);
            }
        }
        $this->answer(204);
    }

    private function answer(int $status): void
    {
        http_response_code($status);
        exit;
    }
}
