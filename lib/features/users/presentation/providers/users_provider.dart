import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../../../core/config/app_env.dart';
import '../../../../core/network/api_envelope.dart';
import '../../data/users_datasource.dart';
import '../../domain/user_models.dart';

class UsersListState {
  const UsersListState({
    this.items = const [],
    this.page = 1,
    this.totalItems = 0,
    this.totalPages = 1,
    this.filter = const UserFilter(),
    this.isLoading = false,
    this.isLoadingMore = false,
    this.error,
  });

  final List<ManagedUser> items;
  final int page;
  final int totalItems;
  final int totalPages;
  final UserFilter filter;
  final bool isLoading;
  final bool isLoadingMore;
  final String? error;

  bool get hasMore => page < totalPages;

  UsersListState copyWith({
    List<ManagedUser>? items,
    int? page,
    int? totalItems,
    int? totalPages,
    UserFilter? filter,
    bool? isLoading,
    bool? isLoadingMore,
    String? error,
    bool clearError = false,
  }) {
    return UsersListState(
      items: items ?? this.items,
      page: page ?? this.page,
      totalItems: totalItems ?? this.totalItems,
      totalPages: totalPages ?? this.totalPages,
      filter: filter ?? this.filter,
      isLoading: isLoading ?? this.isLoading,
      isLoadingMore: isLoadingMore ?? this.isLoadingMore,
      error: clearError ? null : (error ?? this.error),
    );
  }
}

class UsersListNotifier extends Notifier<UsersListState> {
  @override
  UsersListState build() {
    Future.microtask(refresh);
    return const UsersListState(isLoading: true);
  }

  Future<void> refresh() async {
    state = state.copyWith(isLoading: true, clearError: true);
    try {
      final res = await ref.read(usersDataSourceProvider).fetchUsers(
            page: 1,
            limit: AppEnv.defaultPageSize,
            filter: state.filter,
          );
      state = state.copyWith(
        items: res.items,
        page: res.page,
        totalItems: res.totalItems,
        totalPages: res.totalPages,
        isLoading: false,
      );
    } on ApiException catch (e) {
      state = state.copyWith(isLoading: false, error: e.message);
    } catch (_) {
      state = state.copyWith(
        isLoading: false,
        error: 'Không thể tải danh sách người dùng.',
      );
    }
  }

  Future<void> loadMore() async {
    if (state.isLoading || state.isLoadingMore || !state.hasMore) return;
    state = state.copyWith(isLoadingMore: true);
    try {
      final nextPage = state.page + 1;
      final res = await ref.read(usersDataSourceProvider).fetchUsers(
            page: nextPage,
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

  Future<void> updateFilter(UserFilter next) async {
    state = state.copyWith(filter: next);
    await refresh();
  }

  Future<ManagedUser> toggleStatus(ManagedUser user) async {
    final updated = await ref.read(usersDataSourceProvider).setUserStatus(
          user.id,
          !user.isActive,
          currentUser: user,
        );
    state = state.copyWith(
      items: state.items
          .map((e) => e.id == updated.id ? updated : e)
          .toList(),
    );
    return updated;
  }

  Future<void> deleteUser(int userId) async {
    await ref.read(usersDataSourceProvider).deleteUser(userId);
    state = state.copyWith(
      items: state.items.where((e) => e.id != userId).toList(),
      totalItems: state.totalItems > 0 ? state.totalItems - 1 : 0,
    );
  }
}

final usersListProvider =
    NotifierProvider<UsersListNotifier, UsersListState>(UsersListNotifier.new);

final userDetailProvider =
    FutureProvider.family<ManagedUser, int>((ref, userId) {
  return ref.watch(usersDataSourceProvider).fetchUserDetail(userId);
});

