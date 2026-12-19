import 'dart:convert';
import 'dart:typed_data';

import 'package:dio/dio.dart';
import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:vosa_admin/core/l10n/app_strings.dart';
import 'package:vosa_admin/core/settings/app_settings_provider.dart';
import 'package:vosa_admin/core/widgets/orientation_toggle_button.dart';
import 'package:vosa_admin/core/widgets/pagination_bar.dart';
import 'package:vosa_admin/features/reports/weighing_slips/data/weighing_slips_datasource.dart';
import 'package:vosa_admin/features/reports/weighing_slips/domain/weighing_slip_models.dart';

class _SlipsFakeAdapter implements HttpClientAdapter {
  RequestOptions? lastOptions;

  @override
  Future<ResponseBody> fetch(
    RequestOptions options,
    Stream<Uint8List>? requestStream,
    Future<void>? cancelFuture,
  ) async {
    lastOptions = options;
    final payload = {
      'result': true,
      'data': {
        'message': [
          {
            'id': 10,
            'slip_number': 'PC-2026-001',
            'car_plate': '14C-123.45',
            'mooc_no': '14R-009.99',
            'in_weight': 42000,
            'out_weight': 15000,
            'netweight': 27000,
            'packaging_num': 500,
            'packaging_weight': 1.0,
            'wTransportOrder': {'order_code': 'LGN-01', 'good_direction': '1'},
            'good': {'name': 'Bột đá'},
          },
        ],
        'pagination': {
          'current_page': 2,
          'per_page': 50,
          'total': 75,
          'total_pages': 2,
        },
      },
    };
    return ResponseBody.fromString(
      jsonEncode(payload),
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
  testWidgets('PaginationBar navigates pages and shows fixed 20 rows label', (tester) async {
    int? changedPage;

    await tester.pumpWidget(
      MaterialApp(
        home: Scaffold(
          body: PaginationBar(
            currentPage: 2,
            totalPages: 4,
            totalItems: 75,
            pageSize: 20,
            strings: AppStrings.of(AppLanguage.vi),
            onPageChanged: (p) => changedPage = p,
            onPageSizeChanged: (_) {},
          ),
        ),
      ),
    );

    expect(find.text('Tổng: 75 • 20 dòng'), findsOneWidget);
    expect(find.text('Trang 2/4'), findsOneWidget);

    await tester.tap(find.byKey(const ValueKey('pagination_next')));
    expect(changedPage, 3);

    await tester.tap(find.byKey(const ValueKey('pagination_prev')));
    expect(changedPage, 1);

    await tester.tap(find.byKey(const ValueKey('pagination_last')));
    expect(changedPage, 4);
  });

  testWidgets('OrientationToggleButton toggles landscape state', (tester) async {
    TestWidgetsFlutterBinding.ensureInitialized();

    late ProviderContainer container;
    await tester.pumpWidget(
      ProviderScope(
        child: Consumer(
          builder: (context, ref, _) {
            container = ProviderScope.containerOf(context);
            return MaterialApp(
              home: Scaffold(
                appBar: AppBar(leading: const OrientationToggleButton()),
              ),
            );
          },
        ),
      ),
    );

    expect(container.read(orientationProvider), isFalse);
    await tester.tap(find.byKey(const ValueKey('orientation_toggle_btn')));
    await tester.pump();
    expect(container.read(orientationProvider), isTrue);
  });

  test('LegacyWeighingSlipsDataSource sends extended search fields and maps vehicle + in/out weights', () async {
    final dio = Dio(BaseOptions(baseUrl: 'https://example.com/api'));
    final adapter = _SlipsFakeAdapter();
    dio.httpClientAdapter = adapter;

    final ds = LegacyWeighingSlipsDataSource(dio);
    final filter = WeighingSlipFilter(
      slipNumber: 'PC-2026',
      carPlate: '14C-123',
      referenceKeyword: 'RO-99 / TK-88 / V.2611',
      startDate: DateTime(2026, 11, 1),
      endDate: DateTime(2026, 11, 30),
    );

    final res = await ds.fetchSlips(page: 2, limit: 50, filter: filter);
    final sent = adapter.lastOptions?.data as Map<String, dynamic>;
    expect(sent['car_plate'], '14C-123');
    expect(sent['keyword'], 'RO-99 / TK-88 / V.2611');
    expect(sent.containsKey('ro'), isFalse);
    expect(sent.containsKey('declaration_number'), isFalse);
    expect(sent.containsKey('vessel_voyage_num'), isFalse);
    expect(sent['pagination'], {'page': 2, 'per_page': 50});

    expect(res.totalItems, 75);
    expect(res.totalPages, 2);
    expect(res.hasAggregateTotals, isFalse);
    expect(res.items.single.vehicleDisplay, '14C-123.45 / 14R-009.99');
    expect(res.items.single.inWeightKg, 42000);
    expect(res.items.single.outWeightKg, 15000);
  });

  test('LegacyWeighingSlipsDataSource uses server summary when provided and aggregates multi-page totals otherwise', () async {
    final dio = Dio(BaseOptions(baseUrl: 'https://example.com/api'));

    // 1. Server returns explicit summary across all pages
    dio.httpClientAdapter = _SummaryFakeAdapter(includeSummary: true);
    final dsWithSummary = LegacyWeighingSlipsDataSource(dio);
    final filter = WeighingSlipFilter(
      startDate: DateTime(2026, 11, 1),
      endDate: DateTime(2026, 11, 30),
    );
    final summaryRes = await dsWithSummary.fetchSlips(
      page: 2,
      limit: 20,
      filter: filter,
    );
    expect(summaryRes.hasAggregateTotals, isTrue);
    expect(summaryRes.totalNetWeightKg, 575157);
    expect(summaryRes.totalDifferenceKg, 260396.74);

    // 2. Fallback: server omits summary and splits matching rows across 2 batches
    final fallbackAdapter = _SummaryFakeAdapter(includeSummary: false);
    dio.httpClientAdapter = fallbackAdapter;
    final dsFallback = LegacyWeighingSlipsDataSource(dio);
    final totals = await dsFallback.fetchSummaryTotals(filter);
    expect(totals, isNotNull);
    expect(totals!.totalNetWeightKg, 575157);
    expect(totals.totalDifferenceKg, closeTo(260396.74, 0.01));
    expect(fallbackAdapter.requestedPages, [1, 2]);

    // 3. fetchAllSlips gathers all multi-page items for grouped list view
    fallbackAdapter.requestedPages.clear();
    final allSlips = await dsFallback.fetchAllSlips(filter);
    expect(allSlips, isNotNull);
    expect(allSlips!.map((s) => s.slipNumber).toList(), ['PC-1', 'PC-2']);
    expect(fallbackAdapter.requestedPages, [1, 2]);
  });
}

class _SummaryFakeAdapter implements HttpClientAdapter {
  _SummaryFakeAdapter({required this.includeSummary});

  final bool includeSummary;
  final List<int> requestedPages = [];

  @override
  Future<ResponseBody> fetch(
    RequestOptions options,
    Stream<Uint8List>? requestStream,
    Future<void>? cancelFuture,
  ) async {
    final data = options.data as Map<String, dynamic>;
    final pagination = data['pagination'] as Map<String, dynamic>;
    final page = (pagination['page'] as num).toInt();
    requestedPages.add(page);

    final Map<String, dynamic> dataWrap;
    if (includeSummary) {
      dataWrap = {
        'message': [
          {
            'id': 21,
            'slip_number': 'PC-21',
            'netweight': 1000,
            'delivered': 900,
          },
        ],
        'pagination': {'page': page, 'per_page': 20, 'total': 41, 'total_pages': 3},
        'summary': {
          'total_net_weight_kg': 575157,
          'total_difference_kg': 260396.74,
        },
      };
    } else if (page == 1) {
      dataWrap = {
        'message': [
          {
            'id': 1,
            'slip_number': 'PC-1',
            'netweight': 360157,
            'delivered': 110260.26,
          },
        ],
        'pagination': {'page': 1, 'per_page': 200, 'total': 202, 'total_pages': 2},
      };
    } else {
      dataWrap = {
        'message': [
          {
            'id': 2,
            'slip_number': 'PC-2',
            'netweight': 215000,
            'delivered': 204500,
          },
        ],
        'pagination': {'page': 2, 'per_page': 200, 'total': 202, 'total_pages': 2},
      };
    }

    return ResponseBody.fromString(
      jsonEncode({'result': true, 'data': dataWrap}),
      200,
      headers: {
        Headers.contentTypeHeader: ['application/json'],
      },
    );
  }

  @override
  void close({bool force = false}) {}
}
