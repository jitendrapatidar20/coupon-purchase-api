<?php

namespace App\Controllers;

use App\Controllers\BaseController;
use App\Models\ApplicationModel;
use CodeIgniter\API\ResponseTrait;
use Razorpay\Api\Api;

class Callbacks extends BaseController
{
    use ResponseTrait;
    public function razorPaymentCallback()
    {
        $ipAddress = $this->request->getIPAddress();
        $allowedIps = CALLBACK_IPS; // Example: ['123.123.123.123', '34.93.219.219'] Razorpay IPs

        if (!in_array($ipAddress, $allowedIps)) {
            return $this->respond(['message' => 'Access Denied.', 'status' => false], 401);
        }

        $postData = $this->request->getJSON(true); // decode JSON as array
        // prd($postData);

        $razorpay_order_id = $postData['razorpay_order_id'] ?? '';
        if (!$razorpay_order_id) {
            return $this->respond(['status' => false, 'message' => 'Missing payment information'], 400);
        }

        try {
            $ordersModel = new ApplicationModel('orders', 'id');
            $paymentModel = new ApplicationModel('payments', 'id');

            $paymentRecord = $paymentModel
                ->where('rozor_order_id', $razorpay_order_id)
                ->orderBy('id', 'desc')
                ->first();

            if (!$paymentRecord) {
                return $this->respond(['message' => 'Payment details not found', 'status' => false], 404);
            }

            if ((int)$paymentRecord['status'] !== 0) {
                return $this->respond(['message' => 'Payment already updated', 'status' => false], 409);
            }

            $order_number = $paymentRecord['order_number'];
            $api = new \Razorpay\Api\Api(API_KEY, API_SCERET);
            $paymentList = $api->order->fetch($razorpay_order_id)->payments();
            //  prd($paymentList);

            $paymentItem = $paymentList['items'][0] ?? null;
            if (!$paymentItem || empty($paymentItem['id'])) {
                $paymentModel->update($paymentRecord['id'], [
                    'status' => 2,
                    'remark' => 'Payment not found in Razorpay'
                ]);
                return $this->respond(['message' => 'Payment not found in Razorpay', 'status' => false], 404);
            }

            $razorpay_payment_id = $paymentItem['id'];
            $payMethod           = $paymentItem['method'] ?? '';
            $cardType            = $paymentItem['card']['type'] ?? '';
            $cardIssuer          = $paymentItem['card']['issuer'] ?? '';
            $cardNetwork         = $paymentItem['card']['network'] ?? '';
            $currency            = $paymentItem['currency'];
            $statusText          = strtoupper($paymentItem['status']);

            if (in_array($statusText, ['SUCCESS', 'CAPTURED'])) {
                $status = 1;
                $remark = 'Transaction successful';
                $this->assignCouponCodeUser($razorpay_order_id);
                // Update Order as paid
                $orderData['payment_status'] = 'paid';
                $orderData['status']         = 1;
                $ordersModel->set($orderData)->where('order_number', $order_number)->update();
    
            } elseif (in_array($statusText, ['FAIL', 'FAILURE', 'FAILED'])) {
                $status = 2;
                $remark = 'Transaction failed';
            } else {
                $status = 0;
                $remark = 'Transaction pending';
            }

            // Update payment record
            $paymentModel->update($paymentRecord['id'], [
                'status'              => $status,
                'pay_method'          => $payMethod,
                'card_type'           => $cardType,
                'card_issuer'         => $cardIssuer,
                'card_network'        => $cardNetwork,
                'remark'              => $remark,
                'currency'            => $currency,
                'r_payment_id'        => $razorpay_payment_id,
                'txn_completion_date' => $this->currentDate()
            ]);
            return $this->respond(['status' => true, 'message' => 'Payment status updated successfully']);
            
        } catch (\Razorpay\Api\Errors\SignatureVerificationError $e) {
            return $this->respond(['status' => false, 'message' => 'Signature verification failed: ' . $e->getMessage()], 400);
        } catch (\Exception $e) {
            return $this->respond(['status' => false, 'message' => 'Unexpected error: ' . $e->getMessage()], 500);
        }
    }

}
