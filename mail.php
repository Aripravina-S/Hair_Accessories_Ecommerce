<?php

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;
require 'PHPMailer/src/Exception.php';
require 'PHPMailer/src/PHPMailer.php';
require 'PHPMailer/src/SMTP.php';

function SendEmail($From,$FromName,$EmailTo,$ToName,$Subject,$Body,$AltBody){
    $mail = new PHPMailer; 
    $mail->SMTPDebug = false;                                           // Enable verbose debug output
    $mail->isSMTP();                                      
    $mail->Host = 'mail.trinitedigital.com';                                
    $mail->SMTPAuth = true;   
    
    $mail->Username = 'studentintern@trinitedigital.com';                                         // SMTP username
    $mail->Password = '?M6lI+!u2aR+';                                      // SMTP password
    
    $mail->SMTPSecure = 'tls';                            
    $mail->Port = 587;          
    $mail->From = $From;
    $mail->FromName = $FromName;
    $mail->addAddress($EmailTo);                                // Add a recipient
    $mail->addReplyTo($From, $FromName);
    //$mail->addBCC('trinitedevelopment@gmail.com');
    $mail->isHTML(true);                                                // Set email format to HTML
    $mail->Subject = $Subject;
    $mail->Body    = $Body;
    $mail->AltBody = $AltBody;
    if(!$mail->send()) {
        //echo 'Message could not be sent.';
        //echo 'Mailer Error: ' . $mail->ErrorInfo;
        return 0;
    } else {
        //echo 'new Message has been sent';
        return 1;
    }
}
?>