import 'dart:async';
import 'dart:math' as math;

import 'package:fl_chart/fl_chart.dart';
import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:intl/intl.dart';

import '../../../../core/l10n/app_strings.dart';
import '../../../../core/network/api_envelope.dart';
import '../../../../core/network/dio_client.dart';
import '../../../../core/network/shared_snapshot_cache.dart';
import '../../../../core/notifications/in_app_notification_provider.dart';
import '../../../../core/settings/app_settings_provider.dart';
import '../../../../core/theme/app_theme.dart';
import '../../../../core/utils/formatters.dart';
import '../../../../core/widgets/in_app_notification_bell.dart';
import '../../../../core/widgets/orientation_toggle_button.dart';
import '../../../../core/widgets/skeleton_loaders.dart';
import '../../../../core/widgets/status_views.dart';
import '../../../../core/widgets/vosa_modal.dart';
import '../../domain/dashboard_models.dart';
import '../providers/dashboard_provider.dart';

/// Strict Read-Only Operations Overview Screen (SPEC F3.1 - F3.3).
/// Intentionally has ZERO CUD actions (no create, edit, delete, or status toggle).
class DashboardScreen extends ConsumerStatefulWidget {
  const DashboardScreen({super.key});

  @override
  ConsumerState<DashboardScreen> createState() => _DashboardScreenState();
}

class _DashboardScreenState extends ConsumerState<DashboardScreen> {
  DashboardData? _lastLoadedData;
  DashboardData? _lastSyncedData;

  @override
  Widget build(BuildContext context) {
    final period = ref.watch(dashboardPeriodProvider);
    final dataAsync = ref.watch(dashboardDataProvider);
    final alertPrefs = ref.watch(alertPreferencesProvider);
    final inAppState = ref.watch(inAppNotificationProvider);
    final strings = AppStrings.of(ref.watch(appSettingsProvider).language);
    if (dataAsync.hasValue) {
      final loaded = dataAsync.value;
      _lastLoadedData = loaded;
      if (loaded != null && !identical(_lastSyncedData, loaded)) {
        _lastSyncedData = loaded;
        WidgetsBinding.instance.addPostFrameCallback((_) {
          if (!mounted) return;
          ref
              .read(inAppNotificationProvider.notifier)
              .syncFromDashboardAlerts(loaded.alerts);
        });
      }
    }
    final displayData = dataAsync.value ?? _lastLoadedData;

    final visibleAlerts = displayData == null
        ? const <OperationalAlert>[]
        : [
            ...filterAlertsByPreferences(displayData.alerts, alertPrefs),
            ...filterAlertsByPreferences(
              inAppState.alerts
                  .where(
                    (a) =>
                        (a.type == AlertType.planStatus ||
                            a.type == AlertType.negativeStock) &&
                        !displayData.alerts.any((d) => d.id == a.id),
                  )
                  .toList(growable: false),
              alertPrefs,
            ),
          ];

    String periodLabel(DashboardPeriod p) => switch (p) {
          DashboardPeriod.today => strings.periodToday,
          DashboardPeriod.last7Days => strings.periodLast7Days,
          DashboardPeriod.thisMonth => strings.periodThisMonth,
        };

    return Scaffold(
      appBar: AppBar(
        leading: const OrientationToggleButton(),
        title: Text(strings.dashboardTitle),
        actions: const [
          InAppNotificationBell(),
        ],
      ),
      body: Column(
        children: [
          Container(
            color: Theme.of(context).cardColor,
            padding: const EdgeInsets.fromLTRB(16, 10, 16, 12),
            child: SizedBox(
              width: double.infinity,
              child: SegmentedButton<DashboardPeriod>(
                segments: DashboardPeriod.values
                    .map(
                      (p) => ButtonSegment<DashboardPeriod>(
                        value: p,
                        label: Text(periodLabel(p)),
                      ),
                    )
                    .toList(),
                selected: {period},
                onSelectionChanged: (set) {
                  if (set.isNotEmpty) {
                    ref
                        .read(dashboardPeriodProvider.notifier)
                        .select(set.first);
                  }
                },
              ),
            ),
          ),
          const Divider(height: 1),
          if (dataAsync.isLoading && displayData != null)
            const LinearProgressIndicator(minHeight: 2),
          Expanded(
            child: displayData == null
                ? dataAsync.when(
                    loading: () => const SkeletonCardList(itemCount: 5),
                    error: (err, _) => ErrorRetryView(
                      message: err is ApiException
                          ? err.message
                          : strings.dashboardLoadError,
                      onRetry: () =>
                          ref.invalidate(dashboardDataByPeriodProvider(period)),
                    ),
                    data: (_) => const SizedBox.shrink(),
                  )
                : RefreshIndicator(
                    onRefresh: () async {
                      SharedSnapshotCache.invalidateForDio(
                        ref.read(dioProvider),
                      );
                      ref.invalidate(dashboardDataByPeriodProvider(period));
                      unawaited(
                        ref.read(inAppNotificationProvider.notifier).pollNow(),
                      );
                      await ref.read(
                        dashboardDataByPeriodProvider(period).future,
                      );
                    },
                    child: ListView(
                      padding: const EdgeInsets.fromLTRB(16, 14, 16, 20),
                      children: [
                        _KpiGrid(
                          summary: displayData.summary,
                          strings: strings,
                        ),
                        if (period != DashboardPeriod.today) ...[
                          const SizedBox(height: 14),
                          _VolumeTrendCard(
                            key: const ValueKey('dashboard_volume_chart_card'),
                            period: period,
                            points: dataAsync.value?.volumeSeries ?? const [],
                            strings: strings,
                          ),
                        ],
                        const SizedBox(height: 16),
                        _AlertsSection(
                          alerts: visibleAlerts,
                          strings: strings,
                        ),
                        const SizedBox(height: 16),
                        _ActivePlansSection(
                          plans: displayData.activePlans,
                          strings: strings,
                        ),
                      ],
                    ),
                  ),
          ),
        ],
      ),
    );
  }
}

class _KpiGrid extends StatelessWidget {
  const _KpiGrid({required this.summary, required this.strings});

  final DashboardSummary summary;
  final AppStrings strings;

  @override
  Widget build(BuildContext context) {
    final isLandscape =
        MediaQuery.of(context).orientation == Orientation.landscape;
    return GridView(
      shrinkWrap: true,
      physics: const NeverScrollableScrollPhysics(),
      gridDelegate: SliverGridDelegateWithFixedCrossAxisCount(
        crossAxisCount: isLandscape ? 4 : 2,
        crossAxisSpacing: 10,
        mainAxisSpacing: 10,
        mainAxisExtent: 106,
      ),
      children: [
        _KpiCard(
          title: strings.kpiImportVolume,
          value: VosaFormatters.formatTonsFromKg(
            summary.totalImportKg,
            unit: strings.tonsUnit,
          ),
          icon: Icons.south_west_rounded,
          accent: VosaColors.teal,
        ),
        _KpiCard(
          title: strings.kpiExportVolume,
          value: VosaFormatters.formatTonsFromKg(
            summary.totalExportKg,
            unit: strings.tonsUnit,
          ),
          icon: Icons.north_east_rounded,
          accent: VosaColors.info,
        ),
        _KpiCard(
          title: strings.kpiActivePlans,
          value: strings.kpiOrdersCount(summary.totalActivePlans),
          subtitle: strings.kpiImportExportBreakdown(
            summary.activeImportPlans,
            summary.activeExportPlans,
          ),
          icon: Icons.assignment_outlined,
          accent: VosaColors.navy,
        ),
        _KpiCard(
          title: strings.kpiVesselsAndTrucks,
          value: strings.kpiVesselsCount(summary.activeVessels),
          subtitle: strings.kpiCompletedTrucks(
            VosaFormatters.formatInt(summary.completedTrucksToday),
          ),
          icon: Icons.directions_boat_outlined,
          accent: VosaColors.warning,
        ),
      ],
    );
  }
}

class _KpiCard extends StatelessWidget {
  const _KpiCard({
    required this.title,
    required this.value,
    this.subtitle,
    required this.icon,
    required this.accent,
  });

  final String title;
  final String value;
  final String? subtitle;
  final IconData icon;
  final Color accent;

  @override
  Widget build(BuildContext context) {
    final isDark = Theme.of(context).brightness == Brightness.dark;
    return Card(
      child: Padding(
        padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 9),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          mainAxisAlignment: MainAxisAlignment.spaceBetween,
          children: [
            Row(
              children: [
                Container(
                  padding: const EdgeInsets.all(5),
                  decoration: BoxDecoration(
                    color: accent.withValues(alpha: 0.14),
                    borderRadius: BorderRadius.circular(8),
                  ),
                  child: Icon(icon, size: 16, color: accent),
                ),
                const SizedBox(width: 7),
                Expanded(
                  child: Text(
                    title,
                    maxLines: 1,
                    overflow: TextOverflow.ellipsis,
                    style: TextStyle(
                      fontSize: 12,
                      color: isDark
                          ? VosaColors.darkTextSecondary
                          : VosaColors.textSecondary,
                      fontWeight: FontWeight.w500,
                    ),
                  ),
                ),
              ],
            ),
            Text(
              value,
              maxLines: 1,
              overflow: TextOverflow.ellipsis,
              style: AppTheme.tabularNumber.copyWith(
                fontSize: 16.5,
                fontWeight: FontWeight.w800,
              ),
            ),
            if (subtitle != null && subtitle!.isNotEmpty)
              Text(
                subtitle!,
                maxLines: 1,
                overflow: TextOverflow.ellipsis,
                style: AppTheme.tabularNumber.copyWith(
                  fontSize: 11.5,
                  color: VosaColors.textMuted,
                ),
              )
            else
              const SizedBox(height: 14),
          ],
        ),
      ),
    );
  }
}

class _VolumeTrendCard extends StatelessWidget {
  const _VolumeTrendCard({
    super.key,
    required this.period,
    required this.points,
    required this.strings,
  });

  final DashboardPeriod period;
  final List<DashboardVolumePoint> points;
  final AppStrings strings;

  static final DateFormat _shortDayMonth = DateFormat('dd/MM');

  @override
  Widget build(BuildContext context) {
    final isDark = Theme.of(context).brightness == Brightness.dark;
    final mutedColor =
        isDark ? VosaColors.darkTextSecondary : VosaColors.textMuted;
    final gridColor = (isDark ? VosaColors.darkBorder : VosaColors.border)
        .withValues(alpha: 0.75);

    final rawMaxTons = points.fold<double>(
      0.0,
      (best, p) => math.max(best, math.max(p.importTons, p.exportTons)),
    );
    final hasValues = points.isNotEmpty && rawMaxTons > 0;
    final yMax = _niceMaxY(rawMaxTons);
    final yInterval = yMax / 4;

    return Card(
      child: Padding(
        padding: const EdgeInsets.fromLTRB(14, 12, 14, 12),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Row(
              crossAxisAlignment: CrossAxisAlignment.center,
              children: [
                Expanded(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Text(
                        strings.dashboardChartTitle(period.apiValue),
                        style: const TextStyle(
                          fontSize: 14.5,
                          fontWeight: FontWeight.w700,
                        ),
                      ),
                      const SizedBox(height: 1),
                      Text(
                        strings.chartUnitHint(strings.tonsUnit),
                        style: TextStyle(fontSize: 11, color: mutedColor),
                      ),
                    ],
                  ),
                ),
                _LegendItem(
                  color: VosaColors.teal,
                  label: strings.chartImportLegend,
                ),
                const SizedBox(width: 10),
                _LegendItem(
                  color: VosaColors.info,
                  label: strings.chartExportLegend,
                ),
              ],
            ),
            const SizedBox(height: 12),
            if (!hasValues)
              SizedBox(
                height: 112,
                child: Center(
                  child: Column(
                    mainAxisSize: MainAxisSize.min,
                    children: [
                      Icon(
                        Icons.bar_chart_rounded,
                        size: 28,
                        color: mutedColor.withValues(alpha: 0.6),
                      ),
                      const SizedBox(height: 6),
                      Text(
                        strings.dashboardChartEmpty,
                        style: TextStyle(fontSize: 12.5, color: mutedColor),
                      ),
                    ],
                  ),
                ),
              )
            else
              SizedBox(
                height: 185,
                child: period == DashboardPeriod.last7Days
                    ? _buildGroupedBarChart(
                        yMax: yMax,
                        yInterval: yInterval,
                        gridColor: gridColor,
                        labelColor: mutedColor,
                      )
                    : _buildDailyLineChart(
                        yMax: yMax,
                        yInterval: yInterval,
                        gridColor: gridColor,
                        labelColor: mutedColor,
                      ),
              ),
          ],
        ),
      ),
    );
  }

  Widget _buildGroupedBarChart({
    required double yMax,
    required double yInterval,
    required Color gridColor,
    required Color labelColor,
  }) {
    return BarChart(
      duration: Duration.zero,
      BarChartData(
        maxY: yMax,
        alignment: BarChartAlignment.spaceAround,
        gridData: FlGridData(
          show: true,
          drawVerticalLine: false,
          horizontalInterval: yInterval,
          getDrawingHorizontalLine: (_) => FlLine(
            color: gridColor,
            strokeWidth: 0.8,
          ),
        ),
        borderData: FlBorderData(
          show: true,
          border: Border(
            bottom: BorderSide(color: gridColor, width: 1),
          ),
        ),
        titlesData: FlTitlesData(
          topTitles: const AxisTitles(sideTitles: SideTitles(showTitles: false)),
          rightTitles: const AxisTitles(
            sideTitles: SideTitles(showTitles: false),
          ),
          leftTitles: _leftAxisTitles(
            interval: yInterval,
            labelColor: labelColor,
          ),
          bottomTitles: AxisTitles(
            sideTitles: SideTitles(
              showTitles: true,
              reservedSize: 24,
              getTitlesWidget: (value, meta) {
                final idx = value.toInt();
                if (idx < 0 || idx >= points.length) {
                  return const SizedBox.shrink();
                }
                return SideTitleWidget(
                  meta: meta,
                  space: 6,
                  child: Text(
                    _shortDayMonth.format(points[idx].date),
                    style: TextStyle(fontSize: 10.5, color: labelColor),
                  ),
                );
              },
            ),
          ),
        ),
        barTouchData: BarTouchData(
          enabled: true,
          touchTooltipData: BarTouchTooltipData(
            fitInsideHorizontally: true,
            fitInsideVertically: true,
            getTooltipColor: (_) => VosaColors.navyDark.withValues(alpha: 0.92),
            getTooltipItem: (group, groupIndex, rod, rodIndex) {
              if (groupIndex < 0 || groupIndex >= points.length) return null;
              final point = points[groupIndex];
              final isImport = rodIndex == 0;
              final directionLabel = isImport
                  ? strings.chartImportLegend
                  : strings.chartExportLegend;
              final valueText = VosaFormatters.formatTonsFromKg(
                isImport ? point.importKg : point.exportKg,
                unit: strings.tonsUnit,
              );
              return BarTooltipItem(
                '${_shortDayMonth.format(point.date)}\n$directionLabel: $valueText',
                const TextStyle(
                  color: Colors.white,
                  fontSize: 11.5,
                  fontWeight: FontWeight.w600,
                ),
              );
            },
          ),
        ),
        barGroups: List.generate(points.length, (i) {
          final p = points[i];
          return BarChartGroupData(
            x: i,
            barsSpace: 4,
            barRods: [
              BarChartRodData(
                toY: p.importTons,
                width: 9,
                color: VosaColors.teal,
                borderRadius: const BorderRadius.vertical(
                  top: Radius.circular(4),
                ),
              ),
              BarChartRodData(
                toY: p.exportTons,
                width: 9,
                color: VosaColors.info,
                borderRadius: const BorderRadius.vertical(
                  top: Radius.circular(4),
                ),
              ),
            ],
          );
        }),
      ),
    );
  }

  Widget _buildDailyLineChart({
    required double yMax,
    required double yInterval,
    required Color gridColor,
    required Color labelColor,
  }) {
    final maxX = points.length > 1 ? (points.length - 1).toDouble() : 1.0;
    final showStaticDots = points.length <= 5;

    return LineChart(
      LineChartData(
        minX: 0,
        maxX: maxX,
        minY: 0,
        maxY: yMax,
        gridData: FlGridData(
          show: true,
          drawVerticalLine: false,
          horizontalInterval: yInterval,
          getDrawingHorizontalLine: (_) => FlLine(
            color: gridColor,
            strokeWidth: 0.8,
          ),
        ),
        borderData: FlBorderData(
          show: true,
          border: Border(
            bottom: BorderSide(color: gridColor, width: 1),
          ),
        ),
        titlesData: FlTitlesData(
          topTitles: const AxisTitles(sideTitles: SideTitles(showTitles: false)),
          rightTitles: const AxisTitles(
            sideTitles: SideTitles(showTitles: false),
          ),
          leftTitles: _leftAxisTitles(
            interval: yInterval,
            labelColor: labelColor,
          ),
          bottomTitles: AxisTitles(
            sideTitles: SideTitles(
              showTitles: true,
              reservedSize: 24,
              interval: 1,
              getTitlesWidget: (value, meta) {
                final idx = value.round();
                if ((value - idx).abs() > 0.01 ||
                    idx < 0 ||
                    idx >= points.length) {
                  return const SizedBox.shrink();
                }
                final isFirst = idx == 0;
                final isLast = idx == points.length - 1;
                final day = points[idx].date.day;
                final isTick = day % 5 == 0 && (points.length - 1 - idx) >= 3;
                if (!isFirst && !isLast && !isTick) {
                  return const SizedBox.shrink();
                }
                return SideTitleWidget(
                  meta: meta,
                  space: 6,
                  child: Text(
                    day.toString().padLeft(2, '0'),
                    style: TextStyle(fontSize: 10.5, color: labelColor),
                  ),
                );
              },
            ),
          ),
        ),
        lineTouchData: LineTouchData(
          enabled: true,
          touchTooltipData: LineTouchTooltipData(
            fitInsideHorizontally: true,
            fitInsideVertically: true,
            getTooltipColor: (_) => VosaColors.navyDark.withValues(alpha: 0.92),
            getTooltipItems: (touchedSpots) {
              return touchedSpots.map((spot) {
                final idx = spot.x.round();
                if (idx < 0 || idx >= points.length) return null;
                final point = points[idx];
                final isImport = spot.barIndex == 0;
                final label = isImport
                    ? strings.chartImportLegend
                    : strings.chartExportLegend;
                final valueText = VosaFormatters.formatTonsFromKg(
                  isImport ? point.importKg : point.exportKg,
                  unit: strings.tonsUnit,
                );
                final prefix = isImport
                    ? '${_shortDayMonth.format(point.date)}\n'
                    : '';
                return LineTooltipItem(
                  '$prefix$label: $valueText',
                  TextStyle(
                    color: isImport
                        ? const Color(0xFF5EEAD4)
                        : const Color(0xFF7DD3FC),
                    fontSize: 11.5,
                    fontWeight: FontWeight.w600,
                  ),
                );
              }).toList();
            },
          ),
        ),
        lineBarsData: [
          LineChartBarData(
            spots: List.generate(
              points.length,
              (i) => FlSpot(i.toDouble(), points[i].importTons),
            ),
            isCurved: true,
            preventCurveOverShooting: true,
            color: VosaColors.teal,
            barWidth: 2.5,
            isStrokeCapRound: true,
            dotData: FlDotData(show: showStaticDots),
            belowBarData: BarAreaData(
              show: true,
              gradient: LinearGradient(
                begin: Alignment.topCenter,
                end: Alignment.bottomCenter,
                colors: [
                  VosaColors.teal.withValues(alpha: 0.20),
                  VosaColors.teal.withValues(alpha: 0.01),
                ],
              ),
            ),
          ),
          LineChartBarData(
            spots: List.generate(
              points.length,
              (i) => FlSpot(i.toDouble(), points[i].exportTons),
            ),
            isCurved: true,
            preventCurveOverShooting: true,
            color: VosaColors.info,
            barWidth: 2.5,
            isStrokeCapRound: true,
            dotData: FlDotData(show: showStaticDots),
            belowBarData: BarAreaData(
              show: true,
              gradient: LinearGradient(
                begin: Alignment.topCenter,
                end: Alignment.bottomCenter,
                colors: [
                  VosaColors.info.withValues(alpha: 0.16),
                  VosaColors.info.withValues(alpha: 0.01),
                ],
              ),
            ),
          ),
        ],
      ),
    );
  }

  AxisTitles _leftAxisTitles({
    required double interval,
    required Color labelColor,
  }) {
    return AxisTitles(
      sideTitles: SideTitles(
        showTitles: true,
        reservedSize: 40,
        interval: interval,
        getTitlesWidget: (value, meta) {
          if (value > meta.max) return const SizedBox.shrink();
          return SideTitleWidget(
            meta: meta,
            space: 6,
            child: Text(
              _formatAxisTons(value),
              style: AppTheme.tabularNumber.copyWith(
                fontSize: 10.5,
                color: labelColor,
              ),
            ),
          );
        },
      ),
    );
  }

  static double _niceMaxY(double maxTons) {
    if (maxTons <= 0) return 4;
    final rawStep = maxTons / 4.0;
    final magnitude = math.pow(10, (math.log(rawStep) / math.ln10).floor());
    final residual = rawStep / magnitude;
    final niceStep = switch (residual) {
      <= 1.0 => 1.0 * magnitude,
      <= 2.0 => 2.0 * magnitude,
      <= 2.5 => 2.5 * magnitude,
      <= 5.0 => 5.0 * magnitude,
      _ => 10.0 * magnitude,
    };
    return niceStep * 4.0;
  }

  static String _formatAxisTons(double tons) =>
      VosaFormatters.formatCompactTonsAxis(tons);
}

class _LegendItem extends StatelessWidget {
  const _LegendItem({required this.color, required this.label});

  final Color color;
  final String label;

  @override
  Widget build(BuildContext context) {
    return Row(
      mainAxisSize: MainAxisSize.min,
      children: [
        Container(
          width: 8,
          height: 8,
          decoration: BoxDecoration(color: color, shape: BoxShape.circle),
        ),
        const SizedBox(width: 4),
        Text(
          label,
          style: const TextStyle(fontSize: 11.5, fontWeight: FontWeight.w600),
        ),
      ],
    );
  }
}

class _AlertsSection extends StatelessWidget {
  const _AlertsSection({required this.alerts, required this.strings});

  final List<OperationalAlert> alerts;
  final AppStrings strings;

  @override
  Widget build(BuildContext context) {
    final groups = <({
      AlertSeverity severity,
      AlertType type,
      List<OperationalAlert> items,
    })>[];
    const order = <(AlertSeverity, AlertType)>[
      (AlertSeverity.high, AlertType.overload),
      (AlertSeverity.medium, AlertType.overload),
      (AlertSeverity.high, AlertType.negativeStock),
      (AlertSeverity.medium, AlertType.negativeStock),
      (AlertSeverity.high, AlertType.planStatus),
      (AlertSeverity.medium, AlertType.planStatus),
    ];
    for (final (severity, type) in order) {
      final matched = alerts
          .where((a) => a.severity == severity && a.type == type)
          .toList();
      if (matched.isNotEmpty) {
        groups.add((severity: severity, type: type, items: matched));
      }
    }

    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Row(
          children: [
            Text(
              strings.operationalAlertsTitle,
              style: const TextStyle(fontSize: 16, fontWeight: FontWeight.w700),
            ),
            const SizedBox(width: 8),
            Container(
              padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 2),
              decoration: BoxDecoration(
                color: alerts.isEmpty
                    ? VosaColors.successSoft
                    : VosaColors.dangerSoft,
                borderRadius: BorderRadius.circular(10),
              ),
              child: Text(
                '${alerts.length}',
                style: TextStyle(
                  fontSize: 12,
                  fontWeight: FontWeight.w700,
                  color: alerts.isEmpty ? VosaColors.success : VosaColors.danger,
                ),
              ),
            ),
          ],
        ),
        const SizedBox(height: 10),
        if (groups.isEmpty)
          Card(
            child: Padding(
              padding: const EdgeInsets.all(14),
              child: Row(
                children: [
                  const Icon(
                    Icons.check_circle_outline,
                    color: VosaColors.success,
                  ),
                  const SizedBox(width: 10),
                  Expanded(
                    child: Text(
                      strings.noAlertsMessage,
                      style: const TextStyle(fontSize: 13.5),
                    ),
                  ),
                ],
              ),
            ),
          )
        else
          ...groups.map(
            (group) => Padding(
              padding: const EdgeInsets.only(bottom: 10),
              child: _AlertGroupCard(
                severity: group.severity,
                type: group.type,
                alerts: group.items,
                strings: strings,
              ),
            ),
          ),
      ],
    );
  }
}

class _AlertGroupCard extends StatefulWidget {
  const _AlertGroupCard({
    required this.severity,
    required this.type,
    required this.alerts,
    required this.strings,
  });

  final AlertSeverity severity;
  final AlertType type;
  final List<OperationalAlert> alerts;
  final AppStrings strings;

  @override
  State<_AlertGroupCard> createState() => _AlertGroupCardState();
}

class _AlertGroupCardState extends State<_AlertGroupCard> {
  bool _expanded = false;

  @override
  Widget build(BuildContext context) {
    final isHigh = widget.severity == AlertSeverity.high;
    final accent = isHigh
        ? VosaColors.danger
        : (widget.type == AlertType.planStatus
            ? VosaColors.info
            : VosaColors.warning);
    final isDark = Theme.of(context).brightness == Brightness.dark;
    final bg = isDark
        ? accent.withValues(alpha: 0.15)
        : (isHigh
            ? VosaColors.dangerSoft
            : (widget.type == AlertType.planStatus
                ? VosaColors.infoSoft
                : VosaColors.warningSoft));

    final sevLabel =
        isHigh ? widget.strings.severityHigh : widget.strings.severityMedium;
    final typeLabel = alertTypeLabel(widget.type, widget.strings);

    final previewItems = widget.alerts
        .map((a) => widget.strings.alertTitle(a.id, a.title))
        .take(2)
        .join(' • ');
    final extraCount =
        widget.alerts.length > 2 ? ' (+${widget.alerts.length - 2})' : '';

    return Card(
      clipBehavior: Clip.antiAlias,
      color: bg,
      shape: RoundedRectangleBorder(
        borderRadius: BorderRadius.circular(14),
        side: BorderSide(color: accent.withValues(alpha: 0.35)),
      ),
      child: Theme(
        data: Theme.of(context).copyWith(dividerColor: Colors.transparent),
        child: ExpansionTile(
          key: ValueKey('alert_group_${widget.severity.name}_${widget.type.name}'),
          shape: const Border(),
          collapsedShape: const Border(),
          iconColor: accent,
          collapsedIconColor: accent,
          tilePadding: const EdgeInsets.symmetric(horizontal: 14, vertical: 6),
          childrenPadding: const EdgeInsets.fromLTRB(12, 0, 12, 12),
          onExpansionChanged: (v) => setState(() => _expanded = v),
          title: Row(
            children: [
              Icon(
                isHigh
                    ? Icons.warning_amber_rounded
                    : Icons.info_outline_rounded,
                color: accent,
                size: 19,
              ),
              const SizedBox(width: 6),
              Container(
                padding: const EdgeInsets.symmetric(horizontal: 7, vertical: 2),
                decoration: BoxDecoration(
                  color: accent,
                  borderRadius: BorderRadius.circular(6),
                ),
                child: Text(
                  '$sevLabel • $typeLabel',
                  style: const TextStyle(
                    color: Colors.white,
                    fontSize: 11,
                    fontWeight: FontWeight.w700,
                  ),
                ),
              ),
              const SizedBox(width: 8),
              Flexible(
                child: Text(
                  widget.strings.alertGroupCount(widget.alerts.length),
                  maxLines: 1,
                  overflow: TextOverflow.ellipsis,
                  style: TextStyle(
                    fontSize: 12.5,
                    fontWeight: FontWeight.w700,
                    color: accent,
                  ),
                ),
              ),
            ],
          ),
          subtitle: _expanded
              ? null
              : Padding(
                  padding: const EdgeInsets.only(top: 6),
                  child: Text(
                    '$previewItems$extraCount',
                    maxLines: 2,
                    overflow: TextOverflow.ellipsis,
                    style: TextStyle(
                      fontSize: 12.5,
                      color: isDark
                          ? VosaColors.darkTextSecondary
                          : VosaColors.textSecondary,
                    ),
                  ),
                ),
          children: widget.alerts
              .map(
                (alert) => Padding(
                  padding: const EdgeInsets.only(top: 8),
                  child: _AlertCard(alert: alert, strings: widget.strings),
                ),
              )
              .toList(),
        ),
      ),
    );
  }
}

class _AlertCard extends StatelessWidget {
  const _AlertCard({required this.alert, required this.strings});

  final OperationalAlert alert;
  final AppStrings strings;

  @override
  Widget build(BuildContext context) {
    final accent = alertAccentColor(alert);
    final isDark = Theme.of(context).brightness == Brightness.dark;

    return Material(
      color: Theme.of(context).cardColor.withValues(alpha: isDark ? 0.65 : 0.9),
      borderRadius: BorderRadius.circular(10),
      child: InkWell(
        borderRadius: BorderRadius.circular(10),
        onTap: () => _showAlertDetailSheet(context, alert, strings),
        child: Container(
          width: double.infinity,
          padding: const EdgeInsets.all(12),
          decoration: BoxDecoration(
            borderRadius: BorderRadius.circular(10),
            border: Border.all(color: accent.withValues(alpha: 0.22)),
          ),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Row(
                children: [
                  Expanded(
                    child: Text(
                      strings.alertTitle(alert.id, alert.title),
                      style: const TextStyle(
                        fontWeight: FontWeight.w700,
                        fontSize: 13.5,
                      ),
                    ),
                  ),
                  const SizedBox(width: 8),
                  Text(
                    VosaFormatters.formatDateTime(alert.createdAt),
                    style: const TextStyle(
                      fontSize: 11,
                      color: VosaColors.textSecondary,
                    ),
                  ),
                  const SizedBox(width: 4),
                  const Icon(
                    Icons.chevron_right,
                    size: 16,
                    color: VosaColors.textMuted,
                  ),
                ],
              ),
              const SizedBox(height: 4),
              Text(
                strings.alertDescription(alert.id, alert.description),
                style: TextStyle(
                  fontSize: 12.5,
                  color: isDark
                      ? VosaColors.darkTextSecondary
                      : VosaColors.textSecondary,
                ),
              ),
            ],
          ),
        ),
      ),
    );
  }
}

void _showAlertDetailSheet(
  BuildContext context,
  OperationalAlert alert,
  AppStrings strings,
) {
  final accent = alertAccentColor(alert);
  final isHigh = alert.severity == AlertSeverity.high;
  showVosaModalSheet<void>(
    context: context,
    builder: (ctx) => SingleChildScrollView(
      padding: const EdgeInsets.fromLTRB(20, 14, 20, 20),
      child: Column(
        mainAxisSize: MainAxisSize.min,
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            children: [
              Container(
                padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 3),
                decoration: BoxDecoration(
                  color: accent,
                  borderRadius: BorderRadius.circular(6),
                ),
                child: Text(
                  '${isHigh ? strings.severityHigh : strings.severityMedium} • ${alertTypeLabel(alert.type, strings)}',
                  style: const TextStyle(
                    color: Colors.white,
                    fontSize: 11.5,
                    fontWeight: FontWeight.w700,
                  ),
                ),
              ),
              const Spacer(),
              Text(
                VosaFormatters.formatDateTime(alert.createdAt),
                style: const TextStyle(
                  fontSize: 12,
                  color: VosaColors.textSecondary,
                ),
              ),
            ],
          ),
          const SizedBox(height: 12),
          Text(
            strings.alertTitle(alert.id, alert.title),
            style: const TextStyle(fontSize: 16, fontWeight: FontWeight.w700),
          ),
          const SizedBox(height: 6),
          Text(
            strings.alertDescription(alert.id, alert.description),
            style: const TextStyle(fontSize: 13.5),
          ),
          const Divider(height: 22),
          Row(
            children: [
              Expanded(
                child: Text(
                  '${strings.warehouseLabel}: ${alert.warehouseName}',
                  style: const TextStyle(fontSize: 12.5),
                ),
              ),
              Text(
                '${strings.orderCodeLabel}: ${alert.referenceCode}',
                style: const TextStyle(
                  fontSize: 12.5,
                  fontWeight: FontWeight.w600,
                ),
              ),
            ],
          ),
        ],
      ),
    ),
  );
}

class _ActivePlansSection extends StatelessWidget {
  const _ActivePlansSection({required this.plans, required this.strings});

  final List<ActivePlan> plans;
  final AppStrings strings;

  @override
  Widget build(BuildContext context) {
    final importPlans = plans
        .where((p) => p.direction == PlanDirection.importPlan)
        .toList()
      ..sort((a, b) => b.progressPercent.compareTo(a.progressPercent));
    final exportPlans = plans
        .where((p) => p.direction == PlanDirection.exportPlan)
        .toList()
      ..sort((a, b) => b.progressPercent.compareTo(a.progressPercent));

    final groups = <(PlanDirection, List<ActivePlan>)>[
      if (importPlans.isNotEmpty) (PlanDirection.importPlan, importPlans),
      if (exportPlans.isNotEmpty) (PlanDirection.exportPlan, exportPlans),
    ];

    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Text(
          strings.activePlansProgressTitle(plans.length),
          style: const TextStyle(fontSize: 16, fontWeight: FontWeight.w700),
        ),
        const SizedBox(height: 10),
        if (groups.isEmpty)
          Card(
            child: Padding(
              padding: const EdgeInsets.all(16),
              child: Text(strings.noActivePlansMessage),
            ),
          )
        else
          ...groups.map(
            (group) => Padding(
              padding: const EdgeInsets.only(bottom: 10),
              child: _PlanGroupCard(
                direction: group.$1,
                plans: group.$2,
                strings: strings,
              ),
            ),
          ),
      ],
    );
  }
}

class _PlanGroupCard extends StatelessWidget {
  const _PlanGroupCard({
    required this.direction,
    required this.plans,
    required this.strings,
  });

  final PlanDirection direction;
  final List<ActivePlan> plans;
  final AppStrings strings;

  @override
  Widget build(BuildContext context) {
    final isImport = direction == PlanDirection.importPlan;
    final isDark = Theme.of(context).brightness == Brightness.dark;
    final totalWeighed = plans.fold<double>(0, (s, p) => s + p.weighedKg);
    final totalPlanned = plans.fold<double>(0, (s, p) => s + p.plannedKg);
    final totalPct =
        totalPlanned <= 0 ? 0.0 : (totalWeighed / totalPlanned) * 100.0;
    final clamped = (totalPct / 100.0).clamp(0.0, 1.0);
    final overCount = plans.where((p) => p.progressPercent > 100.0).length;
    final badgeBg = isImport ? VosaColors.successSoft : VosaColors.infoSoft;
    final badgeFg = isImport ? VosaColors.success : VosaColors.info;

    return Card(
      clipBehavior: Clip.antiAlias,
      child: Theme(
        data: Theme.of(context).copyWith(dividerColor: Colors.transparent),
        child: ExpansionTile(
          key: ValueKey('plan_group_${direction.name}'),
          shape: const Border(),
          collapsedShape: const Border(),
          tilePadding: const EdgeInsets.symmetric(horizontal: 14, vertical: 6),
          childrenPadding: const EdgeInsets.fromLTRB(12, 0, 12, 12),
          title: Row(
            children: [
              Container(
                padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 3),
                decoration: BoxDecoration(
                  color: badgeBg,
                  borderRadius: BorderRadius.circular(8),
                ),
                child: Text(
                  isImport
                      ? strings.importPlansGroupTitle
                      : strings.exportPlansGroupTitle,
                  style: TextStyle(
                    fontSize: 12,
                    fontWeight: FontWeight.w700,
                    color: badgeFg,
                  ),
                ),
              ),
              const SizedBox(width: 8),
              Text(
                strings.kpiOrdersCount(plans.length),
                style: TextStyle(
                  fontSize: 13.5,
                  fontWeight: FontWeight.w700,
                  color: isDark ? VosaColors.darkAccent : VosaColors.navy,
                ),
              ),
              if (overCount > 0) ...[
                const SizedBox(width: 8),
                Container(
                  padding: const EdgeInsets.symmetric(
                    horizontal: 6,
                    vertical: 2,
                  ),
                  decoration: BoxDecoration(
                    color: VosaColors.dangerSoft,
                    borderRadius: BorderRadius.circular(6),
                  ),
                  child: Text(
                    strings.overloadedPlansCount(overCount),
                    style: const TextStyle(
                      fontSize: 11,
                      fontWeight: FontWeight.w700,
                      color: VosaColors.danger,
                    ),
                  ),
                ),
              ],
            ],
          ),
          subtitle: Padding(
            padding: const EdgeInsets.only(top: 8),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                ClipRRect(
                  borderRadius: BorderRadius.circular(5),
                  child: LinearProgressIndicator(
                    value: clamped,
                    minHeight: 7,
                    backgroundColor:
                        isDark ? VosaColors.darkBorder : VosaColors.surface,
                    valueColor: AlwaysStoppedAnimation(
                      totalPct > 100.0 ? VosaColors.danger : badgeFg,
                    ),
                  ),
                ),
                const SizedBox(height: 5),
                Row(
                  children: [
                    Expanded(
                      child: Text(
                        '${VosaFormatters.formatKg(totalWeighed)} / ${VosaFormatters.formatKg(totalPlanned)}',
                        maxLines: 1,
                        overflow: TextOverflow.ellipsis,
                        style: AppTheme.tabularNumber.copyWith(
                          fontSize: 11.5,
                          color: isDark
                              ? VosaColors.darkTextSecondary
                              : VosaColors.textSecondary,
                        ),
                      ),
                    ),
                    Text(
                      VosaFormatters.formatPercent(totalPct),
                      style: AppTheme.tabularNumber.copyWith(
                        fontSize: 12,
                        fontWeight: FontWeight.w700,
                        color: totalPct > 100.0
                            ? VosaColors.danger
                            : (isDark ? VosaColors.darkAccent : VosaColors.navy),
                      ),
                    ),
                  ],
                ),
              ],
            ),
          ),
          children: plans
              .map(
                (p) => Padding(
                  padding: const EdgeInsets.only(top: 8),
                  child: _PlanProgressCard(plan: p, strings: strings),
                ),
              )
              .toList(),
        ),
      ),
    );
  }
}

class _PlanProgressCard extends StatelessWidget {
  const _PlanProgressCard({required this.plan, required this.strings});

  final ActivePlan plan;
  final AppStrings strings;

  @override
  Widget build(BuildContext context) {
    final pct = plan.progressPercent;
    final clamped = (pct / 100.0).clamp(0.0, 1.0);
    final isOver = pct > 100.0;
    final isImport = plan.direction == PlanDirection.importPlan;
    final isDark = Theme.of(context).brightness == Brightness.dark;

    return Card(
      child: InkWell(
        borderRadius: BorderRadius.circular(14),
        onTap: () => _showPlanDetailSheet(context, plan, strings),
        child: Padding(
          padding: const EdgeInsets.all(14),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Row(
                children: [
                  Expanded(
                    child: Text(
                      plan.orderCode,
                      style: TextStyle(
                        fontWeight: FontWeight.w700,
                        fontSize: 15,
                        color: isDark ? VosaColors.darkAccent : VosaColors.navy,
                      ),
                    ),
                  ),
                  Container(
                    padding: const EdgeInsets.symmetric(
                      horizontal: 8,
                      vertical: 3,
                    ),
                    decoration: BoxDecoration(
                      color: isImport
                          ? VosaColors.successSoft
                          : VosaColors.infoSoft,
                      borderRadius: BorderRadius.circular(8),
                    ),
                    child: Text(
                      isImport
                          ? strings.importDirection
                          : strings.exportDirection,
                      style: TextStyle(
                        fontSize: 11.5,
                        fontWeight: FontWeight.w700,
                        color: isImport ? VosaColors.success : VosaColors.info,
                      ),
                    ),
                  ),
                  const SizedBox(width: 4),
                  const Icon(
                    Icons.chevron_right,
                    size: 18,
                    color: VosaColors.textMuted,
                  ),
                ],
              ),
            const SizedBox(height: 6),
            Text(
              '${plan.vesselName} (${plan.voyageNo}) • ${plan.warehouseName}',
              style: const TextStyle(
                fontSize: 13,
                fontWeight: FontWeight.w500,
              ),
            ),
            const SizedBox(height: 2),
            Text(
              strings.cargoOwnerPrefix(plan.partnerName),
              style: TextStyle(
                fontSize: 12.5,
                color: isDark
                    ? VosaColors.darkTextSecondary
                    : VosaColors.textSecondary,
              ),
            ),
            const SizedBox(height: 10),
            ClipRRect(
              borderRadius: BorderRadius.circular(6),
              child: LinearProgressIndicator(
                value: clamped,
                minHeight: 8,
                backgroundColor: isDark
                    ? VosaColors.darkBorder
                    : VosaColors.surface,
                valueColor: AlwaysStoppedAnimation(
                  isOver ? VosaColors.danger : VosaColors.teal,
                ),
              ),
            ),
            const SizedBox(height: 6),
            Row(
              mainAxisAlignment: MainAxisAlignment.spaceBetween,
              children: [
                Expanded(
                  child: Text(
                    '${strings.weighedOverPlanPrefix}${VosaFormatters.formatKg(plan.weighedKg)} / ${VosaFormatters.formatKg(plan.plannedKg)}',
                    maxLines: 1,
                    overflow: TextOverflow.ellipsis,
                    style: AppTheme.tabularNumber.copyWith(
                      fontSize: 12,
                      color: isDark
                          ? VosaColors.darkTextSecondary
                          : VosaColors.textSecondary,
                    ),
                  ),
                ),
                const SizedBox(width: 8),
                Text(
                  VosaFormatters.formatPercent(pct),
                  style: AppTheme.tabularNumber.copyWith(
                    fontSize: 13,
                    fontWeight: FontWeight.w700,
                    color: isOver
                        ? VosaColors.danger
                        : (isDark ? VosaColors.darkAccent : VosaColors.navy),
                  ),
                ),
              ],
            ),
          ],
        ),
      ),
      ),
    );
  }
}

void _showPlanDetailSheet(
  BuildContext context,
  ActivePlan plan,
  AppStrings strings,
) {
  final isImport = plan.direction == PlanDirection.importPlan;
  final pct = plan.progressPercent;
  final isOver = pct > 100.0;
  showVosaModalSheet<void>(
    context: context,
    builder: (ctx) => SingleChildScrollView(
      padding: const EdgeInsets.fromLTRB(20, 14, 20, 20),
      child: Column(
        mainAxisSize: MainAxisSize.min,
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            children: [
              Expanded(
                child: Text(
                  plan.orderCode,
                  style: const TextStyle(
                    fontSize: 17,
                    fontWeight: FontWeight.w700,
                  ),
                ),
              ),
              Chip(
                label: Text(
                  isImport ? strings.importDirection : strings.exportDirection,
                ),
              ),
            ],
          ),
          const Divider(height: 18),
          Text('${strings.vesselVoyageLabel}: ${plan.vesselName} (${plan.voyageNo})'),
          const SizedBox(height: 6),
          Text('${strings.warehouseLabel}: ${plan.warehouseName}'),
          const SizedBox(height: 6),
          Text(strings.cargoOwnerPrefix(plan.partnerName)),
          const SizedBox(height: 14),
          ClipRRect(
            borderRadius: BorderRadius.circular(6),
            child: LinearProgressIndicator(
              value: (pct / 100.0).clamp(0.0, 1.0),
              minHeight: 9,
              valueColor: AlwaysStoppedAnimation(
                isOver ? VosaColors.danger : VosaColors.teal,
              ),
            ),
          ),
          const SizedBox(height: 8),
          Row(
            mainAxisAlignment: MainAxisAlignment.spaceBetween,
            children: [
              Text(
                '${strings.weighedOverPlanPrefix}${VosaFormatters.formatKg(plan.weighedKg)} / ${VosaFormatters.formatKg(plan.plannedKg)}',
                style: AppTheme.tabularNumber.copyWith(fontSize: 13),
              ),
              Text(
                VosaFormatters.formatPercent(pct),
                style: AppTheme.tabularNumber.copyWith(
                  fontWeight: FontWeight.w700,
                  color: isOver ? VosaColors.danger : VosaColors.navy,
                ),
              ),
            ],
          ),
        ],
      ),
    ),
  );
}
