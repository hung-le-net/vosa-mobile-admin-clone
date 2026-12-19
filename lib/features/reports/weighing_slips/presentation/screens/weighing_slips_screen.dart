import 'dart:async';

import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../../../../core/config/app_env.dart';
import '../../../../../core/l10n/app_strings.dart';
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
import '../../domain/weighing_slip_models.dart';
import '../providers/weighing_slips_provider.dart';

/// Strict Read-Only Weighing Slips Statistics Screen (SPEC F4.2 / BC-VOSA-08).
class WeighingSlipsScreen extends ConsumerStatefulWidget {
  const WeighingSlipsScreen({super.key});

  @override
  ConsumerState<WeighingSlipsScreen> createState() =>
      _WeighingSlipsScreenState();
}

class _WeighingSlipsScreenState extends ConsumerState<WeighingSlipsScreen> {
  final _searchCtrl = TextEditingController();
  final _carPlateCtrl = TextEditingController();
  final _scrollCtrl = ScrollController();
  Timer? _debounce;
  bool _isFilterSheetOpen = false;

  @override
  void initState() {
    super.initState();
    _scrollCtrl.addListener(_onScroll);
    Future.microtask(() => ref.read(reportLookupsProvider));
  }

  void _onScroll() {
    if (!mounted) return;
    final state = ref.read(weighingSlipsProvider);
    if (state.isGridView) return;
    if (_scrollCtrl.position.pixels >=
        _scrollCtrl.position.maxScrollExtent - 240) {
      ref.read(weighingSlipsProvider.notifier).loadMore();
    }
  }

  @override
  void dispose() {
    _debounce?.cancel();
    _searchCtrl.dispose();
    _carPlateCtrl.dispose();
    _scrollCtrl.dispose();
    super.dispose();
  }

  void _onSearchChanged() {
    _debounce?.cancel();
    _debounce = Timer(const Duration(milliseconds: 400), () {
      final current = ref.read(weighingSlipsProvider).filter;
      ref.read(weighingSlipsProvider.notifier).updateFilter(
            current.copyWith(
              slipNumber: _searchCtrl.text,
              carPlate: _carPlateCtrl.text,
            ),
          );
    });
  }

  Widget _buildSearchHeader(
    BuildContext context,
    WeighingSlipsListState state,
    AppStrings strings,
  ) {
    return Column(
      children: [
        Container(
          color: Theme.of(context).cardColor,
          padding: const EdgeInsets.fromLTRB(16, 10, 16, 10),
          child: Column(
            children: [
              Row(
                children: [
                  Expanded(
                    child: TextField(
                      key: const ValueKey('weighing_search_slip'),
                      controller: _searchCtrl,
                      onChanged: (_) {
                        setState(() {});
                        _onSearchChanged();
                      },
                      decoration: InputDecoration(
                        hintText: strings.searchSlipHint,
                        prefixIcon: const Icon(
                          Icons.receipt_long_outlined,
                          size: 18,
                        ),
                        isDense: true,
                        suffixIcon: _searchCtrl.text.isNotEmpty
                            ? IconButton(
                                icon: const Icon(Icons.clear, size: 16),
                                onPressed: () {
                                  _searchCtrl.clear();
                                  setState(() {});
                                  _onSearchChanged();
                                },
                              )
                            : null,
                      ),
                    ),
                  ),
                  const SizedBox(width: 8),
                  Expanded(
                    child: TextField(
                      key: const ValueKey('weighing_search_car'),
                      controller: _carPlateCtrl,
                      onChanged: (_) {
                        setState(() {});
                        _onSearchChanged();
                      },
                      decoration: InputDecoration(
                        hintText: strings.searchCarPlateHint,
                        prefixIcon: const Icon(
                          Icons.local_shipping_outlined,
                          size: 18,
                        ),
                        isDense: true,
                        suffixIcon: _carPlateCtrl.text.isNotEmpty
                            ? IconButton(
                                icon: const Icon(Icons.clear, size: 16),
                                onPressed: () {
                                  _carPlateCtrl.clear();
                                  setState(() {});
                                  _onSearchChanged();
                                },
                              )
                            : null,
                      ),
                    ),
                  ),
                ],
              ),
              const SizedBox(height: 10),
              _SummaryStrip(state: state, strings: strings),
            ],
          ),
        ),
        const Divider(height: 1),
      ],
    );
  }

  @override
  Widget build(BuildContext context) {
    final state = ref.watch(weighingSlipsProvider);
    final strings = AppStrings.of(ref.watch(appSettingsProvider).language);
    final hasStaticSearchHeader =
        state.showExtraPanels && state.items.isEmpty;

    return Scaffold(
      appBar: AppBar(
        leading: const OrientationToggleButton(),
        title: Text(strings.weighingSlipsTitle),
        actions: [
          IconButton(
            key: const ValueKey('weighing_extras_toggle'),
            icon: Icon(
              state.showExtraPanels
                  ? Icons.unfold_less_rounded
                  : Icons.unfold_more_rounded,
            ),
            tooltip: state.showExtraPanels
                ? strings.hideExtraPanelsTooltip
                : strings.showExtraPanelsTooltip,
            onPressed: () =>
                ref.read(weighingSlipsProvider.notifier).toggleExtraPanels(),
          ),
          IconButton(
            key: const ValueKey('weighing_view_toggle'),
            icon: Icon(
              state.isGridView
                  ? Icons.view_agenda_outlined
                  : Icons.table_chart_outlined,
            ),
            tooltip: state.isGridView
                ? strings.cardViewTooltip
                : strings.gridViewTooltip,
            onPressed: () =>
                ref.read(weighingSlipsProvider.notifier).toggleViewMode(),
          ),
          IconButton(
            key: const ValueKey('weighing_filter_btn'),
            icon: const Icon(Icons.filter_list_rounded),
            tooltip: strings.weighingFilterTooltip,
            onPressed: () => _openFilterSheet(state.filter, strings),
          ),
        ],
      ),
      body: Column(
        children: [
          if (hasStaticSearchHeader)
            _buildSearchHeader(context, state, strings),
          Expanded(child: _buildBody(state, strings)),
          if (state.isGridView)
            PaginationBar(
              currentPage: state.page,
              totalPages: state.totalPages,
              totalItems: state.totalItems,
              pageSize: state.pageSize,
              isLoading: state.isLoading,
              strings: strings,
              onPageChanged: (p) =>
                  ref.read(weighingSlipsProvider.notifier).goToPage(p),
              onPageSizeChanged: (s) =>
                  ref.read(weighingSlipsProvider.notifier).setPageSize(s),
            ),
        ],
      ),
    );
  }

  Widget _buildBody(WeighingSlipsListState state, AppStrings strings) {
    if (state.isLoading && state.items.isEmpty) {
      return const SkeletonCardList(itemCount: 6);
    }
    if (state.error != null && state.items.isEmpty) {
      return ErrorRetryView(
        message: state.error!,
        onRetry: () => ref.read(weighingSlipsProvider.notifier).refresh(),
      );
    }
    if (state.items.isEmpty) {
      return RefreshIndicator(
        onRefresh: () => ref.read(weighingSlipsProvider.notifier).refresh(),
        child: ListView(
          children: [
            const SizedBox(height: 80),
            EmptyStateView(
              title: strings.emptySlipsTitle,
              subtitle: strings.emptySlipsSubtitle,
              icon: Icons.scale_outlined,
            ),
          ],
        ),
      );
    }

    if (state.isGridView) {
      return RefreshIndicator(
        onRefresh: () => ref.read(weighingSlipsProvider.notifier).refresh(),
        child: CustomScrollView(
          physics: const AlwaysScrollableScrollPhysics(),
          slivers: [
            if (state.showExtraPanels)
              SliverToBoxAdapter(
                child: _buildSearchHeader(context, state, strings),
              ),
            SliverPadding(
              padding: const EdgeInsets.all(16),
              sliver: SliverToBoxAdapter(
                child: _WeighingSlipsDataGrid(
                  slips: state.items,
                  strings: strings,
                  onRowTap: (slip) =>
                      showWeighingSlipDetailSheet(context, slip, strings),
                ),
              ),
            ),
          ],
        ),
      );
    }

    final importSlips = state.items.where((s) => s.isImport).toList();
    final exportSlips = state.items.where((s) => !s.isImport).toList();
    final groups = <(bool isImport, List<WeighingSlip> slips)>[
      if (importSlips.isNotEmpty) (true, importSlips),
      if (exportSlips.isNotEmpty) (false, exportSlips),
    ];

    return RefreshIndicator(
      onRefresh: () => ref.read(weighingSlipsProvider.notifier).refresh(),
      child: CustomScrollView(
        controller: _scrollCtrl,
        physics: const AlwaysScrollableScrollPhysics(),
        slivers: [
          if (state.showExtraPanels)
            SliverToBoxAdapter(
              child: _buildSearchHeader(context, state, strings),
            ),
          SliverPadding(
            padding: const EdgeInsets.all(16),
            sliver: SliverList(
              delegate: SliverChildListDelegate([
                if (state.isLoadingAllItems) ...[
                  const LinearProgressIndicator(minHeight: 2),
                  const SizedBox(height: 10),
                ],
                for (var i = 0; i < groups.length; i++) ...[
                  if (i > 0) const SizedBox(height: 10),
                  _WeighingSlipGroupCard(
                    isImport: groups[i].$1,
                    slips: groups[i].$2,
                    strings: strings,
                    onSlipTap: (slip) =>
                        showWeighingSlipDetailSheet(context, slip, strings),
                  ),
                ],
                if (state.isLoadingMore)
                  const Padding(
                    padding: EdgeInsets.symmetric(vertical: 14),
                    child: Center(
                      child: CircularProgressIndicator(strokeWidth: 2),
                    ),
                  )
                else if (!state.isLoadingAllItems &&
                    state.hasMore &&
                    state.items.length < state.totalItems)
                  Padding(
                    padding: const EdgeInsets.only(top: 12),
                    child: Center(
                      child: OutlinedButton.icon(
                        key: const ValueKey('weighing_load_more_btn'),
                        onPressed: () =>
                            ref.read(weighingSlipsProvider.notifier).loadMore(),
                        icon: const Icon(Icons.expand_more_rounded, size: 18),
                        label: Text(
                          strings.loadMoreSlipsLabel(
                            state.items.length,
                            state.totalItems,
                          ),
                        ),
                      ),
                    ),
                  ),
              ]),
            ),
          ),
        ],
      ),
    );
  }

  Future<void> _openFilterSheet(
    WeighingSlipFilter current,
    AppStrings strings,
  ) async {
    if (_isFilterSheetOpen) return;
    _isFilterSheetOpen = true;
    try {
      if (ref.read(reportLookupsProvider).hasError) {
        ref.invalidate(reportLookupsProvider);
      }
      await showVosaModalSheet<void>(
        context: context,
        builder: (_) => _WeighingSlipsFilterSheet(
          current: current,
          strings: strings,
          slipNumberText: _searchCtrl.text,
          carPlateText: _carPlateCtrl.text,
        ),
      );
    } finally {
      _isFilterSheetOpen = false;
    }
  }
}

class _WeighingSlipsFilterSheet extends ConsumerStatefulWidget {
  const _WeighingSlipsFilterSheet({
    required this.current,
    required this.strings,
    required this.slipNumberText,
    required this.carPlateText,
  });

  final WeighingSlipFilter current;
  final AppStrings strings;
  final String slipNumberText;
  final String carPlateText;

  @override
  ConsumerState<_WeighingSlipsFilterSheet> createState() =>
      _WeighingSlipsFilterSheetState();
}

class _WeighingSlipsFilterSheetState
    extends ConsumerState<_WeighingSlipsFilterSheet> {
  late int? _planId;
  late int? _warehouseId;
  late int? _goodId;
  late int? _partnerId;
  late int? _direction;
  late int? _inputMode;
  late DateTime _start;
  late DateTime _end;
  String? _dateError;
  late final TextEditingController _refCtrl;

  @override
  void initState() {
    super.initState();
    _planId = widget.current.planId;
    _warehouseId = widget.current.warehouseId;
    _goodId = widget.current.goodId;
    _partnerId = widget.current.partnerId;
    _direction = widget.current.direction;
    _inputMode = widget.current.inputMode;
    _start = widget.current.startDate;
    _end = widget.current.endDate;
    _refCtrl = TextEditingController(text: widget.current.referenceKeyword);
  }

  @override
  void dispose() {
    _refCtrl.dispose();
    super.dispose();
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
                    strings.weighingFilterSheetTitle,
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
            if (_dateError != null)
              Padding(
                padding: const EdgeInsets.only(top: 6),
                child: Text(
                  _dateError!,
                  style:
                      const TextStyle(color: VosaColors.danger, fontSize: 12),
                ),
              ),
            const SizedBox(height: 12),
            DropdownButtonFormField<int?>(
              initialValue: _direction,
              decoration: InputDecoration(
                labelText: strings.cargoDirectionLabel,
                isDense: true,
              ),
              items: [
                DropdownMenuItem(
                  value: null,
                  child: Text(strings.allOption),
                ),
                DropdownMenuItem(
                  value: 1,
                  child: Text(strings.importWarehouse),
                ),
                DropdownMenuItem(
                  value: 2,
                  child: Text(strings.exportWarehouse),
                ),
              ],
              onChanged: (v) => setState(() => _direction = v),
            ),
            const SizedBox(height: 10),
            DropdownButtonFormField<int?>(
              initialValue: _inputMode,
              decoration: InputDecoration(
                labelText: strings.inputModeLabel,
                isDense: true,
              ),
              items: [
                DropdownMenuItem(
                  value: null,
                  child: Text(strings.allOption),
                ),
                DropdownMenuItem(
                  value: 1,
                  child: Text(strings.weighedModeLabel),
                ),
                DropdownMenuItem(
                  value: 2,
                  child: Text(strings.manualModeLabel),
                ),
              ],
              onChanged: (v) => setState(() => _inputMode = v),
            ),
            const SizedBox(height: 10),
            _SheetLookupField(
              label: strings.planLabel,
              allLabel: strings.allOption,
              value: _planId,
              options: lookups.plans,
              onChanged: (v) => setState(() => _planId = v),
            ),
            const SizedBox(height: 10),
            _SheetLookupField(
              label: strings.warehouseLabel,
              allLabel: strings.allOption,
              value: _warehouseId,
              options: lookups.warehouses,
              onChanged: (v) => setState(() => _warehouseId = v),
            ),
            const SizedBox(height: 10),
            _SheetLookupField(
              label: strings.commodityLabel,
              allLabel: strings.allOption,
              value: _goodId,
              options: lookups.goods,
              onChanged: (v) => setState(() => _goodId = v),
            ),
            const SizedBox(height: 10),
            _SheetLookupField(
              label: strings.cargoOwnerLabel,
              allLabel: strings.allOption,
              value: _partnerId,
              options: lookups.partners,
              onChanged: (v) => setState(() => _partnerId = v),
            ),
            const SizedBox(height: 10),
            TextField(
              key: const ValueKey('weighing_filter_reference'),
              controller: _refCtrl,
              decoration: InputDecoration(
                labelText: strings.roDeclVoyageLabel,
                hintText: strings.roDeclVoyageHint,
                isDense: true,
              ),
            ),
            const SizedBox(height: 16),
            Row(
              children: [
                Expanded(
                  child: OutlinedButton(
                    onPressed: () {
                      ref.read(weighingSlipsProvider.notifier).updateFilter(
                            WeighingSlipFilter.initial().copyWith(
                              slipNumber: widget.slipNumberText,
                              carPlate: widget.carPlateText,
                            ),
                          );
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
                            ref
                                .read(weighingSlipsProvider.notifier)
                                .updateFilter(
                                  WeighingSlipFilter(
                                    slipNumber: widget.slipNumberText,
                                    carPlate: widget.carPlateText,
                                    referenceKeyword: _refCtrl.text,
                                    planId: _planId,
                                    warehouseId: _warehouseId,
                                    goodId: _goodId,
                                    partnerId: _partnerId,
                                    direction: _direction,
                                    inputMode: _inputMode,
                                    startDate: _start,
                                    endDate: _end,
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

class _SheetLookupField extends StatelessWidget {
  const _SheetLookupField({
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

class _SummaryStrip extends StatelessWidget {
  const _SummaryStrip({required this.state, required this.strings});

  final WeighingSlipsListState state;
  final AppStrings strings;

  @override
  Widget build(BuildContext context) {
    final isDark = Theme.of(context).brightness == Brightness.dark;
    final borderColor = isDark ? VosaColors.darkBorder : VosaColors.border;

    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 10),
      decoration: BoxDecoration(
        color: Theme.of(context).scaffoldBackgroundColor,
        borderRadius: BorderRadius.circular(10),
        border: Border.all(color: borderColor),
      ),
      child: Row(
        children: [
          Expanded(
            child: _StripMetric(
              strings.slipCountLabel,
              VosaFormatters.formatInt(state.totalItems),
            ),
          ),
          Container(width: 1, height: 28, color: borderColor),
          Expanded(
            child: _StripMetric(
              strings.totalCargoWeightLabel,
              state.isSummaryLoading
                  ? '...'
                  : VosaFormatters.formatTonsFromKg(
                      state.totalNetWeightKg,
                      unit: strings.tonsUnit,
                    ),
            ),
          ),
          Container(width: 1, height: 28, color: borderColor),
          Expanded(
            child: _StripMetric(
              strings.totalDifferenceLabel,
              state.isSummaryLoading
                  ? '...'
                  : VosaFormatters.formatKg(state.totalDifferenceKg),
              color: (!state.isSummaryLoading && state.totalDifferenceKg < 0)
                  ? VosaColors.danger
                  : (isDark ? VosaColors.darkAccent : VosaColors.navy),
            ),
          ),
        ],
      ),
    );
  }
}

class _StripMetric extends StatelessWidget {
  const _StripMetric(this.label, this.value, {this.color});

  final String label;
  final String value;
  final Color? color;

  @override
  Widget build(BuildContext context) {
    return Column(
      children: [
        Text(
          label,
          style: const TextStyle(fontSize: 11, color: VosaColors.textMuted),
        ),
        const SizedBox(height: 2),
        Text(
          value,
          maxLines: 1,
          overflow: TextOverflow.ellipsis,
          style: AppTheme.tabularNumber.copyWith(
            fontSize: 12.5,
            fontWeight: FontWeight.w700,
            color: color,
          ),
        ),
      ],
    );
  }
}

class _WeighingSlipGroupCard extends StatefulWidget {
  const _WeighingSlipGroupCard({
    required this.isImport,
    required this.slips,
    required this.strings,
    required this.onSlipTap,
  });

  final bool isImport;
  final List<WeighingSlip> slips;
  final AppStrings strings;
  final ValueChanged<WeighingSlip> onSlipTap;

  @override
  State<_WeighingSlipGroupCard> createState() => _WeighingSlipGroupCardState();
}

class _WeighingSlipGroupCardState extends State<_WeighingSlipGroupCard> {
  static const int _initialLimit = 10;
  static const int _loadStep = 20;
  int _visibleLimit = _initialLimit;

  @override
  void didUpdateWidget(covariant _WeighingSlipGroupCard oldWidget) {
    super.didUpdateWidget(oldWidget);
    if (oldWidget.slips.length != widget.slips.length) {
      _visibleLimit = _initialLimit;
    }
  }

  @override
  Widget build(BuildContext context) {
    final isImport = widget.isImport;
    final slips = widget.slips;
    final strings = widget.strings;
    final isDark = Theme.of(context).brightness == Brightness.dark;
    final badgeBg = isImport ? VosaColors.successSoft : VosaColors.infoSoft;
    final badgeFg = isImport ? VosaColors.success : VosaColors.info;
    final icon =
        isImport ? Icons.south_west_rounded : Icons.north_east_rounded;
    final title = isImport
        ? strings.weighingGroupImportTitle
        : strings.weighingGroupExportTitle;
    final totalNetKg = slips.fold<double>(0, (s, e) => s + e.netWeightKg);
    final totalDiffKg = slips.fold<double>(0, (s, e) => s + e.differenceKg);
    final visibleSlips = slips.take(_visibleLimit).toList(growable: false);
    final remaining = slips.length - visibleSlips.length;

    return Card(
      clipBehavior: Clip.antiAlias,
      child: Theme(
        data: Theme.of(context).copyWith(dividerColor: Colors.transparent),
        child: ExpansionTile(
          key: ValueKey('weighing_group_${isImport ? 'import' : 'export'}'),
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
              Expanded(
                child: Text(
                  strings.weighingGroupCountLabel(slips.length),
                  maxLines: 1,
                  overflow: TextOverflow.ellipsis,
                  style: TextStyle(
                    fontSize: 13,
                    fontWeight: FontWeight.w700,
                    color: isDark
                        ? VosaColors.darkTextPrimary
                        : VosaColors.textPrimary,
                  ),
                ),
              ),
            ],
          ),
          subtitle: Padding(
            padding: const EdgeInsets.only(top: 6),
            child: Wrap(
              spacing: 12,
              runSpacing: 2,
              crossAxisAlignment: WrapCrossAlignment.center,
              children: [
                Text(
                  VosaFormatters.formatKg(totalNetKg),
                  style: AppTheme.tabularNumber.copyWith(
                    fontSize: 14,
                    fontWeight: FontWeight.w800,
                    color: badgeFg,
                  ),
                ),
                Text(
                  '${strings.weighingGroupDiffPrefix}${VosaFormatters.formatKg(totalDiffKg)}',
                  style: AppTheme.tabularNumber.copyWith(
                    fontSize: 12,
                    fontWeight: FontWeight.w600,
                    color: totalDiffKg < 0
                        ? VosaColors.danger
                        : (isDark
                            ? VosaColors.darkTextSecondary
                            : VosaColors.textSecondary),
                  ),
                ),
              ],
            ),
          ),
          children: [
            for (final slip in visibleSlips)
              Padding(
                padding: const EdgeInsets.only(top: 6),
                child: _CompactWeighingGroupRow(
                  slip: slip,
                  strings: strings,
                  onTap: () => widget.onSlipTap(slip),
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
                          onPressed: () =>
                              setState(() => _visibleLimit += _loadStep),
                          icon: const Icon(Icons.expand_more, size: 18),
                          label: Text(strings.showMoreItems(remaining)),
                        ),
                      ),
                    if (remaining > 0 && _visibleLimit > _initialLimit)
                      const SizedBox(width: 8),
                    if (_visibleLimit > _initialLimit)
                      TextButton(
                        onPressed: () =>
                            setState(() => _visibleLimit = _initialLimit),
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

class _CompactWeighingGroupRow extends StatelessWidget {
  const _CompactWeighingGroupRow({
    required this.slip,
    required this.strings,
    required this.onTap,
  });

  final WeighingSlip slip;
  final AppStrings strings;
  final VoidCallback onTap;

  @override
  Widget build(BuildContext context) {
    final isDark = Theme.of(context).brightness == Brightness.dark;
    return Material(
      color: isDark ? VosaColors.darkSurface : VosaColors.surface,
      borderRadius: BorderRadius.circular(10),
      child: InkWell(
        borderRadius: BorderRadius.circular(10),
        onTap: onTap,
        child: Container(
          constraints: const BoxConstraints(minHeight: 48),
          padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 9),
          decoration: BoxDecoration(
            borderRadius: BorderRadius.circular(10),
            border: Border.all(
              color: isDark ? VosaColors.darkBorder : VosaColors.border,
            ),
          ),
          child: Row(
            children: [
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Row(
                      children: [
                        Text(
                          slip.slipNumber,
                          style: TextStyle(
                            fontSize: 13.5,
                            fontWeight: FontWeight.w700,
                            color: isDark
                                ? VosaColors.darkAccent
                                : VosaColors.navy,
                          ),
                        ),
                        if ((slip.carPlate ?? '').isNotEmpty) ...[
                          const SizedBox(width: 6),
                          Flexible(
                            child: Text(
                              '• ${slip.carPlate}',
                              maxLines: 1,
                              overflow: TextOverflow.ellipsis,
                              style: const TextStyle(
                                fontSize: 12,
                                fontWeight: FontWeight.w600,
                              ),
                            ),
                          ),
                        ],
                      ],
                    ),
                    const SizedBox(height: 3),
                    Text(
                      '${slip.goodName ?? '—'} • ${slip.warehouseName ?? '—'}',
                      maxLines: 1,
                      overflow: TextOverflow.ellipsis,
                      style: TextStyle(
                        fontSize: 11.5,
                        color: isDark
                            ? VosaColors.darkTextSecondary
                            : VosaColors.textSecondary,
                      ),
                    ),
                  ],
                ),
              ),
              const SizedBox(width: 10),
              Column(
                crossAxisAlignment: CrossAxisAlignment.end,
                children: [
                  Text(
                    VosaFormatters.formatKg(slip.netWeightKg),
                    style: AppTheme.tabularNumber.copyWith(
                      fontSize: 13,
                      fontWeight: FontWeight.w800,
                    ),
                  ),
                  if (slip.differenceKg != 0)
                    Text(
                      'Δ ${VosaFormatters.formatKg(slip.differenceKg)}',
                      style: AppTheme.tabularNumber.copyWith(
                        fontSize: 11,
                        fontWeight: FontWeight.w600,
                        color: slip.differenceKg < 0
                            ? VosaColors.danger
                            : VosaColors.textMuted,
                      ),
                    ),
                ],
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

class _WeighingSlipCard extends StatelessWidget {
  const _WeighingSlipCard({
    required this.slip,
    required this.strings,
    required this.onTap,
  });

  final WeighingSlip slip;
  final AppStrings strings;
  final VoidCallback onTap;

  @override
  Widget build(BuildContext context) {
    final isDark = Theme.of(context).brightness == Brightness.dark;
    return Card(
      child: InkWell(
        borderRadius: BorderRadius.circular(14),
        onTap: onTap,
        child: Padding(
          padding: const EdgeInsets.all(14),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Row(
                children: [
                  Text(
                    slip.slipNumber,
                    style: TextStyle(
                      fontSize: 15,
                      fontWeight: FontWeight.w700,
                      color: isDark ? VosaColors.darkAccent : VosaColors.navy,
                    ),
                  ),
                  const SizedBox(width: 8),
                  Container(
                    padding:
                        const EdgeInsets.symmetric(horizontal: 7, vertical: 2),
                    decoration: BoxDecoration(
                      color: slip.isImport
                          ? VosaColors.successSoft
                          : VosaColors.infoSoft,
                      borderRadius: BorderRadius.circular(6),
                    ),
                    child: Text(
                      slip.isImport
                          ? strings.importDirection
                          : strings.exportDirection,
                      style: TextStyle(
                        fontSize: 11,
                        fontWeight: FontWeight.w700,
                        color:
                            slip.isImport ? VosaColors.success : VosaColors.info,
                      ),
                    ),
                  ),
                  const Spacer(),
                  Text(
                    VosaFormatters.formatKg(slip.netWeightKg),
                    style: AppTheme.tabularNumber.copyWith(
                      fontSize: 14,
                      fontWeight: FontWeight.w800,
                    ),
                  ),
                ],
              ),
              const SizedBox(height: 6),
              Text(
                '${slip.goodName ?? '—'} • ${strings.truckPrefix(slip.carPlate ?? '—')}',
                style: const TextStyle(fontSize: 13),
              ),
              const SizedBox(height: 4),
              Row(
                mainAxisAlignment: MainAxisAlignment.spaceBetween,
                children: [
                  Text(
                    slip.warehouseName ?? '—',
                    style: TextStyle(
                      fontSize: 12,
                      color: isDark
                          ? VosaColors.darkTextSecondary
                          : VosaColors.textSecondary,
                    ),
                  ),
                  Text(
                    VosaFormatters.formatDateTime(
                      slip.weighingDate ?? slip.dateOut,
                    ),
                    style: const TextStyle(
                      fontSize: 11.5,
                      color: VosaColors.textMuted,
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

void showWeighingSlipDetailSheet(
  BuildContext context,
  WeighingSlip slip, [
  AppStrings? customStrings,
]) {
  final strings = customStrings ?? AppStrings.of(AppLanguage.vi);
  showVosaModalSheet<void>(
    context: context,
    builder: (ctx) => DraggableScrollableSheet(
      expand: false,
      initialChildSize: 0.82,
      maxChildSize: 0.94,
      minChildSize: 0.5,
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
              Expanded(
                child: Text(
                  strings.slipDetailTitle,
                  style: const TextStyle(
                    fontSize: 17,
                    fontWeight: FontWeight.w700,
                  ),
                ),
              ),
              Chip(
                label: Text(
                  slip.isWeighed
                      ? strings.weighedModeLabel
                      : strings.manualModeLabel,
                ),
                visualDensity: VisualDensity.compact,
              ),
            ],
          ),
          const SizedBox(height: 12),
          Card(
            child: Padding(
              padding: const EdgeInsets.all(14),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Text(
                    strings.journeyInfoSection,
                    style: const TextStyle(
                      fontSize: 14.5,
                      fontWeight: FontWeight.w700,
                      color: VosaColors.navy,
                    ),
                  ),
                  const SizedBox(height: 10),
                  _SlipRow(strings.slipNumberLabel, slip.slipNumber),
                  _SlipRow(strings.roNumberLabel, slip.ro ?? '—'),
                  _SlipRow(
                    strings.declarationNumberLabel,
                    slip.declarationNumber ?? '—',
                  ),
                  _SlipRow(strings.orderCodeLabel, slip.orderCode ?? '—'),
                  _SlipRow(
                    strings.vesselVoyageLabel,
                    slip.voyageNo ?? '—',
                  ),
                  _SlipRow(
                    strings.vesselBargeLabel,
                    slip.vesselBargeDisplay,
                  ),
                  _SlipRow(
                    strings.cargoOwnerLabel,
                    slip.ownerGoodName ?? '—',
                  ),
                  _SlipRow(strings.partnerLabel, slip.partnerName ?? '—'),
                  _SlipRow(
                    strings.weighbridgeLabel,
                    slip.weighingStationName ?? '—',
                  ),
                  _SlipRow(strings.truckTrailerLabel, slip.vehicleDisplay),
                  _SlipRow(strings.sealNumberLabel, slip.sealNumber ?? '—'),
                  _SlipRow(
                    strings.timeInLabel,
                    VosaFormatters.formatDateTime(slip.dateIn),
                  ),
                  _SlipRow(
                    strings.timeOutLabel,
                    VosaFormatters.formatDateTime(slip.dateOut),
                  ),
                  _SlipRow(
                    strings.handlingTimeLabel,
                    VosaFormatters.formatDurationMinutes(slip.handlingMinutes),
                    isLast: true,
                  ),
                ],
              ),
            ),
          ),
          const SizedBox(height: 12),
          Card(
            child: Padding(
              padding: const EdgeInsets.all(14),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Text(
                    strings.weightInfoSection,
                    style: const TextStyle(
                      fontSize: 14.5,
                      fontWeight: FontWeight.w700,
                      color: VosaColors.navy,
                    ),
                  ),
                  const SizedBox(height: 10),
                  _SlipRow(
                    strings.grossLoadedLabel,
                    VosaFormatters.formatKg(slip.inWeightKg),
                  ),
                  _SlipRow(
                    strings.truckTareLabel,
                    VosaFormatters.formatKg(slip.outWeightKg),
                  ),
                  _SlipRow(
                    strings.totalWeightLabel,
                    VosaFormatters.formatKg(slip.totalWeightKg),
                  ),
                  _SlipRow(
                    strings.packageCountLabel,
                    VosaFormatters.formatInt(slip.packagingNum),
                  ),
                  _SlipRow(
                    strings.packageWeightLabel,
                    VosaFormatters.formatKg(slip.packagingUnitWeightKg),
                  ),
                  _SlipRow(
                    strings.packagingTareLabel(
                      VosaFormatters.formatInt(slip.packagingNum),
                      VosaFormatters.formatKg(slip.packagingUnitWeightKg),
                    ),
                    VosaFormatters.formatKg(slip.packagingTareKg),
                  ),
                  _SlipRow(
                    strings.actualNetWeightLabel,
                    VosaFormatters.formatKg(slip.netWeightKg),
                    isBold: true,
                  ),
                  _SlipRow(
                    strings.deliveredWeightLabel,
                    VosaFormatters.formatKg(slip.deliveredKg),
                  ),
                  _SlipRow(
                    strings.deliveryDifferenceLabel,
                    VosaFormatters.formatKg(slip.differenceKg),
                    isBold: true,
                    color: slip.differenceKg < 0
                        ? VosaColors.danger
                        : VosaColors.success,
                    isLast: true,
                  ),
                ],
              ),
            ),
          ),
        ],
      ),
    ),
  );
}

class _SlipRow extends StatelessWidget {
  const _SlipRow(
    this.label,
    this.value, {
    this.isBold = false,
    this.color,
    this.isLast = false,
  });

  final String label;
  final String value;
  final bool isBold;
  final Color? color;
  final bool isLast;

  @override
  Widget build(BuildContext context) {
    final isDark = Theme.of(context).brightness == Brightness.dark;
    return Padding(
      padding: EdgeInsets.only(bottom: isLast ? 0 : 7),
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Expanded(
            flex: 5,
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
          const SizedBox(width: 8),
          Expanded(
            flex: 4,
            child: Text(
              value,
              textAlign: TextAlign.end,
              style: AppTheme.tabularNumber.copyWith(
                fontSize: 13,
                fontWeight: isBold ? FontWeight.w700 : FontWeight.w500,
                color: color,
              ),
            ),
          ),
        ],
      ),
    );
  }
}

class _WeighingSlipsDataGrid extends StatelessWidget {
  const _WeighingSlipsDataGrid({
    required this.slips,
    required this.strings,
    required this.onRowTap,
  });

  final List<WeighingSlip> slips;
  final AppStrings strings;
  final ValueChanged<WeighingSlip> onRowTap;

  @override
  Widget build(BuildContext context) {
    final isDark = Theme.of(context).brightness == Brightness.dark;
    final evenBg = isDark
        ? VosaColors.darkSurface
        : VosaColors.surface.withValues(alpha: 0.55);

    return StickyHeaderDataTable(
      tableKey: const ValueKey('weighing_slips_data_grid'),
      columnSpacing: 14,
      horizontalMargin: 12,
      columns: [
        DataColumn(
          columnWidth: const FixedColumnWidth(68),
          label: Text(strings.colView),
        ),
        DataColumn(
          columnWidth: const FixedColumnWidth(130),
          label: Text(strings.colWeighTime),
        ),
        DataColumn(
          columnWidth: const FixedColumnWidth(130),
          label: Text(strings.colSlipCode),
        ),
        DataColumn(
          columnWidth: const FixedColumnWidth(145),
          label: Text(strings.colPlan),
        ),
        DataColumn(
          columnWidth: const FixedColumnWidth(160),
          label: Text(strings.colVehicle),
        ),
        DataColumn(
          columnWidth: const FixedColumnWidth(160),
          label: Text(strings.colCommodity),
        ),
        DataColumn(
          columnWidth: const FixedColumnWidth(110),
          label: Text(strings.colCargoWeight),
          numeric: true,
        ),
        DataColumn(
          columnWidth: const FixedColumnWidth(155),
          label: Text(strings.colInOutWeight),
        ),
        DataColumn(
          columnWidth: const FixedColumnWidth(100),
          label: Text(strings.colPkgCount),
          numeric: true,
        ),
        DataColumn(
          columnWidth: const FixedColumnWidth(105),
          label: Text(strings.colPkgWeight),
          numeric: true,
        ),
      ],
      rows: List.generate(slips.length, (i) {
        final s = slips[i];
        final inKg = s.inWeightKg;
        final outKg = s.outWeightKg;
        return DataRow(
          color: WidgetStatePropertyAll(
            i.isOdd ? evenBg : Theme.of(context).cardColor,
          ),
          onSelectChanged: (_) => onRowTap(s),
          cells: [
            DataCell(
              IconButton(
                key: ValueKey('weighing_view_slip_${s.id}'),
                icon: const Icon(Icons.visibility_outlined, size: 18),
                tooltip: strings.viewDetailTooltip,
                visualDensity: VisualDensity.compact,
                onPressed: () => onRowTap(s),
              ),
            ),
            DataCell(
              Text(
                VosaFormatters.formatDateTime(
                  s.weighingDate ?? s.dateOut ?? s.dateIn,
                ),
                style: AppTheme.tabularNumber,
              ),
            ),
            DataCell(
              Text(
                s.slipNumber,
                style: const TextStyle(fontWeight: FontWeight.w700),
              ),
            ),
            DataCell(
              Text(
                s.orderCode ?? '—',
                maxLines: 1,
                overflow: TextOverflow.ellipsis,
              ),
            ),
            DataCell(
              Text(
                s.vehicleDisplay,
                maxLines: 1,
                overflow: TextOverflow.ellipsis,
              ),
            ),
            DataCell(
              Text(
                s.goodName ?? '—',
                maxLines: 1,
                overflow: TextOverflow.ellipsis,
              ),
            ),
            DataCell(
              Text(
                VosaFormatters.formatKg(s.netWeightKg, withUnit: false),
                style: AppTheme.tabularNumber.copyWith(
                  fontWeight: FontWeight.w700,
                  color: s.isImport ? VosaColors.teal : VosaColors.info,
                ),
              ),
            ),
            DataCell(
              Text(
                '${VosaFormatters.formatKg(inKg, withUnit: false)} / ${VosaFormatters.formatKg(outKg, withUnit: false)}',
                style: AppTheme.tabularNumber,
              ),
            ),
            DataCell(
              Text(
                VosaFormatters.formatInt(s.packagingNum),
                style: AppTheme.tabularNumber,
              ),
            ),
            DataCell(
              Text(
                VosaFormatters.formatKg(
                  s.packagingTareKg,
                  withUnit: false,
                ),
                style: AppTheme.tabularNumber,
              ),
            ),
          ],
        );
      }),
    );
  }
}
