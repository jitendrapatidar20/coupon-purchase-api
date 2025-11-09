<?php
namespace App\Controllers;
namespace App\Controllers\Api\V1;
use App\Controllers\BaseController;
use App\Models\ApplicationModel;
use CodeIgniter\API\ResponseTrait;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Psr\Log\LoggerInterface;

class Product extends BaseController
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
    public function getAllproductDetails()
    {
        if ($this->request->getMethod() == 'get') {
            try{
                $data = [];
                $postData = $this->request->getVar();
                $model = new ApplicationModel('products', 'id');
                $productsDetails = $model->where(['status'=>1])->findAll();
                if ($productsDetails) {
                    $productsData = array_map(function ($product) {
                        $brandDetails            = $this->getBrandDetails($product['brand_id']);
                        $categoryDetails         = $this->getCategoryDetails($product['category_id']);
                        $couponDetails           = $this->getCouponCodes($product['id']);
                        return [
                            'id'                 => $product['id'],
                            'name'               => $product['name'],
                            'image'              => $product['image'] ?? 'default.jpg',
                            'discount'           => $product['discount'] ?? '--',
                            'discount_type'      => "%",
                            'about_brand'        => $product['about_brand'] ?? '--',
                            'how_to_redeem'      => $product['how_to_redeem'] ?? '--',
                            'terms_conditions'   => $product['terms_conditions'] ?? '--',
                            'brand_id'           => $product['brand_id'],
                            'category_id'        => $product['category_id'],
                            'brandDetails'       => $brandDetails['brandsDetails'] ?? [],
                            'categoryDetails'    => $categoryDetails['categoryDetails'] ?? [],
                            'couponDetails'      => $couponDetails['couponDetails'] ?? [],
                            'slug'               => $product['slug'] ?? '--',
                        ];
                    }, $productsDetails);
                    $data['status'] = true;
                    $data['data']['products'] = $productsData;
                    $data['message'] = "Product details are  found";
                }else{ 
                    $data['status'] = false;
                    $data['message'] = "Product details are not found";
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
    public function getProductDetails()
    {
        if ($this->request->getMethod() == 'post') {
            $rules = [
                'product_id'  => 'required|numeric|greater_than_equal_to[1]',
            ];
            $errors = [
                'product_id' => [
                    'required' => 'Product id is required.',
                    'numeric'  => 'Invalid Product id',
                    'greater_than_equal_to' => 'Invalid Product id',
                ],
            ];
            if (!$this->validate($rules, $errors)) {
                $formErrors = $this->validator->getErrors();
                return $this->respond(['message' => 'Bad Request.', 'formErrors' => $formErrors, 'status' => false], 400);
            } else {
                try{
                    $data = [];
                    $postData = $this->request->getVar();
                    $product_id = $postData['product_id'] ?? '';
                    $model = new ApplicationModel('products', 'id');
                    $productsDetails = $model->where(['status'=>1,'id'=>$product_id])->findAll();
                    if ($productsDetails) {
                            $productsData            = array_map(function ($product) {
                            $brandDetails            = $this->getBrandDetails($product['brand_id']);
                            $categoryDetails         = $this->getCategoryDetails($product['category_id']);
                            $couponDetails           = $this->getCouponCodes($product['id']);
                            return [
                                'id'                 => $product['id'],
                                'name'               => $product['name'],
                                'image'              => $product['image'] ?? 'default.jpg',
                                'about_brand'        => $product['about_brand'] ?? '--',
                                'how_to_redeem'      => $product['how_to_redeem'] ?? '--',
                                'terms_conditions'   => $product['terms_conditions'] ?? '--',
                                'brand_id'           => $product['brand_id'],
                                'category_id'        => $product['category_id'],
                                'brandDetails'       => $brandDetails['brandsDetails'] ?? [],
                                'categoryDetails'    => $categoryDetails['categoryDetails'] ?? [],
                                'couponDetails'      => $couponDetails['couponDetails'] ?? [],
                                'slug'               => $product['slug'] ?? '--',
                            ];
                        }, $productsDetails);
                        $data['status'] = true;
                        $data['data']['product'] = $productsData;
                        $data['message'] = "Product detail are  found";
                    }else{ 
                        $data['status'] = false;
                        $data['message'] = "Product detail are not found";
                    }

                }catch(\Exception $e){
                    $data['status'] = false;
                    $data['message'] = $e->getMessage();
                }
                return $this->response->setJSON($data, true);
            }
            
        } else {
            return $this->respond(['message' => 'Invalid Request type.', 'status' => false], 400);
        } 
    }

    public function getProductDetailByCategory()
    {
        if ($this->request->getMethod() == 'post') {
            $rules = [
                'product_id'  => 'required|numeric|greater_than_equal_to[1]',
            ];
            $errors = [
                'product_id' => [
                    'required' => 'Product id is required.',
                    'numeric'  => 'Invalid Product id',
                    'greater_than_equal_to' => 'Invalid Product id',
                ],
            ];
            if (!$this->validate($rules, $errors)) {
                $formErrors = $this->validator->getErrors();
                return $this->respond(['message' => 'Bad Request.', 'formErrors' => $formErrors, 'status' => false], 400);
            } else {
                try{
                    $data = [];
                    $postData = $this->request->getVar();
                    $product_id = $postData['product_id'] ?? '';
                    $model = new ApplicationModel('products', 'id');
                    $productsDetails = $model->where(['status'=>1,'id'=>$product_id])->findAll();
                    if ($productsDetails) {
                            $productsData            = array_map(function ($product) {
                            $brandDetails            = $this->getBrandDetails($product['brand_id']);
                            $categoryDetails         = $this->getCategoryDetails($product['category_id']);
                            $couponDetails           = $this->getCouponCodes($product['id']);
                            return [
                                'id'                 => $product['id'],
                                'name'               => $product['name'],
                                'image'              => $product['image'] ?? 'default.jpg',
                                'about_brand'        => $product['about_brand'] ?? '--',
                                'how_to_redeem'      => $product['how_to_redeem'] ?? '--',
                                'terms_conditions'   => $product['terms_conditions'] ?? '--',
                                'brand_id'           => $product['brand_id'],
                                'category_id'        => $product['category_id'],
                                'brandDetails'       => $brandDetails['brandsDetails'] ?? [],
                                'categoryDetails'    => $categoryDetails['categoryDetails'] ?? [],
                                'couponDetails'      => $couponDetails['couponDetails'] ?? [],
                                'slug'               => $product['slug'] ?? '--',
                            ];
                        }, $productsDetails);
                        $data['status'] = true;
                        $data['data']['product'] = $productsData;
                        $data['message'] = "Product detail are  found";
                    }else{ 
                        $data['status'] = false;
                        $data['message'] = "Product detail are not found";
                    }

                }catch(\Exception $e){
                    $data['status'] = false;
                    $data['message'] = $e->getMessage();
                }
                return $this->response->setJSON($data, true);
            }
            
        } else {
            return $this->respond(['message' => 'Invalid Request type.', 'status' => false], 400);
        } 
    }
}
