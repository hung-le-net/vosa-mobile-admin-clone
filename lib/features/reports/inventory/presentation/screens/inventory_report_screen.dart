import 'package:fl_chart/fl_chart.dart';
import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../../../../core/config/app_env.dart';
import '../../../../../core/l10n/app_strings.dart';
import '../../../../../core/network/api_envelope.dart';
import '../../../../../core/settings/app_settings_provider.dart';
import '../../../../../core/theme/app_theme.dart';
import '../../../../../core/utils/formatters.dart';
import '../../../../../core/utils/validators.dart';
import '../../../../../core/widgets/skeleton_loaders.dart';
import '../../../../../core/widgets/status_views.dart';
import '../../../data/lookups_datasource.dart';
import '../../domain/inventory_models.dart';
import '../providers/inventory_provider.dart';

/// Strict Read-Only Inventory Report Screen (SPEC F4.1 / BC-VOSA-07D).
class InventoryReportScreen extends ConsumerWidget {
  const InventoryReportScreen({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final filter = ref.watch(inventoryFilterProvider);
    final groupBy = ref.watch(inventoryChartGroupProvider);
    final reportAsync = ref.watch(inventoryReportProvider);
    final strings = AppStrings.of(ref.watch(appSettingsProvider).language);

    return Scaffold(
      appBar: AppBar(
        title: Text(strings.inventoryTitle),
        actions: [
          IconButton(
            key: const ValueKey('inventory_filter_btn'),
            icon: const Icon(Icons.filter_list_rounded),
            tooltip: strings.inventoryFilterTooltip,
            onPressed: () => _openFilterSheet(context, ref, filter, strings),
          ),
        ],
      ),
      body: Column(
        children: [
          Container(
            color: Theme.of(context).cardColor,
            padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 10),
            child: Row(
              children: [
                const Icon(
                  Icons.date_range_outlined,
                  size: 16,
                  color: VosaColors.navy,
                ),
                const SizedBox(width: 6),
                Expanded(
                  child: Text(
                    '${VosaFormatters.formatDate(filter.startDate)} – ${VosaFormatters.formatDate(filter.endDate)}',
                    style: const TextStyle(
                      fontSize: 13,
                      fontWeight: FontWeight.w600,
                    ),
                  ),
                ),
                FilterChip(
                  label: Text(strings.onlyInStockChip),
                  selected: filter.onlyInStock,
                  visualDensity: VisualDensity.compact,
                  onSelected: (v) => ref
                      .read(inventoryFilterProvider.notifier)
                      .update(filter.copyWith(onlyInStock: v)),
                ),
              ],
            ),
          ),
          const Divider(height: 1),
          Expanded(
            child: reportAsync.when(
              loading: () => const SkeletonCardList(itemCount: 5),
              error: (err, _) => ErrorRetryView(
                message: err is ApiException
                    ? err.message
                    : strings.inventoryLoadError,
                onRetry: () => ref.invalidate(inventoryReportProvider),
              ),
              data: (data) => RefreshIndicator(
                onRefresh: () async {
                  ref.invalidate(inventoryReportProvider);
                  await ref.read(inventoryReportProvider.future);
                },
                child: ListView(
                  padding: const EdgeInsets.all(16),
                  children: [
                    _InventoryChartCard(
                      groupBy: groupBy,
                      strings: strings,
                      points: groupBy == InventoryChartGroupBy.warehouse
                          ? data.byWarehouseChart
                          : data.byProductChart,
                      onGroupChanged: (g) => ref
                          .read(inventoryChartGroupProvider.notifier)
                          .select(g),
                    ),
                    const SizedBox(height: 14),
                    if (data.grandTotal != null) ...[
                      _GrandTotalCard(total: data.grandTotal!, strings: strings),
                      const SizedBox(height: 14),
                    ],
                    Text(
                      strings.inventoryDetailSectionTitle(data.rows.length),
                      style: const TextStyle(
                        fontSize: 15.5,
                        fontWeight: FontWeight.w700,
                      ),
                    ),
                    const SizedBox(height: 10),
                    if (data.rows.isEmpty)
                      EmptyStateView(
                        title: strings.emptyInventoryTitle,
                        subtitle: strings.emptyInventorySubtitle,
                        icon: Icons.warehouse_outlined,
                      )
                    else
                      ...data.rows.map(
                        (r) => Padding(
                          padding: const EdgeInsets.only(bottom: 10),
                          child: _InventoryExpandableCard(
                            row: r,
                            strings: strings,
                          ),
                        ),
                      ),
                  ],
                ),
              ),
            ),
          ),
        ],
      ),
    );
  }

  Future<void> _openFilterSheet(
    BuildContext context,
    WidgetRef ref,
    InventoryFilter current,
    AppStrings strings,
  ) async {
    final lookups = await ref.read(reportLookupsProvider.future);
    if (!context.mounted) return;

    DateTime start = current.startDate;
    DateTime end = current.endDate;
    int? warehouseId = current.warehouseId;
    int? vesselId = current.vesselId;
    int? voyageId = current.voyageId;
    int? partnerId = current.partnerId;
    int? goodId = current.goodId;
    bool onlyInStock = current.onlyInStock;
    String? dateError;

    await showModalBottomSheet<void>(
      context: context,
      isScrollControlled: true,
      builder: (ctx) => StatefulBuilder(
        builder: (ctx, setSheetState) => Padding(
          padding: EdgeInsets.fromLTRB(
            16,
            20,
            16,
            MediaQuery.of(ctx).viewInsets.bottom + 20,
          ),
          child: SingleChildScrollView(
            child: Column(
              mainAxisSize: MainAxisSize.min,
              crossAxisAlignment: CrossAxisAlignment.stretch,
              children: [
                Text(
                  strings.inventoryFilterSheetTitle,
                  style: const TextStyle(
                    fontSize: 16,
                    fontWeight: FontWeight.w700,
                  ),
                ),
                const SizedBox(height: 14),
                OutlinedButton.icon(
                  onPressed: () async {
                    final picked = await showDateRangePicker(
                      context: ctx,
                      firstDate: DateTime(2020),
                      lastDate: DateTime.now().add(const Duration(days: 1)),
                      initialDateRange: DateTimeRange(start: start, end: end),
                    );
                    if (picked != null) {
                      final err = VosaValidators.validateReportRange(
                        picked.start,
                        picked.end,
                      );
                      setSheetState(() {
                        dateError = err;
                        if (err == null) {
                          start = picked.start;
                          end = picked.end;
                        }
                      });
                    }
                  },
                  icon: const Icon(Icons.calendar_month),
                  label: Text(
                    strings.dateRangeButtonLabel(
                      AppEnv.maxReportDays,
                      VosaFormatters.formatDate(start),
                      VosaFormatters.formatDate(end),
                    ),
                  ),
                ),
                if (dateError != null) ...[
                  const SizedBox(height: 6),
                  Text(
                    dateError!,
                    style: const TextStyle(color: VosaColors.danger, fontSize: 12),
                  ),
                ],
                const SizedBox(height: 12),
                _LookupDropdown(
                  label: strings.warehouseLabel,
                  allLabel: strings.allOption,
                  value: warehouseId,
                  options: lookups.warehouses,
                  onChanged: (v) => setSheetState(() => warehouseId = v),
                ),
                const SizedBox(height: 10),
                _LookupDropdown(
                  label: strings.vesselLabel,
                  allLabel: strings.allOption,
                  value: vesselId,
                  options: lookups.vessels,
                  onChanged: (v) => setSheetState(() => vesselId = v),
                ),
                const SizedBox(height: 10),
                _LookupDropdown(
                  label: strings.voyageNoLabel,
                  allLabel: strings.allOption,
                  value: voyageId,
                  options: lookups.voyages,
                  onChanged: (v) => setSheetState(() => voyageId = v),
                ),
                const SizedBox(height: 10),
                _LookupDropdown(
                  label: strings.cargoOwnerLabel,
                  allLabel: strings.allOption,
                  value: partnerId,
                  options: lookups.partners,
                  onChanged: (v) => setSheetState(() => partnerId = v),
                ),
                const SizedBox(height: 10),
                _LookupDropdown(
                  label: strings.commodityLabel,
                  allLabel: strings.allOption,
                  value: goodId,
                  options: lookups.goods,
                  onChanged: (v) => setSheetState(() => goodId = v),
                ),
                CheckboxListTile(
                  contentPadding: EdgeInsets.zero,
                  title: Text(strings.onlyInStockCheckboxLabel),
                  value: onlyInStock,
                  onChanged: (v) =>
                      setSheetState(() => onlyInStock = v ?? false),
                ),
                const SizedBox(height: 12),
                Row(
                  children: [
                    Expanded(
                      child: OutlinedButton(
                        onPressed: () {
                          ref.read(inventoryFilterProvider.notifier).reset();
                          Navigator.of(ctx).pop();
                        },
                        child: Text(strings.resetButton),
                      ),
                    ),
                    const SizedBox(width: 12),
                    Expanded(
                      child: FilledButton(
                        onPressed: dateError != null
                            ? null
                            : () {
                                ref
                                    .read(inventoryFilterProvider.notifier)
                                    .update(
                                      InventoryFilter(
                                        startDate: start,
                                        endDate: end,
                                        warehouseId: warehouseId,
                                        vesselId: vesselId,
                                        voyageId: voyageId,
                                        partnerId: partnerId,
                                        goodId: goodId,
                                        onlyInStock: onlyInStock,
                                      ),
                                    );
                                Navigator.of(ctx).pop();
                              },
                        child: Text(strings.applyButton),
                      ),
                    ),
                  ],
                ),
              ],
            ),
          ),
        ),
      ),
    );
  }
}

class _LookupDropdown extends StatelessWidget {
  const _LookupDropdown({
    required this.label,
    required this.allLabel,
    required this.value,
    required this.options,
    required this.onChanged,
  });

  final String label;
  final String allLabel;
  final int? value;
  final List<LookupOption> options;
  final ValueChanged<int?> onChanged;

  @override
  Widget build(BuildContext context) {
    return DropdownButtonFormField<int?>(
      initialValue: options.any((o) => o.id == value) ? value : null,
      isExpanded: true,
      decoration: InputDecoration(labelText: label, isDense: true),
      items: [
        DropdownMenuItem<int?>(value: null, child: Text(allLabel)),
        ...options.map(
          (o) => DropdownMenuItem<int?>(
            value: o.id,
            child: Text(o.name, overflow: TextOverflow.ellipsis),
          ),
        ),
      ],
      onChanged: onChanged,
    );
  }
}

class _InventoryChartCard extends StatefulWidget {
  const _InventoryChartCard({
    required this.groupBy,
    required this.strings,
    required this.points,
    required this.onGroupChanged,
  });

  final InventoryChartGroupBy groupBy;
  final AppStrings strings;
  final List<InventoryChartPoint> points;
  final ValueChanged<InventoryChartGroupBy> onGroupChanged;

  @override
  State<_InventoryChartCard> createState() => _InventoryChartCardState();
}

class _InventoryChartCardState extends State<_InventoryChartCard> {
  int? _selectedIndex;

  @override
  Widget build(BuildContext context) {
    final pts = widget.points;
    final strings = widget.strings;
    final selected = (_selectedIndex != null &&
            _selectedIndex! >= 0 &&
            _selectedIndex! < pts.length)
        ? pts[_selectedIndex!]
        : null;

    String groupLabel(InventoryChartGroupBy g) =>
        g == InventoryChartGroupBy.warehouse
            ? strings.chartByWarehouse
            : strings.chartByProduct;

    return Card(
      child: Padding(
        padding: const EdgeInsets.all(14),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Text(
              strings.inventoryChartTitle,
              style: const TextStyle(fontSize: 15, fontWeight: FontWeight.w700),
            ),
            const SizedBox(height: 10),
            SizedBox(
              width: double.infinity,
              child: SegmentedButton<InventoryChartGroupBy>(
                segments: InventoryChartGroupBy.values
                    .map(
                      (g) => ButtonSegment(
                        value: g,
                        label: Text(groupLabel(g)),
                      ),
                    )
                    .toList(),
                selected: {widget.groupBy},
                onSelectionChanged: (s) {
                  if (s.isNotEmpty) {
                    setState(() => _selectedIndex = null);
                    widget.onGroupChanged(s.first);
                  }
                },
              ),
            ),
            const SizedBox(height: 14),
            if (pts.isEmpty)
              Padding(
                padding: const EdgeInsets.symmetric(vertical: 20),
                child: Center(
                  child: Text(
                    strings.noChartData,
                    style: const TextStyle(color: VosaColors.textMuted),
                  ),
                ),
              )
            else ...[
              SizedBox(
                height: (pts.length * 40.0).clamp(140.0, 260.0),
                child: RotatedBox(
                  quarterTurns: 1,
                  child: BarChart(
                    BarChartData(
                      alignment: BarChartAlignment.spaceAround,
                      gridData: const FlGridData(show: false),
                      borderData: FlBorderData(show: false),
                      titlesData: FlTitlesData(
                        leftTitles: const AxisTitles(
                          sideTitles: SideTitles(showTitles: false),
                        ),
                        topTitles: const AxisTitles(
                          sideTitles: SideTitles(showTitles: false),
                        ),
                        rightTitles: const AxisTitles(
                          sideTitles: SideTitles(showTitles: false),
                        ),
                        bottomTitles: AxisTitles(
                          sideTitles: SideTitles(
                            showTitles: true,
                            reservedSize: 120,
                            getTitlesWidget: (val, meta) {
                              final idx = val.toInt();
                              if (idx < 0 || idx >= pts.length) {
                                return const SizedBox.shrink();
                              }
                              return RotatedBox(
                                quarterTurns: -1,
                                child: Padding(
                                  padding: const EdgeInsets.only(right: 8),
                                  child: Text(
                                    pts[idx].label,
                                    maxLines: 1,
                                    overflow: TextOverflow.ellipsis,
                                    textAlign: TextAlign.right,
                                    style: const TextStyle(fontSize: 11),
                                  ),
                                ),
                              );
                            },
                          ),
                        ),
                      ),
                      barTouchData: BarTouchData(
                        touchCallback: (event, response) {
                          final idx = response?.spot?.touchedBarGroupIndex;
                          if (idx != null && idx != _selectedIndex) {
                            setState(() => _selectedIndex = idx);
                          }
                        },
                      ),
                      barGroups: List.generate(pts.length, (i) {
                        final p = pts[i];
                        final isNeg = p.valueKg < 0;
                        final isSel = _selectedIndex == i;
                        return BarChartGroupData(
                          x: i,
                          barRods: [
                            BarChartRodData(
                              toY: p.valueKg.abs() / 1000.0,
                              width: 16,
                              borderRadius: BorderRadius.circular(5),
                              color: isNeg
                                  ? VosaColors.danger
                                  : (isSel
                                      ? VosaColors.navyDark
                                      : (p.isOtherBucket
                                          ? VosaColors.textMuted
                                          : VosaColors.teal)),
                            ),
                          ],
                        );
                      }),
                    ),
                  ),
                ),
              ),
              if (selected != null) ...[
                const SizedBox(height: 8),
                Container(
                  padding: const EdgeInsets.all(10),
                  decoration: BoxDecoration(
                    color: VosaColors.infoSoft,
                    borderRadius: BorderRadius.circular(10),
                  ),
                  child: Row(
                    children: [
                      Expanded(
                        child: Text(
                          selected.label,
                          style: const TextStyle(
                            fontWeight: FontWeight.w600,
                            fontSize: 13,
                            color: VosaColors.textPrimary,
                          ),
                        ),
                      ),
                      Text(
                        '${VosaFormatters.formatTonsFromKg(selected.valueKg, unit: strings.tonsUnit)} (${VosaFormatters.formatKg(selected.valueKg)})',
                        style: AppTheme.tabularNumber.copyWith(
                          fontWeight: FontWeight.w700,
                          fontSize: 12.5,
                          color: selected.valueKg < 0
                              ? VosaColors.danger
                              : VosaColors.navy,
                        ),
                      ),
                    ],
                  ),
                ),
              ],
            ],
          ],
        ),
      ),
    );
  }
}

class _GrandTotalCard extends StatelessWidget {
  const _GrandTotalCard({required this.total, required this.strings});

  final InventoryRow total;
  final AppStrings strings;

  @override
  Widget build(BuildContext context) {
    return Card(
      color: VosaColors.navy,
      child: Padding(
        padding: const EdgeInsets.all(14),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Text(
              strings.grandTotalWarehouseTitle,
              style: const TextStyle(
                color: Colors.white70,
                fontSize: 12,
                fontWeight: FontWeight.w600,
              ),
            ),
            const SizedBox(height: 8),
            Row(
              children: [
                Expanded(
                  child: _TotalMetric(
                    strings.openingShort,
                    VosaFormatters.formatTonsFromKg(
                      total.beginningBalance,
                      unit: strings.tonsUnit,
                    ),
                  ),
                ),
                Expanded(
                  child: _TotalMetric(
                    strings.importShort,
                    VosaFormatters.formatTonsFromKg(
                      total.importWeight,
                      unit: strings.tonsUnit,
                    ),
                  ),
                ),
                Expanded(
                  child: _TotalMetric(
                    strings.exportShort,
                    VosaFormatters.formatTonsFromKg(
                      total.exportWeight,
                      unit: strings.tonsUnit,
                    ),
                  ),
                ),
                Expanded(
                  child: _TotalMetric(
                    strings.closingShort,
                    VosaFormatters.formatTonsFromKg(
                      total.endingBalance,
                      unit: strings.tonsUnit,
                    ),
                  ),
                ),
              ],
            ),
          ],
        ),
      ),
    );
  }
}

class _TotalMetric extends StatelessWidget {
  const _TotalMetric(this.label, this.value);

  final String label;
  final String value;

  @override
  Widget build(BuildContext context) {
    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Text(
          label,
          style: const TextStyle(color: Colors.white60, fontSize: 11),
        ),
        const SizedBox(height: 2),
        Text(
          value,
          maxLines: 1,
          overflow: TextOverflow.ellipsis,
          style: AppTheme.tabularNumber.copyWith(
            color: Colors.white,
            fontWeight: FontWeight.w700,
            fontSize: 12.5,
          ),
        ),
      ],
    );
  }
}

class _InventoryExpandableCard extends StatelessWidget {
  const _InventoryExpandableCard({
    required this.row,
    required this.strings,
  });

  final InventoryRow row;
  final AppStrings strings;

  @override
  Widget build(BuildContext context) {
    final isNeg = row.isNegative;
    final isDark = Theme.of(context).brightness == Brightness.dark;

    return Card(
      color: isNeg
          ? (isDark
              ? VosaColors.danger.withValues(alpha: 0.16)
              : VosaColors.dangerSoft)
          : Theme.of(context).cardColor,
      shape: RoundedRectangleBorder(
        borderRadius: BorderRadius.circular(14),
        side: BorderSide(
          color: isNeg
              ? VosaColors.danger
              : (isDark ? VosaColors.darkBorder : VosaColors.border),
          width: isNeg ? 1.5 : 1,
        ),
      ),
      child: ExpansionTile(
        tilePadding: const EdgeInsets.symmetric(horizontal: 14, vertical: 6),
        childrenPadding: const EdgeInsets.fromLTRB(14, 0, 14, 14),
        title: Row(
          children: [
            Expanded(
              child: Text(
                '${row.goodName} (${row.goodQualityName})',
                style: TextStyle(
                  fontSize: 14.5,
                  fontWeight: FontWeight.w700,
                  color: isNeg ? VosaColors.danger : null,
                ),
              ),
            ),
            if (isNeg)
              Container(
                padding: const EdgeInsets.symmetric(horizontal: 6, vertical: 2),
                decoration: BoxDecoration(
                  color: VosaColors.danger,
                  borderRadius: BorderRadius.circular(6),
                ),
                child: Text(
                  strings.negativeStockBadge,
                  style: const TextStyle(
                    color: Colors.white,
                    fontSize: 10,
                    fontWeight: FontWeight.w700,
                  ),
                ),
              ),
          ],
        ),
        subtitle: Padding(
          padding: const EdgeInsets.only(top: 4),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Text(
                '${row.warehouseName} • ${row.vesselVoyageNo}',
                style: TextStyle(
                  fontSize: 12,
                  color: isDark
                      ? VosaColors.darkTextSecondary
                      : VosaColors.textSecondary,
                ),
              ),
              const SizedBox(height: 4),
              Text(
                strings.closingBalancePrefix(
                  VosaFormatters.formatKg(row.endingBalance),
                ),
                style: AppTheme.tabularNumber.copyWith(
                  fontSize: 13.5,
                  fontWeight: FontWeight.w700,
                  color: isNeg
                      ? VosaColors.danger
                      : (isDark ? VosaColors.darkAccent : VosaColors.navy),
                ),
              ),
            ],
          ),
        ),
        children: [
          const Divider(height: 14),
          _MetricRow(strings.cargoOwnerLabel, row.partnerName),
          _MetricRow(
            strings.openingBalanceLabel,
            VosaFormatters.formatKg(row.beginningBalance),
          ),
          _MetricRow(
            strings.periodImportLabel,
            VosaFormatters.formatKg(row.importWeight),
          ),
          _MetricRow(
            strings.periodExportLabel,
            VosaFormatters.formatKg(row.exportWeight),
          ),
          _MetricRow(
            strings.adjustmentLabel,
            VosaFormatters.formatKg(row.adjustment),
          ),
          _MetricRow(
            strings.stockTransferLabel,
            VosaFormatters.formatKg(row.stockTransfer),
          ),
          _MetricRow(
            strings.closingBalanceLabel,
            VosaFormatters.formatKg(row.endingBalance),
            highlightRed: isNeg,
            isBold: true,
          ),
        ],
      ),
    );
  }
}

class _MetricRow extends StatelessWidget {
  const _MetricRow(
    this.label,
    this.value, {
    this.highlightRed = false,
    this.isBold = false,
  });

  final String label;
  final String value;
  final bool highlightRed;
  final bool isBold;

  @override
  Widget build(BuildContext context) {
    final isDark = Theme.of(context).brightness == Brightness.dark;
    return Padding(
      padding: const EdgeInsets.only(bottom: 6),
      child: Row(
        children: [
          SizedBox(
            width: 125,
            child: Text(
              label,
              style: TextStyle(
                fontSize: 12.5,
                color: isDark
                    ? VosaColors.darkTextSecondary
                    : VosaColors.textSecondary,
              ),
            ),
          ),
          Expanded(
            child: Text(
              value,
              textAlign: TextAlign.end,
              style: AppTheme.tabularNumber.copyWith(
                fontSize: 13,
                fontWeight: isBold ? FontWeight.w700 : FontWeight.w500,
                color: highlightRed ? VosaColors.danger : null,
              ),
            ),
          ),
        ],
      ),
    );
  }
}
