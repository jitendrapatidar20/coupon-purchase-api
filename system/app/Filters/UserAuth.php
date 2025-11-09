<?php
namespace App\Filters;
use App\Models\ApplicationModel;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use CodeIgniter\Filters\FilterInterface;
use \Firebase\JWT\JWT;
use Firebase\JWT\Key;

class UserAuth implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        header("Access-Control-Allow-Origin: *");
        header("Access-Control-Allow-Headers: X-API-KEY, Origin,X-Requested-With, Content-Type, Accept, Access-Control-Requested-Method, Authorization");
        header("Access-Control-Allow-Methods: GET, POST, OPTIONS, PATCH, PUT, DELETE");

        $method = $_SERVER['REQUEST_METHOD'];
        if ($method == "OPTIONS") {
            die();
        }
        if (isset($_SERVER['REDIRECT_REDIRECT_HTTP_AUTHORIZATION'])) {
            $request->setHeader("Authorization", $_SERVER['REDIRECT_REDIRECT_HTTP_AUTHORIZATION']);
        } else if (isset($_SERVER['HTTP_AUTHORIZATION'])) {
            $request->setHeader("Authorization", $_SERVER['HTTP_AUTHORIZATION']);
        } else {
            $request->setHeader("Authorization", '');
        }
        $header = $request->getHeader("Authorization");
        //$header = $_SERVER['REDIRECT_REDIRECT_HTTP_AUTHORIZATION'];
        $token = null;

        // extract the token from the header
        if (!empty($header)) {
            if (preg_match('/Bearer\s(\S+)/', $header, $matches)) {
                $token = $matches[1];
            }
        }
        if (is_null($token) || empty($token)) {
            $token = $_COOKIE['user_jwt_token'] ?? null;
        }
        if (is_null($token) || empty($token)) {
            $response = service('response');
            $response->setJSON(['message' => 'Access denied', 'status' => false]);
            $response->setStatusCode(401);
            return $response;
        }
        try {
    
            $decoded = JWT::decode($token, new Key(JWT_SECRET, 'HS256'));
            $user_id      = $decoded->user_id;
            $isLoginFirst = $decoded->isLoginFirst ?? 1;

            $contentType = $request->getHeaderLine('Content-Type');
            if (strpos($contentType, 'application/json') !== false) {
                $rawData = $request->getBody();
                $requestData = json_decode($rawData, true);
            } else {
                $requestData = $request->getVar();
            }
            $requestData['user_id']          = $user_id;
            $requestData['user_agent']       = $request->getUserAgent();  
            $requestData['isLoginFirst']     = $isLoginFirst ?? 1; 
            
            $request->setGlobal('request', $requestData);
            $mModal = new ApplicationModel('users', 'id');
            $userCount = $mModal->where(['id' => $user_id, 'status' => 1])->countAllResults();
    
            if ($userCount == 0) {
                $response = service('response');
                $response->setJSON(['message' => 'User not active!', 'status' => false]);
                $response->setStatusCode(401);
                return $response;
            }

        } catch (\Exception $ex) {
            $response = service('response');
            $response->setJSON(['message' => 'Access denied', 'status' => false]);
            $response->setStatusCode(401);
            return $response;
        }
    }
    //--------------------------------------------------------------------
    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
        // Do something here
    }
}
