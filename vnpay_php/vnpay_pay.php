<!DOCTYPE html>
<html lang="en">
    <head>
        <meta charset="utf-8">
        <meta http-equiv="X-UA-Compatible" content="IE=edge">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <!-- The above 3 meta tags *must* come first in the head; any other head content must come *after* these tags -->
        <meta name="description" content="">
        <meta name="author" content="">
        <title>Tạo mới đơn hàng</title>
        <!-- Bootstrap core CSS -->
        <?php require_once(__DIR__ . '/../app/config.php'); ?>
        <link href="<?= APP_BASE ?>/vnpay_php/assets/bootstrap.min.css" rel="stylesheet"/>
        <!-- Custom styles for this template -->
        <link href="<?= APP_BASE ?>/vnpay_php/assets/jumbotron-narrow.css" rel="stylesheet">
        <script src="<?= APP_BASE ?>/vnpay_php/assets/jquery-1.11.3.min.js"></script>
    </head>

    <body>
        <?php require_once("./config.php"); ?>             
        <div class="container">
        <h3>Tạo mới đơn hàng</h3>
            <div class="table-responsive">
                <?php
                // Prefill amount and orderCode from query params if provided
                $prefillAmount = isset($_GET['amount']) ? (int)$_GET['amount'] : 10000;
                $prefillOrderCode = isset($_GET['orderCode']) ? $_GET['orderCode'] : '';
                ?>
                <form action="<?= APP_BASE ?>/vnpay_php/vnpay_create_payment.php" id="frmCreateOrder" method="post">
                    <div class="form-group">
                        <label for="amount">Số tiền</label>
                        <input class="form-control" id="amount_display" type="text" value="<?php echo number_format($prefillAmount,0,',','.'); ?>₫" readonly />
                        <input type="hidden" id="amount" name="amount" value="<?php echo htmlspecialchars($prefillAmount); ?>" />
                    </div>
                    <input type="hidden" name="orderCode" value="<?php echo htmlspecialchars($prefillOrderCode); ?>" />
                     <h4>Chọn phương thức thanh toán</h4>
                    <div class="form-group">
                        <h5>Cách 1: Chuyển hướng sang Cổng VNPAY chọn phương thức thanh toán</h5>
                       <input type="radio" checked id="bankCode" name="bankCode" value="">
                       <label for="bankCode">Cổng thanh toán VNPAYQR</label><br>
                       
                       <h5>Cách 2: Tách phương thức tại site của đơn vị kết nối</h5>
                       <input type="radio" id="bankCode_vnpayqr" name="bankCode" value="VNPAYQR">
                       <label for="bankCode_vnpayqr">Thanh toán bằng ứng dụng hỗ trợ VNPAYQR</label><br>

                       <input type="radio" id="bankCode_vnbank" name="bankCode" value="VNBANK">
                       <label for="bankCode_vnbank">Thanh toán qua thẻ ATM/Tài khoản nội địa</label><br>

                       <input type="radio" id="bankCode_intcard" name="bankCode" value="INTCARD">
                       <label for="bankCode_intcard">Thanh toán qua thẻ quốc tế</label><br>

                    </div>
                    <div class="form-group">
                        <h5>Chọn ngôn ngữ giao diện thanh toán:</h5>
                         <input type="radio" id="language_vn" checked name="language" value="vn">
                         <label for="language_vn">Tiếng việt</label><br>
                         <input type="radio" id="language_en" name="language" value="en">
                         <label for="language_en">Tiếng anh</label><br>

                    </div>
                    <button type="submit" class="btn btn-default" href>Thanh toán</button>
                </form>
            </div>
            <p>
                &nbsp;
            </p>
            <footer class="footer">
                <p>&copy; VNPAY 2020</p>
            </footer>
        </div>  
    </body>
</html>