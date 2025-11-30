<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class ToyyibPayService
{
    private $categoryCode;
    private $secretKey;
    private $baseUrl = 'https://dev.toyyibpay.com';

    public function __construct()
    {
        $this->categoryCode = config('services.toyyibpay.category_code');
        $this->secretKey = config('services.toyyibpay.secret_key');
    }

    public function createBill(array $orderData)
    {
        try {
            if (!$this->secretKey || !$this->categoryCode) {
                return ['success' => false, 'message' => 'ToyyibPay is not configured.'];
            }

            $billData = [
                'userSecretKey' => $this->secretKey,
                'categoryCode' => $this->categoryCode,
                'billName' => $orderData['bill_name'],
                'billDescription' => $orderData['bill_description'],
                'billPrice' => $orderData['bill_price'], // This is in sen (cents)
                'billAmount' => $orderData['bill_amount'], // This is in sen (cents) - required for fixed amount
                'billEmail' => $orderData['bill_email'],
                'billPhone' => $orderData['bill_phone'],
                'billPaymentChannel' => '2', // Both FPX & Credit Card
                'billContentEmail' => $orderData['bill_content_email'],
                'billCallbackUrl' => route('toyyibpay.callback'),
                'billReturnUrl' => route('order.confirmation', $orderData['order_id'] ?? 0),
                'billExternalReferenceNo' => $orderData['bill_reference_no'],
                'billTo' => $orderData['bill_to'],
                'billPayorInfo' => '0', // No payer info required
                'billPriceSetting' => '1', // Fixed amount bill
                'billChargeToCustomer' => ''
            ];

            $response = Http::asForm()->post($this->baseUrl . '/index.php/api/createBill', $billData);

            Log::info('ToyyibPay Response Status: ' . $response->status());

            $result = $response->json();

            if (isset($result[0]['BillCode'])) {
                return [
                    'success' => true,
                    'bill_code' => $result[0]['BillCode'],
                    'bill_url' => $this->baseUrl . '/' . $result[0]['BillCode']
                ];
            } else {
                Log::error('ToyyibPay Error: ' . json_encode($result));
                return [
                    'success' => false,
                    'message' => $result['message'] ?? 'Failed to create bill'
                ];
            }

        } catch (\Exception $e) {
            Log::error('ToyyibPay Exception: ' . $e->getMessage());
            return [
                'success' => false,
                'message' => $e->getMessage()
            ];
        }
    }

    public function verifyPayment($billCode, $billPaymentStatus)
    {
        try {
            if (!$this->secretKey) {
                return ['success' => false, 'message' => 'ToyyibPay is not configured.'];
            }

            $verificationData = [
                'userSecretKey' => $this->secretKey,
                'billCode' => $billCode
            ];

            $response = Http::asForm()->post($this->baseUrl . '/index.php/api/getBillTransactions', $verificationData);
            $result = $response->json();

            if (isset($result[0]['billPaymentStatus'])) {
                $status = $result[0]['billPaymentStatus'];

                // Check if payment is successful
                if ($status == '1' || $status == '2' || $status == '3') {
                    return [
                        'success' => true,
                        'status' => 'paid',
                        'transaction_id' => $result[0]['transactionId'] ?? null
                    ];
                } else {
                    return [
                        'success' => true,
                        'status' => 'failed',
                        'message' => 'Payment failed or cancelled'
                    ];
                }
            } else {
                Log::error('ToyyibPay Verification Error: ' . json_encode($result));
                return [
                    'success' => false,
                    'message' => 'Unable to verify payment'
                ];
            }

        } catch (\Exception $e) {
            Log::error('ToyyibPay Verification Exception: ' . $e->getMessage());
            return [
                'success' => false,
                'message' => $e->getMessage()
            ];
        }
    }
}