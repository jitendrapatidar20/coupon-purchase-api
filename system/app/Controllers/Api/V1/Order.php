<?php
namespace App\Controllers;
namespace App\Controllers\Api\V1;
use App\Controllers\BaseController;
use App\Models\ApplicationModel;
use CodeIgniter\API\ResponseTrait;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Psr\Log\LoggerInterface;

class Order extends BaseController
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
    public function orderCreate()
    {
        if ($this->request->getMethod() !== 'post') {
            return $this->respond(['status' => false, 'message' => 'Invalid request type.'], 400);
        }
        $postData = $this->request->getVar();
        $user_id = $postData['user_id'];

        try {
            $session = session();
            $cartModel = new ApplicationModel('carts', 'id');
            $cartDetails = $cartModel->where('user_id', $user_id)->where('order_id', null)->findAll();

            $userModel = new ApplicationModel('users', 'id');
            $userDetails = $userModel->where('id', $user_id)->first();
        
            $cartdata = $this->calculateCartAmountDiscount($user_id);
            
            if (empty($cartDetails) || !$cartdata['cartdata']) {
                return $this->respond(['status' => true, 'message' => 'Cart is empty.'], 200);
            }
        
            $orderData = [
                'order_number'   => $this->generateOrderId(),
                'user_id'        => $user_id,
                'coupon_code'    => @$postData['coupon_code'] ?? '',
                'total_amount'   => $cartdata['cartdata']['total_amount'],
                'sub_total'      => $cartdata['cartdata']['sub_total'],
                'total_discount' => $cartdata['cartdata']['discount_amt'],
                'payment_status' => 'unpaid',
                'status'         => 1,
                'name'           => $userDetails['first_name']." ".$userDetails['last_name'],
                'email'          => $userDetails['email'],
                'phone'          => $userDetails['mobile'],
                'post_code'      => $userDetails['zip'],
                'address'        => $userDetails['address'],
                'created_at'     => date('Y-m-d H:i:s'),
            ];
            $orderModel =new ApplicationModel('orders', 'id');
            $orderModel->insert($orderData);
            $orderId = $orderModel->getInsertID();
            if (!$orderId) {
                throw new \Exception("Order creation failed");
            }
            foreach ($cartDetails as $item) {
                $existingCart = $cartModel->where('user_id', $user_id)
                    ->where('order_id', null)
                    ->where('coupon_id', $item['coupon_id'])
                    ->first();
    
                if ($existingCart) {
                    $existingCart['order_id'] = $orderId;
                    $existingCart['status']   = 'orderd';
                    $cartModel->update($existingCart['id'], $existingCart);
                }
            }
            $session->set('cart',[]);
            $data = [
                'order_number'   => $orderData['order_number'],
                'order_amount'   => $orderData['sub_total'],
                'payment_status' => $orderData['payment_status'],
            ];
            return $this->response->setJSON([
                'status' => true,
                'message' => 'Order initiated successfully',
                'data' => $data,
                'code' => 200,
            ]);
            

        } catch (\Exception $e) {
            return $this->respond(['status' => false, 'message' => $e->getMessage()], 500);
        }
        

    }

    public function getAllOrders(){
        if ($this->request->getMethod() == 'get') {
            $postData = $this->request->getVar();
            $user_id = $postData['user_id'] ?? '';
            try{
                $data = [];
                $model = new ApplicationModel('orders', 'id');
                $OrderDetails = $model->select([
                    'orders.id',
                    'orders.order_number',
                    'orders.total_amount',
                    'orders.total_discount',
                    'orders.payment_method',
                    'orders.payment_status',
                ])
                ->where('orders.user_id', $user_id)->orderBy('id','DESC')
                ->findAll();
                $orderData = array_map(function ($order) {
                    $cartDetails = $this->getusercartDetails($order['id']);
                    return [
                        'id'             => $order['id'],
                        'order_number'   => $order['order_number'] ?? '--',
                        'total_amount'   => $order['total_amount'] ?? '--',
                        'total_discount' => $order['total_discount'] ?? '--',
                        'payment_method' => $order['payment_method'] ?? '--',
                        'payment_status' => $order['payment_status'] ?? '--',
                        'cartDetails'    => $cartDetails['cartdetails'] ?? [],
                    ];
                }, $OrderDetails);

                if ($orderData) {
                    $data['status'] = true;
                    $data['data']['orders'] = $orderData;
                    $data['message'] = "order details are  found";
                }else{ 
                    $data['status'] = false;
                    $data['message'] = "order detail are not found";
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


   
}
