<?php
namespace App\Controllers\Api\V1;

use App\Controllers\BaseController;
use App\Models\ApplicationModel;
use CodeIgniter\API\ResponseTrait;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Psr\Log\LoggerInterface;

class Cart extends BaseController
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

    public function addToCart()
    {
        if ($this->request->getMethod() !== 'post') {
            return $this->respond(['status' => false, 'message' => 'Invalid request type.'], 400);
        }

        $postData = $this->request->getVar();

        $rules = [
            'coupon_id' => 'required|numeric|greater_than_equal_to[1]',
            'quantity'  => 'required|numeric|greater_than_equal_to[1]',
        ];
        $errors = [
            'coupon_id' => [
                'required' => 'Coupon id is required.',
                'numeric' => 'Invalid Coupon id',
                'greater_than_equal_to' => 'Invalid Coupon id',
            ],
            'quantity' => [
                'required' => 'Quantity is required.',
                'numeric' => 'Invalid Quantity Value',
                'greater_than_equal_to' => 'Invalid Quantity Value',
            ],
        ];

        if (!$this->validate($rules, $errors)) {
            return $this->respond([
                'status' => false,
                'message' => 'Validation Failed',
                'formErrors' => $this->validator->getErrors()
            ], 400);
        }

        try {
            $user_id = $postData['user_id'];
            $quantity = $postData['quantity'];
            $coupon_id = $postData['coupon_id'];

            $CouponCodeModel = new ApplicationModel('coupon_code', 'id');
            $couponCode = $CouponCodeModel->where(['id' => $coupon_id, 'purchase_status' => 0])->first();

            if (!$couponCode) {
                return $this->respond(['status' => false, 'message' => 'Invalid Coupon ID.'], 422);
            }

            $productModel = new ApplicationModel('products', 'id');
            $product = $productModel->where(['id' => $couponCode['product_id'], 'status' => 1])->first();

            if (!$product) {
                return $this->respond(['status' => false, 'message' => 'Product not found.'], 422);
            }

            $amount = number_format($couponCode['price'] * $quantity, 2, '.', '');

            $session = session();
            $cart = $session->get('cart') ?? [];

            $cart[$coupon_id] = [
                'coupon_id'     => $couponCode['id'],
                'name'          => $couponCode['name'],
                'product_id'    => $couponCode['product_id'],
                'product_image' => $product['image'],
                'category_id'   => $product['category_id'],
                'brand_id'      => $product['brand_id'],
                'quantity'      => $quantity,
                'price'         => $couponCode['price'],
                'amount'        => $amount
            ];

            $session->set('cart', $cart);
            $this->saveSessionCartData($user_id);

            return $this->respond(['status' => true, 'message' => 'Cart successfully updated.'], 200);
        } catch (\Exception $e) {
            return $this->respond(['status' => false, 'message' => $e->getMessage()], 500);
        }
    }

    public function deleteCartItem()
    {
        if ($this->request->getMethod() !== 'post') {
            return $this->respond(['status' => false, 'message' => 'Invalid request type.'], 400);
        }

        $postData = $this->request->getVar();

        $rules = [
            'coupon_id' => 'required|numeric|greater_than_equal_to[1]',
        ];

        if (!$this->validate($rules)) {
            return $this->respond([
                'status' => false,
                'message' => 'Validation Failed',
                'formErrors' => $this->validator->getErrors()
            ], 400);
        }

        try {
            $coupon_id = $postData['coupon_id'];
            $user_id = $postData['user_id'];

            $cartModel = new ApplicationModel('carts', 'id');
            $existingCart = $cartModel->where([
                'user_id' => $user_id,
                'coupon_id' => $coupon_id,
                'order_id' => null
            ])->first();

            if (!$existingCart) {
                return $this->respond(['status' => false, 'message' => 'Cart item not found.'], 422);
            }

            $cartModel->delete($existingCart['id']);

            $session = session();
            $cart = $session->get('cart') ?? [];
            unset($cart[$coupon_id]);
            $session->set('cart', $cart);

            return $this->respond(['status' => true, 'message' => 'Item removed from cart.'], 200);
        } catch (\Exception $e) {
            return $this->respond(['status' => false, 'message' => $e->getMessage()], 500);
        }
    }

    public function getCartDetails()
    {
        if ($this->request->getMethod() !== 'get') {
            return $this->respond(['status' => false, 'message' => 'Invalid request type.'], 400);
        }

        $postData = $this->request->getVar();
        $user_id = $postData['user_id'];

        $cartModel = new ApplicationModel('carts', 'id');
        $cartDetails = $cartModel->where('user_id', $user_id)->where('order_id', null)->findAll();

        if (empty($cartDetails)) {
            return $this->respond(['status' => true, 'cart_item' => [], 'message' => 'Cart is empty.'], 200);
        }

        $total_amount = 0;
        $total_discount_percent = 0;
        $cartdata = [];

        foreach ($cartDetails as $key => $cart) {
            $cartdata[$key] = [
                'id'          => $cart['id'],
                'coupon_id'   => $cart['coupon_id'],
                'product_id'  => $cart['product_id'],
                'image'       => $cart['image'],
                'quantity'    => $cart['quantity'],
                'coupon_name' => $cart['coupon_name'],
                'price'       => $cart['price'],
                'amount'      => $cart['amount'],
                'status'      => $cart['status'],
            ];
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

        return $this->respond(['status' => true, 'cart_item' => $cartdata, 'message' => 'success'], 200);
    }
    public function saveSessionCartData($user_id)
    {
        $session = session();
        $cartDetails = $session->get('cart');
        if (!$user_id || !$cartDetails) {
            return;
        }
        try {
            if ($cartDetails) {
                $cartModel = new ApplicationModel('carts', 'id');

                foreach ($cartDetails as $key => $value) {
                    $alreadyCart = $cartModel
                        ->where('user_id', $user_id)
                        ->where('order_id', null)
                        ->where('coupon_id', $value['coupon_id'])
                        ->first();

                    $price    = number_format($value['price'], 2, '.', '');
                    $quantity = (int)$value['quantity'];
                    $amount   = number_format($value['amount'], 2, '.', '');

                    if ($alreadyCart) {
                        $alreadyCart['price']      = $price;
                        $alreadyCart['quantity']   = $quantity;
                        $alreadyCart['amount']     = $amount;
                        $alreadyCart['updated_at'] = $this->currentDate();
                        $cartModel->update($alreadyCart['id'], $alreadyCart);
                    } else {
                        $newCart = [
                            'coupon_id'       => $value['coupon_id'],
                            'product_id'      => $value['product_id'],
                            'category_id'     => $value['category_id'],
                            'coupon_name'     => $value['name'],
                            'image'           => $value['product_image'] ?? '',
                            'user_id'         => $user_id,
                            'status'          => 'add_in_cart',
                            'price'           => $price,
                            'quantity'        => $quantity,
                            'amount'          => $amount,
                            'created_at'      => $this->currentDate(),
                        ];
                        $cartModel->insert($newCart);
                    }
                }
                return $this->response->setJSON([
                    'status'  => false,
                    'message' => 'Cart Successfully Updated'
                ]);
            } else {
                return $this->response->setJSON([
                    'status'  => false,
                    'message' => 'No Any Coupon Code in cart',
                    'code'    => 422
                ]);
            }
        } catch (\Exception $e) {
            return $this->response->setJSON([
                'status'  => false,
                'message' => $e->getMessage(),
                'code'    => 500
            ]);
        }
        
    }
}
