import 'dart:async';

import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../../../../core/config/app_env.dart';
import '../../../../../core/network/api_envelope.dart';
import '../../data/weighing_slips_datasource.dart';
import '../../domain/weighing_slip_models.dart';

class WeighingSlipsListState {
  const WeighingSlipsListState({
    this.items = const [],
    this.page = 1,
    this.pageSize = AppEnv.defaultPageSize,
    this.totalItems = 0,
    this.totalPages = 1,
    this.totalNetWeightKg = 0,
    this.totalDifferenceKg = 0,
    this.isSummaryLoading = false,
    this.isLoadingAllItems = false,
    this.hasLoadedAllItems = false,
    required this.filter,
    this.isGridView = true,
    this.showExtraPanels = true,
    this.isLoading = false,
    this.isLoadingMore = false,
    this.error,
  });

  final List<WeighingSlip> items;
  final int page;
  final int pageSize;
  final int totalItems;
  final int totalPages;
  final double totalNetWeightKg;
  final double totalDifferenceKg;
  final bool isSummaryLoading;
  final bool isLoadingAllItems;
  final bool hasLoadedAllItems;
  final WeighingSlipFilter filter;
  final bool isGridView;
  final bool showExtraPanels;
  final bool isLoading;
  final bool isLoadingMore;
  final String? error;

  bool get hasMore => !hasLoadedAllItems && page < totalPages;

  WeighingSlipsListState copyWith({
    List<WeighingSlip>? items,
    int? page,
    int? pageSize,
    int? totalItems,
    int? totalPages,
    double? totalNetWeightKg,
    double? totalDifferenceKg,
    bool? isSummaryLoading,
    bool? isLoadingAllItems,
    bool? hasLoadedAllItems,
    WeighingSlipFilter? filter,
    bool? isGridView,
    bool? showExtraPanels,
    bool? isLoading,
    bool? isLoadingMore,
    String? error,
    bool clearError = false,
  }) {
    return WeighingSlipsListState(
      items: items ?? this.items,
      page: page ?? this.page,
      pageSize: pageSize ?? this.pageSize,
      totalItems: totalItems ?? this.totalItems,
      totalPages: totalPages ?? this.totalPages,
      totalNetWeightKg: totalNetWeightKg ?? this.totalNetWeightKg,
      totalDifferenceKg: totalDifferenceKg ?? this.totalDifferenceKg,
      isSummaryLoading: isSummaryLoading ?? this.isSummaryLoading,
      isLoadingAllItems: isLoadingAllItems ?? this.isLoadingAllItems,
      hasLoadedAllItems: hasLoadedAllItems ?? this.hasLoadedAllItems,
      filter: filter ?? this.filter,
      isGridView: isGridView ?? this.isGridView,
      showExtraPanels: showExtraPanels ?? this.showExtraPanels,
      isLoading: isLoading ?? this.isLoading,
      isLoadingMore: isLoadingMore ?? this.isLoadingMore,
      error: clearError ? null : (error ?? this.error),
    );
  }
}

class WeighingSlipsNotifier extends Notifier<WeighingSlipsListState> {
  WeighingSlipFilter? _summaryFilter;
  bool _hasComputedSummary = false;
  bool _hasSeededFallback = false;
  WeighingSlipFilter? _inFlightSummaryFilter;
  WeighingSlipFilter? _inFlightAllListFilter;
  int _pageRequestSeq = 0;
  int _summaryRequestSeq = 0;
  int _allListRequestSeq = 0;

  @override
  WeighingSlipsListState build() {
    _summaryFilter = null;
    _hasComputedSummary = false;
    _hasSeededFallback = false;
    _inFlightSummaryFilter = null;
    _inFlightAllListFilter = null;
    _pageRequestSeq = 0;
    _summaryRequestSeq = 0;
    _allListRequestSeq = 0;
    Future.microtask(() => goToPage(1));
    return WeighingSlipsListState(
      filter: WeighingSlipFilter.initial(),
      isLoading: true,
      isSummaryLoading: true,
    );
  }

  void _invalidateSummaryCache() {
    _hasComputedSummary = false;
    _hasSeededFallback = false;
    _summaryFilter = null;
    _inFlightSummaryFilter = null;
    _summaryRequestSeq++;
    _invalidateAllListCache();
  }

  void _invalidateAllListCache() {
    _inFlightAllListFilter = null;
    _allListRequestSeq++;
  }

  Future<void> refresh() {
    _invalidateSummaryCache();
    return goToPage(state.page);
  }

  Future<void> goToPage(int targetPage) async {
    final safePage = targetPage < 1 ? 1 : targetPage;
    final reqFilter = state.filter;
    final pageSeq = ++_pageRequestSeq;
    final hasCachedSummary =
        _hasComputedSummary && _summaryFilter == reqFilter;
    final summaryInFlight = _inFlightSummaryFilter == reqFilter;

    state = state.copyWith(
      isLoading: true,
      isSummaryLoading: !hasCachedSummary,
      isLoadingAllItems: false,
      hasLoadedAllItems: false,
      clearError: true,
    );
    try {
      final res = await ref.read(weighingSlipsDataSourceProvider).fetchSlips(
            page: safePage,
            limit: state.pageSize,
            filter: reqFilter,
          );
      if (pageSeq != _pageRequestSeq || state.filter != reqFilter) return;

      final resProvidesAggregate =
          res.hasAggregateTotals || res.totalPages <= 1;
      final singlePageComplete = res.totalPages <= 1;

      if (resProvidesAggregate) {
        _summaryFilter = reqFilter;
        _hasComputedSummary = true;
        _hasSeededFallback = false;
        _inFlightSummaryFilter = null;
        _summaryRequestSeq++;
      }

      final shouldKeepExistingSummary =
          !resProvidesAggregate && hasCachedSummary;
      final needsSummary =
          !resProvidesAggregate && !hasCachedSummary && !summaryInFlight;
      final needsFullList = !state.isGridView && !singlePageComplete;

      state = state.copyWith(
        items: res.items,
        page: res.page,
        totalItems: res.totalItems,
        totalPages: res.totalPages,
        totalNetWeightKg: resProvidesAggregate
            ? res.totalNetWeightKg
            : state.totalNetWeightKg,
        totalDifferenceKg: resProvidesAggregate
            ? res.totalDifferenceKg
            : state.totalDifferenceKg,
        isLoading: false,
        isSummaryLoading: resProvidesAggregate
            ? false
            : (shouldKeepExistingSummary ? false : true),
        hasLoadedAllItems: singlePageComplete,
        isLoadingAllItems: needsFullList,
      );

      if (needsFullList) {
        unawaited(
          _loadAllForListView(
            filter: reqFilter,
            needsSummary: needsSummary,
            fallbackNetKg: res.totalNetWeightKg,
            fallbackDiffKg: res.totalDifferenceKg,
          ),
        );
      } else if (needsSummary) {
        unawaited(
          _loadSummaryTotals(
            filter: reqFilter,
            fallbackNetKg: res.totalNetWeightKg,
            fallbackDiffKg: res.totalDifferenceKg,
          ),
        );
      }
    } on ApiException catch (e) {
      if (pageSeq != _pageRequestSeq) return;
      state = state.copyWith(
        isLoading: false,
        isSummaryLoading: _inFlightSummaryFilter == reqFilter,
        isLoadingAllItems: false,
        error: e.message,
      );
    } catch (_) {
      if (pageSeq != _pageRequestSeq) return;
      state = state.copyWith(
        isLoading: false,
        isSummaryLoading: _inFlightSummaryFilter == reqFilter,
        isLoadingAllItems: false,
        error: 'Không thể tải danh sách phiếu cân.',
      );
    }
  }

  Future<void> _loadAllForListView({
    required WeighingSlipFilter filter,
    required bool needsSummary,
    required double fallbackNetKg,
    required double fallbackDiffKg,
  }) async {
    if (_inFlightAllListFilter == filter) return;
    final listSeq = ++_allListRequestSeq;
    _inFlightAllListFilter = filter;
    if (!state.isLoadingAllItems) {
      state = state.copyWith(isLoadingAllItems: true);
    }

    List<WeighingSlip>? allSlips;
    try {
      allSlips = await ref
          .read(weighingSlipsDataSourceProvider)
          .fetchAllSlips(filter);
    } catch (_) {
      allSlips = null;
    }

    if (listSeq != _allListRequestSeq ||
        state.filter != filter ||
        state.isGridView) {
      return;
    }
    _inFlightAllListFilter = null;

    if (allSlips != null && allSlips.isNotEmpty) {
      final hasAll = allSlips.length >= state.totalItems;
      var nextNet = state.totalNetWeightKg;
      var nextDiff = state.totalDifferenceKg;
      var stillNeedsSummary = needsSummary && _inFlightSummaryFilter != filter;

      if (stillNeedsSummary && hasAll) {
        var sumNet = 0.0;
        var sumDiff = 0.0;
        for (final s in allSlips) {
          sumNet += s.netWeightKg;
          sumDiff += s.differenceKg;
        }
        nextNet = sumNet;
        nextDiff = sumDiff;
        _summaryFilter = filter;
        _hasComputedSummary = true;
        _hasSeededFallback = false;
        stillNeedsSummary = false;
      }

      state = state.copyWith(
        items: allSlips,
        hasLoadedAllItems: true,
        isLoadingAllItems: false,
        totalNetWeightKg: nextNet,
        totalDifferenceKg: nextDiff,
        isSummaryLoading: stillNeedsSummary || !_hasComputedSummary,
      );

      if (stillNeedsSummary) {
        unawaited(
          _loadSummaryTotals(
            filter: filter,
            fallbackNetKg: fallbackNetKg,
            fallbackDiffKg: fallbackDiffKg,
          ),
        );
      }
      return;
    }

    state = state.copyWith(isLoadingAllItems: false);
    if (needsSummary &&
        !_hasComputedSummary &&
        _inFlightSummaryFilter != filter) {
      unawaited(
        _loadSummaryTotals(
          filter: filter,
          fallbackNetKg: fallbackNetKg,
          fallbackDiffKg: fallbackDiffKg,
        ),
      );
    }
  }

  Future<void> _loadSummaryTotals({
    required WeighingSlipFilter filter,
    required double fallbackNetKg,
    required double fallbackDiffKg,
  }) async {
    final summarySeq = ++_summaryRequestSeq;
    _inFlightSummaryFilter = filter;
    try {
      final totals = await ref
          .read(weighingSlipsDataSourceProvider)
          .fetchSummaryTotals(filter);
      if (summarySeq != _summaryRequestSeq || state.filter != filter) return;
      _inFlightSummaryFilter = null;
      _summaryFilter = filter;
      _hasComputedSummary = true;
      _hasSeededFallback = totals == null;
      state = state.copyWith(
        totalNetWeightKg: totals?.totalNetWeightKg ?? fallbackNetKg,
        totalDifferenceKg: totals?.totalDifferenceKg ?? fallbackDiffKg,
        isSummaryLoading: false,
      );
    } catch (_) {
      if (summarySeq != _summaryRequestSeq || state.filter != filter) return;
      _inFlightSummaryFilter = null;
      final shouldApplyFallback = !_hasComputedSummary && !_hasSeededFallback;
      if (shouldApplyFallback) {
        _hasSeededFallback = true;
      }
      state = state.copyWith(
        totalNetWeightKg:
            shouldApplyFallback ? fallbackNetKg : state.totalNetWeightKg,
        totalDifferenceKg:
            shouldApplyFallback ? fallbackDiffKg : state.totalDifferenceKg,
        isSummaryLoading: false,
      );
    }
  }

  Future<void> setPageSize(int newSize) async {
    state = state.copyWith(pageSize: newSize);
    await goToPage(1);
  }

  void toggleViewMode() {
    final nextGrid = !state.isGridView;
    _invalidateAllListCache();
    state = state.copyWith(isGridView: nextGrid);

    if (nextGrid) {
      if (state.hasLoadedAllItems ||
          state.page != 1 ||
          state.items.length > state.pageSize) {
        unawaited(goToPage(1));
      }
      return;
    }

    if (state.page > 1) {
      unawaited(goToPage(1));
    } else if (!state.hasLoadedAllItems && state.totalPages > 1) {
      final hasCachedSummary =
          _hasComputedSummary && _summaryFilter == state.filter;
      unawaited(
        _loadAllForListView(
          filter: state.filter,
          needsSummary: !hasCachedSummary,
          fallbackNetKg: state.totalNetWeightKg,
          fallbackDiffKg: state.totalDifferenceKg,
        ),
      );
    }
  }

  void toggleExtraPanels() {
    state = state.copyWith(showExtraPanels: !state.showExtraPanels);
  }

  Future<void> loadMore() async {
    if (state.isLoading ||
        state.isLoadingMore ||
        state.isLoadingAllItems ||
        !state.hasMore) {
      return;
    }
    final reqFilter = state.filter;
    state = state.copyWith(isLoadingMore: true);
    try {
      final res = await ref.read(weighingSlipsDataSourceProvider).fetchSlips(
            page: state.page + 1,
            limit: state.pageSize,
            filter: reqFilter,
          );
      if (state.filter != reqFilter) return;
      final combined = [...state.items, ...res.items];
      final resProvidesAggregate =
          res.hasAggregateTotals || res.totalPages <= 1;
      if (resProvidesAggregate) {
        _summaryFilter = reqFilter;
        _hasComputedSummary = true;
        _hasSeededFallback = false;
      }
      state = state.copyWith(
        items: combined,
        page: res.page,
        totalItems: res.totalItems,
        totalPages: res.totalPages,
        hasLoadedAllItems: res.page >= res.totalPages,
        totalNetWeightKg: resProvidesAggregate
            ? res.totalNetWeightKg
            : state.totalNetWeightKg,
        totalDifferenceKg: resProvidesAggregate
            ? res.totalDifferenceKg
            : state.totalDifferenceKg,
        isLoadingMore: false,
      );
    } catch (_) {
      state = state.copyWith(isLoadingMore: false);
    }
  }

  Future<void> updateFilter(WeighingSlipFilter filter) async {
    _invalidateSummaryCache();
    state = state.copyWith(filter: filter);
    await goToPage(1);
  }

  Future<void> resetFilter() async {
    _invalidateSummaryCache();
    state = state.copyWith(filter: WeighingSlipFilter.initial());
    await goToPage(1);
  }
}

final weighingSlipsProvider =
    NotifierProvider<WeighingSlipsNotifier, WeighingSlipsListState>(
  WeighingSlipsNotifier.new,
);
