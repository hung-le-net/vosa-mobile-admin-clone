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

/// Caches dashboard data independently per [DashboardPeriod] so switching
/// between Today / Last 7 Days / This Month does not re-fetch or re-render
/// the entire screen on repeat visits.
final dashboardDataByPeriodProvider =
    FutureProvider.family<DashboardData, DashboardPeriod>((ref, period) {
  return ref.watch(dashboardDataSourceProvider).fetchDashboard(period);
});

final dashboardDataProvider = Provider<AsyncValue<DashboardData>>((ref) {
  final period = ref.watch(dashboardPeriodProvider);
  return ref.watch(dashboardDataByPeriodProvider(period));
});
