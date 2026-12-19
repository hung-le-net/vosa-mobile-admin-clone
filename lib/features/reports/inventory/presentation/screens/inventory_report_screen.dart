import 'dart:async';

import 'package:fl_chart/fl_chart.dart';
import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../../../../core/config/app_env.dart';
import '../../../../../core/l10n/app_strings.dart';
import '../../../../../core/network/api_envelope.dart';
import '../../../../../core/network/dio_client.dart';
import '../../../../../core/network/shared_snapshot_cache.dart';
import '../../../../../core/settings/app_settings_provider.dart';
import '../../../../../core/theme/app_theme.dart';
import '../../../../../core/utils/formatters.dart';
import '../../../../../core/utils/validators.dart';
import '../../../../../core/widgets/orientation_toggle_button.dart';
import '../../../../../core/widgets/pagination_bar.dart';
import '../../../../../core/widgets/skeleton_loaders.dart';
import '../../../../../core/widgets/status_views.dart';
import '../../../../../core/widgets/sticky_header_data_table.dart';
import '../../../../../core/widgets/vosa_date_range_picker.dart';
import '../../../../../core/widgets/vosa_modal.dart';
import '../../../data/lookups_datasource.dart';
import '../../domain/inventory_models.dart';
import '../providers/inventory_provider.dart';

/// Strict Read-Only Inventory Report Screen (SPEC F4.1 / BC-VOSA-07D).
class InventoryReportScreen extends ConsumerStatefulWidget {
  const InventoryReportScreen({super.key});

  @override
  ConsumerState<InventoryReportScreen> createState() =>
      _InventoryReportScreenState();
}

class _InventoryReportScreenState extends ConsumerState<InventoryReportScreen> {
  final _searchCtrl = TextEditingController();
  Timer? _debounce;
  bool _isFilterSheetOpen = false;

  @override
  void initState() {
    super.initState();
    Future.microtask(() => ref.read(reportLookupsProvider));
  }

  @override
  void dispose() {
    _debounce?.cancel();
    _searchCtrl.dispose();
    super.dispose();
  }

  void _onKeywordChanged(String val) {
    _debounce?.cancel();
    _debounce = Timer(const Duration(milliseconds: 350), () {
      final current = ref.read(inventoryFilterProvider);
      ref
          .read(inventoryFilterProvider.notifier)
          .update(current.copyWith(keyword: val));
    });
  }

  Widget _buildSearchHeader(
    BuildContext context,
    InventoryFilter filter,
    AppStrings strings,
  ) {
    return Column(
      children: [
        Container(
          color: Theme.of(context).cardColor,
          padding: const EdgeInsets.fromLTRB(16, 10, 16, 10),
          child: Column(
            children: [
              TextField(
                key: const ValueKey('inventory_search_input'),
                controller: _searchCtrl,
                onChanged: _onKeywordChanged,
                decoration: InputDecoration(
                  hintText: strings.inventorySearchHint,
                  prefixIcon: const Icon(Icons.search),
                  isDense: true,
                  suffixIcon: _searchCtrl.text.isNotEmpty
                      ? IconButton(
                          icon: const Icon(Icons.clear, size: 18),
                          onPressed: () {
                            _searchCtrl.clear();
                            _onKeywordChanged('');
                            setState(() {});
                          },
                        )
                      : null,
                ),
              ),
              const SizedBox(height: 8),
              Row(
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
            ],
          ),
        ),
        const Divider(height: 1),
      ],
    );
  }

  @override
  Widget build(BuildContext context) {
    final filter = ref.watch(inventoryFilterProvider);
    final groupBy = ref.watch(inventoryChartGroupProvider);
    final viewState = ref.watch(inventoryViewProvider);
    final reportAsync = ref.watch(inventoryReportProvider);
    final strings = AppStrings.of(ref.watch(appSettingsProvider).language);
    final serverQuery = InventoryServerQuery.fromFilter(filter);
    final isLandscape =
        MediaQuery.orientationOf(context) == Orientation.landscape;

    return Scaffold(
      appBar: AppBar(
        leading: const OrientationToggleButton(),
        title: Text(strings.inventoryTitle),
        actions: [
          IconButton(
            key: const ValueKey('inventory_extras_toggle'),
            icon: Icon(
              viewState.showExtraPanels
                  ? Icons.unfold_less_rounded
                  : Icons.unfold_more_rounded,
            ),
            tooltip: viewState.showExtraPanels
                ? strings.hideExtraPanelsTooltip
                : strings.showExtraPanelsTooltip,
            onPressed: () =>
                ref.read(inventoryViewProvider.notifier).toggleExtraPanels(),
          ),
          IconButton(
            key: const ValueKey('inventory_view_toggle'),
            icon: Icon(
              viewState.isGridView
                  ? Icons.view_agenda_outlined
                  : Icons.table_chart_outlined,
            ),
            tooltip: viewState.isGridView
                ? strings.cardViewTooltip
                : strings.gridViewTooltip,
            onPressed: () =>
                ref.read(inventoryViewProvider.notifier).toggleGridView(),
          ),
          IconButton(
            key: const ValueKey('inventory_filter_btn'),
            icon: const Icon(Icons.filter_list_rounded),
            tooltip: strings.inventoryFilterTooltip,
            onPressed: () => _openFilterSheet(context, ref, filter, strings),
          ),
        ],
      ),
      body: reportAsync.when(
        loading: () => Column(
          children: [
            if (viewState.showExtraPanels)
              _buildSearchHeader(context, filter, strings),
            const Expanded(child: SkeletonCardList(itemCount: 5)),
          ],
        ),
        error: (err, _) => Column(
          children: [
            if (viewState.showExtraPanels)
              _buildSearchHeader(context, filter, strings),
            Expanded(
              child: ErrorRetryView(
                message: err is ApiException
                    ? err.message
                    : strings.inventoryLoadError,
                onRetry: () =>
                    ref.invalidate(inventoryRawReportProvider(serverQuery)),
              ),
            ),
          ],
        ),
        data: (data) {
          final totalItems = data.rows.length;
          final totalPages = totalItems == 0
              ? 1
              : (totalItems / viewState.pageSize).ceil();
          final safePage = viewState.currentPage.clamp(1, totalPages);
          final startIdx = (safePage - 1) * viewState.pageSize;
          final endIdx = (startIdx + viewState.pageSize) > totalItems
              ? totalItems
              : (startIdx + viewState.pageSize);
          final pageRows = startIdx >= totalItems
              ? const <InventoryRow>[]
              : data.rows.sublist(startIdx, endIdx);

          return Column(
            children: [
              if (viewState.showExtraPanels && !isLandscape)
                _buildSearchHeader(context, filter, strings),
              Expanded(
                child: RefreshIndicator(
                  onRefresh: () async {
                    SharedSnapshotCache.invalidateForDio(ref.read(dioProvider));
                    ref.invalidate(inventoryRawReportProvider(serverQuery));
                    await ref.read(
                      inventoryRawReportProvider(serverQuery).future,
                    );
                  },
                  child: CustomScrollView(
                    slivers: [
                      if (viewState.showExtraPanels && isLandscape)
                        SliverToBoxAdapter(
                          child: _buildSearchHeader(context, filter, strings),
                        ),
                      if (viewState.showExtraPanels)
                        SliverPadding(
                          padding: const EdgeInsets.fromLTRB(16, 16, 16, 0),
                          sliver: SliverToBoxAdapter(
                            child: Column(
                              crossAxisAlignment: CrossAxisAlignment.stretch,
                              children: [
                                _InventoryChartCard(
                                  groupBy: groupBy,
                                  strings: strings,
                                  points: groupBy ==
                                          InventoryChartGroupBy.warehouse
                                      ? data.byWarehouseChart
                                      : data.byProductChart,
                                  onGroupChanged: (g) => ref
                                      .read(inventoryChartGroupProvider.notifier)
                                      .select(g),
                                  onPointTap: (point, color) =>
                                      _showChartBreakdownSheet(
                                    context,
                                    groupBy: groupBy,
                                    point: point,
                                    sliceColor: color,
                                    chartPoints: groupBy ==
                                            InventoryChartGroupBy.warehouse
                                        ? data.byWarehouseChart
                                        : data.byProductChart,
                                    rows: data.rows,
                                    strings: strings,
                                  ),
                                ),
                                const SizedBox(height: 14),
                                if (data.grandTotal != null) ...[
                                  _GrandTotalCard(
                                    total: data.grandTotal!,
                                    strings: strings,
                                  ),
                                  const SizedBox(height: 14),
                                ],
                                Text(
                                  strings.inventoryDetailSectionTitle(
                                    totalItems,
                                  ),
                                  style: const TextStyle(
                                    fontSize: 15.5,
                                    fontWeight: FontWeight.w700,
                                  ),
                                ),
                                const SizedBox(height: 10),
                              ],
                            ),
                          ),
                        )
                      else
                        const SliverToBoxAdapter(child: SizedBox(height: 12)),
                      if (data.rows.isEmpty)
                        SliverPadding(
                          padding: const EdgeInsets.fromLTRB(16, 0, 16, 16),
                          sliver: SliverToBoxAdapter(
                            child: EmptyStateView(
                              title: strings.emptyInventoryTitle,
                              subtitle: strings.emptyInventorySubtitle,
                              icon: Icons.warehouse_outlined,
                            ),
                          ),
                        )
                      else if (viewState.isGridView)
                        SliverPadding(
                          padding: const EdgeInsets.fromLTRB(16, 0, 16, 16),
                          sliver: SliverToBoxAdapter(
                            child: _InventoryDataGrid(
                              rows: pageRows,
                              startIndex: startIdx,
                              strings: strings,
                            ),
                          ),
                        )
                      else
                        SliverPadding(
                          padding: const EdgeInsets.fromLTRB(16, 0, 16, 16),
                          sliver: _InventoryGroupedCardsSliver(
                            rows: data.rows,
                            strings: strings,
                          ),
                        ),
                    ],
                  ),
                ),
              ),
              if (viewState.isGridView)
                PaginationBar(
                  currentPage: safePage,
                  totalPages: totalPages,
                  totalItems: totalItems,
                  pageSize: viewState.pageSize,
                  strings: strings,
                  onPageChanged: (p) =>
                      ref.read(inventoryViewProvider.notifier).setPage(p),
                  onPageSizeChanged: (s) =>
                      ref.read(inventoryViewProvider.notifier).setPageSize(s),
                ),
            ],
          );
        },
      ),
    );
  }

  Future<void> _openFilterSheet(
    BuildContext context,
    WidgetRef ref,
    InventoryFilter current,
    AppStrings strings,
  ) async {
    if (_isFilterSheetOpen) return;
    _isFilterSheetOpen = true;
    try {
      // Reuse cached lookups; only retry in background if the previous fetch errored.
      if (ref.read(reportLookupsProvider).hasError) {
        ref.invalidate(reportLookupsProvider);
      }
      await showVosaModalSheet<void>(
        context: context,
        builder: (_) => _InventoryFilterSheet(
          current: current,
          strings: strings,
        ),
      );
    } finally {
      _isFilterSheetOpen = false;
    }
  }
}

class _InventoryFilterSheet extends ConsumerStatefulWidget {
  const _InventoryFilterSheet({
    required this.current,
    required this.strings,
  });

  final InventoryFilter current;
  final AppStrings strings;

  @override
  ConsumerState<_InventoryFilterSheet> createState() =>
      _InventoryFilterSheetState();
}

class _InventoryFilterSheetState extends ConsumerState<_InventoryFilterSheet> {
  late DateTime _start;
  late DateTime _end;
  int? _warehouseId;
  int? _vesselId;
  int? _voyageId;
  int? _partnerId;
  int? _goodId;
  late bool _onlyInStock;
  String? _dateError;

  @override
  void initState() {
    super.initState();
    _start = widget.current.startDate;
    _end = widget.current.endDate;
    _warehouseId = widget.current.warehouseId;
    _vesselId = widget.current.vesselId;
    _voyageId = widget.current.voyageId;
    _partnerId = widget.current.partnerId;
    _goodId = widget.current.goodId;
    _onlyInStock = widget.current.onlyInStock;
  }

  @override
  Widget build(BuildContext context) {
    final lookupsAsync = ref.watch(reportLookupsProvider);
    final lookups = lookupsAsync.value ??
        const ReportLookups(
          warehouses: [],
          vessels: [],
          voyages: [],
          partners: [],
          goods: [],
          plans: [],
        );
    final strings = widget.strings;

    return Padding(
      padding: EdgeInsets.fromLTRB(
        16,
        20,
        16,
        MediaQuery.of(context).viewInsets.bottom + 20,
      ),
      child: SingleChildScrollView(
        child: Column(
          mainAxisSize: MainAxisSize.min,
          crossAxisAlignment: CrossAxisAlignment.stretch,
          children: [
            Row(
              children: [
                Expanded(
                  child: Text(
                    strings.inventoryFilterSheetTitle,
                    style: const TextStyle(
                      fontSize: 16,
                      fontWeight: FontWeight.w700,
                    ),
                  ),
                ),
                if (lookupsAsync.isLoading)
                  const SizedBox(
                    width: 16,
                    height: 16,
                    child: CircularProgressIndicator(strokeWidth: 2),
                  ),
              ],
            ),
            const SizedBox(height: 14),
            OutlinedButton.icon(
              onPressed: () async {
                final picked = await showVosaDateRangePicker(
                  context: context,
                  firstDate: DateTime(2020),
                  lastDate: DateTime.now().add(const Duration(days: 1)),
                  initialDateRange: DateTimeRange(start: _start, end: _end),
                );
                if (picked != null) {
                  final err = VosaValidators.validateReportRange(
                    picked.start,
                    picked.end,
                  );
                  setState(() {
                    _dateError = err;
                    if (err == null) {
                      _start = picked.start;
                      _end = picked.end;
                    }
                  });
                }
              },
              icon: const Icon(Icons.calendar_month),
              label: Text(
                strings.dateRangeButtonLabel(
                  AppEnv.maxReportDays,
                  VosaFormatters.formatDate(_start),
                  VosaFormatters.formatDate(_end),
                ),
              ),
            ),
            if (_dateError != null) ...[
              const SizedBox(height: 6),
              Text(
                _dateError!,
                style: const TextStyle(color: VosaColors.danger, fontSize: 12),
              ),
            ],
            const SizedBox(height: 12),
            _LookupDropdown(
              label: strings.warehouseLabel,
              allLabel: strings.allOption,
              value: _warehouseId,
              options: lookups.warehouses,
              onChanged: (v) => setState(() => _warehouseId = v),
            ),
            const SizedBox(height: 10),
            _LookupDropdown(
              label: strings.vesselLabel,
              allLabel: strings.allOption,
              value: _vesselId,
              options: lookups.vessels,
              onChanged: (v) => setState(() => _vesselId = v),
            ),
            const SizedBox(height: 10),
            _LookupDropdown(
              label: strings.voyageNoLabel,
              allLabel: strings.allOption,
              value: _voyageId,
              options: lookups.voyages,
              onChanged: (v) => setState(() => _voyageId = v),
            ),
            const SizedBox(height: 10),
            _LookupDropdown(
              label: strings.cargoOwnerLabel,
              allLabel: strings.allOption,
              value: _partnerId,
              options: lookups.partners,
              onChanged: (v) => setState(() => _partnerId = v),
            ),
            const SizedBox(height: 10),
            _LookupDropdown(
              label: strings.commodityLabel,
              allLabel: strings.allOption,
              value: _goodId,
              options: lookups.goods,
              onChanged: (v) => setState(() => _goodId = v),
            ),
            CheckboxListTile(
              contentPadding: EdgeInsets.zero,
              title: Text(strings.onlyInStockCheckboxLabel),
              value: _onlyInStock,
              onChanged: (v) => setState(() => _onlyInStock = v ?? false),
            ),
            const SizedBox(height: 12),
            Row(
              children: [
                Expanded(
                  child: OutlinedButton(
                    onPressed: () {
                      ref.read(inventoryFilterProvider.notifier).reset();
                      Navigator.of(context).pop();
                    },
                    child: Text(strings.resetButton),
                  ),
                ),
                const SizedBox(width: 12),
                Expanded(
                  child: FilledButton(
                    onPressed: _dateError != null
                        ? null
                        : () {
                            ref.read(inventoryFilterProvider.notifier).update(
                                  InventoryFilter(
                                    startDate: _start,
                                    endDate: _end,
                                    keyword: widget.current.keyword,
                                    warehouseId: _warehouseId,
                                    vesselId: _vesselId,
                                    voyageId: _voyageId,
                                    partnerId: _partnerId,
                                    goodId: _goodId,
                                    onlyInStock: _onlyInStock,
                                  ),
                                );
                            Navigator.of(context).pop();
                          },
                    child: Text(strings.applyButton),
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

class _InventoryChartCard extends StatelessWidget {
  const _InventoryChartCard({
    required this.groupBy,
    required this.strings,
    required this.points,
    required this.onGroupChanged,
    required this.onPointTap,
  });

  final InventoryChartGroupBy groupBy;
  final AppStrings strings;
  final List<InventoryChartPoint> points;
  final ValueChanged<InventoryChartGroupBy> onGroupChanged;
  final void Function(InventoryChartPoint point, Color color) onPointTap;

  @override
  Widget build(BuildContext context) {
    final pts = points;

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
                selected: {groupBy},
                onSelectionChanged: (s) {
                  if (s.isNotEmpty) {
                    onGroupChanged(s.first);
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
              _InventoryPieChart(
                points: pts,
                strings: strings,
                onPointTap: onPointTap,
              ),
              const SizedBox(height: 10),
              Text(
                strings.chartTapHint,
                style: const TextStyle(
                  fontSize: 11.5,
                  color: VosaColors.textMuted,
                ),
              ),
            ],
          ],
        ),
      ),
    );
  }
}

class _InventoryPieChart extends StatelessWidget {
  const _InventoryPieChart({
    required this.points,
    required this.strings,
    required this.onPointTap,
  });

  final List<InventoryChartPoint> points;
  final AppStrings strings;
  final void Function(InventoryChartPoint point, Color color) onPointTap;

  static const _palette = <Color>[
    Color(0xFF0068B0), // Xanh dương VOSA
    Color(0xFFF97316), // Cam rực
    Color(0xFF10B981), // Xanh ngọc lục bảo
    Color(0xFF8B5CF6), // Tím nổi bật
    Color(0xFFEAB308), // Vàng hổ phách
    Color(0xFF64748B), // Xám đá (Khác)
  ];

  @override
  Widget build(BuildContext context) {
    final isLandscape =
        MediaQuery.of(context).orientation == Orientation.landscape;
    final positivePts = points.where((p) => p.valueKg > 0).toList();
    final totalPositive =
        positivePts.fold<double>(0, (sum, p) => sum + p.valueKg);
    final positiveColors = <Color>[
      for (var i = 0; i < positivePts.length; i++)
        positivePts[i].isOtherBucket
            ? VosaColors.textMuted
            : _palette[i % _palette.length],
    ];

    final sections = List.generate(positivePts.length, (i) {
      final p = positivePts[i];
      final color = positiveColors[i];
      final pct = totalPositive <= 0 ? 0.0 : (p.valueKg / totalPositive) * 100;
      final formattedPct = VosaFormatters.formatPercent(pct);
      final isSmallSlice = pct < 8;
      return PieChartSectionData(
        value: p.valueKg,
        color: color,
        radius: 48,
        title: isSmallSlice ? '' : formattedPct,
        titleStyle: const TextStyle(
          color: Colors.white,
          fontSize: 10.5,
          fontWeight: FontWeight.w700,
        ),
        badgeWidget: isSmallSlice
            ? Container(
                padding: const EdgeInsets.symmetric(horizontal: 5, vertical: 2),
                decoration: BoxDecoration(
                  color: color,
                  borderRadius: BorderRadius.circular(6),
                  border: Border.all(color: Colors.white, width: 1),
                ),
                child: Text(
                  formattedPct,
                  style: const TextStyle(
                    color: Colors.white,
                    fontSize: 9.5,
                    fontWeight: FontWeight.w700,
                  ),
                ),
              )
            : null,
        badgePositionPercentageOffset: 1.28,
      );
    });

    final pie = SizedBox(
      height: 196,
      width: 196,
      child: positivePts.isEmpty
          ? Center(
              child: Text(
                strings.noChartData,
                style: const TextStyle(color: VosaColors.textMuted),
              ),
            )
          : PieChart(
              PieChartData(
                pieTouchData: PieTouchData(
                  touchCallback: (event, response) {
                    if (event is! FlTapUpEvent) return;
                    final idx =
                        response?.touchedSection?.touchedSectionIndex ?? -1;
                    if (idx >= 0 && idx < positivePts.length) {
                      onPointTap(positivePts[idx], positiveColors[idx]);
                    }
                  },
                ),
                sections: sections,
                centerSpaceRadius: 30,
                sectionsSpace: 2,
              ),
            ),
    );

    var positiveIdx = 0;
    final legend = Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: List.generate(points.length, (i) {
        final p = points[i];
        final isNeg = p.valueKg < 0;
        final Color color;
        if (isNeg) {
          color = VosaColors.danger;
        } else if (p.valueKg > 0) {
          color = positiveColors[positiveIdx++];
        } else {
          color = VosaColors.textMuted;
        }
        final pct = totalPositive <= 0 || p.valueKg <= 0
            ? 0.0
            : (p.valueKg / totalPositive) * 100;

        return Padding(
          padding: EdgeInsets.only(bottom: i == points.length - 1 ? 0 : 4),
          child: InkWell(
            key: ValueKey('inventory_chart_legend_$i'),
            borderRadius: BorderRadius.circular(8),
            onTap: () => onPointTap(p, color),
            child: Padding(
              padding: const EdgeInsets.symmetric(horizontal: 4, vertical: 5),
              child: Row(
                children: [
                  Container(
                    width: 11,
                    height: 11,
                    decoration: BoxDecoration(
                      color: color,
                      shape: BoxShape.circle,
                    ),
                  ),
                  const SizedBox(width: 8),
                  Expanded(
                    child: Text(
                      p.label,
                      maxLines: 1,
                      overflow: TextOverflow.ellipsis,
                      style: const TextStyle(
                        fontSize: 12.5,
                        fontWeight: FontWeight.w600,
                      ),
                    ),
                  ),
                  const SizedBox(width: 8),
                  Text(
                    '${VosaFormatters.formatTonsFromKg(p.valueKg, unit: strings.tonsUnit)} (${VosaFormatters.formatPercent(pct)})',
                    style: AppTheme.tabularNumber.copyWith(
                      fontSize: 12,
                      fontWeight: FontWeight.w700,
                      color: isNeg ? VosaColors.danger : null,
                    ),
                  ),
                  const SizedBox(width: 2),
                  const Icon(
                    Icons.chevron_right,
                    size: 16,
                    color: VosaColors.textMuted,
                  ),
                ],
              ),
            ),
          ),
        );
      }),
    );

    if (isLandscape) {
      return Row(
        crossAxisAlignment: CrossAxisAlignment.center,
        children: [
          pie,
          const SizedBox(width: 20),
          Expanded(child: legend),
        ],
      );
    }

    return Column(
      children: [
        Center(child: pie),
        const SizedBox(height: 14),
        legend,
      ],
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
                      withUnit: false,
                    ),
                  ),
                ),
                Expanded(
                  child: _TotalMetric(
                    strings.importShort,
                    VosaFormatters.formatTonsFromKg(
                      total.importWeight,
                      withUnit: false,
                    ),
                  ),
                ),
                Expanded(
                  child: _TotalMetric(
                    strings.exportShort,
                    VosaFormatters.formatTonsFromKg(
                      total.exportWeight,
                      withUnit: false,
                    ),
                  ),
                ),
                Expanded(
                  child: _TotalMetric(
                    strings.closingShort,
                    VosaFormatters.formatTonsFromKg(
                      total.endingBalance,
                      withUnit: false,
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

enum _InventoryDetailCategory { exportGroup, importGroup, stockGroup }

class _InventoryGroupedCardsSliver extends StatelessWidget {
  const _InventoryGroupedCardsSliver({
    required this.rows,
    required this.strings,
  });

  final List<InventoryRow> rows;
  final AppStrings strings;

  @override
  Widget build(BuildContext context) {
    final exportRows = rows.where((r) => r.exportWeight > 0).toList()
      ..sort((a, b) => b.exportWeight.compareTo(a.exportWeight));
    final importRows = rows.where((r) => r.importWeight > 0).toList()
      ..sort((a, b) => b.importWeight.compareTo(a.importWeight));
    final stockRows = [...rows]
      ..sort((a, b) {
        if (a.isNegative != b.isNegative) return a.isNegative ? -1 : 1;
        return b.endingBalance.compareTo(a.endingBalance);
      });

    final groups = <({
      _InventoryDetailCategory category,
      List<InventoryRow> items,
    })>[
      (category: _InventoryDetailCategory.exportGroup, items: exportRows),
      (category: _InventoryDetailCategory.importGroup, items: importRows),
      (category: _InventoryDetailCategory.stockGroup, items: stockRows),
    ];

    return SliverList(
      delegate: SliverChildBuilderDelegate(
        (context, idx) {
          final group = groups[idx];
          return Padding(
            padding: EdgeInsets.only(bottom: idx == groups.length - 1 ? 0 : 10),
            child: _InventoryGroupCard(
              category: group.category,
              rows: group.items,
              strings: strings,
            ),
          );
        },
        childCount: groups.length,
      ),
    );
  }
}

class _InventoryGroupCard extends StatefulWidget {
  const _InventoryGroupCard({
    required this.category,
    required this.rows,
    required this.strings,
  });

  final _InventoryDetailCategory category;
  final List<InventoryRow> rows;
  final AppStrings strings;

  @override
  State<_InventoryGroupCard> createState() => _InventoryGroupCardState();
}

class _InventoryGroupCardState extends State<_InventoryGroupCard> {
  static const int _initialLimit = 10;
  static const int _loadStep = 20;
  int _visibleLimit = _initialLimit;

  @override
  void didUpdateWidget(covariant _InventoryGroupCard oldWidget) {
    super.didUpdateWidget(oldWidget);
    if (oldWidget.rows.length != widget.rows.length) {
      _visibleLimit = _initialLimit;
    }
  }

  @override
  Widget build(BuildContext context) {
    final rows = widget.rows;
    final category = widget.category;
    final strings = widget.strings;
    final isDark = Theme.of(context).brightness == Brightness.dark;
    final negCount = rows.where((r) => r.isNegative).length;

    final String title;
    final Color badgeBg;
    final Color badgeFg;
    final IconData icon;
    final double totalKg;
    final Key groupKey;

    switch (category) {
      case _InventoryDetailCategory.exportGroup:
        groupKey = const ValueKey('inventory_group_export');
        title = strings.inventoryGroupExportTitle;
        badgeBg = VosaColors.infoSoft;
        badgeFg = VosaColors.info;
        icon = Icons.north_east_rounded;
        totalKg = rows.fold<double>(0, (s, r) => s + r.exportWeight);
      case _InventoryDetailCategory.importGroup:
        groupKey = const ValueKey('inventory_group_import');
        title = strings.inventoryGroupImportTitle;
        badgeBg = VosaColors.successSoft;
        badgeFg = VosaColors.teal;
        icon = Icons.south_west_rounded;
        totalKg = rows.fold<double>(0, (s, r) => s + r.importWeight);
      case _InventoryDetailCategory.stockGroup:
        groupKey = const ValueKey('inventory_group_stock');
        title = strings.inventoryGroupStockTitle;
        badgeBg = negCount > 0
            ? VosaColors.dangerSoft
            : (isDark
                ? VosaColors.darkAccent.withValues(alpha: 0.16)
                : VosaColors.navy.withValues(alpha: 0.1));
        badgeFg = negCount > 0
            ? VosaColors.danger
            : (isDark ? VosaColors.darkAccent : VosaColors.navy);
        icon = Icons.inventory_2_outlined;
        totalKg = rows.fold<double>(0, (s, r) => s + r.endingBalance);
    }

    final visibleRows = rows.take(_visibleLimit).toList(growable: false);
    final remaining = rows.length - visibleRows.length;

    return Card(
      clipBehavior: Clip.antiAlias,
      child: Theme(
        data: Theme.of(context).copyWith(dividerColor: Colors.transparent),
        child: ExpansionTile(
          key: groupKey,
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
                child: Row(
                  mainAxisSize: MainAxisSize.min,
                  children: [
                    Icon(icon, size: 14, color: badgeFg),
                    const SizedBox(width: 4),
                    Text(
                      title,
                      style: TextStyle(
                        fontSize: 12.5,
                        fontWeight: FontWeight.w700,
                        color: badgeFg,
                      ),
                    ),
                  ],
                ),
              ),
              const SizedBox(width: 8),
              Text(
                strings.inventoryGroupCountLabel(rows.length),
                style: TextStyle(
                  fontSize: 13,
                  fontWeight: FontWeight.w700,
                  color: isDark
                      ? VosaColors.darkTextPrimary
                      : VosaColors.textPrimary,
                ),
              ),
              if (category == _InventoryDetailCategory.stockGroup &&
                  negCount > 0) ...[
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
                    strings.inventoryNegativeCountBadge(negCount),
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
            padding: const EdgeInsets.only(top: 6),
            child: Text(
              VosaFormatters.formatKg(totalKg),
              style: AppTheme.tabularNumber.copyWith(
                fontSize: 14,
                fontWeight: FontWeight.w800,
                color: (category == _InventoryDetailCategory.stockGroup &&
                        totalKg < 0)
                    ? VosaColors.danger
                    : badgeFg,
              ),
            ),
          ),
          children: rows.isEmpty
              ? [
                  Padding(
                    padding: const EdgeInsets.symmetric(vertical: 12),
                    child: Text(
                      strings.inventoryNoGroupRowsMsg(title.toLowerCase()),
                      style: const TextStyle(
                        fontSize: 13,
                        color: VosaColors.textMuted,
                      ),
                    ),
                  ),
                ]
              : [
                  for (final row in visibleRows)
                    Padding(
                      padding: const EdgeInsets.only(top: 6),
                      child: _InventorySummaryChildCard(
                        row: row,
                        strings: strings,
                        category: category,
                      ),
                    ),
                  if (remaining > 0 || _visibleLimit > _initialLimit)
                    Padding(
                      padding: const EdgeInsets.only(top: 10),
                      child: Row(
                        children: [
                          if (remaining > 0)
                            Expanded(
                              child: OutlinedButton.icon(
                                onPressed: () => setState(
                                  () => _visibleLimit += _loadStep,
                                ),
                                icon: const Icon(Icons.expand_more, size: 18),
                                label: Text(strings.showMoreItems(remaining)),
                              ),
                            ),
                          if (remaining > 0 && _visibleLimit > _initialLimit)
                            const SizedBox(width: 8),
                          if (_visibleLimit > _initialLimit)
                            TextButton(
                              onPressed: () => setState(
                                () => _visibleLimit = _initialLimit,
                              ),
                              child: Text(strings.showLessItems),
                            ),
                        ],
                      ),
                    ),
                ],
        ),
      ),
    );
  }
}

class _InventorySummaryChildCard extends StatelessWidget {
  const _InventorySummaryChildCard({
    required this.row,
    required this.strings,
    this.category = _InventoryDetailCategory.stockGroup,
  });

  final InventoryRow row;
  final AppStrings strings;
  final _InventoryDetailCategory category;

  @override
  Widget build(BuildContext context) {
    final isNeg = row.isNegative;
    final isDark = Theme.of(context).brightness == Brightness.dark;

    return Card(
      clipBehavior: Clip.antiAlias,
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
      child: InkWell(
        borderRadius: BorderRadius.circular(14),
        onTap: () => _showInventoryRowDetail(context, row, strings),
        child: Padding(
          padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 10),
          child: Row(
            children: [
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Row(
                      children: [
                        Expanded(
                          child: Text(
                            '${row.goodName} (${row.goodQualityName})',
                            maxLines: 1,
                            overflow: TextOverflow.ellipsis,
                            style: TextStyle(
                              fontSize: 13.5,
                              fontWeight: FontWeight.w700,
                              color: isNeg ? VosaColors.danger : null,
                            ),
                          ),
                        ),
                        if (isNeg) ...[
                          const SizedBox(width: 6),
                          Container(
                            padding: const EdgeInsets.symmetric(
                              horizontal: 6,
                              vertical: 2,
                            ),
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
                      ],
                    ),
                    const SizedBox(height: 4),
                    Row(
                      children: [
                        Expanded(
                          child: Text(
                            '${row.warehouseName} • ${row.vesselVoyageNo}',
                            maxLines: 1,
                            overflow: TextOverflow.ellipsis,
                            style: TextStyle(
                              fontSize: 11.5,
                              color: isDark
                                  ? VosaColors.darkTextSecondary
                                  : VosaColors.textSecondary,
                            ),
                          ),
                        ),
                        const SizedBox(width: 8),
                        Text(
                          switch (category) {
                            _InventoryDetailCategory.exportGroup =>
                              strings.exportPeriodPrefix(
                                VosaFormatters.formatKg(row.exportWeight),
                              ),
                            _InventoryDetailCategory.importGroup =>
                              strings.importPeriodPrefix(
                                VosaFormatters.formatKg(row.importWeight),
                              ),
                            _InventoryDetailCategory.stockGroup =>
                              strings.closingBalancePrefix(
                                VosaFormatters.formatKg(row.endingBalance),
                              ),
                          },
                          style: AppTheme.tabularNumber.copyWith(
                            fontSize: 12.5,
                            fontWeight: FontWeight.w700,
                            color: switch (category) {
                              _InventoryDetailCategory.exportGroup =>
                                VosaColors.info,
                              _InventoryDetailCategory.importGroup =>
                                VosaColors.teal,
                              _InventoryDetailCategory.stockGroup => isNeg
                                  ? VosaColors.danger
                                  : (isDark
                                      ? VosaColors.darkAccent
                                      : VosaColors.navy),
                            },
                          ),
                        ),
                      ],
                    ),
                  ],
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
        ),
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

class _InventoryDataGrid extends StatelessWidget {
  const _InventoryDataGrid({
    required this.rows,
    required this.startIndex,
    required this.strings,
  });

  final List<InventoryRow> rows;
  final int startIndex;
  final AppStrings strings;

  @override
  Widget build(BuildContext context) {
    final isDark = Theme.of(context).brightness == Brightness.dark;
    final evenBg = isDark
        ? VosaColors.darkSurface
        : VosaColors.surface.withValues(alpha: 0.55);

    return StickyHeaderDataTable(
      tableKey: const ValueKey('inventory_data_grid'),
      columnSpacing: 16,
      horizontalMargin: 12,
      columns: [
        DataColumn(
          columnWidth: const FixedColumnWidth(68),
          label: Text(strings.colView),
        ),
        DataColumn(
          columnWidth: const FixedColumnWidth(54),
          label: Text(strings.colNo),
          numeric: true,
        ),
        DataColumn(
          columnWidth: const FixedColumnWidth(180),
          label: Text(strings.colCommodity),
        ),
        DataColumn(
          columnWidth: const FixedColumnWidth(164),
          label: Text(strings.colClosingStock),
          numeric: true,
        ),
        DataColumn(
          columnWidth: const FixedColumnWidth(145),
          label: Text(strings.colWarehouse),
        ),
        DataColumn(
          columnWidth: const FixedColumnWidth(112),
          label: Text(strings.openingShort),
          numeric: true,
        ),
        DataColumn(
          columnWidth: const FixedColumnWidth(112),
          label: Text(strings.importShort),
          numeric: true,
        ),
        DataColumn(
          columnWidth: const FixedColumnWidth(112),
          label: Text(strings.exportShort),
          numeric: true,
        ),
        DataColumn(
          columnWidth: const FixedColumnWidth(235),
          label: Text(strings.voyageNoLabel),
        ),
        DataColumn(
          columnWidth: const FixedColumnWidth(185),
          label: Text(strings.cargoOwnerLabel),
        ),
      ],
      rows: List.generate(rows.length, (i) {
        final r = rows[i];
        final isNeg = r.isNegative;
        return DataRow(
          color: WidgetStatePropertyAll(
            isNeg
                ? (isDark
                    ? VosaColors.danger.withValues(alpha: 0.18)
                    : VosaColors.dangerSoft)
                : (i.isOdd ? evenBg : Theme.of(context).cardColor),
          ),
          onSelectChanged: (_) =>
              _showInventoryRowDetail(context, r, strings),
          cells: [
            DataCell(
              IconButton(
                key: ValueKey('inventory_view_row_${startIndex + i}'),
                icon: const Icon(Icons.visibility_outlined, size: 18),
                tooltip: strings.viewDetailTooltip,
                visualDensity: VisualDensity.compact,
                onPressed: () =>
                    _showInventoryRowDetail(context, r, strings),
              ),
            ),
            DataCell(Text('${startIndex + i + 1}')),
            DataCell(
              Text(
                '${r.goodName} (${r.goodQualityName})',
                maxLines: 2,
                overflow: TextOverflow.ellipsis,
                style: const TextStyle(fontWeight: FontWeight.w600),
              ),
            ),
            DataCell(
              Text(
                VosaFormatters.formatTonsFromKg(
                  r.endingBalance,
                  unit: strings.tonsUnit,
                ),
                style: AppTheme.tabularNumber.copyWith(
                  fontWeight: FontWeight.w700,
                  color: isNeg ? VosaColors.danger : VosaColors.teal,
                ),
              ),
            ),
            DataCell(
              Text(
                r.warehouseName,
                maxLines: 1,
                overflow: TextOverflow.ellipsis,
              ),
            ),
            DataCell(
              Text(
                VosaFormatters.formatTonsFromKg(
                  r.beginningBalance,
                  withUnit: false,
                ),
                style: AppTheme.tabularNumber,
              ),
            ),
            DataCell(
              Text(
                VosaFormatters.formatTonsFromKg(
                  r.importWeight,
                  withUnit: false,
                ),
                style: AppTheme.tabularNumber,
              ),
            ),
            DataCell(
              Text(
                VosaFormatters.formatTonsFromKg(
                  r.exportWeight,
                  withUnit: false,
                ),
                style: AppTheme.tabularNumber,
              ),
            ),
            DataCell(
              Text(
                r.vesselVoyageNo,
                maxLines: 1,
                overflow: TextOverflow.ellipsis,
              ),
            ),
            DataCell(
              Text(
                r.partnerName,
                maxLines: 1,
                overflow: TextOverflow.ellipsis,
              ),
            ),
          ],
        );
      }),
    );
  }
}

void _showInventoryRowDetail(
  BuildContext context,
  InventoryRow row,
  AppStrings strings,
) {
  showVosaModalSheet<void>(
    context: context,
    builder: (ctx) => SingleChildScrollView(
      padding: const EdgeInsets.fromLTRB(20, 14, 20, 20),
      child: Column(
        mainAxisSize: MainAxisSize.min,
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: [
          Text(
            '${row.goodName} (${row.goodQualityName})',
            style: const TextStyle(fontSize: 16.5, fontWeight: FontWeight.w700),
          ),
          const SizedBox(height: 12),
          _MetricRow(strings.warehouseLabel, row.warehouseName),
          _MetricRow(strings.voyageNoLabel, row.vesselVoyageNo),
          _MetricRow(strings.cargoOwnerLabel, row.partnerName),
          const Divider(height: 18),
          _MetricRow(
            strings.openingBalanceLabel,
            VosaFormatters.formatTonsFromKg(
              row.beginningBalance,
              unit: strings.tonsUnit,
            ),
          ),
          _MetricRow(
            strings.importShort,
            VosaFormatters.formatTonsFromKg(
              row.importWeight,
              unit: strings.tonsUnit,
            ),
          ),
          _MetricRow(
            strings.exportShort,
            VosaFormatters.formatTonsFromKg(
              row.exportWeight,
              unit: strings.tonsUnit,
            ),
          ),
          _MetricRow(
            strings.adjustmentLabel,
            VosaFormatters.formatTonsFromKg(
              row.adjustment,
              unit: strings.tonsUnit,
            ),
          ),
          _MetricRow(
            strings.stockTransferLabel,
            VosaFormatters.formatTonsFromKg(
              row.stockTransfer,
              unit: strings.tonsUnit,
            ),
          ),
          _MetricRow(
            strings.closingBalanceLabel,
            VosaFormatters.formatTonsFromKg(
              row.endingBalance,
              unit: strings.tonsUnit,
            ),
            isBold: true,
            highlightRed: row.isNegative,
          ),
        ],
      ),
    ),
  );
}

void _showChartBreakdownSheet(
  BuildContext context, {
  required InventoryChartGroupBy groupBy,
  required InventoryChartPoint point,
  required Color sliceColor,
  required List<InventoryChartPoint> chartPoints,
  required List<InventoryRow> rows,
  required AppStrings strings,
}) {
  final isByWarehouse = groupBy == InventoryChartGroupBy.warehouse;
  final topLabels = chartPoints
      .where((e) => !e.isOtherBucket)
      .map((e) => e.label)
      .toSet();

  final matchedRows = rows.where((r) {
    final key = isByWarehouse ? r.warehouseName : r.goodName;
    if (point.isOtherBucket) return !topLabels.contains(key);
    return key == point.label;
  }).toList();

  // Group matched rows by the complementary dimension (Commodity per Warehouse
  // or Warehouse per Commodity) so multi-lot balances aggregate cleanly.
  final grouped = <String, List<InventoryRow>>{};
  for (final r in matchedRows) {
    final targetKey = isByWarehouse ? r.goodName : r.warehouseName;
    grouped.putIfAbsent(targetKey, () => []).add(r);
  }

  final entries = grouped.entries.map((e) {
    final ending = e.value.fold<double>(0, (s, r) => s + r.endingBalance);
    return (label: e.key, endingKg: ending, lots: e.value);
  }).toList()
    ..sort((a, b) => b.endingKg.abs().compareTo(a.endingKg.abs()));

  final title = isByWarehouse
      ? strings.goodsByWarehouseSheetTitle(point.label)
      : strings.warehousesByGoodSheetTitle(point.label);
  final totalSliceKg = point.valueKg;

  showVosaModalSheet<void>(
    context: context,
    builder: (ctx) {
      final isDark = Theme.of(ctx).brightness == Brightness.dark;
      return DraggableScrollableSheet(
        expand: false,
        initialChildSize: 0.62,
        maxChildSize: 0.9,
        minChildSize: 0.4,
        builder: (_, scrollCtrl) => ListView(
          controller: scrollCtrl,
          padding: const EdgeInsets.all(18),
          children: [
            Center(
              child: Container(
                width: 40,
                height: 4,
                decoration: BoxDecoration(
                  color: VosaColors.border,
                  borderRadius: BorderRadius.circular(4),
                ),
              ),
            ),
            const SizedBox(height: 14),
            Row(
              children: [
                Container(
                  width: 14,
                  height: 14,
                  decoration: BoxDecoration(
                    color: sliceColor,
                    shape: BoxShape.circle,
                  ),
                ),
                const SizedBox(width: 10),
                Expanded(
                  child: Text(
                    title,
                    style: const TextStyle(
                      fontSize: 16,
                      fontWeight: FontWeight.w700,
                    ),
                  ),
                ),
                const SizedBox(width: 8),
                Text(
                  VosaFormatters.formatTonsFromKg(
                    totalSliceKg,
                    unit: strings.tonsUnit,
                  ),
                  style: AppTheme.tabularNumber.copyWith(
                    fontSize: 14,
                    fontWeight: FontWeight.w800,
                    color: totalSliceKg < 0
                        ? VosaColors.danger
                        : (isDark ? VosaColors.darkAccent : VosaColors.navy),
                  ),
                ),
              ],
            ),
            const SizedBox(height: 12),
            if (entries.isEmpty)
              Padding(
                padding: const EdgeInsets.symmetric(vertical: 24),
                child: Center(
                  child: Text(
                    strings.noBreakdownDataMsg,
                    style: const TextStyle(color: VosaColors.textMuted),
                  ),
                ),
              )
            else
              ...entries.map((entry) {
                final isNeg = entry.endingKg < 0;
                return Card(
                  margin: const EdgeInsets.only(bottom: 10),
                  child: Padding(
                    padding: const EdgeInsets.all(12),
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Row(
                          children: [
                            Expanded(
                              child: Text(
                                entry.label,
                                style: TextStyle(
                                  fontSize: 14,
                                  fontWeight: FontWeight.w700,
                                  color: isDark
                                      ? VosaColors.darkAccent
                                      : VosaColors.navy,
                                ),
                              ),
                            ),
                            Container(
                              padding: const EdgeInsets.symmetric(
                                horizontal: 7,
                                vertical: 2,
                              ),
                              decoration: BoxDecoration(
                                color: isDark
                                    ? VosaColors.darkSurface
                                    : VosaColors.surface,
                                borderRadius: BorderRadius.circular(8),
                              ),
                              child: Text(
                                strings.lotCountBadge(entry.lots.length),
                                style: const TextStyle(
                                  fontSize: 11,
                                  fontWeight: FontWeight.w600,
                                ),
                              ),
                            ),
                            const SizedBox(width: 8),
                            Text(
                              VosaFormatters.formatTonsFromKg(
                                entry.endingKg,
                                unit: strings.tonsUnit,
                              ),
                              style: AppTheme.tabularNumber.copyWith(
                                fontSize: 13.5,
                                fontWeight: FontWeight.w800,
                                color:
                                    isNeg ? VosaColors.danger : VosaColors.teal,
                              ),
                            ),
                          ],
                        ),
                        const Divider(height: 14),
                        ...entry.lots.map((lot) {
                          final contextLabel = point.isOtherBucket
                              ? '${isByWarehouse ? lot.warehouseName : lot.goodName} • '
                              : '';
                          return InkWell(
                            borderRadius: BorderRadius.circular(8),
                            onTap: () =>
                                _showInventoryRowDetail(ctx, lot, strings),
                            child: Padding(
                              padding: const EdgeInsets.symmetric(vertical: 4),
                              child: Row(
                                children: [
                                  Expanded(
                                    child: Text(
                                      '$contextLabel${lot.goodQualityName} • ${lot.vesselVoyageNo} • ${lot.partnerName}',
                                      style: TextStyle(
                                        fontSize: 12,
                                        color: isDark
                                            ? VosaColors.darkTextSecondary
                                            : VosaColors.textSecondary,
                                      ),
                                    ),
                                  ),
                                  const SizedBox(width: 8),
                                  Text(
                                    VosaFormatters.formatTonsFromKg(
                                      lot.endingBalance,
                                      unit: strings.tonsUnit,
                                    ),
                                    style: AppTheme.tabularNumber.copyWith(
                                      fontSize: 12,
                                      fontWeight: FontWeight.w700,
                                      color: lot.isNegative
                                          ? VosaColors.danger
                                          : null,
                                    ),
                                  ),
                                ],
                              ),
                            ),
                          );
                        }),
                      ],
                    ),
                  ),
                );
              }),
          ],
        ),
      );
    },
  );
}
