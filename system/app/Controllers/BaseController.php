<?php
namespace App\Controllers;
use App\Models\ApplicationModel;
use CodeIgniter\Controller;
use CodeIgniter\HTTP\CLIRequest;
use CodeIgniter\HTTP\IncomingRequest;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Psr\Log\LoggerInterface;
use Google\Cloud\Vision\V1\ImageAnnotatorClient;
use CodeIgniter\I18n\Time;


/**
 * Class BaseController
 *
 * BaseController provides a convenient place for loading components
 * and performing functions that are needed by all your controllers.
 * Extend this class in any new controllers:
 *     class Home extends BaseController
 *
 * For security be sure to declare any new methods as protected or private.
 */
abstract class BaseController extends Controller
{
  

    /**
     * Instance of the main Request object.
     *
     * @var CLIRequest|IncomingRequest
     */
    protected $request;

    /**
     * An array of helpers to be loaded automatically upon
     * class instantiation. These helpers will be available
     * to all other controllers that extend BaseController.
     *
     * @var array
     */
    protected $helpers = ['array', 'filesystem', 'cookie'];

    /**
     * Be sure to declare properties for any property fetch you initialized.
     * The creation of dynamic property is deprecated in PHP 8.2.
     */
    // protected $session;

    /**
     * Constructor.
     */
    public function initController(RequestInterface $request, ResponseInterface $response, LoggerInterface $logger)
    {
        // Do Not Edit This Line
        parent::initController($request, $response, $logger);
        helper('my_helper');
        // Preload any models, libraries, etc, here.

        // E.g.: $this->session = \Config\Services::session();
    }
    public function currentDate()
    {
        return date("Y-m-d H:i:s");
    }
    protected function getAttemptsStatus($ip, $agent, $email)
    {
        $result = ['status' => true, 'permanent_block' => 0];
        $current_time = Time::now();
        $unblock_time = Time::now()->subMinutes(15);

        $blockUserModel = new ApplicationModel('block_users', 'id');
        $userModel = new ApplicationModel('users', 'id');
        $session = session();

        // Check if the IP is permanently blocked
        // if (($blockUserModel->where('ip_address', $ip)->where('permanent_block', 1)->countAllResults()) > 0) {
        //     return ['status' => false, 'permanent_block' => 1];
        // }
        // Check if the IP is temporarily blocked
        $is_blocked = $blockUserModel->where('ip_address', $ip)
            ->where('created_at >=', $unblock_time->toDateTimeString())
            ->orderBy('id', 'desc')
            ->first();

        if ($is_blocked) {
            return ['status' => false, 'permanent_block' => 0];
        }
        // Handle session-based login restriction
        if ($session->has('RestrictLogin')) {
            $restrictLogin = $session->get('RestrictLogin') + 1;
            $session->set('RestrictLogin', $restrictLogin);
        } else {
            $session->set('RestrictLogin', 1);
        }
        if ($session->get('RestrictLogin') >= 5) {
            $user = $userModel->select('id')->where('email', $email)->first();
        
            $blockUserModel->insert([
                'ip_address' => $ip,
                'user_agent' => $agent,
                'user_id' => $user ? $user['id'] : null,
                'created_at' => $current_time->toDateTimeString()
            ]);

            $session->set('RestrictLogin', 0);
            return ['status' => false, 'permanent_block' => 0];
        }
       return $result;
    }
    protected function sendWhatsAppMessage($mobile, $message)
    {
        $access_token = $_ENV['CI_WHATSAPP_ACCESS_TOKEN']; // Whatsapp api access token
        $instance_id = $_ENV['CI_WHATSAPP_INSTANCE_ID']; //Whatsapp api instance id
        $mobile = '91' . "$mobile";
        $msg = urlencode($message);
        $curl = curl_init();
        curl_setopt_array(
            $curl,
            array(
                CURLOPT_URL => "https://www.whatsautobot.in/send?instance_id=" . $instance_id . "&access_token=" . $access_token . "&type=text&number=" . $mobile . "&message=" . $msg . "",
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_ENCODING => '',
                CURLOPT_MAXREDIRS => 10,
                CURLOPT_TIMEOUT => 0,
                CURLOPT_FOLLOWLOCATION => true,
                CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
                CURLOPT_CUSTOMREQUEST => 'GET',
                CURLOPT_SSL_VERIFYHOST => 0,
                CURLOPT_SSL_VERIFYPEER => 0,
            )
        );
        $response = curl_exec($curl);
        curl_close($curl);
        $resp = json_decode($response ?? '[]', true);
        if (($resp['status'] ?? '') == 'success')
            return true;
        return false;
    }

    public function sendMail($emailAddress, $emailSubject, $emailBody, $attachment = false, $ccMail = "")
    {
        $fromEmailAddress = 'info@pinwallet.in';
        $fromAddressName = 'Pinwallet';
        $replyToEmail = 'info@pinwallet.in';

        $email = \Config\Services::email();
        $config = [
            'protocol' => 'smtp', //
            'SMTPHost' => 'smtp.office365.com', // example.host.name
            'SMTPUser' => 'info@pinwallet.in', // admin_mailer
            'SMTPPass' => 'mwvzdzyrpbtyczvg', // Password
            'SMTPPort' => '587', // 465, 587
            'wordWrap' => 'true', // true
            'mailType' => 'html', // html or text
            'SMTPCrypto' => 'tls', // tls,ssl
            'charset' => 'utf-8',
            'newline' => "\r\n",
            'priority' => 3, // Email Priority. 1 = highest. 5 = lowest. 3 = normal.
        ];
        $email->initialize($config);
        $email->setFrom($fromEmailAddress, $fromAddressName, $replyToEmail);
        $email->setTo($emailAddress);
        if ($ccMail != "") {
            $email->setCC($ccMail);
        }
        //$email->setCC('another@another-example.com');
        //$email->setBCC('them@their-example.com');

        $email->setSubject($emailSubject);
        $email->setMessage($emailBody);
        // $email->clear(); used in loop
        if ($attachment) {
            $email->attach($attachment);
            //$email->attach('filename.pdf', 'attachment', 'report.pdf');
            //$email->attach($buffer, 'attachment', 'report.pdf', 'application/pdf');
        }
        if ($email->send()) {
            //echo "Senyt";
            //$email->printDebugger(['headers', 'subject', 'body']);
            return true;
        };
        return false;
    }
    public function sendSms($mobile, $message)
    {
        $url = 'http://api.msg91.com/api/sendhttp.php?authkey=198296AFda5tMRgn5a854e41&route=4&sender=EZULIX&DLT_TE_ID=1207165874660872045&mobiles=91' . $mobile . '&message=' . urlencode($message);
        $curl = curl_init();
        curl_setopt_array($curl, array(
            CURLOPT_URL =>   $url,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_ENCODING => '',
            CURLOPT_MAXREDIRS => 10,
            CURLOPT_TIMEOUT => 0,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
            CURLOPT_CUSTOMREQUEST => 'GET',
            CURLOPT_HEADER => false,
            CURLOPT_SSL_VERIFYHOST => 0,
            CURLOPT_SSL_VERIFYPEER => 0,
            CURLOPT_HTTPHEADER => array(
                'Cookie: ASP.NET_SessionId=hewdszf45v2acuttc5115ph4'
            ),
        ));

        $response = curl_exec($curl);
        curl_close($curl);

        return $response;
    }
    protected function saveLog($transaction_id, $type='', $response=array())
    {
        $logstoreModel = new ApplicationModel('log_store', 'id');
        $log_response = [];
        $log_response['transaction_id'] = $transaction_id;
        $log_response['response']       = json_encode(@$response);
        $log_response['type']           = @$type;
        $log_response['created_at']     = $this->currentDate();
        $logstoreModel->insert($log_response);
    }
    protected function curlPost($url, $formData)
    {
        $curl = curl_init();
        curl_setopt_array($curl, array(
            CURLOPT_URL => $url,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_ENCODING => '',
            CURLOPT_MAXREDIRS => 10,
            CURLOPT_TIMEOUT => 0,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
            CURLOPT_CUSTOMREQUEST => 'POST',
            CURLOPT_SSL_VERIFYHOST => 0,
            CURLOPT_SSL_VERIFYPEER => 0,
            CURLOPT_POSTFIELDS => $formData,
            CURLOPT_HTTPHEADER => array(
                'Content-Type: application/json',
                'Cookie: ASP.NET_SessionId=hewdszf45v2acuttc5115ph4'
            ),
        ));
        $response = curl_exec($curl);
        curl_close($curl);
        return json_decode($response);
    }
    public function createUniqueSlug($name, $table, $slug_column)
    {
        // Generate initial slug from the name
        $slug = strtolower(trim(preg_replace('/[^a-z0-9]+/', '-', $name), '-'));
        $model = new ApplicationModel($table, 'id');
        $result = $model->select('COUNT(*) as count,id')->where($slug_column, $slug)->first();
        // If slug already exists, append a number to make it unique
        if ($result['count'] > 0) {
            $baseSlug = $slug;
            $suffix = rand(11, 99).$result['id'];
            $slug = $baseSlug . '-' . $suffix;
        }
        return $slug;
    }
    protected function generateUserId()
    {
        $UserModel = new ApplicationModel('users', 'id');
        generate:
        $prefix = "USR";
        $six_digit_random_number = random_int(100000, 999999);
        $user_name = $prefix . $six_digit_random_number;
        $user_ex = $UserModel->select('user_name')->where('user_name', $user_name)->first();
        if ($user_ex) {
            goto generate;
        } else {
            return $user_name;
        }
        
    }
    protected function calculateCartAmountDiscount($user_id)
    {
        $cartModel = new ApplicationModel('carts', 'id');
        $cartDetails = $cartModel->where('user_id', $user_id)->where('order_id', null)->findAll();
        if($cartDetails){
            $total_amount = 0;
            $total_discount_percent = 0;
            $cartdata = [];
            foreach ($cartDetails as $key => $cart) {
                $total_amount += $cart['amount'];
            }
            $discountDetails = $cartModel
                ->select("carts.product_id, products.discount")
                ->join('products', 'carts.product_id = products.id', 'LEFT')
                ->where('carts.user_id', $user_id)
                ->where('carts.order_id', null)
                ->groupBy('carts.product_id')
                ->findAll();
    
            foreach ($discountDetails as $d) {
                $total_discount_percent += $d['discount'];
            }
            $discount_amt = number_format(($total_amount * $total_discount_percent / 100), 2, '.', '');
            $sub_total    = number_format(($total_amount - $discount_amt), 2, '.', '');

            $cartdata['total_amount'] = number_format($total_amount, 2, '.', '');
            $cartdata['discount_amt'] = $discount_amt;
            $cartdata['sub_total']    = $sub_total;
            return ['status' => true, 'message' => 'cart details','cartdata'=> $cartdata];

        }else{
            return ['status' => false, 'message' => 'Cart is empty.','cartdata'=> []];
        }
        

    }
    protected function generateOrderId(){
        $prefix = 'ORD';
        $model = new ApplicationModel('orders', 'id');
        generate:
        $six_digit_random_number = random_int(1000000, 9999999);
        $order_number = $prefix . $six_digit_random_number;
        $order_number_ex = $model->where('order_number',$order_number)->first();
        if ($order_number_ex) {
            goto generate;
        } else {
            return $order_number;
        }
     }

    protected function getBrandDetails($brand_id)
    {
        $data = [];
        if($brand_id){
            $model = new ApplicationModel('brands', 'id');
            $brandsDetails = $model->where(['status'=>1,'id'=>$brand_id])->findAll();
            $data['brandsDetails'] = $brandsDetails ?? [];
        }
        return $data;
    }
    protected function getCategoryDetails($category_id)
    {
        $data = [];
        if($category_id){
            $model = new ApplicationModel('categories', 'id');
            $categoriesDetails = $model->where(['status'=>1,'id'=>$category_id])->findAll();
            $data['categoryDetails'] = $categoriesDetails ?? [];
        }
        return $data;
    }

    protected function getusercartDetails($order_id)
    {
        $data = [];
        if($order_id){
            $model = new ApplicationModel('carts', 'id');
            $cartdetails = $model->select('coupon_name,price,quantity,amount as total_amount,image,status')->where(['order_id'=>$order_id])->findAll();
            $data['cartdetails'] = $cartdetails ?? [];
        }
        return $data;
    }
    protected function getCouponCodes($product_id)
    {
        $data = [];
        if($product_id){
            $model         = new ApplicationModel('coupon_code', 'id');
            $couponDetails = $model->select('id,name,price,description')->where(['purchase_status'=>0,'product_id'=>$product_id,'start_date<=' => date('Y-m-d'), 'end_date>=' => date('Y-m-d')])->findAll();
            $data['couponDetails'] = $couponDetails ?? [];
        }
        return $data;
    }
    protected function assignCouponCodeUser($rozor_order_id)
    {
        $paymentModel = new ApplicationModel('payments', 'id');
        $paymentRecord = $paymentModel->where(['rozor_order_id' => $rozor_order_id])
            ->orderBy('id', 'desc')
            ->first();
    
        if (!$paymentRecord) {
            return; // Exit early if no payment found
        }
    
        $order_number = $paymentRecord['order_number'] ?? '';
        $user_id = $paymentRecord['user_id'] ?? '';
        $payment_id = $paymentRecord['id'] ?? '';
    
        $orderModel = new ApplicationModel('orders', 'id');
        $orderRecord = $orderModel->select('id')
            ->where('orders.order_number', $order_number)
            ->orderBy('orders.id', 'desc')
            ->first();
    
        $order_id = $orderRecord['id'] ?? null;
        if (!$order_id) {
            return; // Exit if no order found
        }

    
        $cartModel = new ApplicationModel('carts', 'id');
        $couponcodeModel = new ApplicationModel('coupon_code', 'id');
        $userVoucherModel = new ApplicationModel('user_voucher', 'id');
    
        $cartItems = $cartModel->select([
            'coupon_code.type',
            'coupon_code.name',
            'coupon_code.code',
            'carts.price',
            'carts.quantity',
            'carts.amount',
            'carts.coupon_id',
            'carts.product_id'
        ])
        ->join('coupon_code', 'coupon_code.id = carts.coupon_id', 'left')
        ->where([
            'carts.order_id' => $order_id,
            'carts.status' => 'orderd',
            'coupon_code.purchase_status' => 0
        ])
        ->orderBy('carts.id', 'desc')
        ->findAll();

        // prd($cartItems);

        foreach ($cartItems as $coupon) {
            $coupon_id = $coupon['coupon_id'];
            $product_id = $coupon['product_id'];
            $quantity = $coupon['quantity'];
    
            if (!$coupon_id) {
                continue; // Skip if no coupon assigned
            }
    
            // ✅ Added user_id check to prevent duplicates across users
            $count = $userVoucherModel->where([
                    'coupon_id' => $coupon_id,
                    'product_id' => $product_id,
                    'user_id' => $user_id
                ])->countAllResults();
    
            if ($count == 0) {
                $voucherData = [
                    'order_id' => $order_id,
                    'payment_id' => $payment_id,
                    'user_id' => $user_id,
                    'coupon_id' => $coupon_id,
                    'product_id' => $product_id,
                    'quantity' => $quantity,
                    'created_at' => $this->currentDate()
                ];
    
                $userVoucherModel->insert($voucherData);
    
                // ✅ Mark coupon as purchased
                $couponcodeModel->set(['purchase_status' => 1])
                    ->where('id', $coupon_id)
                    ->update();
            }
        }
    
        // ✅ Update cart status after assigning coupons
        $cartModel->set(['status' => 'purchased'])
            ->where('order_id', $order_id)
            ->update();
    }
    

   

   
    
    
    
}
