<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/../vendor/autoload.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

class MailService
{
    private static $logFile = __DIR__ . '/../logs/mail.log';

    /**
     * Gửi email HTML đơn giản sử dụng cấu hình SMTP có sẵn.
     *
     * @param string $to
     * @param string $subject
     * @param string $bodyHtml
     * @return bool
     */
    public static function send($to, $subject, $bodyHtml)
    {
        self::log('send_attempt', 'Start sending mail', ['to' => $to, 'subject' => $subject]);
        $mail = new PHPMailer(true);
        try {
            $mail->CharSet = 'UTF-8';
            $mail->Timeout = 15; // tránh request bị kẹt quá lâu
            $mail->SMTPKeepAlive = false;
            $mail->SMTPDebug = 0;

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
            $mail->Body = $bodyHtml;
            $ok = $mail->send();
            self::log('send_result', 'Mail send completed', ['to' => $to, 'subject' => $subject, 'ok' => $ok]);
            return $ok;
        } catch (Exception $e) {
            $errorInfo = isset($mail->ErrorInfo) ? $mail->ErrorInfo : $e->getMessage();
            self::log('send_error', 'Mail error', ['to' => $to, 'subject' => $subject, 'error' => $errorInfo]);
            error_log('Mail error: ' . $errorInfo);
            return false;
        }
    }

    /**
     * Tạo nội dung email khi tạo đơn hàng/ thanh toán thành công.
     *
     * @param array $order
     * @param array $details
     * @param string $paymentLabel
     * @return string
     */
    public static function buildOrderCreatedBody(array $order, array $details, $paymentLabel = '')
    {
        $code = htmlspecialchars($order['maOrder'] ?? $order['id'] ?? '', ENT_QUOTES, 'UTF-8');
        $receiver = htmlspecialchars($order['nguoiNhan'] ?? '', ENT_QUOTES, 'UTF-8');
        $total = number_format((float)($order['tongTien'] ?? 0), 0, ',', '.');
        $status = htmlspecialchars($order['info'] ?? 'requesting', ENT_QUOTES, 'UTF-8');
        $payment = htmlspecialchars($order['transaction_info'] ?? '', ENT_QUOTES, 'UTF-8');
        $shippingBlock = self::renderShippingBlock($order);
        $itemsTable = self::renderItemsTable($details);
        $paymentText = $paymentLabel ? htmlspecialchars($paymentLabel, ENT_QUOTES, 'UTF-8') : $payment;

        return "
            <div>
                <p>Chào {$receiver},</p>
                <p>Đơn hàng <strong>{$code}</strong> của bạn đã được tạo thành công.</p>
                <p><strong>Tổng tiền:</strong> {$total}đ<br>
                   <strong>Trạng thái:</strong> {$status}<br>
                   <strong>Thanh toán:</strong> {$paymentText}</p>
                {$shippingBlock}
                <p>Chi tiết sản phẩm:</p>
                {$itemsTable}
                <p>Chúng tôi sẽ tiếp tục thông báo khi đơn hàng được cập nhật trạng thái.</p>
            </div>
        ";
    }

    /**
     * Tạo nội dung email khi cập nhật trạng thái đơn hàng.
     *
     * @param array $order
     * @param array $details
     * @param string|null $oldStatus
     * @return string
     */
    public static function buildStatusChangedBody(array $order, array $details, $oldStatus = null)
    {
        $code = htmlspecialchars($order['maOrder'] ?? $order['id'] ?? '', ENT_QUOTES, 'UTF-8');
        $receiver = htmlspecialchars($order['nguoiNhan'] ?? '', ENT_QUOTES, 'UTF-8');
        $newStatus = htmlspecialchars($order['info'] ?? '', ENT_QUOTES, 'UTF-8');
        $payment = htmlspecialchars($order['transaction_info'] ?? '', ENT_QUOTES, 'UTF-8');
        $shippingBlock = self::renderShippingBlock($order);
        $itemsTable = self::renderItemsTable($details);
        $oldStatusText = $oldStatus ? htmlspecialchars($oldStatus, ENT_QUOTES, 'UTF-8') : null;
        $statusLine = $oldStatusText
            ? "<p>Trạng thái đổi từ <strong>{$oldStatusText}</strong> sang <strong>{$newStatus}</strong>.</p>"
            : "<p>Trạng thái hiện tại: <strong>{$newStatus}</strong>.</p>";

        return "
            <div>
                <p>Chào {$receiver},</p>
                <p>Đơn hàng <strong>{$code}</strong> của bạn vừa được cập nhật.</p>
                {$statusLine}
                <p>Thông tin thanh toán: <strong>{$payment}</strong></p>
                {$shippingBlock}
                <p>Chi tiết sản phẩm:</p>
                {$itemsTable}
                <p>Nếu bạn có thắc mắc, vui lòng phản hồi email này.</p>
            </div>
        ";
    }

    /**
     * Render bảng sản phẩm đơn hàng.
     *
     * @param array $details
     * @return string
     */
    private static function renderItemsTable(array $details)
    {
        if (empty($details)) {
            return '<p>Chưa có sản phẩm.</p>';
        }
        $rows = '';
        foreach ($details as $item) {
            $name = htmlspecialchars($item['tenSP'] ?? $item['product_name'] ?? 'Sản phẩm', ENT_QUOTES, 'UTF-8');
            $qty = (int)($item['soLuong'] ?? $item['qty'] ?? 0);
            $price = number_format((float)($item['gia'] ?? $item['unitPrice'] ?? 0), 0, ',', '.');
            $subtotal = number_format((float)($item['tongTien'] ?? $item['subtotal'] ?? 0), 0, ',', '.');
            $rows .= "<tr>
                <td style=\"padding:6px 8px;\">{$name}</td>
                <td style=\"padding:6px 8px;text-align:center;\">{$qty}</td>
                <td style=\"padding:6px 8px;text-align:right;\">{$price}đ</td>
                <td style=\"padding:6px 8px;text-align:right;\">{$subtotal}đ</td>
            </tr>";
        }
        return "
            <table style=\"border-collapse:collapse;width:100%;max-width:640px;\">
                <thead>
                    <tr>
                        <th align=\"left\" style=\"border-bottom:1px solid #ddd;padding:6px 8px;\">Sản phẩm</th>
                        <th align=\"center\" style=\"border-bottom:1px solid #ddd;padding:6px 8px;\">SL</th>
                        <th align=\"right\" style=\"border-bottom:1px solid #ddd;padding:6px 8px;\">Đơn giá</th>
                        <th align=\"right\" style=\"border-bottom:1px solid #ddd;padding:6px 8px;\">Tạm tính</th>
                    </tr>
                </thead>
                <tbody>{$rows}</tbody>
            </table>
        ";
    }

    /**
     * Render block thông tin giao hàng.
     *
     * @param array $order
     * @return string
     */
    private static function renderShippingBlock(array $order)
    {
        $receiver = htmlspecialchars($order['nguoiNhan'] ?? '', ENT_QUOTES, 'UTF-8');
        $phone = htmlspecialchars($order['dienThoai'] ?? '', ENT_QUOTES, 'UTF-8');
        $address = nl2br(htmlspecialchars($order['diaChi'] ?? '', ENT_QUOTES, 'UTF-8'));
        return "
            <p>
                <strong>Giao cho:</strong> {$receiver}<br>
                <strong>Điện thoại:</strong> {$phone}<br>
                <strong>Địa chỉ:</strong><br>{$address}
            </p>
        ";
    }

    /**
     * Ghi log mail vào file logs/mail.log
     *
     * @param string $level
     * @param string $message
     * @param array $context
     * @return void
     */
    private static function log($level, $message, array $context = [])
    {
        $dir = dirname(self::$logFile);
        if (!is_dir($dir)) {
            @mkdir($dir, 0777, true);
        }
        $entry = [
            'ts' => date('Y-m-d H:i:s'),
            'level' => $level,
            'message' => $message,
            'context' => $context
        ];
        @file_put_contents(self::$logFile, json_encode($entry, JSON_UNESCAPED_UNICODE) . PHP_EOL, FILE_APPEND | LOCK_EX);
    }
}
