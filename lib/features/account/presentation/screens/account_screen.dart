import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';

import '../../../../core/l10n/app_strings.dart';
import '../../../../core/settings/app_settings_provider.dart';
import '../../../../core/theme/app_theme.dart';
import '../../../../core/widgets/in_app_notification_bell.dart';
import '../../../../core/widgets/orientation_toggle_button.dart';
import '../../../../core/utils/formatters.dart';
import '../../../../core/widgets/badges.dart';
import '../../../auth/presentation/providers/auth_provider.dart';

class AccountScreen extends ConsumerWidget {
  const AccountScreen({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final auth = ref.watch(authProvider);
    final settings = ref.watch(appSettingsProvider);
    final strings = AppStrings.of(settings.language);
    final user = auth.user;

    return Scaffold(
      appBar: AppBar(
        leading: const OrientationToggleButton(),
        title: Text(strings.accountTitle),
        actions: const [
          InAppNotificationBell(),
        ],
      ),
      body: user == null
          ? const SizedBox.shrink()
          : ListView(
              padding: const EdgeInsets.all(16),
              children: [
                Card(
                  child: Padding(
                    padding: const EdgeInsets.all(16),
                    child: Row(
                      children: [
                        CircleAvatar(
                          radius: 28,
                          backgroundColor:
                              VosaColors.navy.withValues(alpha: 0.12),
                          child: Text(
                            user.fullName.characters.first.toUpperCase(),
                            style: const TextStyle(
                              fontSize: 22,
                              fontWeight: FontWeight.w700,
                              color: VosaColors.navy,
                            ),
                          ),
                        ),
                        const SizedBox(width: 14),
                        Expanded(
                          child: Column(
                            crossAxisAlignment: CrossAxisAlignment.start,
                            children: [
                              Text(
                                user.fullName,
                                style: const TextStyle(
                                  fontSize: 17,
                                  fontWeight: FontWeight.w700,
                                ),
                              ),
                              const SizedBox(height: 2),
                              Text(
                                '@${user.username}',
                                style: const TextStyle(
                                  color: VosaColors.textSecondary,
                                  fontSize: 13,
                                ),
                              ),
                              const SizedBox(height: 6),
                              RoleBadge(
                                roleCode: user.roleCode,
                                label: user.roleName,
                              ),
                            ],
                          ),
                        ),
                      ],
                    ),
                  ),
                ),
                const SizedBox(height: 14),
                Card(
                  child: Padding(
                    padding: const EdgeInsets.all(16),
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Text(
                          strings.personalInfo,
                          style: const TextStyle(
                            fontWeight: FontWeight.w700,
                            fontSize: 15,
                          ),
                        ),
                        const SizedBox(height: 12),
                        _InfoRow(
                          icon: Icons.email_outlined,
                          label: strings.emailLabel,
                          value: user.email ?? strings.notUpdated,
                        ),
                        _InfoRow(
                          icon: Icons.phone_outlined,
                          label: strings.phoneLabel,
                          value: user.phone ?? strings.notUpdated,
                        ),
                        _InfoRow(
                          icon: Icons.location_on_outlined,
                          label: strings.addressLabel,
                          value: user.address ?? strings.notUpdated,
                        ),
                        _InfoRow(
                          icon: Icons.access_time,
                          label: strings.lastLoginLabel,
                          value: VosaFormatters.formatDateTime(user.lastLoginAt),
                          isLast: true,
                        ),
                      ],
                    ),
                  ),
                ),
                const SizedBox(height: 14),
                Card(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Padding(
                        padding: const EdgeInsets.fromLTRB(16, 14, 16, 4),
                        child: Text(
                          strings.appearanceAndLanguageSection,
                          style: const TextStyle(
                            fontWeight: FontWeight.w700,
                            fontSize: 15,
                          ),
                        ),
                      ),
                      SwitchListTile(
                        key: const ValueKey('account_dark_mode_switch'),
                        secondary: Icon(
                          settings.isDarkMode
                              ? Icons.dark_mode_outlined
                              : Icons.light_mode_outlined,
                        ),
                        title: Text(strings.darkModeTitle),
                        subtitle: Text(
                          strings.darkModeSubtitle,
                          style: const TextStyle(fontSize: 12),
                        ),
                        value: settings.isDarkMode,
                        onChanged: (value) => ref
                            .read(appSettingsProvider.notifier)
                            .setDarkMode(value),
                      ),
                      const Divider(height: 1),
                      Padding(
                        padding: const EdgeInsets.fromLTRB(16, 12, 16, 14),
                        child: Column(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: [
                            Row(
                              children: [
                                const Icon(Icons.language_outlined),
                                const SizedBox(width: 16),
                                Expanded(
                                  child: Column(
                                    crossAxisAlignment:
                                        CrossAxisAlignment.start,
                                    children: [
                                      Text(
                                        strings.languageTitle,
                                        style: const TextStyle(fontSize: 16),
                                      ),
                                      const SizedBox(height: 2),
                                      Text(
                                        strings.languageSubtitle,
                                        style: TextStyle(
                                          fontSize: 12,
                                          color: Theme.of(context)
                                              .textTheme
                                              .bodySmall
                                              ?.color,
                                        ),
                                      ),
                                    ],
                                  ),
                                ),
                              ],
                            ),
                            const SizedBox(height: 12),
                            SizedBox(
                              width: double.infinity,
                              child: SegmentedButton<AppLanguage>(
                                key: const ValueKey('account_language_selector'),
                                segments: const [
                                  ButtonSegment<AppLanguage>(
                                    value: AppLanguage.vi,
                                    label: Text('Tiếng Việt'),
                                    icon: Icon(Icons.translate, size: 16),
                                  ),
                                  ButtonSegment<AppLanguage>(
                                    value: AppLanguage.en,
                                    label: Text('English'),
                                    icon: Icon(Icons.public, size: 16),
                                  ),
                                ],
                                selected: {settings.language},
                                onSelectionChanged: (selected) {
                                  if (selected.isNotEmpty) {
                                    ref
                                        .read(appSettingsProvider.notifier)
                                        .setLanguage(selected.first);
                                  }
                                },
                              ),
                            ),
                          ],
                        ),
                      ),
                    ],
                  ),
                ),
                const SizedBox(height: 14),
                Card(
                  child: Column(
                    children: [
                      SwitchListTile(
                        secondary: const Icon(Icons.fingerprint),
                        title: Text(strings.biometricTitle),
                        subtitle: Text(
                          auth.biometricAvailable
                              ? strings.biometricAvailableSubtitle
                              : strings.biometricUnavailableSubtitle,
                          style: const TextStyle(fontSize: 12),
                        ),
                        value: auth.biometricEnabled,
                        onChanged: auth.biometricAvailable
                            ? (v) => ref
                                .read(authProvider.notifier)
                                .setBiometricEnabled(v)
                            : null,
                      ),
                      const Divider(height: 1),
                      ListTile(
                        leading: const Icon(Icons.lock_reset_outlined),
                        title: Text(strings.changePasswordTitle),
                        subtitle: Text(
                          strings.changePasswordSubtitle,
                          style: const TextStyle(fontSize: 12),
                        ),
                        trailing: const Icon(Icons.chevron_right),
                        onTap: () => context.push('/account/change-password'),
                      ),
                      const Divider(height: 1),
                      ListTile(
                        leading: const Icon(Icons.notifications_active_outlined),
                        title: Text(strings.notificationSettingsTitle),
                        subtitle: Text(
                          strings.notificationSettingsSubtitle,
                          style: const TextStyle(fontSize: 12),
                        ),
                        trailing: const Icon(Icons.chevron_right),
                        onTap: () => context.push('/account/notifications'),
                      ),
                    ],
                  ),
                ),
                const SizedBox(height: 20),
                OutlinedButton.icon(
                  key: const ValueKey('account_logout_button'),
                  onPressed: () => _confirmLogout(context, ref, strings),
                  style: OutlinedButton.styleFrom(
                    foregroundColor: VosaColors.danger,
                    side: const BorderSide(color: VosaColors.danger),
                  ),
                  icon: const Icon(Icons.logout),
                  label: Text(strings.logoutButton),
                ),
              ],
            ),
    );
  }

  Future<void> _confirmLogout(
    BuildContext context,
    WidgetRef ref,
    AppStrings strings,
  ) async {
    final confirmed = await showDialog<bool>(
      context: context,
      builder: (ctx) => AlertDialog(
        title: Text(strings.logoutConfirmTitle),
        content: Text(strings.logoutConfirmMessage),
        actions: [
          TextButton(
            onPressed: () => Navigator.of(ctx).pop(false),
            child: Text(strings.cancelButton),
          ),
          FilledButton(
            style: FilledButton.styleFrom(backgroundColor: VosaColors.danger),
            onPressed: () => Navigator.of(ctx).pop(true),
            child: Text(strings.logoutButton),
          ),
        ],
      ),
    );
    if (confirmed == true) {
      await ref.read(authProvider.notifier).logout();
    }
  }
}

class _InfoRow extends StatelessWidget {
  const _InfoRow({
    required this.icon,
    required this.label,
    required this.value,
    this.isLast = false,
  });

  final IconData icon;
  final String label;
  final String value;
  final bool isLast;

  @override
  Widget build(BuildContext context) {
    return Padding(
      padding: EdgeInsets.only(bottom: isLast ? 0 : 10),
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Icon(icon, size: 18, color: VosaColors.textMuted),
          const SizedBox(width: 10),
          SizedBox(
            width: 118,
            child: Text(
              label,
              style: const TextStyle(
                fontSize: 13,
                color: VosaColors.textSecondary,
              ),
            ),
          ),
          Expanded(
            child: Text(
              value,
              style: const TextStyle(
                fontSize: 13.5,
                fontWeight: FontWeight.w500,
              ),
            ),
          ),
        ],
      ),
    );
  }
}
