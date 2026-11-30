import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../data/dashboard_datasource.dart';
import '../../domain/dashboard_models.dart';

class DashboardPeriodNotifier extends Notifier<DashboardPeriod> {
  @override
  DashboardPeriod build() => DashboardPeriod.today;

  void select(DashboardPeriod period) => state = period;
}

final dashboardPeriodProvider =
    NotifierProvider<DashboardPeriodNotifier, DashboardPeriod>(
  DashboardPeriodNotifier.new,
);

final dashboardDataProvider = FutureProvider<DashboardData>((ref) {
  final period = ref.watch(dashboardPeriodProvider);
  return ref.watch(dashboardDataSourceProvider).fetchDashboard(period);
});

