<?php

namespace Sadad;

use Exception;

class Sadad
{
    public function initPayment($amount, $orderId, $url, $identity)
    {
        $signData = Sadad::encrypt_pkcs7(config('sadad.terminalId').';'.$orderId.';'.$amount, config('sadad.terminalKey'));
        $data = [
            'TerminalId' => config('sadad.terminalId'),
            'MerchantId' => config('sadad.merchantId'),
            'Amount' => $amount,
            'SignData' => $signData,
            'ReturnUrl' => $url,
            'LocalDateTime' => date('m/d/Y g:i:s a'),
            'OrderId' => $orderId,
            'PaymentIdentity' => $identity,
        ];
        $response = Sadad::callAPI('https://sadad.shaparak.ir/api/v0/PaymentByIdentity/PaymentRequest', $data);
        if ($response->ResCode == 0) {
            $Token = $response->Token;
            $url = "https://sadad.shaparak.ir/VPG/Purchase?Token=$Token";

            return redirect($url);
        } else {
            exit($response->Description);
        }
    }

    //Create sign data(Tripledes(ECB,PKCS7))
    public function encrypt_pkcs7($str, $key): string
    {
        $key = base64_decode($key);
        $ciphertext = openssl_encrypt($str, 'DES-EDE3', $key, OPENSSL_RAW_DATA);

        return base64_encode($ciphertext);
    }

    //Send Data
    public function callAPI($url, $data = false)
    {
        try {
            $ch = curl_init();
            curl_setopt($ch, CURLOPT_URL, $url);
            curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type:application/json; charset=utf-8']);
            curl_setopt($ch, CURLOPT_POST, 1);
            if ($data) {
                curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
            }
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, 0);
            $result = curl_exec($ch);
            curl_close($ch);

            return ! empty($result) ? json_decode($result) : false;
        } catch (Exception $ex) {
            return false;
        }
    }
}
