<div>
    <div style="margin-bottom: 16px">
        Tạo lúc: {{ $reportData['data_table_header']['report_at'] }}
    </div>
    <table style="border-collapse: collapse; border: 1px solid black">
        <thead style="background-color: #C5DAF1; font-weight: bold; text-align: center;">
            <tr>
                <td colspan="3" style="border: 1px solid black;">
                    {{ $reportData['data_table_header']['vessel_name'] }}
                </td>
                <td rowspan="2" style="border: 1px solid black;">CẢNG ĐÍCH</td>
                <td rowspan="2" style="border: 1px solid black;">LOẠI HÀNG</td>
                <td rowspan="2" style="border: 1px solid black;">CHỦ HÀNG</td>
                <td colspan="4" style="border: 1px solid black;">GIAO VÀ PHÂN CHIA HÀNG TẠI CẢNG ĐÍCH</td>
            </tr>
            <tr>
                <td style="border: 1px solid black;">STT</td>
                <td style="border: 1px solid black;">SÀ LAN</td>
                <td style="border: 1px solid black;">TÌNH TRẠNG</td>
                <td style="border: 1px solid black; width: 120px;">LƯỢNG HÀNG ĐĂNG KÝ (MT)</td>
                <td style="border: 1px solid black; width: 120px;">LƯỢNG DỰ KIẾN GIAO THEO MỖI SỐ LẦN (MT)</td>
                <td style="border: 1px solid black;">ĐÃ GIAO (MT)</td>
                <td style="border: 1px solid black;">CÒN LẠI (MT)</td>
            </tr>
        </thead>
        <tbody>
            @foreach ($reportData['data_table_body'] as $item)
                <tr style="{{ isset($item['is_subtotal']) && $item['is_subtotal'] ? 'font-weight: bold' : '' }}">
                    @if ($item['row_span_barge_id'] > 0)
                        <td style="border: 1px solid black; background-color: {{ $item['bg_color'] }}"
                            rowspan="{{ $item['row_span_barge_id'] }}" colspan="{{ $item['col_span_no'] }}">
                            {{ $item['no'] }}
                        </td>
                        @if ($item['is_subtotal'] == false)
                            <td style="border: 1px solid black; background-color: {{ $item['bg_color'] }}"
                                rowspan="{{ $item['row_span_barge_id'] }}">
                                {{ $item['barge_name'] }}</td>
                            <td style="border: 1px solid black; background-color: {{ $item['bg_color'] }}"
                                rowspan="{{ $item['row_span_barge_id'] }}">
                                {{ $item['voyage_barge_status'] }}</td>
                            @if ($item['row_span_port_target'] > 0)
                                <td style="border: 1px solid black;" rowspan="{{ $item['row_span_port_target'] }}">
                                    {{ $item['port_target'] }}</td>
                            @endif
                        @endif
                    @endif
                    @if ($item['is_subtotal'] == false)
                        @if ($item['row_span_good_id'])
                            <td style="border: 1px solid black;" rowspan="{{ $item['row_span_good_id'] }}" \>
                                {{ $item['good_name'] }}
                            </td>
                        @endif

                        <td style="border: 1px solid black;" rowspan="{{ $item['row_span_good_owner'] }}">
                            {{ $item['good_owner'] }}
                        </td>
                    @endif
                    <td style="border: 1px solid black; text-align: right;" rowspan="{{ $item['row_span_quantity'] }}">
                        {{ number_format($item['reg_quantity'], 3) }}
                    </td>
                    <td style="border: 1px solid black; text-align: right;"
                        rowspan="{{ $item['row_span_waterline_estimate_quantity'] }}">
                        {{ number_format($item['waterline_delivery_estimate_quantity'], 3) }}</td>
                    <td style="border: 1px solid black; text-align: right;"
                        rowspan="{{ $item['row_span_receive_quantity'] }}">
                        {{ number_format($item['receive_quantity'], 3) }}</td>
                    <td style="border: 1px solid black; text-align: right;"
                        rowspan="{{ $item['row_span_remaining'] }}">
                        {{ number_format($item['remaining_quantity'], 3) }}</td>
                </tr>
                {{-- @dd($item); --}}
            @endforeach

        </tbody>
    </table>

</div>
