<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>THÔNG TIN KẾ HOẠCH</title>
</head>

<body
    style="margin: 0; padding: 0; background: linear-gradient(135deg, #001529 0%, #0960bd 100%); font-family: Arial, sans-serif; color: #333333; line-height: 1.6;">
    <div style="width: 100%; padding: 40px 0;">
        <div
            style="max-width: 800px; margin: auto; background: #ffffff; border-radius: 16px; box-shadow: 0 8px 30px rgba(0, 0, 0, 0.2); overflow: hidden;">
            <!-- Header -->
            <div
                style="background-color: #ffffff; padding: 30px 40px; text-align: center; border-bottom: 1px solid #eaeaea;">
                <img src="{{ config('app.portal_url') . '/assets/logo.05540d96.png' }}" alt="Company Logo"
                    style="width: 240px; height: auto; margin-bottom: 20px;">
                <h1
                    style="color: #0960bd; font-size: 28px; margin: 0; font-weight: 600; text-transform: uppercase; letter-spacing: 1px;">
                    Thông tin kế hoạch</h1>
            </div>

            <div style="padding-left: 40px; padding-right: 40px; background-color: #f8fafc;">
                <!-- Greeting -->
                <div style="margin-bottom: 30px; color: #2c3e50; font-size: 16px;">
                    <p style="margin-bottom: 15px;">Kính gửi Quý khách hàng,</p>
                    <p style="margin-bottom: 25px; line-height: 1.8;">
                        Cảm ơn bạn đã chọn <b>VOSA QUẢNG NINH</b>. Chúng tôi xin gửi các thông tin tài khoản của tàu
                        {{ $shipName }}
                    </p>
                </div>
            </div>

            <!-- Main Content -->
            <div style="padding-left: 40px; padding-right: 40px; background-color: #f8fafc;">
                <!-- Account Info -->
                <div
                    style="background-color: #ffffff; border-radius: 12px; box-shadow: 0 2px 8px rgba(0, 0, 0, 0.05); margin-top: 30px;">
                    <h3>Thông tin tài khoản</h3>
                    Username: {{ $username }}<br>
                    Password: {{ $password }}
                </div>
            </div>

            <table width="100%" cellpadding="0" cellspacing="0" border="0"
                style="padding-left: 40px; padding-right: 40px; padding-top: 40px; padding-bottom: 40px">
                <tr>
                    <td align="left">
                        <a href="{{ config('app.portal_url') }}" target="_blank"
                            style="display: inline-block; padding: 14px 24px; background-color: #ff5733; color: #ffffff; font-size: 15px; font-weight: bold; text-decoration: none; border-radius: 4px;">
                            Xem thông tin kế hoạch
                        </a>
                    </td>
                </tr>
            </table>

            <!-- Footer -->
            <footer
                style="background-color: #f8fafc; padding-left: 40px; padding-right: 40px; border-top: 1px solid #eaeaea; color: #4a5568; font-size: 14px;">
                <p style="font-weight: bold; margin-bottom: 20px; color: #2d3748;">
                    CÔNG TY CỔ PHẦN ĐẠI LÝ HÀNG HẢI VIỆT NAM - ĐẠI LÝ HÀNG HẢI QUẢNG NINH (VOSA QUẢNG NINH)
                </p>
                <div style="margin-bottom: 15px;">
                    <p style="margin: 8px 0;">
                        <strong style="color: #2d3748;">Địa chỉ:</strong> Số 02, Đường Cái Lân, Phường Bãi Cháy,
                        Thành phố Hạ Long, Tỉnh Quảng Ninh, Việt Nam
                    </p>
                    <p style="margin: 8px 0;">
                        <strong style="color: #2d3748;">Điện thoại:</strong> +84 2033 823 439 / +84 2033 823 440
                    </p>
                    <p style="margin: 8px 0;">
                        <strong style="color: #2d3748;">Email:</strong>
                        <a href="mailto:forwarding@vosaquangninh.com.vn"
                            style="color: #0960bd; text-decoration: none;">forwarding@vosaquangninh.com.vn</a>
                    </p>
                </div>
            </footer>
        </div>
    </div>
</body>

</html>
