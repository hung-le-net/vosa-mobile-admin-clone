import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../../../core/l10n/app_strings.dart';
import '../../../../core/network/api_envelope.dart';
import '../../../../core/settings/app_settings_provider.dart';
import '../../../../core/theme/app_theme.dart';
import '../../../../core/widgets/badges.dart';
import '../../../../core/widgets/status_views.dart';
import '../../data/roles_datasource.dart';
import '../../domain/role_models.dart';

class RolePermissionsScreen extends ConsumerWidget {
  const RolePermissionsScreen({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final rolesAsync = ref.watch(rolesMatrixProvider);
    final strings = AppStrings.of(ref.watch(appSettingsProvider).language);

    return Scaffold(
      appBar: AppBar(title: Text(strings.rbacMatrixTitle)),
      body: rolesAsync.when(
        loading: () => const Center(child: CircularProgressIndicator()),
        error: (err, _) => ErrorRetryView(
          message: err is ApiException
              ? err.message
              : 'Không thể tải danh sách vai trò.',
          onRetry: () => ref.invalidate(rolesMatrixProvider),
        ),
        data: (roles) => ListView.separated(
          padding: const EdgeInsets.all(16),
          itemCount: roles.length,
          separatorBuilder: (_, _) => const SizedBox(height: 12),
          itemBuilder: (context, index) => _RoleCard(
            role: roles[index],
            strings: strings,
          ),
        ),
      ),
    );
  }
}

class _RoleCard extends StatelessWidget {
  const _RoleCard({required this.role, required this.strings});

  final RoleInfo role;
  final AppStrings strings;

  @override
  Widget build(BuildContext context) {
    final grouped = <String, List<PermissionItem>>{};
    for (final perm in role.permissions) {
      grouped.putIfAbsent(perm.group, () => []).add(perm);
    }
    final description = strings.roleDescription(role.code, role.description);

    return Card(
      child: ExpansionTile(
        tilePadding: const EdgeInsets.symmetric(horizontal: 16, vertical: 6),
        childrenPadding: const EdgeInsets.fromLTRB(16, 0, 16, 14),
        title: Row(
          children: [
            RoleBadge(roleCode: role.code, label: role.name),
            const Spacer(),
            Text(
              strings.permissionsCountLabel(role.permissions.length),
              style: const TextStyle(
                fontSize: 12,
                color: VosaColors.textSecondary,
              ),
            ),
          ],
        ),
        subtitle: description.isNotEmpty
            ? Padding(
                padding: const EdgeInsets.only(top: 6),
                child: Text(
                  description,
                  style: const TextStyle(
                    fontSize: 12.5,
                    color: VosaColors.textSecondary,
                  ),
                ),
              )
            : null,
        children: grouped.entries.map((entry) {
          return Padding(
            padding: const EdgeInsets.only(top: 10),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  strings.permissionGroup(entry.key),
                  style: const TextStyle(
                    fontSize: 12.5,
                    fontWeight: FontWeight.w700,
                    color: VosaColors.navy,
                  ),
                ),
                const SizedBox(height: 6),
                Wrap(
                  spacing: 6,
                  runSpacing: 6,
                  children: entry.value
                      .map(
                        (p) => Chip(
                          visualDensity: VisualDensity.compact,
                          label: Text(
                            strings.permissionLabel(p.code, p.label),
                            style: const TextStyle(fontSize: 11.5),
                          ),
                        ),
                      )
                      .toList(),
                ),
              ],
            ),
          );
        }).toList(),
      ),
    );
  }
}
