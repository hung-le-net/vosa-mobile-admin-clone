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

  /// Returns aggregate totals across all slips matching [filter], or `null` if unavailable.
  Future<({double totalNetWeightKg, double totalDifferenceKg})?>
      fetchSummaryTotals(WeighingSlipFilter filter);

  /// Returns all slips matching [filter] (for grouped list mode), or `null` if unsupported.
  Future<List<WeighingSlip>?> fetchAllSlips(WeighingSlipFilter filter);

  Future<WeighingSlip> fetchSlipDetail(int id);
}

class LegacyWeighingSlipsDataSource implements WeighingSlipsDataSource {
  LegacyWeighingSlipsDataSource(this._dio);

  final Dio _dio;

  static const int _summaryBatchSize = 100;
  static const int _maxSummaryPages = 1;
  static const int _summaryConcurrency = 2;

  @override
  Future<WeighingSlipsPageResult> fetchSlips({
    required int page,
    int limit = AppEnv.defaultPageSize,
    required WeighingSlipFilter filter,
  }) async {
    try {
      final res = await _dio.post<dynamic>(
        '/warehouse-weighing-slip/search',
        data: _buildSearchBody(page: page, limit: limit, filter: filter),
      );
      final parsed = ApiEnvelopeParser.parse<List<WeighingSlip>>(
        res.data,
        _parseSlipsPayload,
        currentPage: page,
        limit: limit,
      );

      final items = parsed.data;
      final totalPages = parsed.meta?.totalPages ?? 1;
      final serverSummary = _extractServerSummary(res.data);
      final pageSums = _sumSlips(items);

      return WeighingSlipsPageResult(
        items: items,
        page: parsed.meta?.page ?? page,
        totalItems: parsed.meta?.totalItems ?? items.length,
        totalPages: totalPages,
        totalNetWeightKg:
            serverSummary?.totalNetWeightKg ?? pageSums.totalNetWeightKg,
        totalDifferenceKg:
            serverSummary?.totalDifferenceKg ?? pageSums.totalDifferenceKg,
        hasAggregateTotals: serverSummary != null || totalPages <= 1,
      );
    } catch (e) {
      throw mapDioError(e);
    }
  }

  @override
  Future<({double totalNetWeightKg, double totalDifferenceKg})?>
      fetchSummaryTotals(WeighingSlipFilter filter) async {
    try {
      final firstRes = await _dio.post<dynamic>(
        '/warehouse-weighing-slip/search',
        data: _buildSearchBody(
          page: 1,
          limit: _summaryBatchSize,
          filter: filter,
        ),
      );
      final serverSummary = _extractServerSummary(firstRes.data);
      if (serverSummary != null) {
        return serverSummary;
      }
      final batched = await _fetchRemainingBatched(
        filter: filter,
        firstRes: firstRes,
      );
      return _sumSlips(batched.items);
    } catch (e) {
      throw mapDioError(e);
    }
  }

  @override
  Future<List<WeighingSlip>?> fetchAllSlips(WeighingSlipFilter filter) async {
    try {
      final firstRes = await _dio.post<dynamic>(
        '/warehouse-weighing-slip/search',
        data: _buildSearchBody(
          page: 1,
          limit: _summaryBatchSize,
          filter: filter,
        ),
      );
      final batched = await _fetchRemainingBatched(
        filter: filter,
        firstRes: firstRes,
      );
      return batched.items;
    } catch (e) {
      throw mapDioError(e);
    }
  }

  Future<({
    List<WeighingSlip> items,
    ({double totalNetWeightKg, double totalDifferenceKg})? serverSummary,
  })> _fetchRemainingBatched({
    required WeighingSlipFilter filter,
    required Response<dynamic> firstRes,
  }) async {
    final serverSummary = _extractServerSummary(firstRes.data);
    final firstParsed = ApiEnvelopeParser.parse<List<WeighingSlip>>(
      firstRes.data,
      _parseSlipsPayload,
      currentPage: 1,
      limit: _summaryBatchSize,
    );

    final allItems = <WeighingSlip>[...firstParsed.data];
    final totalPages = firstParsed.meta?.totalPages ?? 1;
    if (totalPages > 1) {
      final cappedPages =
          totalPages > _maxSummaryPages ? _maxSummaryPages : totalPages;
      for (var start = 2; start <= cappedPages; start += _summaryConcurrency) {
        final end = (start + _summaryConcurrency - 1) > cappedPages
            ? cappedPages
            : (start + _summaryConcurrency - 1);
        final responses = await Future.wait([
          for (var p = start; p <= end; p++)
            _dio.post<dynamic>(
              '/warehouse-weighing-slip/search',
              data: _buildSearchBody(
                page: p,
                limit: _summaryBatchSize,
                filter: filter,
              ),
            ),
        ]);
        for (var i = 0; i < responses.length; i++) {
          final parsedPage = ApiEnvelopeParser.parse<List<WeighingSlip>>(
            responses[i].data,
            _parseSlipsPayload,
            currentPage: start + i,
            limit: _summaryBatchSize,
          );
          allItems.addAll(parsedPage.data);
        }
      }
    }

    return (items: allItems, serverSummary: serverSummary);
  }

  static Map<String, dynamic> _buildSearchBody({
    required int page,
    required int limit,
    required WeighingSlipFilter filter,
  }) => <String, dynamic>{
    'pagination': {'page': page, 'per_page': limit},
    if (filter.slipNumber.trim().isNotEmpty)
      'slip_number': filter.slipNumber.trim(),
    if (filter.carPlate.trim().isNotEmpty) 'car_plate': filter.carPlate.trim(),
    if (filter.referenceKeyword.trim().isNotEmpty)
      'keyword': filter.referenceKeyword.trim(),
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

  static List<WeighingSlip> _parseSlipsPayload(dynamic payload) {
    final list = payload is List ? payload : const [];
    return list
        .whereType<Map>()
        .map((m) => _mapLegacySlip(Map<String, dynamic>.from(m)))
        .toList();
  }

  static ({double totalNetWeightKg, double totalDifferenceKg}) _sumSlips(
    List<WeighingSlip> items,
  ) {
    var net = 0.0;
    var diff = 0.0;
    for (final slip in items) {
      net += slip.netWeightKg;
      diff += slip.differenceKg;
    }
    return (totalNetWeightKg: net, totalDifferenceKg: diff);
  }

  static ({double totalNetWeightKg, double totalDifferenceKg})?
      _extractServerSummary(dynamic raw) {
    if (raw is! Map) return null;
    Map? summary;
    final dataWrap = raw['data'];
    if (dataWrap is Map && dataWrap['summary'] is Map) {
      summary = dataWrap['summary'] as Map;
    } else if (raw['meta'] is Map && (raw['meta'] as Map)['summary'] is Map) {
      summary = (raw['meta'] as Map)['summary'] as Map;
    } else if (raw['summary'] is Map) {
      summary = raw['summary'] as Map;
    }
    if (summary == null) return null;

    final rawNet =
        summary['total_net_weight_kg'] ?? summary['totalNetWeightKg'];
    final rawDiff =
        summary['total_difference_kg'] ?? summary['totalDifferenceKg'];
    if (rawNet == null && rawDiff == null) return null;
    return (
      totalNetWeightKg: _toDouble(rawNet),
      totalDifferenceKg: _toDouble(rawDiff),
    );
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

  static String? _cleanText(dynamic value) {
    final text = value?.toString().trim() ?? '';
    return text.isEmpty ? null : text;
  }

  static WeighingSlip mapLegacySlip(Map<String, dynamic> j) =>
      _mapLegacySlip(j);

  static WeighingSlip _mapLegacySlip(Map<String, dynamic> j) {
    final order =
        j['wTransportOrder'] is Map ? j['wTransportOrder'] as Map : null;
    final voyage =
        j['wVesselVoyage'] is Map ? j['wVesselVoyage'] as Map : null;
    final orderVoyage = order?['wVesselVoyage'] is Map
        ? order!['wVesselVoyage'] as Map
        : null;
    final vessel = order?['vessel'] is Map
        ? order!['vessel'] as Map
        : (voyage?['vessel'] is Map
            ? voyage!['vessel'] as Map
            : (j['vessel'] is Map
                ? j['vessel'] as Map
                : (orderVoyage?['vessel'] is Map
                    ? orderVoyage!['vessel'] as Map
                    : null)));
    final warehouse = j['warehouse'] is Map ? j['warehouse'] as Map : null;
    final ownerGood = j['ownerGood'] is Map
        ? j['ownerGood'] as Map
        : (order?['partner'] is Map ? order!['partner'] as Map : null);
    final partner = j['partner'] is Map ? j['partner'] as Map : null;
    final good = j['good'] is Map ? j['good'] as Map : null;
    final quality = j['goodQuality'] is Map ? j['goodQuality'] as Map : null;
    final weighing = j['wWeighing'] is Map ? j['wWeighing'] as Map : null;
    final barge = j['wBarge'] is Map ? j['wBarge'] as Map : null;

    return WeighingSlip(
      id: (j['id'] as num?)?.toInt() ?? 0,
      slipNumber: j['slip_number']?.toString() ?? '#${j['id']}',
      ro: _cleanText(j['ro']),
      bol: _cleanText(j['bol']),
      declarationNumber: _cleanText(order?['declaration_number']),
      orderCode: _cleanText(order?['order_code']),
      vesselName: _cleanText(vessel?['name']),
      voyageNo: _cleanText(voyage?['voyage_no']) ??
          _cleanText(order?['vessel_voyage_num']),
      bargeName: _cleanText(barge?['name']),
      weighingStationName: _cleanText(weighing?['name']),
      carPlate: _cleanText(j['car_plate']),
      moocNo: _cleanText(j['mooc_no']),
      sealNumber: _cleanText(j['seal_number']),
      driverName: _cleanText(j['driver_name']),
      warehouseName: _cleanText(warehouse?['name']),
      ownerGoodName:
          _cleanText(ownerGood?['company_name'] ?? ownerGood?['name']),
      partnerName: _cleanText(partner?['company_name'] ?? partner?['name']),
      goodName: _cleanText(good?['name']),
      goodQualityName: _cleanText(quality?['name']),
      direction: int.tryParse(
            j['good_direction']?.toString() ??
                order?['good_direction']?.toString() ??
                '',
          ) ??
          1,
      inputMode: _parseLegacyInputMode(j['input_mode']),
      dateIn: VosaFormatters.tryParseDate(j['date_in']),
      dateOut: VosaFormatters.tryParseDate(j['date_out']),
      weighingDate: VosaFormatters.tryParseDate(j['weighing_date']),
      inWeightKg: _toDouble(j['in_weight']),
      outWeightKg: _toDouble(j['out_weight']),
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

final weighingSlipsDataSourceProvider = Provider<WeighingSlipsDataSource>((ref) {
  final dio = ref.watch(dioProvider);
  return LegacyWeighingSlipsDataSource(dio);
});

