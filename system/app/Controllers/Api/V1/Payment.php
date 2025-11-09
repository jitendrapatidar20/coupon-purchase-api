<?php
namespace App\Controllers;
namespace App\Controllers\Api\V1;
use App\Controllers\BaseController;
use App\Models\ApplicationModel;
use CodeIgniter\API\ResponseTrait;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Psr\Log\LoggerInterface;
use Razorpay\Api\Api;

class Payment extends BaseController
{
    use ResponseTrait;
    public function initController(RequestInterface $request, ResponseInterface $response, LoggerInterface $logger)
    {
        header("Pragma: no-cache");
	    header("Cache-Control: no-cache");
	    header("Expires: 0");
        parent::initController($request, $response, $logger);
        $getData = $this->request->getVar();
        $user_id = $getData['user_id'] ?? '';
       
    }
    
    public function createOrder()
    {
        if (!$this->request->is('post')) {
            return $this->respond(['message' => 'Invalid Request!', 'status' => false], 400);
        }
    
        $postData = $this->request->getVar();
        $user_id = $postData['user_id'] ?? '';
    
        $rules = [
            'order_number' => 'required',
            'latitude'     => 'required',
            'longitude'    => 'required',
        ];
    
        $errors = [
            'order_number' => ['required' => 'Order number is required.'],
            'latitude'     => ['required' => 'Latitude is required.'],
            'longitude'    => ['required' => 'Longitude is required.'],
        ];
    
        if (!$this->validate($rules, $errors)) {
            return $this->respond([
                'message' => 'Bad Request',
                'formErrors' => $this->validator->getErrors(),
                'status' => false,
            ], 422);
        }
    
        $order_number = $postData['order_number'];
    
        // Check if payment is already done
        $paymentModel = new ApplicationModel('payments', 'id');
        $existingPayment = $paymentModel
            ->select('order_number, status')
            ->where([
                'user_id' => $user_id,
                'order_number' => $order_number,
                'status' => 1,
            ])
            ->first();
    
        if ($existingPayment) {
            return $this->respond([
                'message' => 'Payment already done for this order.',
                'status' => false,
            ], 409);
        }
    
        // Fetch order details
        $orderModel = new ApplicationModel('orders', 'id');
        $orderDetails = $orderModel->where([
            'order_number' => $order_number,
            'status' => 1,
        ])->first();
    
        if (!$orderDetails) {
            return $this->respond([
                'message' => 'Invalid Order Number.',
                'status' => false,
            ], 404);
        }
    
        $sub_total = $orderDetails['sub_total'] ?? 0;
        $transaction_id = hexdec(uniqid());
        $amount = round($sub_total * 100); // Razorpay needs amount in paise
    
        try {
            $api = new \Razorpay\Api\Api(API_KEY, API_SCERET);
            $razorpayOrder = $api->order->create([
                'receipt' => (string)$transaction_id,
                'amount' => $amount,
                'currency' => 'INR',
            ]);
    
            if (empty($razorpayOrder['id'])) {
                return $this->respond([
                    'message' => 'Something went wrong while creating Razorpay order.',
                    'status' => false,
                ], 500);
            }
    
            $result = [
                'key' => API_KEY,
                'amount' => $amount,
                'name' => APP_NAME,
                'currency' => "INR",
                'image' => base_url('/assets/images/logo.png'),
                'order_id' => $razorpayOrder['id'],
                'prefill' => [
                    'name'    => $orderDetails['name'] ?? '',
                    'email'   => $orderDetails['email'] ?? '',
                    'contact' => $orderDetails['phone'] ?? '',
                ],
                'theme' => [
                    'color' => '#3399cc',
                ],
                'readonly' => [
                    'contact' => true,
                    'email'   => true,
                    'name'    => true,
                ],
                'callback_url' => base_url('callbacks/razorPaymentCallback')
            ];
        } catch (\Exception $e) {
            return $this->respond([
                'message' => 'Razorpay Error: ' . $e->getMessage(),
                'status' => false,
            ], 500);
        }
    
        // Save payment request
        $paymentsData = [
            'order_number'           => $order_number,
            'user_id'                => $user_id,
            'transaction_id'         => $transaction_id,
            'rozor_order_id'         => $razorpayOrder['id'],
            'name'                   => $orderDetails['name'] ?? '',
            'mobile'                 => $orderDetails['phone'] ?? '',
            'email'                  => $orderDetails['email'] ?? '',
            'transaction_init_date' => $this->currentDate(),
            'amount'                 => $sub_total,
            'payment_mode'           => 'online',
            'latitude'               => $postData['latitude'],
            'longitude'              => $postData['longitude'],
            'json_response'          => json_encode($result),
        ];
    
        $paymentInsert = $paymentModel->insert($paymentsData);
    
        if (!$paymentInsert) {
            return $this->respond([
                'message' => 'Failed to record payment request.',
                'status' => false,
            ], 500);
        }
    
        return $this->respond([
            'status' => true,
            'message' => 'Order created successfully.',
            'payment_data' => [
                'transaction_id' => $transaction_id,
                'payment_request_data' => $result,
            ]
        ], 200);
    }
    

    public function checkPaymentStatus()
    {
        $postData = $this->request->getVar();
        if ($this->request->getMethod() == 'post') {
            $user_id = $postData['user_id'] ?? '';
            $rules = [
                'razorpay_order_id' => 'required',
            ];
            $errors = [
                'razorpay_order_id' => [
                    'required' => 'razorpay order_id is required.'
                ],
            ];
            if (!$this->validate($rules, $errors)) {
                $formErrors = $this->validator->getErrors();
                return $this->respond(['message' => 'Bad Request.', 'formErrors' => $formErrors, 'status' => false], 400);
            } else {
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

                    // prd($paymentItem);
        
                    $razorpay_payment_id = $paymentItem['id'];
                    $payMethod           = $paymentItem['method'] ?? '';
                    $cardType            = $paymentItem['card']['type'] ?? '';
                    $cardIssuer          = $paymentItem['card']['issuer'] ?? '';
                    $cardNetwork         = $paymentItem['card']['network'] ?? '';
                    $currency            = $paymentItem['currency'];
                    $statusText          = strtoupper($paymentItem['status']);
                    $payment_status      = "PENDING";
                    if (in_array($statusText, ['SUCCESS', 'CAPTURED'])) {
                        $status = 1;
                        $remark = 'Transaction successful';
                        $payment_status  = "SUCCESS";
                        $this->assignCouponCodeUser($razorpay_order_id);
                        // Update Order as paid
                        $orderData['payment_status'] = 'paid';
                        $orderData['status']         = 1;
                        $ordersModel->set($orderData)->where('order_number', $order_number)->update();
            
                    } elseif (in_array($statusText, ['FAIL', 'FAILURE', 'FAILED'])) {
                        $status = 2;
                        $remark = 'Transaction failed';
                        $payment_status  = "FAILED";
                    } else {
                        $status = 0;
                        $remark = 'Transaction pending';
                        $payment_status  = "PENDING";
                    }
        
                    // Update payment record
                    $paymentModel->update($paymentRecord['id'], [
                        'status'              => $status,
                        'pay_method'          => $payMethod,
                        'card_type'           => $cardType,
                        'card_issuer'         => $cardIssuer,
                        'card_network'        => $cardNetwork,
                        'remark'              => $remark,
                        'r_payment_id'        => $razorpay_payment_id,
                        'currency'            => $currency,
                        'txn_completion_date' => $this->currentDate()
                    ]);
                    return $this->respond(['status' => true, 'payment_status'=>$payment_status,'message' => 'Payment status updated successfully']);
                    
                } catch (\Razorpay\Api\Errors\SignatureVerificationError $e) {
                    return $this->respond(['status' => false, 'message' => 'Signature verification failed: ' . $e->getMessage()], 400);
                } catch (\Exception $e) {
                    return $this->respond(['status' => false, 'message' => 'Unexpected error: ' . $e->getMessage()], 500);
                }
            }
        } else {
            return $this->respond(['message' => 'Access Denied.', 'status' => false], 401);
        }
    }
    public function getMyVouchers(){
        if ($this->request->getMethod() == 'get') {
            $postData = $this->request->getVar();
            $user_id = $postData['user_id'] ?? '';
            try{
                $data = [];
                $model = new ApplicationModel('user_voucher', 'id');

                // ->join('brands', 'brands.id = user_voucher.coupon_id', 'LEFT')->

                $voucherDetails = $model->select([
                    'products.name as product_name',
                    'coupon_code.name as coupon_name',
                    'coupon_code.type as coupon_type',
                    'coupon_code.code as coupon_code',
                    'coupon_code.end_date as coupon_expire'
                ])
                ->join('products', 'products.id = user_voucher.product_id', 'left')
                ->join('coupon_code', 'coupon_code.id = user_voucher.coupon_id', 'left')
                ->where('user_voucher.user_id', $user_id)
                ->where('coupon_code.purchase_status', 1)
                ->where('coupon_code.start_date <=', date('Y-m-d'))
                ->where('coupon_code.end_date >=', date('Y-m-d'))
                ->findAll();

                if ($voucherDetails) {
                    $data['status'] = true;
                    $data['data']['voucher'] = $voucherDetails;
                    $data['message'] = "voucher details are  found";
                }else{ 
                    $data['status'] = false;
                    $data['message'] = "voucher detail are not found";
                }
            }catch(\Exception $e){
                $data['status'] = false;
                $data['message'] = $e->getMessage();
            }
            return $this->response->setJSON($data, true);
        } else {
            return $this->respond(['message' => 'Invalid Request type.', 'status' => false], 400);
        }
    }

    public function paymentReport()
    {
        
        $postData = $this->request->getVar();
        $filter_column_name = array('Order Number','transaction id','Razor Order Id','Transaction Date','Transaction Complete Date', 'Payer Name', 'Amount','Payment Method','Payment Type','Remarks','Status');
        $filter_column_key = array('payments.order_number','payments.transaction_id','payments.rozor_order_id', 'payments.transaction_init_date', 'payments.txn_completion_date','users.first_name', 'payments.amount','payments.pay_method','payments.payment_mode','payments.remark','payments.status');
        $column_name = array('Order Number','transaction id', 'Razor Order Id','Transaction Date','Transaction Complete Date', 'Payer Name', 'Amount','Payment Method','Payment Type','Remarks','Status');
        $column = [
            "payments.order_number",
            "payments.transaction_id",
            "payments.rozor_order_id",
            "DATE_FORMAT(payments.transaction_init_date,'%d-%m-%Y %H:%i') as `transaction_date`",
            "DATE_FORMAT(payments.txn_completion_date,'%d-%m-%Y %H:%i')  as `txn_completion_date`",
            "CONCAT(users.first_name,' ',users.last_name) as `payer_name`",
            "payments.amount",
            "payments.pay_method",
            "payments.payment_mode as `payment_type`",
            "payments.remark",
            "payments.status"
        ];
        $user_id = $postData['user_id'];
        $per_page = $postData['per_page'] ?? 10;
        $page_no = $postData['page_no'] ?? 1;
        $search_column = $postData['search_column'] ?? '';
        $search_keyword = $postData['search_keyword'] ?? '';
        $startfrom = $per_page * ($page_no - 1);
        $data['status'] = true;
        $data['per_page'] = $per_page;
        $data['page_no'] = $page_no;
        $from = $postData['from_date'] ?? '';
        $to = $postData['to_date'] ?? '';
        $modelWallet = new ApplicationModel('payments', 'id');
        $modelWallet->select($column)
            ->where('payments.user_id', $user_id)
            ->join('users', 'payments.user_id = users.id', 'LEFT')
            ->orderBy('payments.id', 'DESC');
        if (trim($search_keyword) != "") {
            $modelWallet->like($search_column, $search_keyword);
        }
        if ($from != "") {
            $from = date('Y-m-d', strtotime($from));
            $modelWallet->where('DATE(payments.transaction_init_date)>=', $from);
        }
        if ($to != "") {
            $to = date('Y-m-d', strtotime($to));
            $modelWallet->where('DATE(payments.transaction_init_date)<=', $to);
        }
        $count = $modelWallet->countAllResults(false);
        $data['total'] = $count;
        $wallet_data = $modelWallet->findAll($per_page, $startfrom);

        $data['filter_column_name'] = $filter_column_name;
        $data['filter_column_key'] = $filter_column_key;
        $data['column'] = $column_name;
        $data['data'] = $wallet_data;
        return $this->response->setJSON($data, true);
    }

}
