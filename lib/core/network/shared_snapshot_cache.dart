import 'package:dio/dio.dart';

import '../utils/formatters.dart';

/// Single-flight + short-TTL snapshot cache scoped per [Dio] instance.
///
/// Prevents duplicate concurrent backend queries during login/dashboard startup
/// (e.g. Dashboard and InAppNotificationController simultaneously fetching
/// `/warehouse-report/warehouse-status` and `/w-transport-order/search`) and
/// avoids re-querying period-invariant endpoints when switching chart periods.
class SharedSnapshotCache {
  SharedSnapshotCache._();

  static final Expando<SharedSnapshotCache> _byDio =
      Expando<SharedSnapshotCache>('SharedSnapshotCache');

  static const Duration _defaultTtl = Duration(seconds: 15);

  static SharedSnapshotCache forDio(Dio dio) {
    return _byDio[dio] ??= SharedSnapshotCache._();
  }

  static void invalidateForDio(Dio dio) {
    _byDio[dio]?.invalidateAll();
  }

  final Map<String, _CacheEntry> _entries = {};
  final Map<String, Future<dynamic>> _inFlight = {};

  void invalidateAll() {
    _entries.clear();
  }

  Future<Response<dynamic>> getOrFetch(
    String key,
    Future<Response<dynamic>> Function() fetcher, {
    Duration ttl = _defaultTtl,
  }) {
    final now = DateTime.now();
    final cached = _entries[key];
    if (cached != null && now.difference(cached.fetchedAt) < ttl) {
      return Future.value(cached.response);
    }
    final existing = _inFlight[key];
    if (existing != null) {
      return existing.then((v) => v as Response<dynamic>);
    }

    final future = fetcher().then((res) {
      _entries[key] = _CacheEntry(res, DateTime.now());
      _inFlight.remove(key);
      return res;
    }, onError: (Object err, StackTrace st) {
      _inFlight.remove(key);
      throw err;
    });
    _inFlight[key] = future;
    return future;
  }

  Future<Response<dynamic>> fetchWarehouseSummary(Dio dio) => getOrFetch(
        'warehouse_dashboard',
        () => dio.get<dynamic>('/warehouse-dashboard'),
      );

  Future<Response<dynamic>> fetchActivePlans(Dio dio) => getOrFetch(
        'active_plans_state_1',
        () => dio.post<dynamic>(
          '/w-transport-order/search',
          data: {
            'state': 1,
            'pagination': {'page': 1, 'per_page': 20},
          },
        ),
      );

  Future<Response<dynamic>> fetchWarehouseStatus7d(Dio dio) => getOrFetch(
        'warehouse_status_7d',
        () {
          final now = DateTime.now();
          return dio.post<dynamic>(
            '/warehouse-report/warehouse-status',
            data: {
              'time_range': [
                VosaFormatters.formatApiMinute(
                  now.subtract(const Duration(days: 7)),
                ),
                VosaFormatters.formatApiMinute(now),
              ],
            },
          );
        },
        ttl: const Duration(seconds: 90),
      );
}

class _CacheEntry {
  const _CacheEntry(this.response, this.fetchedAt);

  final Response<dynamic> response;
  final DateTime fetchedAt;
}

