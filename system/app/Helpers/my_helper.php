<?php
if (!function_exists('prd')) {
    function prd($data)
    {
        echo '<pre>';
        print_r($data);
        echo '</pre>';
        exit;
    }
}
if (!function_exists('is_valid_domain')) {
    function is_valid_domain($domain)
    {
       // Trim and remove unwanted characters
       $domain = trim($domain);
       // Ensure there's no scheme (http:// or https://) in the input
       $domain = preg_replace('/^https?:\/\//', '', $domain);
        // Validate domain format (strict check)
        if (!filter_var($domain, FILTER_VALIDATE_DOMAIN, FILTER_FLAG_HOSTNAME)) {
            return false;
        }
        // Ensure it's not an IP address
        if (filter_var($domain, FILTER_VALIDATE_IP)) {
            return false;
        }
        // Check if the domain has valid DNS records (A, MX, or CNAME)
        if (checkdnsrr($domain, 'A') || checkdnsrr($domain, 'MX') || checkdnsrr($domain, 'CNAME')) {
            return true;
        }
        return false;
    }

}
function imageToBase64($imagePath)
{
    if (!file_exists($imagePath)) {
        return false; // File not found
    }
    $imageData = file_get_contents($imagePath);
    $mimeType = mime_content_type($imagePath);
    $base64 = base64_encode($imageData);
    return "data:$mimeType;base64,$base64";
}

function checkErrorMsg($message='',$status=true)
{
    if($status==false){
        $message = "Something going wrong, please try after some time";
    }
    return $message;
    
}

function convertArrayToSring($content)
{
    if(is_array($content)){
        $content = implode(', ', $content);
    }
    $content = @$content ?? '';
    return $content;
}

