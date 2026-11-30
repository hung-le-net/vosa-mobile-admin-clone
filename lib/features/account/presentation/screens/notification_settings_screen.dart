import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../../../core/l10n/app_strings.dart';
import '../../../../core/settings/app_settings_provider.dart';
import '../../../../core/storage/prefs_service.dart';
import '../../../../core/theme/app_theme.dart';
import '../../../auth/data/auth_repository.dart';

class NotificationSettingsScreen extends ConsumerStatefulWidget {
  const NotificationSettingsScreen({super.key});

  @override
  ConsumerState<NotificationSettingsScreen> createState() =>
      _NotificationSettingsScreenState();
}

class _NotificationSettingsScreenState
    extends ConsumerState<NotificationSettingsScreen> {
  AlertPreferencesState _prefs = const AlertPreferencesState();
  bool _loading = true;
  bool _saving = false;

  @override
  void initState() {
    super.initState();
    _load();
  }

  Future<void> _load() async {
    final loaded =
        await ref.read(authRepositoryProvider).fetchNotificationSettings();
    if (!mounted) return;
    setState(() {
      _prefs = loaded;
      _loading = false;
    });
  }

  Future<void> _update(AlertPreferencesState next) async {
    final previous = _prefs;
    setState(() {
      _prefs = next;
      _saving = true;
    });
    try {
      await ref.read(authRepositoryProvider).updateNotificationSettings(next);
      if (mounted) {
        setState(() => _saving = false);
      }
    } catch (_) {
      if (!mounted) return;
      setState(() {
        _prefs = previous;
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
                        title: Text(strings.notifOverloadTitle),
                        subtitle: Text(
                          strings.notifOverloadSubtitle,
                          style: const TextStyle(fontSize: 12),
                        ),
                        value: _prefs.overloadAlert,
                        onChanged: _saving
                            ? null
                            : (v) => _update(_prefs.copyWith(overloadAlert: v)),
                      ),
                      const Divider(height: 1),
                      SwitchListTile(
                        title: Text(strings.notifPlanStatusTitle),
                        subtitle: Text(
                          strings.notifPlanStatusSubtitle,
                          style: const TextStyle(fontSize: 12),
                        ),
                        value: _prefs.planStatusAlert,
                        onChanged: _saving
                            ? null
                            : (v) =>
                                _update(_prefs.copyWith(planStatusAlert: v)),
                      ),
                      const Divider(height: 1),
                      SwitchListTile(
                        title: Text(strings.notifNegativeStockTitle),
                        subtitle: Text(
                          strings.notifNegativeStockSubtitle,
                          style: const TextStyle(fontSize: 12),
                        ),
                        value: _prefs.negativeStockAlert,
                        onChanged: _saving
                            ? null
                            : (v) => _update(
                                  _prefs.copyWith(negativeStockAlert: v),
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

