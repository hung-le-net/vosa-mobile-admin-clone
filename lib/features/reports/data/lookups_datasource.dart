import 'package:dio/dio.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../../core/config/app_env.dart';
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

class MockLookupsDataSource implements LookupsDataSource {
  @override
  Future<ReportLookups> fetchAllLookups() async {
    return const ReportLookups(
      warehouses: [
        LookupOption(id: 1, name: 'Kho Cái Lân 1'),
        LookupOption(id: 2, name: 'Kho Cái Lân 2'),
        LookupOption(id: 3, name: 'Kho Cái Lân 3'),
        LookupOption(id: 4, name: 'Kho Bãi Cháy'),
      ],
      vessels: [
        LookupOption(id: 1, name: 'MV PACIFIC HARMONY'),
        LookupOption(id: 2, name: 'MV OCEAN STAR'),
        LookupOption(id: 3, name: 'MV GOLDEN DRAGON'),
      ],
      voyages: [
        LookupOption(id: 11, name: 'V.2611A'),
        LookupOption(id: 12, name: 'V.2611B'),
        LookupOption(id: 13, name: 'V.2611C'),
      ],
      partners: [
        LookupOption(id: 21, name: 'Công ty CP Thức ăn Chăn nuôi C.P.'),
        LookupOption(id: 22, name: 'Tập đoàn Hòa Phát'),
        LookupOption(id: 23, name: 'Công ty TNHH Cargill VN'),
        LookupOption(id: 24, name: 'Công ty CP Dabaco'),
      ],
      goods: [
        LookupOption(id: 31, name: 'Ngô hạt Nam Mỹ'),
        LookupOption(id: 32, name: 'Khô đậu tương Argentina'),
        LookupOption(id: 33, name: 'Lúa mì Úc'),
        LookupOption(id: 34, name: 'Bã sắn lát'),
        LookupOption(id: 35, name: 'Than cám 4A'),
        LookupOption(id: 36, name: 'Phân bón Ure'),
      ],
      plans: [
        LookupOption(id: 101, name: 'LGN-2026-1108'),
        LookupOption(id: 102, name: 'LGN-2026-1112'),
        LookupOption(id: 103, name: 'LGN-2026-1115'),
        LookupOption(id: 104, name: 'LGN-2026-1118'),
      ],
    );
  }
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
      _fetchList('/partner/search', nameKey: 'company_name', fallbackKey: 'name'),
      _fetchList('/good/search', nameKey: 'name'),
      _fetchList('/w-transport-order/search', nameKey: 'order_code'),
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

  Future<List<LookupOption>> _fetchList(
    String path, {
    required String nameKey,
    String? fallbackKey,
  }) async {
    try {
      final res = await _dio.post<dynamic>(
        path,
        data: {
          'pagination': {'page': 1, 'per_page': 100},
        },
      );
      return ApiEnvelopeParser.parse<List<LookupOption>>(res.data, (payload) {
        final list = payload is List ? payload : const [];
        return list.whereType<Map>().map((m) {
          final name = m[nameKey]?.toString() ??
              (fallbackKey != null ? m[fallbackKey]?.toString() : null) ??
              '#${m['id']}';
          return LookupOption(
            id: (m['id'] as num?)?.toInt() ?? 0,
            name: name,
          );
        }).toList();
      }).data;
    } catch (_) {
      return const [];
    }
  }
}

final lookupsDataSourceProvider = Provider<LookupsDataSource>((ref) {
  final dio = ref.watch(dioProvider);
  if (AppEnv.apiMode == ApiMode.legacy) {
    return LegacyLookupsDataSource(dio);
  }
  return MockLookupsDataSource();
});

final reportLookupsProvider = FutureProvider<ReportLookups>((ref) {
  return ref.watch(lookupsDataSourceProvider).fetchAllLookups();
});

