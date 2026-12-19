import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../../../../core/config/app_env.dart';
import '../../data/inventory_datasource.dart';
import '../../domain/inventory_models.dart';

class InventoryFilterNotifier extends Notifier<InventoryFilter> {
  @override
  InventoryFilter build() => InventoryFilter.initial();

  void update(InventoryFilter next) {
    state = next;
    ref.read(inventoryViewProvider.notifier).setPage(1);
  }

  void reset() {
    state = InventoryFilter.initial();
    ref.read(inventoryViewProvider.notifier).setPage(1);
  }
}

final inventoryFilterProvider =
    NotifierProvider<InventoryFilterNotifier, InventoryFilter>(
  InventoryFilterNotifier.new,
);

class InventoryChartGroupNotifier extends Notifier<InventoryChartGroupBy> {
  @override
  InventoryChartGroupBy build() => InventoryChartGroupBy.warehouse;

  void select(InventoryChartGroupBy group) => state = group;
}

final inventoryChartGroupProvider =
    NotifierProvider<InventoryChartGroupNotifier, InventoryChartGroupBy>(
  InventoryChartGroupNotifier.new,
);

class InventoryViewState {
  const InventoryViewState({
    this.currentPage = 1,
    this.pageSize = AppEnv.defaultPageSize,
    this.isGridView = true,
    this.showExtraPanels = true,
  });

  final int currentPage;
  final int pageSize;
  final bool isGridView;
  final bool showExtraPanels;

  InventoryViewState copyWith({
    int? currentPage,
    int? pageSize,
    bool? isGridView,
    bool? showExtraPanels,
  }) {
    return InventoryViewState(
      currentPage: currentPage ?? this.currentPage,
      pageSize: pageSize ?? this.pageSize,
      isGridView: isGridView ?? this.isGridView,
      showExtraPanels: showExtraPanels ?? this.showExtraPanels,
    );
  }
}

class InventoryViewNotifier extends Notifier<InventoryViewState> {
  @override
  InventoryViewState build() => const InventoryViewState();

  void setPage(int page) =>
      state = state.copyWith(currentPage: page < 1 ? 1 : page);

  void setPageSize(int size) =>
      state = state.copyWith(pageSize: size, currentPage: 1);

  void toggleGridView() =>
      state = state.copyWith(isGridView: !state.isGridView);

  void toggleExtraPanels() =>
      state = state.copyWith(showExtraPanels: !state.showExtraPanels);
}

final inventoryViewProvider =
    NotifierProvider<InventoryViewNotifier, InventoryViewState>(
  InventoryViewNotifier.new,
);

final inventoryRawReportProvider =
    FutureProvider.family<InventoryReportData, InventoryServerQuery>(
        (ref, query) {
  return ref
      .watch(inventoryDataSourceProvider)
      .fetchInventoryReport(query.toInventoryFilter());
});

final inventoryReportProvider = Provider<AsyncValue<InventoryReportData>>((ref) {
  final filter = ref.watch(inventoryFilterProvider);
  final rawAsync = ref.watch(
    inventoryRawReportProvider(InventoryServerQuery.fromFilter(filter)),
  );
  return rawAsync.whenData((raw) => raw.applyClientFilter(filter));
});
