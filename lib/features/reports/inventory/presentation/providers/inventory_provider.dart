import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../data/inventory_datasource.dart';
import '../../domain/inventory_models.dart';

class InventoryFilterNotifier extends Notifier<InventoryFilter> {
  @override
  InventoryFilter build() => InventoryFilter.initial();

  void update(InventoryFilter next) => state = next;

  void reset() => state = InventoryFilter.initial();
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

final inventoryReportProvider = FutureProvider<InventoryReportData>((ref) {
  final filter = ref.watch(inventoryFilterProvider);
  return ref.watch(inventoryDataSourceProvider).fetchInventoryReport(filter);
});

