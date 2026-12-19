import 'dart:async';

import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';

import '../../../../core/l10n/app_strings.dart';
import '../../../../core/settings/app_settings_provider.dart';
import '../../../../core/theme/app_theme.dart';
import '../../../../core/widgets/badges.dart';
import '../../../../core/widgets/in_app_notification_bell.dart';
import '../../../../core/widgets/orientation_toggle_button.dart';
import '../../../../core/widgets/skeleton_loaders.dart';
import '../../../../core/widgets/status_views.dart';
import '../../../roles/data/roles_datasource.dart';
import '../../domain/user_models.dart';
import '../providers/users_provider.dart';

class UsersListScreen extends ConsumerStatefulWidget {
  const UsersListScreen({super.key});

  @override
  ConsumerState<UsersListScreen> createState() => _UsersListScreenState();
}

class _UsersListScreenState extends ConsumerState<UsersListScreen> {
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
      ref.read(usersListProvider.notifier).loadMore();
    }
  }

  @override
  void dispose() {
    _debounce?.cancel();
    _searchCtrl.dispose();
    _scrollCtrl.dispose();
    super.dispose();
  }

  void _onSearchChanged(String val) {
    _debounce?.cancel();
    _debounce = Timer(const Duration(milliseconds: 400), () {
      final current = ref.read(usersListProvider).filter;
      ref
          .read(usersListProvider.notifier)
          .updateFilter(current.copyWith(keyword: val));
    });
  }

  @override
  Widget build(BuildContext context) {
    final state = ref.watch(usersListProvider);
    final rolesAsync = ref.watch(rolesMatrixProvider);
    final strings = AppStrings.of(ref.watch(appSettingsProvider).language);

    return Scaffold(
      appBar: AppBar(
        leading: const OrientationToggleButton(),
        title: Text(strings.usersTitle),
        actions: const [
          InAppNotificationBell(),
        ],
      ),
      floatingActionButton: FloatingActionButton.extended(
        key: const ValueKey('users_create_fab'),
        backgroundColor: VosaColors.navy,
        foregroundColor: Colors.white,
        onPressed: () async {
          final created = await context.push<bool>('/users/create');
          if (created == true) {
            ref.read(usersListProvider.notifier).refresh();
          }
        },
        icon: const Icon(Icons.person_add_alt_1),
        label: Text(strings.createUserBtn),
      ),
      body: RefreshIndicator(
        onRefresh: () => ref.read(usersListProvider.notifier).refresh(),
        child: CustomScrollView(
          controller: _scrollCtrl,
          physics: const AlwaysScrollableScrollPhysics(),
          slivers: [
            SliverToBoxAdapter(
              child: Column(
                children: [
                  Container(
                    color: Theme.of(context).cardColor,
                    padding: const EdgeInsets.fromLTRB(16, 12, 16, 10),
                    child: Column(
                      children: [
                        TextField(
                          controller: _searchCtrl,
                          onChanged: _onSearchChanged,
                          decoration: InputDecoration(
                            hintText: strings.searchUsersHint,
                            prefixIcon: const Icon(Icons.search),
                            isDense: true,
                            suffixIcon: _searchCtrl.text.isNotEmpty
                                ? IconButton(
                                    icon: const Icon(Icons.clear, size: 18),
                                    onPressed: () {
                                      _searchCtrl.clear();
                                      _onSearchChanged('');
                                      setState(() {});
                                    },
                                  )
                                : null,
                          ),
                        ),
                        const SizedBox(height: 10),
                        SingleChildScrollView(
                          scrollDirection: Axis.horizontal,
                          child: Row(
                            children: [
                              FilterChip(
                                label: Text(strings.allRolesChip),
                                selected: state.filter.roleCode == null &&
                                    state.filter.roleId == null,
                                onSelected: (_) => ref
                                    .read(usersListProvider.notifier)
                                    .updateFilter(
                                      state.filter.copyWith(
                                        roleId: null,
                                        roleCode: null,
                                      ),
                                    ),
                              ),
                              const SizedBox(width: 8),
                              ...rolesAsync.maybeWhen(
                                data: (roles) => roles.map(
                                  (role) => Padding(
                                    padding: const EdgeInsets.only(right: 8),
                                    child: FilterChip(
                                      label: Text(
                                        strings.roleLabel(role.code, role.name),
                                      ),
                                      selected:
                                          state.filter.roleCode == role.code ||
                                              state.filter.roleId == role.id,
                                      onSelected: (selected) {
                                        ref
                                            .read(usersListProvider.notifier)
                                            .updateFilter(
                                              state.filter.copyWith(
                                                roleId:
                                                    selected ? role.id : null,
                                                roleCode:
                                                    selected ? role.code : null,
                                              ),
                                            );
                                      },
                                    ),
                                  ),
                                ),
                                orElse: () => const <Widget>[],
                              ),
                              FilterChip(
                                label: Text(strings.activeStatus),
                                selected: state.filter.isActive == true,
                                onSelected: (sel) => ref
                                    .read(usersListProvider.notifier)
                                    .updateFilter(
                                      state.filter.copyWith(
                                        isActive: sel ? true : null,
                                      ),
                                    ),
                              ),
                              const SizedBox(width: 8),
                              FilterChip(
                                label: Text(strings.lockedStatus),
                                selected: state.filter.isActive == false,
                                onSelected: (sel) => ref
                                    .read(usersListProvider.notifier)
                                    .updateFilter(
                                      state.filter.copyWith(
                                        isActive: sel ? false : null,
                                      ),
                                    ),
                              ),
                            ],
                          ),
                        ),
                      ],
                    ),
                  ),
                  const Divider(height: 1),
                ],
              ),
            ),
            ..._buildBodySlivers(state, strings),
          ],
        ),
      ),
    );
  }

  List<Widget> _buildBodySlivers(UsersListState state, AppStrings strings) {
    if (state.isLoading && state.items.isEmpty) {
      return const [
        SliverFillRemaining(
          hasScrollBody: true,
          child: SkeletonCardList(itemCount: 6),
        ),
      ];
    }
    if (state.error != null && state.items.isEmpty) {
      return [
        SliverFillRemaining(
          hasScrollBody: false,
          child: ErrorRetryView(
            message: state.error!,
            onRetry: () => ref.read(usersListProvider.notifier).refresh(),
          ),
        ),
      ];
    }
    if (state.items.isEmpty) {
      return [
        SliverFillRemaining(
          hasScrollBody: false,
          child: EmptyStateView(
            title: strings.emptyUsersTitle,
            subtitle: strings.emptyUsersSubtitle,
            icon: Icons.people_outline,
          ),
        ),
      ];
    }

    return [
      SliverPadding(
        padding: const EdgeInsets.fromLTRB(16, 14, 16, 96),
        sliver: SliverList.separated(
          itemCount: state.items.length + (state.isLoadingMore ? 1 : 0),
          separatorBuilder: (_, _) => const SizedBox(height: 10),
          itemBuilder: (context, index) {
            if (index >= state.items.length) {
              return const Padding(
                padding: EdgeInsets.symmetric(vertical: 14),
                child: Center(child: CircularProgressIndicator(strokeWidth: 2)),
              );
            }
            final user = state.items[index];
            return _UserCard(
              user: user,
              onTap: () async {
                final changed = await context.push<bool>('/users/${user.id}');
                if (changed == true) {
                  ref.read(usersListProvider.notifier).refresh();
                }
              },
            );
          },
        ),
      ),
    ];
  }
}

class _UserCard extends StatelessWidget {
  const _UserCard({required this.user, required this.onTap});

  final ManagedUser user;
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
                  CircleAvatar(
                    radius: 19,
                    backgroundColor: VosaColors.navy.withValues(alpha: 0.14),
                    child: Text(
                      user.fullName.characters.first.toUpperCase(),
                      style: TextStyle(
                        color: isDark ? VosaColors.darkAccent : VosaColors.navy,
                        fontWeight: FontWeight.w700,
                      ),
                    ),
                  ),
                  const SizedBox(width: 10),
                  Expanded(
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Text(
                          user.fullName,
                          style: const TextStyle(
                            fontSize: 15,
                            fontWeight: FontWeight.w700,
                          ),
                        ),
                        Text(
                          '@${user.username}',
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
                  StatusBadge(isActive: user.isActive),
                ],
              ),
              const SizedBox(height: 10),
              Row(
                children: [
                  RoleBadge(roleCode: user.roleCode, label: user.roleName),
                  const SizedBox(width: 10),
                  if (user.email != null && user.email!.isNotEmpty)
                    Expanded(
                      child: Text(
                        user.email!,
                        maxLines: 1,
                        overflow: TextOverflow.ellipsis,
                        textAlign: TextAlign.end,
                        style: TextStyle(
                          fontSize: 12,
                          color: isDark
                              ? VosaColors.darkTextSecondary
                              : VosaColors.textSecondary,
                        ),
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
