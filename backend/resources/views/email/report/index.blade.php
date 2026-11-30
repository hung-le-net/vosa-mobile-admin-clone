<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>BÁO CÁO KHAI THÁC</title>
</head>

<body
    style="margin: 0; padding: 0; background-color: #f0f4f8; font-family: Arial, sans-serif; color: #333333; line-height: 1.6;">
    <table width="100%" cellpadding="0" cellspacing="0" border="0"
        style="margin: 0; padding: 0; min-width: 600px; margin: auto;">
        <tr>
            <td align="center" style="padding: 40px 0; background-color: #f0f4f8;">
                <table width="100%" cellpadding="0" cellspacing="0" border="0"
                    style="background-color: #ffffff; border: 1px solid #eaeaea;">
                    <!-- Header -->
                    <tr>
                        <td align="center"
                            style="background-color: #ffffff; padding: 20px; border-bottom: 1px solid #eaeaea;">
                            <img src="{{ config('app.portal_url') . '/assets/logo.05540d96.png' }}" alt="Company Logo"
                                style="width: 200px; height: auto; display: block;">
                            <h1 style="font-size: 24px; color: #0960bd; margin: 20px 0 0;">Báo Cáo Khai Thác</h1>
                        </td>
                    </tr>

                    <!-- Main Content -->
                    <tr>
                        <td style="padding: 20px; background-color: #f8fafc;">
                            <!-- Greeting -->
                            <p style="font-size: 16px; color: #2c3e50; margin-bottom: 15px;">Kính gửi Quý khách hàng,
                            </p>
                            <p style="font-size: 16px; color: #2c3e50; margin-bottom: 25px; line-height: 1.8;">
                                Cảm ơn bạn đã chọn <b>VOSA QUẢNG NINH</b>. Chúng tôi xin gửi các thông tin cập nhật về
                                quá trình khai thác tàu như sau:
                            </p>

                            <!-- Buttons -->
                            <table width="100%" cellpadding="0" cellspacing="0" border="0">
                                <tr>
                                    <td align="left" style="padding: 10px;">
                                        <a href="{{ $linkReportbyGoodOwner }}" target="_blank"
                                            style="display: inline-block; padding: 14px 24px; background-color: #ff5733; color: #ffffff; font-size: 15px; font-weight: bold; text-decoration: none; border-radius: 4px;">
                                            Xem Báo Cáo Sản Lượng Theo Chủ Hàng
                                        </a>
                                    </td>
                                </tr>
                                <tr>
                                    <td align="left" style="padding: 10px;">
                                        <a href="{{ $linkReportbyShift }}" target="_blank"
                                            style="display: inline-block; padding: 14px 24px; background-color: #28a745; color: #ffffff; font-size: 15px; font-weight: bold; text-decoration: none; border-radius: 4px;">
                                            Xem Báo Cáo Sản Lượng Từng Ca (Cảng Đích)
                                        </a>
                                    </td>
                                </tr>
                                <tr>
                                    <td align="left" style="padding: 10px;">
                                        <a href="{{ $linkReportbyBarge }}" target="_blank"
                                            style="display: inline-block; padding: 14px 24px; background-color: #007bff; color: #ffffff; font-size: 15px; font-weight: bold; text-decoration: none; border-radius: 4px;">
                                            Xem Báo Cáo Sản Lượng Từng Ca (Sà Lan)
                                        </a>
                                    </td>
                                </tr>
                            </table>

                            <!-- Report Content -->
                            <div
                                style="margin: 20px 0; padding: 15px; background-color: #ffffff; border: 1px solid #eaeaea; font-size: 12px; line-height: 1.6;">
                                {!! $content !!}
                            </div>

                            <!-- Account Info -->
                            <div
                                style="margin: 20px 0; padding: 15px; background-color: #ffffff; border: 1px solid #eaeaea; font-size: 12px; line-height: 1.6;">
                                <h3 style="margin: 0 0 10px;">Thông tin tài khoản</h3>
                                <p style="margin: 0;">Username: {{ $username }}</p>
                                <p style="margin: 0;">Password: {{ $password }}</p>
                            </div>
                        </td>
                    </tr>

                    <!-- Footer -->
                    <tr>
                        <td
                            style="padding: 20px; background-color: #f8fafc; border-top: 1px solid #eaeaea; font-size: 12px; text-align: center; color: #4a5568;">
                            <p style="margin: 0; font-weight: bold;">Bản quyền © 2024 - CÔNG TY CỔ PHẦN ĐẠI LÝ HÀNG HẢI
                                VIỆT NAM</p>
                            <p style="margin: 8px 0;">Địa chỉ: Số 02, Đường Cái Lân, Phường Bãi Cháy, Thành phố Hạ Long,
                                Tỉnh Quảng Ninh, Việt Nam</p>
                            <p style="margin: 8px 0;">Điện thoại: +84 2033 823 439 / +84 2033 823 440</p>
                            <p style="margin: 8px 0;">
                                Email: <a href="mailto:forwarding@vosaquangninh.com.vn"
                                    style="color: #0960bd; text-decoration: none;">forwarding@vosaquangninh.com.vn</a>
                            </p>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>

</html>
