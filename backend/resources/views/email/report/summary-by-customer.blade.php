<div style="width: 750px">
    <div style="margin-bottom: 16px">
        <div style="text-align: center">
            <h2 style="margin-bottom: 8px">
                BÁO CÁO SẢN LƯỢNG THEO CHỦ HÀNG
            </h2>
            <h3 style="margin-bottom: 8px">
                Chuyến tàu {{ $reportData['tableDataHeader']['vesselName'] }}
            </h3>
        </div>
        <p style="margin-bottom: 8px">
            Tạo lúc: {{ $reportData['tableDataHeader']['reportAt'] }}
        </p>
    </div>
    <table style="border-collapse: collapse;">
        <tr style="text-align: center; background-color: #ADD8E6;">
            <td style="border: 1px solid black; padding: 8px;"><strong>No</strong></td>
            <td style="border: 1px solid black; padding: 8px;"><strong>Receivers/Chủ hàng</strong></td>
            <td style="border: 1px solid black; padding: 8px;"><strong>Destination port/Cảng đích</strong></td>
            <td style="border: 1px solid black; padding: 8px; width: 120px;">
                <strong>Registration quantity/Lượng hàng đăng ký (MT)</strong>
            </td>
            <td style="border: 1px solid black; padding: 8px; width: 120px;">
                <strong>Quantity to be delivered as Barge Draft Survey/Lượng hàng dự kiến giao theo mớn sà lan
                    (MT)</strong>
            </td>
            <td style="border: 1px solid black; padding: 8px; width: 120px;">
                <strong>Delivered cargo/Hàng đã nhận (MT)</strong>
            </td>
            <td style="border: 1px solid black; padding: 8px; width: 120px;">
                <strong>Remaining/Còn lại (MT)</strong>
            </td>
        </tr>
        @foreach ($reportData['tableDataBody'] as $item)
            <tr
                style="background-color: {{ isset($item['bg_color']) ? $item['bg_color'] . ';' : ';' }} {{ (isset($item['is_subtotal']) && $item['is_subtotal']) || (isset($item['is_good_title']) && $item['is_good_title']) ? 'font-weight: bold' : '' }}">
                <td style="border: 1px solid black; padding: 8px;"
                    colspan="{{ isset($item['col_span_no']) ? $item['col_span_no'] : '' }}">
                    {{ isset($item['no']) ? $item['no'] : '' }}
                </td>
                @if ($item['col_span_receiver'] > 0)
                    <td style="border: 1px solid black; padding: 8px;">
                        {{ isset($item['receiver']) ? $item['receiver'] : '' }}
                    </td>
                @endif
                @if ($item['col_span_destination_port'] > 0)
                    <td style="border: 1px solid black; padding: 8px;">
                        {{ isset($item['destination_port']) ? $item['destination_port'] : '' }}
                    </td>
                @endif
                @if ($item['col_span_quantity'] > 0)
                    <td style="border: 1px solid black; padding: 8px; text-align: right">
                        {{ isset($item['reg_quantity']) ? number_format((float) $item['reg_quantity'], 3) : '' }}
                    </td>
                @endif
                @if ($item['col_span_waterline_estimate_quantity'] > 0)
                    <td style="border: 1px solid black; padding: 8px; text-align: right">
                        {{ isset($item['waterline_estimate_quantity']) ? number_format((float) $item['waterline_estimate_quantity'], 3) : '' }}
                    </td>
                @endif
                @if ($item['col_span_quantity'] > 0)
                    <td style="border: 1px solid black; padding: 8px; text-align: right">
                        {{ isset($item['quantity']) ? number_format((float) $item['quantity'], 3) : '' }}
                    </td>
                @endif
                @if ($item['col_span_remaining'] > 0)
                    <td style="border: 1px solid black; padding: 8px; text-align: right">
                        {{ isset($item['remaining']) ? number_format((float) $item['remaining'], 3) : '' }}
                    </td>
                @endif
            </tr>
        @endforeach
    </table>
</div>
