import 'dart:convert';
import 'dart:typed_data';

import 'package:dio/dio.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:vosa_admin/core/utils/formatters.dart';
import 'package:vosa_admin/features/dashboard/data/dashboard_datasource.dart';
import 'package:vosa_admin/features/dashboard/domain/dashboard_models.dart';

class _DashboardFakeAdapter implements HttpClientAdapter {
  _DashboardFakeAdapter(this.slipsPayload);

  final List<Map<String, dynamic>> Function() slipsPayload;

  @override
  Future<ResponseBody> fetch(
    RequestOptions options,
    Stream<Uint8List>? requestStream,
    Future<void>? cancelFuture,
  ) async {
    final path = options.path;
    final dynamic body;

    if (path == '/warehouse-dashboard') {
      body = {
        'result': true,
        'data': {
          'message': {
            'numberOfImportTransportOrder': 1,
            'numberOfExportTransportOrder': 1,
            'totalImportedNetWeight': 50000,
            'totalExportedNetWeight': 30000,
            'totalWeightImport': 100000,
            'totalWeightExport': 80000,
          },
        },
      };
    } else if (path == '/w-transport-order/search') {
      body = {
        'result': true,
        'data': {
          'message': <dynamic>[],
        },
      };
    } else if (path == '/warehouse-weighing-slip/search') {
      final list = slipsPayload();
      body = {
        'result': true,
        'data': {
          'message': list,
          'pagination': {
            'current_page': 1,
            'per_page': 200,
            'total': list.length,
            'last_page': 1,
          },
        },
      };
    } else if (path == '/warehouse-report/warehouse-status') {
      body = {
        'result': true,
        'data': {
          'message': {'tableDataBody': <dynamic>[]},
        },
      };
    } else {
      body = {
        'result': true,
        'data': {'message': <String, dynamic>{}},
      };
    }

    return ResponseBody.fromString(
      jsonEncode(body),
      200,
      headers: {
        Headers.contentTypeHeader: ['application/json'],
      },
    );
  }

  @override
  void close({bool force = false}) {}
}

void main() {
  group('LegacyDashboardDataSource volumeSeries', () {
    test('returns empty series for Today, 7 daily points for Last 7 Days, and MTD points for This Month', () async {
      final now = DateTime.now();
      final today = DateTime(now.year, now.month, now.day, 10, 0);
      final twoDaysAgo = today.subtract(const Duration(days: 2));
      final monthStart = DateTime(now.year, now.month, 1, 9, 30);

      final slips = <Map<String, dynamic>>[
        {
          'id': 1,
          'weighing_date': VosaFormatters.formatApiMinute(today),
          'netweight': 42000,
          'wTransportOrder': {'good_direction': '1'},
        },
        {
          'id': 2,
          'weighing_date': VosaFormatters.formatApiMinute(today),
          'netweight': 18500,
          'wTransportOrder': {'good_direction': '2'},
        },
        {
          'id': 3,
          'weighing_date': VosaFormatters.formatApiMinute(twoDaysAgo),
          'netweight': 15000,
          'wTransportOrder': {'good_direction': '1'},
        },
        {
          'id': 4,
          'weighing_date': VosaFormatters.formatApiMinute(monthStart),
          'netweight': 25000,
          'wTransportOrder': {'good_direction': '2'},
        },
      ];

      final dio = Dio(BaseOptions(baseUrl: 'https://example.com/api'));
      dio.httpClientAdapter = _DashboardFakeAdapter(() => slips);
      final ds = LegacyDashboardDataSource(dio);

      final todayData = await ds.fetchDashboard(DashboardPeriod.today);
      expect(todayData.volumeSeries, isEmpty);

      final sevenDaysData = await ds.fetchDashboard(DashboardPeriod.last7Days);
      expect(sevenDaysData.volumeSeries, hasLength(7));
      final todayBucket = sevenDaysData.volumeSeries.last;
      expect(todayBucket.importKg, 42000);
      expect(todayBucket.exportKg, 18500);
      expect(todayBucket.importTons, 42.0);
      expect(todayBucket.exportTons, 18.5);

      final twoDaysAgoBucket = sevenDaysData.volumeSeries[4];
      expect(twoDaysAgoBucket.importKg, 15000);
      expect(twoDaysAgoBucket.exportKg, 0);

      final monthData = await ds.fetchDashboard(DashboardPeriod.thisMonth);
      final expectedMonthDays = now.day;
      expect(monthData.volumeSeries, hasLength(expectedMonthDays));
      expect(monthData.volumeSeries.first.date.day, 1);
      expect(monthData.volumeSeries.first.exportKg, greaterThanOrEqualTo(25000));
    });
  });
}

