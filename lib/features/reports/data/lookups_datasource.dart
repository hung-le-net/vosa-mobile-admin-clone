import 'package:dio/dio.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../../core/network/api_envelope.dart';
import '../../../core/network/dio_client.dart';

class LookupOption {
  const LookupOption({required this.id, required this.name, this.extra});

  final int id;
  final String name;
  final String? extra;

  @override
  bool operator ==(Object other) =>
      identical(this, other) || other is LookupOption && other.id == id;

  @override
  int get hashCode => id.hashCode;
}

class ReportLookups {
  const ReportLookups({
    required this.warehouses,
    required this.vessels,
    required this.voyages,
    required this.partners,
    required this.goods,
    required this.plans,
  });

  final List<LookupOption> warehouses;
  final List<LookupOption> vessels;
  final List<LookupOption> voyages;
  final List<LookupOption> partners;
  final List<LookupOption> goods;
  final List<LookupOption> plans;
}

abstract class LookupsDataSource {
  Future<ReportLookups> fetchAllLookups();
}

class LegacyLookupsDataSource implements LookupsDataSource {
  LegacyLookupsDataSource(this._dio);

  final Dio _dio;

  @override
  Future<ReportLookups> fetchAllLookups() async {
    final results = await Future.wait([
      _fetchList('/warehouse/search', nameKey: 'name'),
      _fetchList('/vessel/search', nameKey: 'name'),
      _fetchList('/w-vessel-voyage/search', nameKey: 'voyage_no'),
      _fetchList(
        '/partner/search',
        nameKey: 'company_name',
        fallbackKey: 'name',
      ),
      _fetchList('/good/search', nameKey: 'name'),
      _fetchPlans(),
    ]);
    return ReportLookups(
      warehouses: results[0],
      vessels: results[1],
      voyages: results[2],
      partners: results[3],
      goods: results[4],
      plans: results[5],
    );
  }

  static String? _cleanText(dynamic value) {
    final s = value?.toString().trim() ?? '';
    return s.isEmpty ? null : s;
  }

  Future<List<LookupOption>> _fetchPlans() async {
    final results = await Future.wait([
      _fetchList(
        '/w-transport-order/search',
        nameKey: 'order_code',
        fallbackKey: 'reference_code',
      ),
      _fetchPlanOptionsFallback(),
    ]);

    final byId = <int, LookupOption>{};
    for (final option in results[1]) {
      if (option.id > 0) byId[option.id] = option;
    }
    for (final option in results[0]) {
      if (option.id > 0) byId[option.id] = option;
    }

    final merged = byId.values.toList()
      ..sort((a, b) => b.id.compareTo(a.id));
    return merged;
  }

  Future<List<LookupOption>> _fetchPlanOptionsFallback() async {
    try {
      final res = await _dio.post<dynamic>(
        '/warehouse-report/w-transport-order-options',
        data: const <String, dynamic>{},
      );
      final parsed = ApiEnvelopeParser.parse<List<LookupOption>>(res.data, (
        payload,
      ) {
        final list = payload is List ? payload : const [];
        return list.whereType<Map>().map((m) {
          final id = ((m['value'] ?? m['id']) as num?)?.toInt() ?? 0;
          final rawLabel = _cleanText(m['label']) ?? '';
          final orderCode = rawLabel.contains(' | ')
              ? rawLabel.split(' | ').first.trim()
              : rawLabel;
          return LookupOption(
            id: id,
            name: orderCode.isNotEmpty ? orderCode : '#$id',
          );
        }).where((o) => o.id > 0).toList();
      });
      if (parsed.data.isNotEmpty) return parsed.data;
    } catch (_) {
      // Fallback to /w-transport-order/list-as-options below.
    }

    try {
      final res = await _dio.post<dynamic>(
        '/w-transport-order/list-as-options',
        data: const <String, dynamic>{},
      );
      return ApiEnvelopeParser.parse<List<LookupOption>>(res.data, (payload) {
        final list = payload is List ? payload : const [];
        return list.whereType<Map>().map((m) {
          final id = ((m['value'] ?? m['id']) as num?)?.toInt() ?? 0;
          final label = _cleanText(m['label']) ?? '#$id';
          return LookupOption(id: id, name: label);
        }).where((o) => o.id > 0).toList();
      }).data;
    } catch (_) {
      return const [];
    }
  }

  Future<List<LookupOption>> _fetchList(
    String path, {
    required String nameKey,
    String? fallbackKey,
  }) async {
    const perPage = 100;
    const maxPages = 1;
    final byId = <int, LookupOption>{};

    List<LookupOption> mapPayload(dynamic payload) {
      final list = payload is List ? payload : const [];
      return list.whereType<Map>().map((m) {
        final id = (m['id'] as num?)?.toInt() ?? 0;
        final name = _cleanText(m[nameKey]) ??
            (fallbackKey != null ? _cleanText(m[fallbackKey]) : null) ??
            '#$id';
        return LookupOption(id: id, name: name);
      }).toList();
    }

    try {
      final firstRes = await _dio.post<dynamic>(
        path,
        data: {
          'pagination': {'page': 1, 'per_page': perPage},
        },
      );
      final firstParsed = ApiEnvelopeParser.parse<List<LookupOption>>(
        firstRes.data,
        mapPayload,
        currentPage: 1,
        limit: perPage,
      );
      for (final opt in firstParsed.data) {
        byId.putIfAbsent(opt.id, () => opt);
      }

      final totalPages = (firstParsed.meta?.totalPages ?? 1).clamp(1, maxPages);
      if (totalPages > 1) {
        final extraResponses = await Future.wait(
          List.generate(
            totalPages - 1,
            (i) => _dio
                .post<dynamic>(
                  path,
                  data: {
                    'pagination': {'page': i + 2, 'per_page': perPage},
                  },
                )
                .then<ApiResult<List<LookupOption>>?>((res) {
                  return ApiEnvelopeParser.parse<List<LookupOption>>(
                    res.data,
                    mapPayload,
                    currentPage: i + 2,
                    limit: perPage,
                  );
                })
                .catchError((_) => null),
          ),
        );
        for (final pageRes in extraResponses) {
          if (pageRes == null) continue;
          for (final opt in pageRes.data) {
            byId.putIfAbsent(opt.id, () => opt);
          }
        }
      }

      return byId.values.toList();
    } catch (_) {
      return byId.values.toList();
    }
  }
}

final lookupsDataSourceProvider = Provider<LookupsDataSource>((ref) {
  final dio = ref.watch(dioProvider);
  return LegacyLookupsDataSource(dio);
});

final reportLookupsProvider = FutureProvider<ReportLookups>((ref) {
  ref.keepAlive();
  return ref.watch(lookupsDataSourceProvider).fetchAllLookups();
});

