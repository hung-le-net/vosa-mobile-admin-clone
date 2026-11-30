import 'package:dio/dio.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../../../core/config/app_env.dart';
import '../../../../core/network/api_envelope.dart';
import '../../../../core/network/dio_client.dart';
import '../../../../core/utils/formatters.dart';
import '../domain/weighing_slip_models.dart';

abstract class WeighingSlipsDataSource {
  Future<WeighingSlipsPageResult> fetchSlips({
    required int page,
    int limit = AppEnv.defaultPageSize,
    required WeighingSlipFilter filter,
  });

  Future<WeighingSlip> fetchSlipDetail(int id);
}

class MockWeighingSlipsDataSource implements WeighingSlipsDataSource {
  final List<WeighingSlip> _items = List.generate(32, (i) {
    final idx = i + 1;
    final isImport = i % 2 == 0;
    final gross = 42500.0 + (i * 420);
    final tare = 14200.0 + (i * 80);
    final pkgNum = 20.0;
    final pkgUnit = 2.0;
    final total = gross - tare;
    final net = total - (pkgNum * pkgUnit);
    final delivered = net - (i % 4 == 0 ? 180.0 : -45.0);
    final now = DateTime.now();
    final dateIn = now.subtract(Duration(hours: i * 3 + 1, minutes: 24));
    final dateOut = dateIn.add(Duration(minutes: 14 + (i % 15)));

    return WeighingSlip(
      id: 500 + idx,
      slipNumber: 'PC-2026-${(1040 + idx)}',
      ro: 'RO-QN-${800 + idx}',
      bol: 'BL-2611-${200 + idx}',
      declarationNumber: '10654321${100 + idx}',
      orderCode: isImport ? 'LGN-2026-1112' : 'LGN-2026-1108',
      vesselName: isImport ? 'MV OCEAN STAR' : 'MV PACIFIC HARMONY',
      voyageNo: isImport ? 'V.2611B' : 'V.2611A',
      bargeName: i % 3 == 0 ? 'QN-3218' : null,
      weighingStationName: 'Cầu cân số ${(i % 2) + 1}',
      carPlate: '14C-${12000 + idx * 17}',
      sealNumber: 'SL-${9000 + idx}',
      driverName: 'Nguyễn Văn Tài $idx',
      warehouseName: isImport ? 'Kho Cái Lân 2' : 'Kho Cái Lân 1',
      partnerName: isImport
          ? 'Tập đoàn Hòa Phát'
          : 'Công ty CP Thức ăn Chăn nuôi C.P.',
      goodName: isImport ? 'Than cám 4A' : 'Ngô hạt Nam Mỹ',
      goodQualityName: isImport ? 'Tiêu chuẩn' : 'Loại 1',
      direction: isImport ? 1 : 2,
      inputMode: i % 9 == 0 ? 2 : 1,
      dateIn: dateIn,
      dateOut: dateOut,
      weighingDate: dateOut,
      grossWeightKg: gross,
      tareWeightKg: tare,
      packagingNum: pkgNum,
      packagingUnitWeightKg: pkgUnit,
      netWeightKg: net,
      deliveredKg: delivered,
    );
  });

  @override
  Future<WeighingSlipsPageResult> fetchSlips({
    required int page,
    int limit = AppEnv.defaultPageSize,
    required WeighingSlipFilter filter,
  }) async {
    await Future<void>.delayed(const Duration(milliseconds: 220));
    final q = filter.slipNumber.trim().toLowerCase();
    final filtered = _items.where((s) {
      if (q.isNotEmpty && !s.slipNumber.toLowerCase().contains(q)) {
        return false;
      }
      if (filter.direction != null && s.direction != filter.direction) {
        return false;
      }
      if (filter.inputMode != null && s.inputMode != filter.inputMode) {
        return false;
      }
      return true;
    }).toList();

    final totalNet = filtered.fold<double>(0, (sum, s) => sum + s.netWeightKg);
    final totalDiff =
        filtered.fold<double>(0, (sum, s) => sum + s.differenceKg);

    final totalItems = filtered.length;
    final totalPages = totalItems == 0 ? 1 : (totalItems / limit).ceil();
    final start = (page - 1) * limit;
    final end = (start + limit) > totalItems ? totalItems : (start + limit);
    final pageItems =
        start >= totalItems ? <WeighingSlip>[] : filtered.sublist(start, end);

    return WeighingSlipsPageResult(
      items: pageItems,
      page: page,
      totalItems: totalItems,
      totalPages: totalPages,
      totalNetWeightKg: totalNet,
      totalDifferenceKg: totalDiff,
    );
  }

  @override
  Future<WeighingSlip> fetchSlipDetail(int id) async {
    await Future<void>.delayed(const Duration(milliseconds: 120));
    return _items.firstWhere(
      (s) => s.id == id,
      orElse: () => throw const ApiException(
        message: 'Không tìm thấy phiếu cân.',
        type: ApiErrorType.notFound,
        statusCode: 404,
      ),
    );
  }
}

class LegacyWeighingSlipsDataSource implements WeighingSlipsDataSource {
  LegacyWeighingSlipsDataSource(this._dio);

  final Dio _dio;

  @override
  Future<WeighingSlipsPageResult> fetchSlips({
    required int page,
    int limit = AppEnv.defaultPageSize,
    required WeighingSlipFilter filter,
  }) async {
    try {
      final body = <String, dynamic>{
        'pagination': {'page': page, 'per_page': limit},
        if (filter.slipNumber.trim().isNotEmpty)
          'slip_number': filter.slipNumber.trim(),
        if (filter.planId != null) 'w_transport_order_id': filter.planId,
        if (filter.warehouseId != null) 'warehouse_id': filter.warehouseId,
        if (filter.goodId != null) 'good_id': filter.goodId,
        if (filter.partnerId != null) 'owner_good_id': filter.partnerId,
        if (filter.direction != null) 'good_direction': filter.direction,
        if (filter.inputMode != null)
          'input_mode': filter.inputMode == 2 ? 'manual' : 'automatic',
        'time_range': [
          VosaFormatters.formatApiMinute(filter.startDate),
          VosaFormatters.formatApiMinute(filter.endDate),
        ],
      };

      final res = await _dio.post<dynamic>(
        '/warehouse-weighing-slip/search',
        data: body,
      );
      final parsed = ApiEnvelopeParser.parse<List<WeighingSlip>>(
        res.data,
        (payload) {
          final list = payload is List ? payload : const [];
          return list
              .whereType<Map>()
              .map((m) => _mapLegacySlip(Map<String, dynamic>.from(m)))
              .toList();
        },
        currentPage: page,
        limit: limit,
      );

      final items = parsed.data;
      final totalNet = items.fold<double>(0, (s, e) => s + e.netWeightKg);
      final totalDiff = items.fold<double>(0, (s, e) => s + e.differenceKg);

      return WeighingSlipsPageResult(
        items: items,
        page: parsed.meta?.page ?? page,
        totalItems: parsed.meta?.totalItems ?? items.length,
        totalPages: parsed.meta?.totalPages ?? 1,
        totalNetWeightKg: totalNet,
        totalDifferenceKg: totalDiff,
      );
    } catch (e) {
      throw mapDioError(e);
    }
  }

  @override
  Future<WeighingSlip> fetchSlipDetail(int id) async {
    try {
      final res = await _dio.get<dynamic>('/warehouse-weighing-slip/$id');
      return ApiEnvelopeParser.parse<WeighingSlip>(
        res.data,
        (payload) => _mapLegacySlip(Map<String, dynamic>.from(payload as Map)),
      ).data;
    } catch (e) {
      throw mapDioError(e);
    }
  }

  static WeighingSlip _mapLegacySlip(Map<String, dynamic> j) {
    final order =
        j['wTransportOrder'] is Map ? j['wTransportOrder'] as Map : null;
    final vessel = order?['vessel'] is Map
        ? order!['vessel'] as Map
        : (j['vessel'] is Map ? j['vessel'] as Map : null);
    final voyage =
        j['wVesselVoyage'] is Map ? j['wVesselVoyage'] as Map : null;
    final warehouse = j['warehouse'] is Map ? j['warehouse'] as Map : null;
    final partner = j['ownerGood'] is Map
        ? j['ownerGood'] as Map
        : (j['partner'] is Map ? j['partner'] as Map : null);
    final good = j['good'] is Map ? j['good'] as Map : null;
    final quality = j['goodQuality'] is Map ? j['goodQuality'] as Map : null;
    final weighing = j['wWeighing'] is Map ? j['wWeighing'] as Map : null;
    final barge = j['wBarge'] is Map ? j['wBarge'] as Map : null;

    return WeighingSlip(
      id: (j['id'] as num?)?.toInt() ?? 0,
      slipNumber: j['slip_number']?.toString() ?? '#${j['id']}',
      ro: j['ro']?.toString(),
      bol: j['bol']?.toString(),
      declarationNumber: order?['declaration_number']?.toString(),
      orderCode: order?['order_code']?.toString(),
      vesselName: vessel?['name']?.toString(),
      voyageNo: voyage?['voyage_no']?.toString() ??
          order?['vessel_voyage_num']?.toString(),
      bargeName: barge?['name']?.toString(),
      weighingStationName: weighing?['name']?.toString(),
      carPlate: j['car_plate']?.toString(),
      sealNumber: j['seal_number']?.toString(),
      driverName: j['driver_name']?.toString(),
      warehouseName: warehouse?['name']?.toString(),
      partnerName: partner?['company_name']?.toString() ??
          partner?['name']?.toString(),
      goodName: good?['name']?.toString(),
      goodQualityName: quality?['name']?.toString(),
      direction:
          int.tryParse(order?['good_direction']?.toString() ?? '') ?? 1,
      inputMode: _parseLegacyInputMode(j['input_mode']),
      dateIn: VosaFormatters.tryParseDate(j['date_in']),
      dateOut: VosaFormatters.tryParseDate(j['date_out']),
      weighingDate: VosaFormatters.tryParseDate(j['weighing_date']),
      grossWeightKg: _toDouble(j['grossweight']),
      tareWeightKg: _toDouble(j['tareweight']),
      packagingNum: _toDouble(j['packaging_num']),
      packagingUnitWeightKg: _toDouble(j['packaging_weight']),
      netWeightKg: _toDouble(j['netweight']),
      deliveredKg: _toDouble(j['delivered']),
    );
  }

  static double _toDouble(dynamic v) =>
      v is num ? v.toDouble() : double.tryParse(v?.toString() ?? '') ?? 0.0;

  static int _parseLegacyInputMode(dynamic raw) {
    final val = raw?.toString().toLowerCase().trim() ?? '';
    if (val == 'manual' || val == '2') return 2;
    return 1;
  }
}

class SpecWeighingSlipsDataSource implements WeighingSlipsDataSource {
  SpecWeighingSlipsDataSource(this._dio);

  final Dio _dio;

  @override
  Future<WeighingSlipsPageResult> fetchSlips({
    required int page,
    int limit = AppEnv.defaultPageSize,
    required WeighingSlipFilter filter,
  }) async {
    try {
      final res = await _dio.get<dynamic>(
        '/reports/weighing-slips',
        queryParameters: {
          'page': page,
          'limit': limit,
          if (filter.slipNumber.trim().isNotEmpty)
            'slip_number': filter.slipNumber.trim(),
          if (filter.planId != null) 'plan_id': filter.planId,
          if (filter.warehouseId != null) 'warehouse_id': filter.warehouseId,
          if (filter.goodId != null) 'good_id': filter.goodId,
          if (filter.partnerId != null) 'partner_id': filter.partnerId,
          if (filter.direction != null) 'direction': filter.direction,
          if (filter.inputMode != null) 'input_mode': filter.inputMode,
          'from': VosaFormatters.formatApiDate(filter.startDate),
          'to': VosaFormatters.formatApiDate(filter.endDate),
        },
      );
      final parsed = ApiEnvelopeParser.parse<Map<String, dynamic>>(
        res.data,
        (payload) => payload is Map
            ? Map<String, dynamic>.from(payload)
            : {'items': payload},
        currentPage: page,
        limit: limit,
      );
      final rawItems = parsed.data['items'] is List
          ? parsed.data['items'] as List
          : const [];
      final items = rawItems
          .whereType<Map>()
          .map((m) => _mapSpecSlip(Map<String, dynamic>.from(m)))
          .toList();
      final summary =
          parsed.data['summary'] is Map ? parsed.data['summary'] as Map : null;

      return WeighingSlipsPageResult(
        items: items,
        page: parsed.meta?.page ?? page,
        totalItems: parsed.meta?.totalItems ?? items.length,
        totalPages: parsed.meta?.totalPages ?? 1,
        totalNetWeightKg: _toDouble(summary?['total_net_weight_kg']),
        totalDifferenceKg: _toDouble(summary?['total_difference_kg']),
      );
    } catch (e) {
      throw mapDioError(e);
    }
  }

  @override
  Future<WeighingSlip> fetchSlipDetail(int id) async {
    try {
      final res = await _dio.get<dynamic>('/reports/weighing-slips/$id');
      return ApiEnvelopeParser.parse<WeighingSlip>(
        res.data,
        (payload) => _mapSpecSlip(Map<String, dynamic>.from(payload as Map)),
      ).data;
    } catch (e) {
      throw mapDioError(e);
    }
  }

  static WeighingSlip _mapSpecSlip(Map<String, dynamic> j) {
    return WeighingSlip(
      id: (j['id'] as num?)?.toInt() ?? 0,
      slipNumber: j['slip_number']?.toString() ?? '',
      ro: j['ro']?.toString(),
      bol: j['bol']?.toString(),
      declarationNumber: j['declaration_number']?.toString(),
      orderCode: j['order_code']?.toString(),
      vesselName: j['vessel_name']?.toString(),
      voyageNo: j['voyage_no']?.toString(),
      bargeName: j['barge_name']?.toString(),
      weighingStationName: j['weighing_station']?.toString(),
      carPlate: j['car_plate']?.toString(),
      sealNumber: j['seal_number']?.toString(),
      driverName: j['driver_name']?.toString(),
      warehouseName: j['warehouse_name']?.toString(),
      partnerName: j['partner_name']?.toString(),
      goodName: j['good_name']?.toString(),
      goodQualityName: j['quality_name']?.toString(),
      direction: j['direction']?.toString().toUpperCase() == 'EXPORT' ? 2 : 1,
      inputMode: j['input_mode']?.toString().toUpperCase() == 'MANUAL' ? 2 : 1,
      dateIn: VosaFormatters.tryParseDate(j['date_in']),
      dateOut: VosaFormatters.tryParseDate(j['date_out']),
      weighingDate: VosaFormatters.tryParseDate(j['weighing_date']),
      grossWeightKg: _toDouble(j['gross_weight_kg']),
      tareWeightKg: _toDouble(j['tare_weight_kg']),
      packagingNum: _toDouble(j['packaging_num']),
      packagingUnitWeightKg: _toDouble(j['packaging_unit_weight_kg']),
      netWeightKg: _toDouble(j['net_weight_kg']),
      deliveredKg: _toDouble(j['delivered_kg']),
      serverTotalWeightKg:
          j['total_weight_kg'] != null ? _toDouble(j['total_weight_kg']) : null,
      serverPackagingTareKg: j['packaging_tare_kg'] != null
          ? _toDouble(j['packaging_tare_kg'])
          : null,
      serverDifferenceKg:
          j['difference_kg'] != null ? _toDouble(j['difference_kg']) : null,
    );
  }

  static double _toDouble(dynamic v) =>
      v is num ? v.toDouble() : double.tryParse(v?.toString() ?? '') ?? 0.0;
}

final weighingSlipsDataSourceProvider = Provider<WeighingSlipsDataSource>((ref) {
  final dio = ref.watch(dioProvider);
  return switch (AppEnv.apiMode) {
    ApiMode.mock => MockWeighingSlipsDataSource(),
    ApiMode.legacy => LegacyWeighingSlipsDataSource(dio),
    ApiMode.spec => SpecWeighingSlipsDataSource(dio),
  };
});

