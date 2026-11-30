import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../../../../core/config/app_env.dart';
import '../../../../../core/network/api_envelope.dart';
import '../../data/weighing_slips_datasource.dart';
import '../../domain/weighing_slip_models.dart';

class WeighingSlipsListState {
  const WeighingSlipsListState({
    this.items = const [],
    this.page = 1,
    this.totalItems = 0,
    this.totalPages = 1,
    this.totalNetWeightKg = 0,
    this.totalDifferenceKg = 0,
    required this.filter,
    this.isLoading = false,
    this.isLoadingMore = false,
    this.error,
  });

  final List<WeighingSlip> items;
  final int page;
  final int totalItems;
  final int totalPages;
  final double totalNetWeightKg;
  final double totalDifferenceKg;
  final WeighingSlipFilter filter;
  final bool isLoading;
  final bool isLoadingMore;
  final String? error;

  bool get hasMore => page < totalPages;

  WeighingSlipsListState copyWith({
    List<WeighingSlip>? items,
    int? page,
    int? totalItems,
    int? totalPages,
    double? totalNetWeightKg,
    double? totalDifferenceKg,
    WeighingSlipFilter? filter,
    bool? isLoading,
    bool? isLoadingMore,
    String? error,
    bool clearError = false,
  }) {
    return WeighingSlipsListState(
      items: items ?? this.items,
      page: page ?? this.page,
      totalItems: totalItems ?? this.totalItems,
      totalPages: totalPages ?? this.totalPages,
      totalNetWeightKg: totalNetWeightKg ?? this.totalNetWeightKg,
      totalDifferenceKg: totalDifferenceKg ?? this.totalDifferenceKg,
      filter: filter ?? this.filter,
      isLoading: isLoading ?? this.isLoading,
      isLoadingMore: isLoadingMore ?? this.isLoadingMore,
      error: clearError ? null : (error ?? this.error),
    );
  }
}

class WeighingSlipsNotifier extends Notifier<WeighingSlipsListState> {
  @override
  WeighingSlipsListState build() {
    Future.microtask(refresh);
    return WeighingSlipsListState(
      filter: WeighingSlipFilter.initial(),
      isLoading: true,
    );
  }

  Future<void> refresh() async {
    state = state.copyWith(isLoading: true, clearError: true);
    try {
      final res = await ref.read(weighingSlipsDataSourceProvider).fetchSlips(
            page: 1,
            limit: AppEnv.defaultPageSize,
            filter: state.filter,
          );
      state = state.copyWith(
        items: res.items,
        page: res.page,
        totalItems: res.totalItems,
        totalPages: res.totalPages,
        totalNetWeightKg: res.totalNetWeightKg,
        totalDifferenceKg: res.totalDifferenceKg,
        isLoading: false,
      );
    } on ApiException catch (e) {
      state = state.copyWith(isLoading: false, error: e.message);
    } catch (_) {
      state = state.copyWith(
        isLoading: false,
        error: 'Không thể tải danh sách phiếu cân.',
      );
    }
  }

  Future<void> loadMore() async {
    if (state.isLoading || state.isLoadingMore || !state.hasMore) return;
    state = state.copyWith(isLoadingMore: true);
    try {
      final res = await ref.read(weighingSlipsDataSourceProvider).fetchSlips(
            page: state.page + 1,
            limit: AppEnv.defaultPageSize,
            filter: state.filter,
          );
      state = state.copyWith(
        items: [...state.items, ...res.items],
        page: res.page,
        totalItems: res.totalItems,
        totalPages: res.totalPages,
        isLoadingMore: false,
      );
    } catch (_) {
      state = state.copyWith(isLoadingMore: false);
    }
  }

  Future<void> updateFilter(WeighingSlipFilter next) async {
    state = state.copyWith(filter: next);
    await refresh();
  }
}

final weighingSlipsProvider =
    NotifierProvider<WeighingSlipsNotifier, WeighingSlipsListState>(
  WeighingSlipsNotifier.new,
);

