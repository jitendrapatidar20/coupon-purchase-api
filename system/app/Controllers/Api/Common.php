<?php
namespace App\Controllers;
namespace App\Controllers\Api;
use App\Controllers\BaseController;
use App\Models\ApplicationModel;
use CodeIgniter\API\ResponseTrait;
use SimpleXMLElement;
use Psr\Log\LoggerInterface;

class Common extends BaseController
{
    use ResponseTrait;
    public function countries()
    {
        $data = [];
        $countryModel = new ApplicationModel('countries', 'id');
        $countries = $countryModel->where('status', 1)->findAll();
        $data['status'] = true;
        $data['message'] = "Countries";
        $data['countries'] = $countries;
        return $this->response->setJSON($data, true);
    }
    public function getStates()
    {
        if ($this->request->getMethod() == 'post') {
            $data = [];
            $data['status'] = false;
            $data['message'] = 'Maindatory feilds are required.';
            $rules = [
                'country_id' => 'required',
            ];
            $errors = [
                'country_id' => [
                    'required' => 'Country is required.'
                ]
            ];
            if (!$this->validate($rules, $errors)) {
                $formErrors = $this->validator->getErrors();
                return $this->respond(['message' => 'Bad Request.', 'formErrors' => $formErrors, 'status' => false], 400);
            } else {
                $postData = $this->request->getPost();
                $country_id = $postData['country_id'];
                $model = new ApplicationModel('states', 'id');
                $stateData = $model->select('*')->where('country_id', $country_id)->orderBy('name', 'ASC')->findAll();
                $data['status'] = true;
                $data['states'] = $stateData;
                $data['message'] = 'Success';
            }
            return $this->response->setJSON($data, true);
        } else {
            return $this->response->setJSON(['message' => 'Maindaitry field are required', 'status' => false], true);
        }
    }
    public function getCities()
    {
        if ($this->request->getMethod() == 'post') {
            $data = [];
            $data['status'] = false;
            $data['message'] = 'Maindatory feilds are required.';
            $rules = [
                'state_id' => 'required',
            ];
            $errors = [
                'state_id' => [
                    'required' => 'State is required.'
                ]
            ];
            if (!$this->validate($rules, $errors)) {
                $formErrors = $this->validator->getErrors();
                return $this->respond(['message' => 'Bad Request.', 'formErrors' => $formErrors, 'status' => false], 400);
            } else {
                $postData = $this->request->getPost();
                $state_id = $postData['state_id'];
                $model = new ApplicationModel('cities', 'id');
                $stateData = $model->select('*')->where('state_id', $state_id)->orderBy('name', 'ASC')->findAll();
                $data['status'] = true;
                $data['cities'] = $stateData;
                $data['message'] = 'Success';
            }
            return $this->response->setJSON($data, true);
        } else {
            return $this->response->setJSON(['message' => 'Maindaitry field are required', 'status' => false], true);
        }
    }
    public function getcategoryList(){
        if ($this->request->getMethod() == 'get') {
            try{
                $data = [];
                $model = new ApplicationModel('categories', 'id');
                $categoryDetails = $model->select("categories.id,categories.name,categories.image_icon,categories.description,categories.slug")->where(['status'=>1])->findAll();
                if ($categoryDetails) {
                    $categoriesData = array_map(function ($category) {
                        return [
                            'id'          => $category['id'],
                            'name'        => $category['name'],
                            'image_icon'  => $category['image_icon'] ?? 'default.jpg',
                            'description' => $category['description'] ?? '--',
                            'slug'        => $category['slug'] ?? '--',
                        ];
                    }, $categoryDetails);
                    $data['status'] = true;
                    $data['data']['category'] = $categoriesData;
                    $data['message'] = "category details are  found";
                }else{ 
                    $data['status'] = false;
                    $data['message'] = "category details are not found";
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
    public function getBrands(){
        if ($this->request->getMethod() == 'get') {
            try{
                $data = [];
                $model = new ApplicationModel('brands', 'id');
                $brandsDetails = $model->select("brands.id,brands.name,brands.image,brands.description,brands.slug")->where(['status'=>1])->findAll();
                if ($brandsDetails) {

                    $brandData = array_map(function ($brand) {
                        return [
                            'id'          => $brand['id'],
                            'name'        => $brand['name'],
                            'image'       => $brand['image'] ?? 'default.jpg',
                            'description' => $brand['description'] ?? '--',
                            'slug'        => $brand['slug'] ?? '--',
                        ];
                    }, $brandsDetails);
                    $data['status'] = true;
                    $data['data']['brand_list'] = $brandData;
                    $data['message'] = "Brand details are  found";
                }else{ 
                    $data['status'] = false;
                    $data['message'] = "Brand details are not found";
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
    public function getSettingDetails(){
        if ($this->request->getMethod() == 'get') {
            try{
                $data = [];
                $model = new ApplicationModel('settings', 'id');
                $settingsDetails = $model->select("name as key,description,parameter_type")->where(['status'=>1,'show_status'=>1])->findAll();
                if ($settingsDetails) {

                    $data['status'] = true;
                    $data['data']['setting'] = $settingsDetails;
                    $data['message'] = "Project Setting Details are  found";
                }else{ 
                    $data['status'] = false;
                    $data['message'] = "Project Setting Details are not found";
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
