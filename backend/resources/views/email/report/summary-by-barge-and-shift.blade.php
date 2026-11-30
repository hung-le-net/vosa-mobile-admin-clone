<div style="width: 1100px">
    <div style="margin-bottom: 16px">
        <div style="text-align: center">
            <h2 style="margin-bottom: 8px">
                BÁO CÁO SẢN LƯỢNG TỪNG CA (SÀ LAN)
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
            <td style="border: 1px solid black; padding: 8px;" rowspan="2"><strong>No</strong></td>
            <td style="border: 1px solid black; padding: 8px;" rowspan="2"><strong>Sà lan</strong></td>
            <td style="border: 1px solid black; padding: 8px;" rowspan="2"><strong>Destination port /Cảng
                    đích</strong></td>
            <td style="border: 1px solid black; padding: 8px; width: 150px;" rowspan="2">
                <strong>Quantity to be delivered as Barge Draft Survey<br>Lượng hàng dự kiến giao theo mớn sà lan
                    (MT)</strong>
            </td>
            <td style="border: 1px solid black; padding: 8px; width: 150px;" colspan="2">
                <strong>Delivered cargo<br>Hàng đã nhận (MT)</strong>
            </td>
            <td style="border: 1px solid black; padding: 8px; width: 150px;" rowspan="2">
                <strong>Remaining<br>Còn lại (MT)</strong>
            </td>
        </tr>
        <tr style="text-align: center; background-color: #ADD8E6;">
            <td style="border: 1px solid black; padding: 8px; width: 150px;"><strong>Số chuyến</strong></td>
            <td style="border: 1px solid black; padding: 8px; width: 150px;"><strong>Lượng hàng</strong></td>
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
                @if ($item['col_span_waterline_estimate_quantity'] > 0)
                    <td style="border: 1px solid black; padding: 8px; text-align: right;">
                        {{ isset($item['waterline_estimate_quantity']) ? number_format((float) $item['waterline_estimate_quantity'], 3) : '' }}
                    </td>
                @endif
                @if (isset($item['number_of_shipment']))
                    <td style="border: 1px solid black; padding: 8px; text-align: right;">
                        {{ isset($item['number_of_shipment']) ? $item['number_of_shipment'] : '' }}
                    </td>
                @endif
                @if ($item['col_span_quantity'] > 0)
                    <td style="border: 1px solid black; padding: 8px; text-align: right;">
                        {{ isset($item['quantity']) ? number_format((float) $item['quantity'], 3) : '' }}
                    </td>
                @endif
                @if ($item['col_span_remaining'] > 0)
                    <td style="border: 1px solid black; padding: 8px; text-align: right;">
                        {{ isset($item['remaining']) ? number_format((float) $item['remaining'], 3) : '' }}
                    </td>
                @endif
            </tr>
            @if (isset($item['children']) && $item['children'])
                @foreach ($item['children'] as $child)
                    <tr
                        style="background-color: {{ isset($child['bg_color']) ? $child['bg_color'] . ';' : ';' }} {{ (isset($child['is_subtotal']) && $child['is_subtotal']) || (isset($child['is_good_title']) && $child['is_good_title']) ? 'font-weight: bold' : '' }}">
                        <td style="border: 1px solid black; padding: 8px;"
                            colspan="{{ isset($child['col_span_no']) ? $child['col_span_no'] : '' }}">
                            {{ isset($child['no']) ? $child['no'] : '' }}
                        </td>
                        @if ($child['col_span_receiver'] > 0)
                            <td style="border: 1px solid black; padding: 8px;">
                                {{ isset($child['receiver']) ? $child['receiver'] : '' }}
                            </td>
                        @endif
                        @if ($child['col_span_destination_port'] > 0)
                            <td style="border: 1px solid black; padding: 8px;">
                                {{ isset($child['destination_port']) ? $child['destination_port'] : '' }}
                            </td>
                        @endif
                        @if ($child['row_span_waterline_estimate_quantity'] > 0)
                            <td style="border: 1px solid black; padding: 8px; text-align: right;"
                                rowspan="{{ $child['row_span_waterline_estimate_quantity'] }}">
                                {{ isset($child['waterline_estimate_quantity']) ? number_format((float) $child['waterline_estimate_quantity'], 3) : '' }}
                            </td>
                        @endif
                        @if ($child['number_of_shipment'])
                            <td style="border: 1px solid black; padding: 8px; text-align: right;">
                                {{ isset($child['number_of_shipment']) ? $child['number_of_shipment'] : '' }}
                            </td>
                        @endif
                        @if ($child['col_span_quantity'] > 0)
                            <td style="border: 1px solid black; padding: 8px; text-align: right;">
                                {{ isset($child['quantity']) ? number_format((float) $child['quantity'], 3) : '' }}
                            </td>
                        @endif
                        @if ($child['col_span_remaining'] > 0)
                            <td style="border: 1px solid black; padding: 8px; text-align: right;">
                                {{ isset($child['remaining']) ? number_format((float) $child['remaining'], 3) : '' }}
                            </td>
                        @endif
                    </tr>
                @endforeach
            @endif
        @endforeach
    </table>
</div>
