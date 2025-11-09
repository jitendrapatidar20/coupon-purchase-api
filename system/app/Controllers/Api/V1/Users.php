<?php
namespace App\Controllers;
namespace App\Controllers\Api\V1;
use App\Controllers\BaseController;
use App\Models\ApplicationModel;
use CodeIgniter\API\ResponseTrait;

class Users extends BaseController
{
    use ResponseTrait;
    public function profile()
    {
        if ($this->request->getMethod() == 'get') {
            $data = [];
            $postData = $this->request->getVar();
            $user_id = $postData['user_id'];
            $userModel = new ApplicationModel('users', 'id');
            $userDetails = $userModel->select("user_name,first_name,last_name,country,state,city,CASE WHEN gender = 1 THEN 'Male' ELSE 'Female' END as gender,dob,mobile,email, CASE WHEN avatar != '' THEN CONCAT('" . base_url('/') . "',avatar) ELSE '" . base_url('/assets/images/avatar/default.jpg') . "' END as avatar, aadhar, pan,address,zip,created_at,slug,isLoginFirst")->where(['status'=>1,'id'=>$user_id,'is_deleted'=>0])->findAll();

            if ($userDetails) {
                $data['status'] = true;
                $data['data']['profile'] = $userDetails;
            }else{ 
                $data['status'] = false;
                $data['message'] = "User not found";
            }
           
            return $this->response->setJSON($data, true);
        } else {
            return $this->respond(['message' => 'Invalid Request type.', 'status' => false], 400);
        }
    }
    public function updateUserProfile()
    {
        if ($this->request->getMethod() == 'post') {
            $postData = $this->request->getVar();
            $data = [];
           
            $data['status'] = false;
            $data['message'] = 'Maindatory feilds are required.';
            $rules = [
                'first_name' => 'required',
                'last_name' => 'required',
                'gender' => 'required',
                'dob' => 'required',
                'aadhar' => 'required|exact_length[12]|numeric',
                'pan' => 'required|exact_length[10]|regex_match[/^[A-Z]{5}[0-9]{4}[A-Z]$/]',
                'address' => 'required',
                'country' => 'required|numeric',
                'state' => 'required|numeric',
                'city' => 'required|numeric',
                'zip' => 'required|numeric|exact_length[6]',
            ];
            $errors = [
                'first_name' => [
                    'required' => 'first_name is required.'
                ],
                'last_name' => [
                    'required' => 'last_name is required.'
                ],
                'gender' => [
                    'required' => 'gender is required.'
                ],
                'dob' => [
                    'required' => 'dob is required.'
                ],
                'aadhar' => [
                    'required' => 'aadhar is required.',
                    'exact_length' => 'aadhar must be 12 digits.',
                    'numeric' => 'aadhar number must be a number.'
                ],
                'pan' => [
                    'required' => 'pan is required.',
                    'exact_length' => 'Pan no length must be 10 characters.',
                    'regex_match' => 'pan must be a valid pan number.',
                ],
                'address' => [
                    'required' => 'address is required.'
                ],
                'country' => [
                    'required' => 'country is required.'
                ],
                'state' => [
                    'required' => 'state is required.'
                ],
                'city' => [
                    'required' => 'city is required.'
                ],
                'zip' => [
                    'required' => 'zip is required.',
                    'numeric' => 'zip must be a number.',
                    'exact_length' => 'Zip code must be 6 digits.',
                ],
            ];
            if (!$this->validate($rules, $errors)) {
                $formErrors = $this->validator->getErrors();
                return $this->respond(['message' => 'Bad Request.', 'formErrors' => $formErrors, 'status' => false], 400);
            } else {
                $user_id = $postData['user_id'];
                $model = new ApplicationModel('users', 'id');
                $userData = $model->select('id')->where('id', $user_id)->first();
                if (empty($userData)) {
                    return $this->response->setJSON(['msg' => 'User Not Found', 'status' => false], true);
                }

                $name = $postData['first_name']." ".$postData['last_name'];
                $slug = $this->createUniqueSlug($name, 'users', 'slug');

                $UserData = array(
                    "id" => $userData['id'],
                    "first_name" => $postData['first_name'],
                    "last_name" => $postData['last_name'],
                    "gender" => $postData['gender'] ?? '',
                    "dob" => date('Y-m-d', strtotime($postData['dob'])),
                    "aadhar" => $postData['aadhar'] ?? '',
                    "pan" => $postData['pan'] ?? '',
                    "address" => $postData['address'] ?? '',
                    "country" => $postData['country'] ?? '',
                    "state" => $postData['state'] ?? '',
                    "city" => $postData['city'] ?? '',
                    "zip" => $postData['zip'] ?? '',
                    "aadhar" => $postData['aadhar'] ?? '',
                    "updated_at" => $this->currentDate(),
                    "slug" => $slug,
                );
                $user = $model->save($UserData);
                if ($user) {
                    $data['status'] = true;
                    $data['message'] = 'User Profile Successfully Updated'; 
                } else {
                    $data['status'] = false;
                    $data['message'] = 'Something went wrong!';
                }
            }
            return $this->response->setJSON($data, true);
        } else {
            return $this->response->setJSON(['message' => 'Maindaitry field are required', 'status' => false], true);
        }
    }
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
    public function changePin()
    {
        if ($this->request->getMethod() == 'post') {
            $data = [];
            $data['status'] = false;
            $data['message'] = 'Maindatory feilds are required.';
            $rules = [
                'old_pin' => 'required|exact_length[4]',
                'new_pin' => 'required|exact_length[4]',
                'confirm_new_pin' => 'required|exact_length[4]|matches[new_pin]',
            ];
            $errors = [
                'old_pin' => [
                    'required' => 'new_pin is required.',
                    'exact_length' => 'new_pin should be 4 Digit.'
                ],
                'new_pin' => [
                    'required' => 'new_pin is required.',
                    'exact_length' => 'new_pin should be 4 Digit.'
                ],
                'confirm_new_pin'  => [
                    'required'     => 'confirm new pin is required.',
                    'exact_length' => 'confirm new pin should be minimum 4 Digit.',
                    'matches'      => 'new pin PIN must match with confirm new pin.',
                ],
            ];
            if (!$this->validate($rules, $errors)) {
                $formErrors = $this->validator->getErrors();
                return $this->respond(['message' => 'Bad Request.', 'formErrors' => $formErrors, 'status' => false], 400);
            } else {
                $postData = $this->request->getVar();
                $user_id = $postData['user_id'];
                $UserModel = new ApplicationModel('users', 'id');
                $userDetail = $UserModel->select('pin')->where(['id' => $user_id])->first();
                if ($postData['old_pin'] != $userDetail['pin']) {
                    return $this->response->setJSON(['message' => 'Invalid old PIN!', 'status' => false], true);
                }
                $pinData['pin'] = $postData['new_pin'];
                $x = $UserModel->set($pinData)->where(['id' => $user_id])->update();
                if ($x) {
                    $status = true;
                    $message = 'PIN updated successfully.';
                } else {
                    $status = true;
                    $message = 'Something went wrong!';
                }
                return $this->respond(['status' => $status, 'message' => $message], 200);
            }
        } else {
            return $this->response->setJSON(['message' => 'Invalid Request!', 'status' => false], true);
        }
    }
}
