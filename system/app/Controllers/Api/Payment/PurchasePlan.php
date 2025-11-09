<?php
namespace App\Controllers;
namespace App\Controllers\Api\payment;
use App\Controllers\BaseController;
use App\Models\ApplicationModel;
use CodeIgniter\API\ResponseTrait;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Psr\Log\LoggerInterface;
use Razorpay\Api\Api;

class PurchasePlan extends BaseController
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
        $service = 'Purchase Subcription Plan';
    }

    
    public function payment()
    {
        $postData = $this->request->getVar();
        $user_id = $postData['user_id'] ?? '';
        if ($this->request->getMethod() == 'post') {
            $data = [];
            $rules = [
                'plan_id' => 'required|numeric',
                'latitude'=>'required',
                'longitude'=>'required',
                'payment_mode' => 'required|in_list[1,2]'
            ];
            $errors = [
                'plan_id' => [
                    'required' => 'plan id is required.',
                    'numeric'  => 'plan id has been support digits only.'
                ],
                'latitude' => [
                    'required' => 'latitude is required.'
                ],
                'longitude' => [
                    'required' => 'longitude is required.'
                ],
                'payment_mode' => [
                    'required' => 'payment_mode is required.'
                ]
            ];
            if (!$this->validate($rules, $errors)) {
                $formErrors = $this->validator->getErrors();
                return $this->respond(['message' => 'Bad Request.', 'formErrors' => $formErrors, 'status' => false], 400);
            } else {
                
                $userModel = new ApplicationModel('users', 'id');
                $users = $userModel->select("users.id,users.user_name,users.first_name,users.last_name,users.mobile,plan_id,users.email")
                    ->where(['users.id' => $user_id])
                    ->first();

                if($users){
                    $plan_id = @$users['plan_id'] ?? 0;
                    $paymentModel = new ApplicationModel('payments', 'id');
                    $paymentDetails = $paymentModel->select("payments.plan_id,payments.status")->where(['payments.user_id' => $user_id,'payments.plan_id'=> $plan_id,'payments.status'=>1])->first();
                    if($paymentDetails){
                        return $this->response->setJSON(['message' => 'Payment already done for this plan', 'status' => false], true);
                    }

                    $subcrptionPlansModel = new ApplicationModel('subcrption_plans', 'id');
                    $subcrptionPlansDetails = $subcrptionPlansModel->select("subcrption_plans.id,subcrption_plans.plan_name,subcrption_plans.plan_details,subcrption_plans.plan_price")->where(['id'=> $plan_id,'status'=>1])->first();

                    if(!$subcrptionPlansDetails){
                        return $this->response->setJSON(['message' => 'In valid plan id', 'status' => false], true);
                    }
                    $plan_price = $subcrptionPlansDetails['plan_price'] ?? '';

                    $transaction_id = hexdec(uniqid());
                    try {
                            $amount = round($plan_price * 100);
                            $orderData = [
                                'receipt'         => "$transaction_id",
                                'amount'          => $amount, // 39900 rupees in paise
                                'currency'        => 'INR'
                            ];
                            $api = new Api(API_KEY, API_SCERET);
                            $response  = $api->order->create($orderData);
                            $response = $response->toArray();
                            if (!($response['id'] ?? '')) {
                                return $this->response->setJSON(['message' => "Something going wrong", 'status' => false], true);
                            }
                            $name  = $users['first_name']." ".$users['last_name'];
                            $result = [
                                'key'         => API_KEY,
                                'amount'      => $amount,
                                'name'        => APP_NAME,
                                'currency'    => "INR",
                                'image'       => base_url('/assets/images/logo.png'),
                                'order_id'    => $response['id'],
                                'prefill'     => [
                                    'name'    => $name ?? '',
                                    'email'   =>  $users['email'] ?? '',
                                    'contact' =>  $users['mobile'] ?? ''
                                ],
                                "theme"     => [
                                    "color" => "#3399cc"
                                ],
                                'readonly'    => [
                                    'contact' => true,
                                    'email'   => true,
                                    'name'    => true
                                ],
                                'callback_url' => ''
                            ];

                    }catch (\Exception $e) {
                        return $this->response->setJSON(['message' => $e->getMessage(), 'status' => false], true);
                    }
                    
                    $paymentsModel = new ApplicationModel('payments', 'id');
                    $paymentsData['plan_id']                  = $plan_id;
                    $paymentsData['user_id']                  = $user_id;
                    $paymentsData['transaction_id']           = $transaction_id;
                    $paymentsData['rozor_order_id']           = @$response['id'] ?? '';
                    $paymentsData['name']                     = $name;
                    $paymentsData['mobile']                   = $users['mobile'];
                    $paymentsData['email']                    = $users['email'];
                    $paymentsData['transaction_init_date']    = $this->currentDate();
                    $paymentsData['amount']                   = $plan_price ?? '';
                    $paymentsData['payment_mode']             = $postData['payment_mode'];
                    $paymentsData['latitude']                 = $postData['latitude'];
                    $paymentsData['longitude']                = $postData['longitude'];
                    $paymentsData['json_response']             = json_encode($result);
                    $x = $paymentsModel->insert($paymentsData);
                    
                    if($x){

                        $data['transaction_id']       = $transaction_id ?? '';
                        $data['payment_request_data'] = $result ?? '';

                        return $this->respond(['status' => true, 'payment_data' => $data,'message' => "Success"], 200);
                    }else{
                        return $this->response->setJSON(['message' => 'Something went wrong!', 'status' => false], true);
                    }
                }
            }
        } else {
            return $this->response->setJSON(['message' => 'Invalid Request!', 'status' => false], true);
        }
    }

    public function verifyPayment()
    {
        $postData = $this->request->getVar();
        if ($this->request->getMethod() == 'post') {
            $user_id = $postData['user_id'] ?? '';
            $rules = [
                'merchant_order_id' => 'required',
                'razorpay_payment_id' => 'required',
            ];
            $errors = [
                'merchant_order_id' => [
                    'required' => 'merchant order_id is required.'
                ],
                'razorpay_payment_id' => [
                    'required' => 'razorpay payment_id is required.'
                ],
            ];
            if (!$this->validate($rules, $errors)) {
                $formErrors = $this->validator->getErrors();
                return $this->respond(['message' => 'Bad Request.', 'formErrors' => $formErrors, 'status' => false], 400);
            } else {
                $merchant_order_id = $postData['merchant_order_id'] ?? '';
                $razorpay_payment_id = $postData['razorpay_payment_id'] ?? '';
                $this->saveLog(@$razorpay_payment_id, 'verifyPayment',@$postData);
                try {
                    // $razorpay_signature = $postData['razorpay_signature'] ?? '';
                    $paymentsModel = new ApplicationModel('payments', 'id');
                    $payDetails = $paymentsModel->select("status,user_id,amount,plan_id,transaction_id")->where(['rozor_order_id' => $merchant_order_id])->first();
                    if(!$payDetails){
                        return $this->response->setJSON(['message' => 'Pyament Details are not found', 'status' => false], true);
                    }
                    if($payDetails['status'] !=0){
                        return $this->response->setJSON(['message' => 'Payment already Done', 'status' => false], true);
                    }
                    $transaction_id = $payDetails['transaction_id'] ?? '';
                    $api               = new Api(API_KEY, API_SCERET);
                    $response          = $api->payment->fetch($razorpay_payment_id);
                    if (!($response['id'] ?? '')) {
                        return $this->response->setJSON(['message' => "Invalid razorpay payment id", 'status' => false], true);
                    }
                    $payMethodName   = @$response['method'] ?? '';
                    $currency        = @$response['currency'] ?? '';
                    $cartType        = @$response['card']['type'] ?? '';
                    $cardissuer      = @$response['card']['issuer'] ?? '';
                    $cardNetwark     = @$response['card']['network'] ?? '';
   
                    if(strtoupper($response->status)=="SUCCESS" || strtoupper($response->status)=="CAPTURED"){

                        $plan_id                      = $payDetails['plan_id'] ?? '';
                        $subcrptionPlansServiceModel  = new ApplicationModel('subcription_plan_service_mapping', 'id');
                        $subcrptionPlanServiceDetails = $subcrptionPlansServiceModel->select("*")->where(['plan_id'=> $plan_id,'status'=>1])->findAll();
                        $this->activeSubcriptionPlan($subcrptionPlanServiceDetails,$user_id,$plan_id);
                        

                        $responseData['message'] = "Payment is successfully  done and plan is successfully activated";
                        $responseData['status']  = true;
                        $responseData['code']    = 200;
                        $payRespone['status']    = 1;
                        $remark = "Transaction is successfully is done";

                    }elseif(strtoupper($response->status)=="FAIL" || strtoupper($response->status)=="FAILURE" || strtoupper($response->status)=="FAILED"){
                        $responseData['message'] = "Transaction Failed";
                        $responseData['status']  = false;
                        $responseData['code']    = 401;
                        $payRespone['status']    = 2;
                        $remark = "Transaction Failed";
                    }else{
                        $responseData['message'] = "Transaction pending";
                        $responseData['status']  = false;
                        $responseData['code']    = 401;
                        $payRespone['status']    = 0;
                        $remark = "Transaction pending";
                    }
                    $payRespone['method']               = @$payMethodName ?? '';
                    $payRespone['currency']             = @$currency ?? '';
                    $payRespone['card']                 = @$cartType ?? '';
                    $payRespone['card_issuer']          = @$cardissuer ?? '';
                    $payRespone['card_network']         = @$cardNetwark ?? '';
                    $payRespone['r_payment_id']         = @$razorpay_payment_id ?? '';
                    $payRespone['remark']               = @$remark;
                    $payRespone['txn_completion_date']  = $this->currentDate();

                    $paymentsModel->set($payRespone)->where('transaction_id', $transaction_id)->update();
                    return $this->response->setJSON($responseData, true);  
                }catch (\Exception $e) {
                   return $this->response->setJSON(['message' => $e->getMessage(), 'status' => false], true);
                }
            }
        } else {
            return $this->respond(['message' => 'Access Denied.', 'status' => false], 401);
        }
    }

    // public function checkPayStatus($merchant_order_id,$razorpay_payment_id,$razorpay_signature)  
    // {
    //     $success = true;
    //     $error = "payment_failed";
    //     if(!empty($merchant_order_id) && !empty($razorpay_payment_id)  && !empty($razorpay_signature) ){
            
    //         $api = new Api(API_KEY, API_SCERET);
    //         try {
    //             $attributes = array(
    //               'razorpay_order_id' => $merchant_order_id,
    //               'razorpay_payment_id' => $razorpay_payment_id,
    //               'razorpay_signature' => $razorpay_signature
    //             );
    //             $api->utility->verifyPaymentSignature($attributes);
    //           } catch(SignatureVerificationError $e) {
    //             $success = false;
    //             $error = 'Razorpay_Error : ' . $e->getMessage();
    //             $response['status'] = $success;
    //             $response['message'] = $error;
    //           }
    //           if ($success === true) {
    //             $response['status'] = true;
    //             $response['message'] = "Payment Successfully done";
    //           }else{
    //             $response['status'] = false;
    //             $response['message'] = "payment failed";
    //           }
    //     }else{
    //         $response['status'] = false;
    //         $response['message'] = "Invalid Request type";
    //     }
    //     return $response;
       
    // }
    public function addfundReport()
    {
        $postData = $this->request->getVar();
        $filter_column_name = array('transaction id', 'Transaction Date','Transaction Complete Date', 'Member Name', 'Amount', 'Paid Amount','Remarks','Status');
        $filter_column_key = array('add_fund.transaction_id', 'add_fund.transaction_init_date', 'add_fund.txn_completion_date','users.first_name', 'add_fund.amount', 'add_fund.payer_amount','add_fund.remark','add_fund.status');
        $column_name = array('transaction id', 'Transaction Date','Transaction Complete Date', 'Member Name', 'Amount', 'Paid Amount','Remarks','Status');
        $column = [
            "add_fund.transaction_id",
            "DATE_FORMAT(add_fund.transaction_init_date,'%d-%m-%Y %H:%i') as `transaction_date`",
            "DATE_FORMAT(add_fund.txn_completion_date,'%d-%m-%Y %H:%i')  as `txn_completion_date`",
            "CONCAT(users.first_name,' ',users.last_name) as `name`",
            "add_fund.amount",
            'add_fund.payer_amount',
            "add_fund.remark",
            "add_fund.status"
        ];
        $member_id = $postData['user_id'];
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
        $modelWallet = new ApplicationModel('add_fund', 'id');
        $modelWallet->select($column)
            ->where('add_fund.member_id', $member_id)
            ->join('users', 'add_fund.member_id = users.id', 'LEFT')
            ->orderBy('add_fund.id', 'DESC');
        if (trim($search_keyword) != "") {
            $modelWallet->like($search_column, $search_keyword);
        }
        if ($from != "") {
            $from = date('Y-m-d', strtotime($from));
            $modelWallet->where('DATE(add_fund.transaction_init_date)>=', $from);
        }
        if ($to != "") {
            $to = date('Y-m-d', strtotime($to));
            $modelWallet->where('DATE(add_fund.transaction_init_date)<=', $to);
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
