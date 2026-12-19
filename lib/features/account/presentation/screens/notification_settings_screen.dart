import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../../../core/l10n/app_strings.dart';
import '../../../../core/notifications/in_app_notification_provider.dart';
import '../../../../core/settings/app_settings_provider.dart';
import '../../../../core/storage/prefs_service.dart';
import '../../../../core/theme/app_theme.dart';

class NotificationSettingsScreen extends ConsumerStatefulWidget {
  const NotificationSettingsScreen({super.key});

  @override
  ConsumerState<NotificationSettingsScreen> createState() =>
      _NotificationSettingsScreenState();
}

class _NotificationSettingsScreenState
    extends ConsumerState<NotificationSettingsScreen> {
  bool _loading = true;
  bool _saving = false;

  @override
  void initState() {
    super.initState();
    Future.microtask(_load);
  }

  Future<void> _load() async {
    await ref.read(alertPreferencesProvider.notifier).loadFromStorage();
    if (!mounted) return;
    setState(() {
      _loading = false;
    });
  }

  Future<void> _update(AlertPreferencesState next) async {
    setState(() {
      _saving = true;
    });
    try {
      await ref.read(alertPreferencesProvider.notifier).update(next);
      if (mounted) {
        setState(() => _saving = false);
      }
    } catch (_) {
      if (!mounted) return;
      setState(() {
        _saving = false;
      });
      final strings = AppStrings.of(ref.read(appSettingsProvider).language);
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(
          content: Text(strings.notifSaveError),
        ),
      );
    }
  }

  @override
  Widget build(BuildContext context) {
    final strings = AppStrings.of(ref.watch(appSettingsProvider).language);
    final prefs = ref.watch(alertPreferencesProvider);

    return Scaffold(
      appBar: AppBar(title: Text(strings.notificationSettingsTitle)),
      body: _loading
          ? const Center(child: CircularProgressIndicator())
          : ListView(
              padding: const EdgeInsets.all(16),
              children: [
                Card(
                  child: Column(
                    children: [
                      SwitchListTile(
                        key: const ValueKey('notif_switch_overload'),
                        title: Text(strings.notifOverloadTitle),
                        subtitle: Text(
                          strings.notifOverloadSubtitle,
                          style: const TextStyle(fontSize: 12),
                        ),
                        value: prefs.overloadAlert,
                        onChanged: _saving
                            ? null
                            : (v) => _update(prefs.copyWith(overloadAlert: v)),
                      ),
                      const Divider(height: 1),
                      SwitchListTile(
                        key: const ValueKey('notif_switch_plan_status'),
                        title: Text(strings.notifPlanStatusTitle),
                        subtitle: Text(
                          strings.notifPlanStatusSubtitle,
                          style: const TextStyle(fontSize: 12),
                        ),
                        value: prefs.planStatusAlert,
                        onChanged: _saving
                            ? null
                            : (v) =>
                                _update(prefs.copyWith(planStatusAlert: v)),
                      ),
                      const Divider(height: 1),
                      SwitchListTile(
                        key: const ValueKey('notif_switch_negative_stock'),
                        title: Text(strings.notifNegativeStockTitle),
                        subtitle: Text(
                          strings.notifNegativeStockSubtitle,
                          style: const TextStyle(fontSize: 12),
                        ),
                        value: prefs.negativeStockAlert,
                        onChanged: _saving
                            ? null
                            : (v) => _update(
                                  prefs.copyWith(negativeStockAlert: v),
                                ),
                      ),
                    ],
                  ),
                ),
                const SizedBox(height: 12),
                Padding(
                  padding: const EdgeInsets.symmetric(horizontal: 4),
                  child: Text(
                    strings.notifFooterNote,
                    style: const TextStyle(
                      fontSize: 12,
                      color: VosaColors.textSecondary,
                    ),
                  ),
                ),
              ],
            ),
    );
  }
}

