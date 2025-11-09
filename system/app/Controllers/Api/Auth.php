<?php
namespace App\Controllers;
namespace App\Controllers\Api;
use App\Controllers\BaseController;
use App\Models\ApplicationModel;
use CodeIgniter\API\ResponseTrait;
use Firebase\JWT\JWT;
use Firebase\JWT\Key;

class Auth extends BaseController
{
    use ResponseTrait;
    private $db;
    protected $serviceId;

    public function __construct()
    {
        $this->db = db_connect();
        
    }
    public function login()
    {
        if ($this->request->getMethod() == 'post') {
            $data = [];
            $data['status'] = false;
            $data['message'] = 'Maindatory feilds are required.';
            $rules = [
                'mobile' => 'required|numeric|exact_length[10]',
                'latitude' => 'required',
                'longitude' => 'required',
            ];
            $errors = [
                'mobile' => [
                    'required' => 'mobile is required.',
                    'numeric' => 'Invalid Mobile Number',
                    'exact_length' => 'mobile number should be a 10 Digit number',
                ],
                'latitude' => [
                    'required' => 'latitude is required.',
                ],
                'longitude' => [
                    'required' => 'longitude is required.',
                ],
            ];
            if (!$this->validate($rules, $errors)) {
                $formErrors = $this->validator->getErrors();
                return $this->respond(['message' => 'Bad Request.', 'formErrors' => $formErrors, 'status' => false], 400);
            } else {
                $postData = $this->request->getPost();
                $UserModel = new ApplicationModel('users', 'id');
                $UserDetail = $UserModel->where(['mobile' => @$postData['mobile']])->first();
                if (@$UserDetail) {
                    if($UserDetail['otp_verify_status'] == 1 || $UserDetail['status'] == 1)
                    {
                           
                            $otpExpireTime = date('Y-m-d H:i:s', strtotime(date('Y-m-d H:i:s') . '+ 5 minutes'));
                            $otp = mt_rand(100000, 999999);
                            $otp_uid = uniqid();
                            $UserModel->save([
                                'id' => $UserDetail['id'],
                                'otp_uid' => $otp_uid,
                                'otp' => $otp,
                                'otp_verify_status'=> 0,
                                'otp_expires_at' => $otpExpireTime,
                            ]);
                            $otpData = array(
                                'user_id' => $UserDetail['id'],
                                'otp' => $otp,
                                'otp_uid' => $otp_uid,
                                'created_at' => $this->currentDate(),
                            );
                            $usetramodel = new ApplicationModel('user_transaction_otps', 'id');
                            $usetramodel->insert($otpData);

                            $message = "Dear User Your Login OTP is:$otp, Don't share it with anyone. Thanks." . APP_NAME;
                            $this->sendWhatsAppMessage($UserDetail['mobile'], $message);
                            $data['status'] = true;
                            $data['message'] = "OTP have been sent on registered mobile number";
                            $data['otp_uid'] = $otp_uid;
 
                    }else {
                        $data['status'] = false;
                        $data['message'] = "Your Account is not verify, please verify first";
                    }
                } else {
                    $data['status'] = false;
                    $data['message'] = "Mobile number not registered!";
                }
                
            }
            return $this->response->setJSON($data, true);
        } else {
            return $this->response->setJSON(['msg' => 'Invalid Request type', 'status' => false], true);
        }
    }
    public function logout()
    {
        setcookie('user_jwt_token', '', time() - 3600, '/', '', false, true);
        $data['status'] = true;
        $data['message'] = "logged out successfully";
        return $this->response->setJSON($data, true);
    }
    public function LoginOtpVerify(){
        if ($this->request->getMethod() == 'post') 
        {
            $postData = $this->request->getVar();
            $data = [];
            $data['status'] = false;
            $data['message'] = 'Maindatory feilds are required.';
            $rules = [
                'otp' => 'required',
                'otp_uid' => 'required',
                'latitude' => 'required',
                'longitude' => 'required',
            ];
            $errors = [
                'otp' => [
                    'required' => 'otp is required.'
                ],
                'otp_uid' => [
                    'required' => 'otp_uid is required.'
                ],
                'latitude' => [
                    'required' => 'latitude is required.',
                ],
                'longitude' => [
                    'required' => 'longitude is required.',
                ],
            ];
            if (!$this->validate($rules, $errors)) {
                $formErrors = $this->validator->getErrors();
                return $this->respond(['message' => 'Bad Request.', 'formErrors' => $formErrors, 'status' => false], 400);
            } else {
                $otp_uid = $postData['otp_uid'];
                $otp = $postData['otp'];
                $usersModel = new ApplicationModel('users', 'id');

                $userData = $usersModel->select('id,slug,email,otp_expires_at,created_at,otp,last_login_ip')->where(['otp_uid' => $otp_uid])->first();
                $ip = $this->request->getIPAddress();
                $agent = $this->request->getUserAgent();
                $email = $userData['email'] ?? '';
                $is_false_attempt = $this->getAttemptsStatus($ip, $agent, $email);
                if($is_false_attempt['status'] == true) 
                {
                    $currrent_datetime = $this->currentDate();
                    if (empty(@$userData)) {
                        $data['status'] = false;
                        $data['message'] = "Invalid Otp!";
                    } else {
                        $otp_expires_at = $userData['otp_expires_at'];
                        $otp_expires_at5 =  date('Y-m-d H:i:s', strtotime($otp_expires_at));
                        if ($otp_expires_at5 < $currrent_datetime) {
                            $data['status'] = false;
                            $data['message'] = "OTP expired!";
                        } else if ($userData['otp'] != $otp) {
                            $data['status'] = false;
                            $data['message'] = "Invalid OTP!";
                        } else {
                            $session = session();
                            $session->set('RestrictLogin', 0);
                            $otp_expires_at6 =  date('Y-m-d H:i:s', strtotime($otp_expires_at . ' -6 minutes'));
                            $usersModel->set(['otp_expires_at' => $otp_expires_at6,'otp_verify_status'=>1])->where(['id' => $userData['id']])->update();

                            $isLoginFirst = ($userData['last_login_ip']) ? true : false;
                            $issuedAt = time();
                            $expirationTime = $issuedAt + (3600 * 24); // Token valid for 24 hour
                            $payload = [
                                'user_id'      => $userData['id'], // Replace with the actual user ID
                                'iat'          => $issuedAt,
                                'exp'          => $expirationTime,
                                'isLoginFirst' => $isLoginFirst,
                            ];
                            $token = JWT::encode($payload, JWT_SECRET, 'HS256');
                            setcookie('user_jwt_token', $token, [
                                'expires' => $expirationTime,
                                'path' => '/',
                                'domain' => '',
                                'secure' => false,
                                'httponly' => true,
                                'samesite' => 'None',
                            ]);
                            $request = service('request');
                            $ip = $request->getIPAddress();
                          
                            $x = $usersModel->save([
                                'id' => $userData['id'],
                                'last_latitude' => $postData['latitude'],
                                'last_longitude' => $postData['longitude'],
                                'last_login_ip' => $ip,
                                'last_login_at' => $this->currentDate(),
                                'isLoginFirst'  => @$isLoginFirst,
                            ]);
                            $loginHistoryModel = new ApplicationModel('user_login_history', 'id');
                            $loginHistoryModel->save([
                                'user_id' => $userData['id'],
                                'latitude' => $postData['latitude'],
                                'longitude' => $postData['longitude'],
                                'ip' => $ip,
                                'created_at' => $this->currentDate(),
                            ]);
                            $data['status'] = true;
                            $data['token'] = $token;
                            $data['message'] = "Login successful";
                        }
                    }
                }else{
                    if ($is_false_attempt['permanent_block'] == 0) {
                        return $this->response->setJSON([
                            'status' => false,
                            'message' => 'You have been blocked for 15 mins',
                            'code' => 401
                        ]);
                    } else {
                        return $this->response->setJSON([
                            'status' => false,
                            'message' => 'You have been blocked, contact admin',
                            'code' => 401
                        ]);
                    }
                }
            }
            return $this->response->setJSON($data, true);

        }else {
          return $this->response->setJSON(['message' => 'Maindaitry field are required', 'status' => false], true);
        } 
    }
    public function Registration()
    {
        
        if ($this->request->getMethod() == 'post') {
            $postData = $this->request->getVar();
            $data = [];
         
            $data['status'] = false;
            $data['message'] = 'Maindatory feilds are required.';
            $rules = [
                'first_name' => 'required',
                'last_name' => 'required',
                'mobile' => 'required|exact_length[10]|numeric',
                'email' => 'required|valid_email',
                'latitude' => 'required',
                'longitude' => 'required',
            ];
            $errors = [
                'first_name' => [
                    'required' => 'first_name is required.'
                ],
                'last_name' => [
                    'required' => 'last_name is required.'
                ],
                'mobile' => [
                    'required' => 'mobile is required.',
                    'exact_length' => 'Mobile number must be 10 digits.',
                    'numeric' => 'Mobile number must be a number.',
                ],
                'email' => [
                    'required' => 'email is required.',
                    'valid_email' => 'Email address must be a valid email address.'
                ],
                'latitude' => [
                    'required' => 'latitude is required.',
                ],
                'longitude' => [
                    'required' => 'longitude is required.',
                ],
            ];
            if (!$this->validate($rules, $errors)) {
                $formErrors = $this->validator->getErrors();
                return $this->respond(['message' => 'Bad Request.', 'formErrors' => $formErrors, 'status' => false], 400);
            } else {

                $model = new ApplicationModel('users', 'id');
                $y = $model->select('id')->where('mobile', $postData['mobile'])->orWhere('email', $postData['email'])->first();
                if (!empty(@$y)) {
                    return $this->response->setJSON(['msg' => 'User with this mobile or email id already exist!', 'status' => false], true);
                }

                $otpExpireTime = date('Y-m-d H:i:s', strtotime(date('Y-m-d H:i:s') . '+ 5 minutes'));
                $otp = mt_rand(100000, 999999);
                $otp_uid = uniqid();
                $user_name = $this->generateUserId() ?? 0;
                $UserData = array(
                    "user_name" => $user_name,
                    "first_name" => $postData['first_name'],
                    "last_name" => $postData['last_name'],
                    "mobile" => $postData['mobile'],
                    "email" => $postData['email'],
                    "status" => 0,
                    "otp_verify_status" => 0,
                    "is_deleted" => 0,
                    "otp" => $otp,
                    "otp_expires_at" => $otpExpireTime,
                    "otp_uid" => $otp_uid,
                    "last_latitude" => $postData['latitude'] ?? '',
                    "last_longitude" => $postData['longitude'] ?? '',
                    "created_at" => $this->currentDate(),
                );
                $insert_id = $model->insert($UserData);
                if ($insert_id) {

                    $name = $postData['first_name']." ".$postData['last_name'];
                    $slug = $this->createUniqueSlug($name, 'users', 'slug');
                    $model->set('slug',$slug)->where('id', $insert_id)->update();

                    $message = "Dear " . $postData['first_name'] . " " . $postData['last_name'] . ", Welcome to " . APP_NAME . ", You have registered successfully for " . APP_NAME . " , your User ID is - $user_name, and we have sent otp on your email, please check and verif your account";
                     $this->sendWhatsAppMessage($postData['mobile'], $message);
                    
                    $otpData = array(
                        'user_id' => $insert_id,
                        'otp' => $otp,
                        'otp_uid' => $otp_uid,
                        'created_at' => $this->currentDate(),
                    );
                    $usemodel = new ApplicationModel('user_transaction_otps', 'id');
                    $usemodel->insert($otpData);
 
                    $data['status'] = true;
                    $data['message'] = 'Registration is Successfuly and we have sent otp on your mobile, please check'; 
                    $data['otp_uid'] = $otp_uid;
                    $message = "Dear " . $postData['first_name'] . " " . $postData['last_name'] . ",Your Account Verification OTP is:$otp, Don't share it with anyone. Thanks.";
                    $this->sendWhatsAppMessage($postData['mobile'], $message);
                     
                     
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
    public function UserAccountVerify()
    {
       if ($this->request->getMethod() == 'post') {
            $postData = $this->request->getVar();
            $data = [];
            $data['status'] = false;
            $data['message'] = 'Maindatory feilds are required.';
            $rules = [
                'otp' => 'required',
                'otp_uid' => 'required',
                'latitude' => 'required',
                'longitude' => 'required',
            ];
            $errors = [
                'otp' => [
                    'required' => 'otp is required.'
                ],
                'otp_uid' => [
                    'required' => 'otp_uid is required.'
                ],
                'latitude' => [
                    'required' => 'latitude is required.',
                ],
                'longitude' => [
                    'required' => 'longitude is required.',
                ],
            ];
            if (!$this->validate($rules, $errors)) {
                $formErrors = $this->validator->getErrors();
                return $this->respond(['message' => 'Bad Request.', 'formErrors' => $formErrors, 'status' => false], 400);
            } else {
                $otp_uid = $postData['otp_uid'];
                $otp = $postData['otp'];
                $usersModel = new ApplicationModel('users', 'id');
                $userData = $usersModel->select('id,user_name,first_name,mobile,last_name,slug,otp_expires_at,created_at,otp,last_login_ip')->where(['otp_uid' => $otp_uid])->first();
                $currrent_datetime = $this->currentDate();
                if (empty($userData)) {
                    $data['status'] = false;
                    $data['message'] = "Invalid Otp!";
                } else {
                    $otp_expires_at = $userData['otp_expires_at'];
                    $otp_expires_at5 =  date('Y-m-d H:i:s', strtotime($otp_expires_at));
                    if ($otp_expires_at5 < $currrent_datetime) {
                        $data['status'] = false;
                        $data['message'] = "OTP expired!";
                    } else if ($userData['otp'] != $otp) {
                        $data['status'] = false;
                        $data['message'] = "Invalid OTP!";
                    } else {
                        $isLoginFirst = ($userData['last_login_ip']) ? true : false;
                        $issuedAt     = time();
                        $expirationTime = $issuedAt + (3600 * 24); // Token valid for 24 hour
                        $payload = [
                            'user_id'      => $userData['id'], 
                            'isLoginFirst' => $isLoginFirst, 
                            'iat'          => $issuedAt,
                            'exp'          => $expirationTime
                        ];
                        $token = JWT::encode($payload, JWT_SECRET, 'HS256');
                        setcookie('user_jwt_token', $token, [
                            'expires' => $expirationTime,
                            'path' => '/',
                            'domain' => '',
                            'secure' => false,
                            'httponly' => true,
                            'samesite' => 'None',
                        ]);
                        $request = service('request');
                        $ip = $request->getIPAddress();
                        $x = $usersModel->save([
                            'id' => $userData['id'],
                            'last_latitude' => $postData['latitude'],
                            'last_longitude' => $postData['longitude'],
                            'last_login_ip' => $ip,
                            'last_login_at' => $this->currentDate(),
                        ]);
                        $loginHistoryModel = new ApplicationModel('user_login_history', 'id');
                        $loginHistoryModel->save([
                            'user_id' => $userData['id'],
                            'latitude' => $postData['latitude'],
                            'longitude' => $postData['longitude'],
                            'ip' => $ip,
                            'created_at' => $this->currentDate(),
                        ]);
                        $data['status'] = true;
                        $data['token'] = $token;
                        $data['message'] = "Login successful";

                        $otp_expires_at6 =  date('Y-m-d H:i:s', strtotime($otp_expires_at . ' -6 minutes'));
                        $usersModel->set(['otp_expires_at' => $otp_expires_at6,'otp_verify_status'=>1,'status'=>1])->where(['slug' => $userData['slug']])->update();
                        $user_name = $userData['user_name'];
                        $message = "Dear " . $userData['first_name'] . " " . $userData['last_name'] . ", Welcome to " . APP_NAME . ", You have registered successfully for " . APP_NAME . " , your User ID is - $user_name, Now you can login on - " . @$_ENV['CI_MEMBER_URL'];
                        $this->sendWhatsAppMessage($userData['mobile'], $message);
                        
                    }
                }
            }
            return $this->response->setJSON($data, true);

       }else {
            return $this->response->setJSON(['message' => 'Maindaitry field are required', 'status' => false], true);
        }
    }
    public function sendOtp()
    {
        if ($this->request->getMethod() == 'post') {
            $rules = [
                'mobile' => 'required|exact_length[10]|numeric',
            ];
            $errors = [
                'mobile' => [
                    'required' => 'mobile is required.',
                    'exact_length' => 'Mobile number must be 10 digits.',
                    'numeric' => 'Mobile number must be a number.',
                ],
            ];
            if (!$this->validate($rules, $errors)) {
                $formErrors = $this->validator->getErrors();
                return $this->respond(['message' => 'Bad Request.', 'formErrors' => $formErrors, 'status' => false], 400);
            } else {
                    $postData = $this->request->getVar();
                    $mobile = $postData['mobile'];
                    $UserModel = new ApplicationModel('users', 'id');
                    $UserData = $UserModel->select('id,mobile')->where('mobile', $mobile)->first();
                    if(empty($UserData)){
                        return $this->respond(['message' => 'Invalid Request!', 'status' => false], 400);
                    }
                    $otp = mt_rand(100000, 999999);
                    $otp_uid = uniqid();
                    $otpExpireTime = date('Y-m-d H:i:s', strtotime(date('Y-m-d H:i:s') . '+ 5 minutes'));

                    $otpsData = array(
                        'user_id' =>  $UserData['id'],
                        'otp' => $otp,
                        'otp_uid' => $otp_uid,
                        'created_at' => $this->currentDate(),
                    );
                    $usemodel = new ApplicationModel('user_transaction_otps', 'id');
                    $usemodel->insert($otpsData);

                    $otpData = array(
                        'id' => $UserData['id'],
                        'otp' => $otp,
                        'otp_uid' => $otp_uid,
                        'otp_verify_status'=> 0,
                        'otp_expires_at' => $otpExpireTime,
                    );
                    $x = $UserModel->save($otpData);
                    if ($x) {
                        $message = "Dear User Your Login OTP is:$otp, Don't share it with anyone. Thanks ." . APP_NAME;
                        $this->sendWhatsAppMessage($UserData['mobile'], $message);
                        return $this->respond(['status' => true, 'otp_uid' => $otp_uid, 'message' => 'OTP sent.'], 200);
                    } else {
                        return $this->respond(['message' => 'Internal Server Error occurs.', 'status' => false], 500);
                    }
                }
        } else 
        {
            return $this->respond(['message' => 'Invalid Request!', 'status' => false], 400);
        }
    }
    public function verifyOtp()
    {
        if ($this->request->getMethod() == 'post') {
            $postData = $this->request->getVar();
            $rules = [
                'otp' => 'required',
                'otp_uid' => 'required',
            ];
            $errors = [
                'otp' => [
                    'required' => 'OTP is required.',
                    'numeric' => 'Invalid OTP',
                    'exact_length' => 'OTP must be at least 6 digits',
                ],
                'otp_uid' => [
                    'required' => 'OTP uid is required.'
                ],
            ];
            if (!$this->validate($rules, $errors)) {
                $formErrors = $this->validator->getErrors();
                return $this->respond(['message' => 'Bad Request.', 'formErrors' => $formErrors, 'status' => false], 400);
            } else {
                $postData = $this->request->getPost();
                $userModel = new ApplicationModel('users', 'id');
                $UserDetail = $userModel->select('id,otp,otp_uid,otp_expires_at,slug')->where(['otp_uid' => $postData['otp_uid']])->first();
                $data['status'] = false;
                if (!empty($UserDetail)) {
                    $otp_expires_at = $UserDetail['otp_expires_at'];
                    $otp_expires_at5 =  date('Y-m-d H:i:s', strtotime($otp_expires_at));
                    $currrent_datetime = $this->currentDate();
                    if ($otp_expires_at5 < $currrent_datetime) {
                        $data['message'] = "OTP expired!";
                    } else if ($UserDetail['otp'] != $postData['otp']) {
                        $data['message'] = "Invalid OTP!";
                    } else {
                        $data['status'] = true;
                        $data['message'] = "OTP Verified!";
                        $otp_expires_at6 =  date('Y-m-d H:i:s', strtotime($otp_expires_at . ' -6 minutes'));
                        $userModel->set(['otp_expires_at' => $otp_expires_at6,'otp_verify_status'=>1])->where(['otp_uid' => $postData['otp_uid']])->update();
                    }
                } else {
                    $data['message'] = "Invalid OTP token!";
                }
                return $this->response->setJSON($data, true);
            }
        } else {
            return $this->respond(['message' => 'Invalid Request!', 'status' => false]);
        }
    }
    public function setUserPin()
    {
        if ($this->request->getMethod() == 'post') {
            $data = [];
            $data['status'] = false;
            $data['message'] = 'Maindatory feilds are required.';
            $rules = [
                'mobile' => 'required|numeric|exact_length[10]',
                'latitude' => 'required',
                'longitude' => 'required',
                'otp_uid' => 'required',
                'pin' => 'required|numeric|exact_length[4]',
                'otp' => 'required|numeric|exact_length[6]',
            ];
            $errors = [
                'mobile' => [
                    'required' => 'mobile is required.',
                    'numeric' => 'Invalid Mobile Number',
                    'exact_length' => 'mobile number should be a 10 Digit number',
                ],
                'latitude' => [
                    'required' => 'Latitude is required.',
                ],
                'longitude' => [
                    'required' => 'Longitude is required.',
                ],
                'otp_uid' => [
                    'required' => 'otp_uid is required.',
                ],
                'pin' => [
                    'required' => 'Pin is required.',
                    'numeric' => 'Invalid Pin',
                    'exact_length' => 'Pin must be at least 4 digits',
                ],
                'otp' => [
                    'required' => 'OTP is required.',
                    'numeric' => 'Invalid OTP',
                    'exact_length' => 'OTP must be at least 6 digits',
                ],
            ];
            if (!$this->validate($rules, $errors)) {
                $formErrors = $this->validator->getErrors();
                return $this->respond(['message' => 'Bad Request.', 'formErrors' => $formErrors, 'status' => false], 400);
            } else {
                $postData = $this->request->getPost();
                $usersModel = new ApplicationModel('users', 'id');
                $UserDetail = $usersModel->select('id,otp,otp_uid,otp_expires_at,last_login_ip')->where(['mobile' => $postData['mobile'], 'status' => 1])->first();
                if ($UserDetail) {
                    $created_date = $UserDetail['otp_expires_at'];
                    $created_date_5 =  date('Y-m-d H:i:s', strtotime($created_date));
                    $currrent_datetime = $this->currentDate();
                    if ($UserDetail['otp_uid'] != $postData['otp_uid']) {
                        $data['status'] = false;
                        $data['message'] = "Invalid OTP token!";
                    } else if ($created_date_5 < $currrent_datetime) {
                        $data['status'] = false;
                        $data['message'] = "OTP expired!";
                    } else if ($UserDetail['otp'] != $postData['otp']) {
                        $data['status'] = false;
                        $data['message'] = "Invalid OTP!";
                    } else {
                        $request = service('request');
                        $ip = $request->getIPAddress();
                        $otp_expires_at6 =  date('Y-m-d H:i:s', strtotime($created_date . ' -6 minutes'));
                        $x = $usersModel->save([
                            'id' => $UserDetail['id'],
                            'last_latitude' => $postData['latitude'],
                            'last_longitude' => $postData['longitude'],
                            'last_login_ip' => $ip,
                            'pin' => $postData['pin'],
                            'otp_expires_at' =>  $otp_expires_at6,
                            'last_login_at' => $this->currentDate(),
                        ]);
                        if ($x) 
                        {
                            $isLoginFirst = ($UserDetail['last_login_ip']) ? true : false;
                            $issuedAt = time();
                            $expirationTime = $issuedAt + (3600 * 24); // Token valid for 24 hour
                            $payload = [
                                'user_id'      => $UserDetail['id'], 
                                'isLoginFirst' => $isLoginFirst, 
                                'iat'          => $issuedAt,
                                'exp'          => $expirationTime
                            ];
                            $token = JWT::encode($payload, JWT_SECRET, 'HS256');
                            setcookie('user_user_jwt_token', $token, [
                                'expires' => $expirationTime,
                                'path' => '/',
                                'domain' => '',
                                'secure' => false,
                                'httponly' => true,
                                'samesite' => 'None',
                            ]);
                            $loginHistoryModel = new ApplicationModel('user_login_history', 'id');
                            $loginHistoryModel->save([
                                'user_id' => $UserDetail['id'],
                                'latitude' => $postData['latitude'],
                                'longitude' => $postData['longitude'],
                                'ip' => $ip,
                                'created_at' => $this->currentDate(),
                            ]);
                            $data['status'] = true;
                            $data['token'] = $token;
                            $data['message'] = "Login successful";

                        } else {
                            $data['status'] = true;
                            $data['message'] = "unable to set Pin";
                        }
                    }
                } else {
                    $data['status'] = false;
                    $data['message'] = "Mobile number not registered!";
                }
                return $this->response->setJSON($data, true);
            }
        } else {
            return $this->response->setJSON(['msg' => 'Invalid request!', 'status' => false], true);
        }
    }
    public function verifyPin()
    {
        if ($this->request->getMethod() == 'post') {
            $data = [];
            $data['status'] = false;
            $data['message'] = 'Maindatory feilds are required.';
            $rules = [
                'mobile' => 'required|numeric|exact_length[10]',
                'latitude' => 'required',
                'longitude' => 'required',
                'pin' => 'required|numeric|exact_length[4]',
            ];
            $errors = [
                'mobile' => [
                    'required' => 'mobile is required.',
                    'numeric' => 'Invalid Mobile Number',
                    'exact_length' => 'mobile number should be a 10 Digit number',
                ],
                'latitude' => [
                    'required' => 'Latitude is required.',
                ],
                'longitude' => [
                    'required' => 'Longitude is required.',
                ],
                'pin' => [
                    'required' => 'Pin is required.',
                    'numeric' => 'Invalid Pin',
                    'exact_length' => 'Pin must be at least 4 digits',
                ],
            ];
            if (!$this->validate($rules, $errors)) {
                $formErrors = $this->validator->getErrors();
                return $this->respond(['message' => 'Bad Request.', 'formErrors' => $formErrors, 'status' => false], 400);
            } else {
                $postData = $this->request->getPost();
                $userModel = new ApplicationModel('users', 'id');
                $UserDetail = $userModel->where(['mobile' => $postData['mobile'], 'status' => 1])->first();
                if ($UserDetail) {
                        if ($UserDetail['pin'] != $postData['pin']) {
                            $data['status'] = false;
                            $data['message'] = "Invalid PIN";
                            return $this->response->setJSON($data, true);
                        }
                        $isLoginFirst = ($UserDetail['last_login_ip']) ? true : false;
                        $created_date = $UserDetail['otp_expires_at'];
                        $request = service('request');
                        $ip = $request->getIPAddress();
                        $otp_expires_at6 =  date('Y-m-d H:i:s', strtotime($created_date . ' -6 minutes'));

                        $issuedAt = time();
                        $expirationTime = $issuedAt + (3600 * 24); // Token valid for 24 hour
                        $payload = [
                            'user_id'      => $UserDetail['id'],
                            'isLoginFirst' => $isLoginFirst, 
                            'iat'          => $issuedAt,
                            'exp'          => $expirationTime
                        ];
                        $token = JWT::encode($payload, JWT_SECRET, 'HS256');
                        setcookie('user_user_jwt_token', $token, [
                            'expires' => $expirationTime,
                            'path' => '/',
                            'domain' => '',
                            'secure' => false,
                            'httponly' => true,
                            'samesite' => 'None',
                        ]);
                        $request = service('request');
                        $ip = $request->getIPAddress();
                        $x = $userModel->save([
                            'id' => $UserDetail['id'],
                            'last_latitude' => $postData['latitude'],
                            'last_longitude' => $postData['longitude'],
                            'last_login_ip' => $ip,
                            'last_login_at' => $this->currentDate(),
                            'otp_expires_at' =>  $otp_expires_at6,
                        ]);
                        $loginHistoryModel = new ApplicationModel('user_login_history', 'id');
                        $loginHistoryModel->save([
                            'user_id' => $UserDetail['id'],
                            'latitude' => $postData['latitude'],
                            'longitude' => $postData['longitude'],
                            'ip' => $ip,
                            'created_at' => $this->currentDate(),
                        ]);
                        $data['status'] = true;
                        $data['token'] = $token;
                        $data['message'] = "Login successful";
            
                     
                } else {
                    $data['status'] = false;
                    $data['message'] = "Mobile number not registered!";
                }
                return $this->response->setJSON($data, true);
            }
        } else {
            return $this->response->setJSON(['msg' => 'Invalid request!', 'status' => false], true);
        }
    }
    public function resetPin()
    {
        if ($this->request->getMethod() == 'post') {
            $data = [];
            $data['status'] = false;
            $data['message'] = 'Maindatory feilds are required.';
            $rules = [
                'otp' => 'required',
                'otp_uid' => 'required',
                'new_pin' => 'required|exact_length[4]',
                'confirm_new_pin' => 'required|exact_length[4]|matches[new_pin]',
            ];
            $errors = [
                'otp' => [
                    'required' => 'otp is required.'
                ],
                'otp_uid' => [
                    'required' => 'otp_uid is required.'
                ],
                'new_pin' => [
                    'required'     => 'new_pin is required.',
                    'exact_length' => 'new_pin should be 4 Digit.'
                ],
                'confirm_new_pin'  => [
                    'required'     => 'confirm new pin is required.',
                    'exact_length' => 'confirm new pin should be minimum 4 Digit.',
                    'matches'      => 'new_pin PIN must match with confirm_new_pin.',
                ]
            ];
            if (!$this->validate($rules, $errors)) {
                $formErrors = $this->validator->getErrors();
                return $this->respond(['message' => 'Bad Request.', 'formErrors' => $formErrors, 'status' => false], 400);
            } else {
                $postData = $this->request->getVar();
                $userModel = new ApplicationModel('users', 'id');
                $userDetail = $userModel->select('id,pin,otp,otp_expires_at')->where(['otp_uid' => $postData['otp_uid']])->first();
                if ($userDetail) 
                {
                    if ($userDetail['pin'] == $postData['new_pin']) {
                        return $this->response->setJSON(['message' => 'New pin is same as old pin!', 'status' => false], true);
                    }
                    $otp_expires_at = $userDetail['otp_expires_at'];
                    $otp_expires_at5 =  date('Y-m-d H:i:s', strtotime($otp_expires_at));
                    $currrent_datetime = $this->currentDate();
                    if ($otp_expires_at5 < $currrent_datetime) {
                        $message = "OTP expired!";
                        $status = false;
                    } else if ($userDetail['otp'] != $postData['otp']) {
                        $message = "Invalid OTP!";
                        $status = false;
                    } else {
                        $otp_expires_at6 =  date('Y-m-d H:i:s', strtotime($otp_expires_at . ' -6 minutes'));
                        $userModel->set(['otp_expires_at' => $otp_expires_at6,'otp_verify_status'=>1])->where(['id' => $userDetail['id']])->update();
                        $x = $userModel->set('pin',$postData['new_pin'])->where(['id' => $userDetail['id']])->update();
                        if ($x) {
                            $status = true;
                            $message = 'PIN updated successfully.';
                        } else {
                            $status = false;
                            $message = 'Something went wrong!';
                        }
                    }
                    
                }
                else {
                    $status = false;
                    $message = 'Invalid Request!';
                }
                return $this->respond(['status' => $status, 'message' => $message], 200);
            }
        } else {
            return $this->response->setJSON(['message' => 'Invalid Request!', 'status' => false], true);
        }
    }

    
}
