import 'dart:async';

import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../../../../core/config/app_env.dart';
import '../../../../../core/l10n/app_strings.dart';
import '../../../../../core/settings/app_settings_provider.dart';
import '../../../../../core/theme/app_theme.dart';
import '../../../../../core/utils/formatters.dart';
import '../../../../../core/utils/validators.dart';
import '../../../../../core/widgets/skeleton_loaders.dart';
import '../../../../../core/widgets/status_views.dart';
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
  final _scrollCtrl = ScrollController();
  Timer? _debounce;

  @override
  void initState() {
    super.initState();
    _scrollCtrl.addListener(_onScroll);
  }

  void _onScroll() {
    if (_scrollCtrl.position.pixels >=
        _scrollCtrl.position.maxScrollExtent - 240) {
      ref.read(weighingSlipsProvider.notifier).loadMore();
    }
  }

  @override
  void dispose() {
    _debounce?.cancel();
    _searchCtrl.dispose();
    _scrollCtrl.dispose();
    super.dispose();
  }

  void _onSearch(String val) {
    _debounce?.cancel();
    _debounce = Timer(const Duration(milliseconds: 400), () {
      final current = ref.read(weighingSlipsProvider).filter;
      ref
          .read(weighingSlipsProvider.notifier)
          .updateFilter(current.copyWith(slipNumber: val));
    });
  }

  @override
  Widget build(BuildContext context) {
    final state = ref.watch(weighingSlipsProvider);
    final strings = AppStrings.of(ref.watch(appSettingsProvider).language);

    return Scaffold(
      appBar: AppBar(
        title: Text(strings.weighingSlipsTitle),
        actions: [
          IconButton(
            icon: const Icon(Icons.filter_list_rounded),
            tooltip: strings.weighingFilterTooltip,
            onPressed: () => _openFilterSheet(state.filter, strings),
          ),
        ],
      ),
      body: Column(
        children: [
          Container(
            color: Theme.of(context).cardColor,
            padding: const EdgeInsets.fromLTRB(16, 10, 16, 10),
            child: Column(
              children: [
                TextField(
                  controller: _searchCtrl,
                  onChanged: _onSearch,
                  decoration: InputDecoration(
                    hintText: strings.searchSlipHint,
                    prefixIcon: const Icon(Icons.receipt_long_outlined),
                    isDense: true,
                    suffixIcon: _searchCtrl.text.isNotEmpty
                        ? IconButton(
                            icon: const Icon(Icons.clear, size: 18),
                            onPressed: () {
                              _searchCtrl.clear();
                              _onSearch('');
                              setState(() {});
                            },
                          )
                        : null,
                  ),
                ),
                const SizedBox(height: 10),
                _SummaryStrip(state: state, strings: strings),
              ],
            ),
          ),
          const Divider(height: 1),
          Expanded(child: _buildBody(state, strings)),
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

    return RefreshIndicator(
      onRefresh: () => ref.read(weighingSlipsProvider.notifier).refresh(),
      child: ListView.separated(
        controller: _scrollCtrl,
        padding: const EdgeInsets.all(16),
        itemCount: state.items.length + (state.isLoadingMore ? 1 : 0),
        separatorBuilder: (_, _) => const SizedBox(height: 10),
        itemBuilder: (context, index) {
          if (index >= state.items.length) {
            return const Padding(
              padding: EdgeInsets.symmetric(vertical: 14),
              child: Center(child: CircularProgressIndicator(strokeWidth: 2)),
            );
          }
          final slip = state.items[index];
          return _WeighingSlipCard(
            slip: slip,
            strings: strings,
            onTap: () => showWeighingSlipDetailSheet(context, slip, strings),
          );
        },
      ),
    );
  }

  Future<void> _openFilterSheet(
    WeighingSlipFilter current,
    AppStrings strings,
  ) async {
    final lookups = await ref.read(reportLookupsProvider.future);
    if (!mounted) return;

    int? planId = current.planId;
    int? warehouseId = current.warehouseId;
    int? goodId = current.goodId;
    int? partnerId = current.partnerId;
    int? direction = current.direction;
    int? inputMode = current.inputMode;
    DateTime start = current.startDate;
    DateTime end = current.endDate;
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
                  strings.weighingFilterSheetTitle,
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
                if (dateError != null)
                  Padding(
                    padding: const EdgeInsets.only(top: 6),
                    child: Text(
                      dateError!,
                      style:
                          const TextStyle(color: VosaColors.danger, fontSize: 12),
                    ),
                  ),
                const SizedBox(height: 12),
                DropdownButtonFormField<int?>(
                  initialValue: direction,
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
                  onChanged: (v) => setSheetState(() => direction = v),
                ),
                const SizedBox(height: 10),
                DropdownButtonFormField<int?>(
                  initialValue: inputMode,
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
                  onChanged: (v) => setSheetState(() => inputMode = v),
                ),
                const SizedBox(height: 10),
                _SheetLookupField(
                  label: strings.planLabel,
                  allLabel: strings.allOption,
                  value: planId,
                  options: lookups.plans,
                  onChanged: (v) => setSheetState(() => planId = v),
                ),
                const SizedBox(height: 10),
                _SheetLookupField(
                  label: strings.warehouseLabel,
                  allLabel: strings.allOption,
                  value: warehouseId,
                  options: lookups.warehouses,
                  onChanged: (v) => setSheetState(() => warehouseId = v),
                ),
                const SizedBox(height: 10),
                _SheetLookupField(
                  label: strings.commodityLabel,
                  allLabel: strings.allOption,
                  value: goodId,
                  options: lookups.goods,
                  onChanged: (v) => setSheetState(() => goodId = v),
                ),
                const SizedBox(height: 10),
                _SheetLookupField(
                  label: strings.cargoOwnerLabel,
                  allLabel: strings.allOption,
                  value: partnerId,
                  options: lookups.partners,
                  onChanged: (v) => setSheetState(() => partnerId = v),
                ),
                const SizedBox(height: 16),
                Row(
                  children: [
                    Expanded(
                      child: OutlinedButton(
                        onPressed: () {
                          ref.read(weighingSlipsProvider.notifier).updateFilter(
                                WeighingSlipFilter.initial().copyWith(
                                  slipNumber: _searchCtrl.text,
                                ),
                              );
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
                                    .read(weighingSlipsProvider.notifier)
                                    .updateFilter(
                                      WeighingSlipFilter(
                                        slipNumber: _searchCtrl.text,
                                        planId: planId,
                                        warehouseId: warehouseId,
                                        goodId: goodId,
                                        partnerId: partnerId,
                                        direction: direction,
                                        inputMode: inputMode,
                                        startDate: start,
                                        endDate: end,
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
              VosaFormatters.formatTonsFromKg(
                state.totalNetWeightKg,
                unit: strings.tonsUnit,
              ),
            ),
          ),
          Container(width: 1, height: 28, color: borderColor),
          Expanded(
            child: _StripMetric(
              strings.totalDifferenceLabel,
              VosaFormatters.formatKg(state.totalDifferenceKg),
              color: state.totalDifferenceKg < 0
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
  showModalBottomSheet<void>(
    context: context,
    isScrollControlled: true,
    useSafeArea: true,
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
                  strings.slipDetailTitle(slip.slipNumber),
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
                    '${slip.vesselName ?? '—'} (${slip.voyageNo ?? '—'})',
                  ),
                  _SlipRow(strings.bargeLabel, slip.bargeName ?? '—'),
                  _SlipRow(
                    strings.weighbridgeLabel,
                    slip.weighingStationName ?? '—',
                  ),
                  _SlipRow(strings.truckTrailerLabel, slip.carPlate ?? '—'),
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
                    VosaFormatters.formatKg(slip.grossWeightKg),
                  ),
                  _SlipRow(
                    strings.truckTareLabel,
                    VosaFormatters.formatKg(slip.tareWeightKg),
                  ),
                  _SlipRow(
                    strings.totalWeightLabel,
                    VosaFormatters.formatKg(slip.totalWeightKg),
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
