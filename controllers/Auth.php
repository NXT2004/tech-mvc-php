<?php
require_once "app/Controller.php";
require_once __DIR__ . '/../app/config.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

class Auth extends Controller
{
    /**
     * Gửi email (sử dụng PHPMailer)
     * @param string $to
     * @param string $subject
     * @param string $body (HTML)
     * @return bool
     */
    private function sendMail($to, $subject, $body)
    {
        require_once __DIR__ . '/../vendor/autoload.php';
        $mail = new PHPMailer(true);
        try {
            $mail->CharSet = 'UTF-8';

            if (defined('SMTP_HOST') && SMTP_HOST) {
                $mail->isSMTP();
                $mail->Host = SMTP_HOST;
                $mail->Port = defined('SMTP_PORT') && SMTP_PORT ? SMTP_PORT : 587;
                $mail->SMTPAuth = (defined('SMTP_USER') && SMTP_USER) ? true : false;
                if ($mail->SMTPAuth) {
                    $mail->Username = SMTP_USER;
                    $mail->Password = SMTP_PASS;
                }
                $mail->SMTPSecure = (defined('SMTP_SECURE') && SMTP_SECURE) ? SMTP_SECURE : 'tls';

                $mail->SMTPOptions = [
                    'ssl' => [
                        'verify_peer' => false,
                        'verify_peer_name' => false,
                        'allow_self_signed' => true,
                    ],
                ];
            } else {
                $mail->isMail();
            }

            $from = (defined('MAIL_FROM') && MAIL_FROM) ? MAIL_FROM : 'no-reply@localhost';
            $fromName = (defined('MAIL_FROM_NAME') && MAIL_FROM_NAME) ? MAIL_FROM_NAME : 'My Shop';
            $mail->setFrom($from, $fromName);
            $mail->addAddress($to);
            $mail->isHTML(true);
            $mail->Subject = $subject;
            $mail->Body = $body;
            return $mail->send();
        } catch (Exception $e) {
            error_log('Mail error: ' . $mail->ErrorInfo);
            return false;
        }
    }

    /**
     * Xử lý đăng nhập (GET hiển thị form, POST xử lý)
     * @return void
     */
    public function login()
    {
        if (session_status() === PHP_SESSION_NONE) session_start();
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $email = isset($_POST['email']) ? trim($_POST['email']) : '';
            $password = isset($_POST['password']) ? $_POST['password'] : '';
            $userModel = $this->model('UserModel');
            $user = $userModel->findByEmail($email);
            if (!$user or !password_verify($password, $user['password'])) {
                $error = 'Tài khoản hoặc mật khẩu không đúng.';
                require_once './views/home.php';
                $this->view('front/auth/LoginView', ['error' => $error]);
                return;
            }
            if (!empty($user['is_disabled'])) {
                $error = 'Tài khoản của bạn đã bị khóa';
                require_once './views/home.php';
                $this->view('front/auth/LoginView', ['error' => $error]);
                return;
            }
            if (empty($user['is_verified']) || $user['is_verified'] == 0) {
                $error = 'Tài khoản chưa xác thực. Vui lòng kiểm tra email.';
                require_once './views/home.php';
                $this->view('front/auth/LoginView', ['error' => $error]);
                return;
            }
            $_SESSION['user'] = ['id' => $user['id'], 'username' => $user['username'], 'email' => $user['email']];

            // Merge cart: if session (guest) cart exists and DB cart empty -> persist session cart to DB
            $cartModel = $this->model('CartModel');
            $dbCart = $cartModel->getCartItemsByUser($user['id']);
            $sessionCart = isset($_SESSION['cart']) ? $_SESSION['cart'] : [];
            if (!empty($sessionCart) && empty($dbCart)) {
                $cartModel->saveCartItems($user['id'], $sessionCart);
                $_SESSION['cart'] = $sessionCart;
            } else {
                // otherwise prefer db cart (or empty)
                $_SESSION['cart'] = $dbCart;
            }

            $redirect = isset($_GET['return']) ? $_GET['return'] : (APP_URL . '/Home/show');
            header('Location: ' . $redirect);
            exit;
        }
        require_once './views/home.php';
        $this->view('front/auth/LoginView', []);
    }

    /**
     * Đăng xuất
     * @return void
     */
    public function logout()
    {
        if (session_status() === PHP_SESSION_NONE) session_start();
        unset($_SESSION['user']);
        // Clear session cart on logout so cart is exclusive to account
        unset($_SESSION['cart']);
        header('Location: ' . APP_URL . '/Home/show');
        exit;
    }

    /**
     * Đăng ký tài khoản và gửi mã xác thực (OTP)
     * @return void
     */
    public function register()
    {
        if (session_status() === PHP_SESSION_NONE) session_start();
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $username = isset($_POST['username']) ? trim($_POST['username']) : '';
            $email = isset($_POST['email']) ? trim($_POST['email']) : '';
            $password = isset($_POST['password']) ? $_POST['password'] : '';

            $userModel = $this->model('UserModel');
            if ($userModel->emailExists($email)) {
                $error = 'Email đã được sử dụng.';
                require_once './views/home.php';
                $this->view('front/auth/RegisterView', ['error' => $error]);
                return;
            }
            $otp = str_pad(random_int(0, 999999), 6, '0', STR_PAD_LEFT);
            $passwordHash = password_hash($password, PASSWORD_DEFAULT);
            $ok = $userModel->create($username, $email, $passwordHash, $otp, date('Y-m-d'), 0);
            if (!$ok) {
                $error = 'Đăng ký thất bại, thử lại.';
                require_once './views/home.php';
                $this->view('front/auth/RegisterView', ['error' => $error]);
                return;
            }
            $subject = 'Xác thực tài khoản - Mã OTP';
            $body = "<p>Mã xác thực của bạn là: <strong>{$otp}</strong></p>\n<p>Nhập mã này trên trang xác thực để hoàn tất đăng ký.</p>";
            $this->sendMail($email, $subject, $body);
            header('Location: ' . APP_URL . '/Auth/verify?email=' . urlencode($email));
            exit;
        }
        require_once './views/home.php';
        $this->view('front/auth/RegisterView', []);
    }

    /**
     * Xác thực tài khoản theo mã OTP
     * @return void
     */
    public function verify()
    {
        if (session_status() === PHP_SESSION_NONE) session_start();
        $email = isset($_GET['email']) ? trim($_GET['email']) : '';
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $token = isset($_POST['token']) ? trim($_POST['token']) : '';
            $userModel = $this->model('UserModel');
            $user = $userModel->verify($token);
            if (!$user) {
                $error = 'Mã xác thực không hợp lệ hoặc đã dùng.';
                require_once './views/home.php';
                $this->view('front/auth/VerifyView', ['error' => $error, 'email' => $email]);
                return;
            }
            $userModel->setVerified($token);
            $_SESSION['user'] = ['id' => $user['id'], 'username' => $user['username'], 'email' => $user['email']];

            // Merge cart after verification similar to login
            $cartModel = $this->model('CartModel');
            $dbCart = $cartModel->getCartItemsByUser($user['id']);
            $sessionCart = isset($_SESSION['cart']) ? $_SESSION['cart'] : [];
            if (!empty($sessionCart) && empty($dbCart)) {
                $cartModel->saveCartItems($user['id'], $sessionCart);
                $_SESSION['cart'] = $sessionCart;
            } else {
                $_SESSION['cart'] = $dbCart;
            }

            header('Location: ' . APP_URL . '/Home/show');
            exit;
        }
        require_once './views/home.php';
        $this->view('front/auth/VerifyView', ['email' => $email]);
    }

    /**
     * Yêu cầu phục hồi mật khẩu (gửi email chứa liên kết reset)
     * @return void
     */
    public function recover()
    {
        if (session_status() === PHP_SESSION_NONE) session_start();
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $email = isset($_POST['email']) ? trim($_POST['email']) : '';
            $userModel = $this->model('UserModel');
            $user = $userModel->findByEmail($email);
            if (!$user) {
                $error = 'Không tìm thấy tài khoản với email này.';
                require_once './views/home.php';
                $this->view('front/auth/RecoverView', ['error' => $error]);
                return;
            }
            $token = bin2hex(random_bytes(16));
            $userModel->setVerificationTokenByEmail($email, $token);
            $link = APP_URL . '/Auth/reset/' . $token;
            $subject = 'Yêu cầu đặt lại mật khẩu';
            $body = "<p>Để đặt lại mật khẩu, hãy truy cập liên kết sau:</p><p><a href=\"{$link}\">{$link}</a></p>";
            $this->sendMail($email, $subject, $body);
            require_once './views/home.php';
            $this->view('front/auth/RecoverView', ['success' => 'Chúng tôi đã gửi email hướng dẫn đặt lại mật khẩu.']);
            return;
        }
        require_once './views/home.php';
        $this->view('front/auth/RecoverView', []);
    }

    /**
     * Đặt lại mật khẩu theo token
     * @param string|null $token
     * @return void
     */
    public function reset($token = null)
    {
        if (session_status() === PHP_SESSION_NONE) session_start();
        if (!$token) {
            header('Location: ' . APP_URL . '/Home/show');
            exit;
        }
        $userModel = $this->model('UserModel');
        $user = $userModel->findByToken($token);
        if (!$user) {
            require_once './views/home.php';
            $this->view('front/auth/ResetView', ['error' => 'Liên kết không hợp lệ hoặc đã hết hạn.']);
            return;
        }
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $password = isset($_POST['password']) ? $_POST['password'] : '';
            $confirm = isset($_POST['confirm']) ? $_POST['confirm'] : '';
            if (empty($password) || $password !== $confirm) {
                require_once './views/home.php';
                $this->view('front/auth/ResetView', ['error' => 'Mật khẩu không hợp lệ hoặc không trùng khớp.', 'token' => $token]);
                return;
            }
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $userModel->updatePassword($user['email'], $hash);
            $userModel->clearVerificationTokenByEmail($user['email']);
            require_once './views/home.php';
            $this->view('front/auth/ResetView', ['success' => 'Mật khẩu đã được cập nhật. Vui lòng đăng nhập.']);
            return;
        }
        require_once './views/home.php';
        $this->view('front/auth/ResetView', ['token' => $token]);
    }
}
