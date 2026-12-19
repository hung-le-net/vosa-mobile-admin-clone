import 'dart:async';

import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';

import '../../features/auth/domain/auth_models.dart';
import '../../features/auth/presentation/providers/auth_provider.dart';
import '../../features/dashboard/domain/dashboard_models.dart';
import '../l10n/app_strings.dart';
import '../notifications/in_app_notification_provider.dart';
import '../router/app_router.dart';
import '../settings/app_settings_provider.dart';
import '../storage/prefs_service.dart';
import '../theme/app_theme.dart';
import '../utils/formatters.dart';
import 'vosa_modal.dart';

Color alertAccentColor(OperationalAlert alert) {
  if (alert.severity == AlertSeverity.high) return VosaColors.danger;
  return switch (alert.type) {
    AlertType.planStatus => VosaColors.info,
    AlertType.overload || AlertType.negativeStock => VosaColors.warning,
  };
}

String alertTypeLabel(AlertType type, AppStrings strings) {
  return switch (type) {
    AlertType.overload => strings.alertTypeOverload,
    AlertType.planStatus => strings.alertTypePlanStatus,
    AlertType.negativeStock => strings.alertTypeNegativeStock,
  };
}

IconData alertTypeIcon(OperationalAlert alert) {
  return switch (alert.type) {
    AlertType.overload => Icons.scale_rounded,
    AlertType.planStatus => Icons.sync_alt_rounded,
    AlertType.negativeStock => Icons.inventory_2_outlined,
  };
}

class InAppNotificationBell extends ConsumerWidget {
  const InAppNotificationBell({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final state = ref.watch(inAppNotificationProvider);
    final strings = AppStrings.of(ref.watch(appSettingsProvider).language);
    final unread = state.unreadCount;

    return IconButton(
      key: const ValueKey('in_app_notification_bell'),
      tooltip: strings.notificationsTooltip,
      icon: Badge(
        isLabelVisible: unread > 0,
        backgroundColor: VosaColors.danger,
        textColor: Colors.white,
        label: Text(
          unread > 99 ? '99+' : '$unread',
          style: const TextStyle(fontSize: 10.5, fontWeight: FontWeight.w700),
        ),
        child: Icon(
          unread > 0
              ? Icons.notifications_active_outlined
              : Icons.notifications_outlined,
        ),
      ),
      onPressed: () => showInAppNotificationSheet(context),
    );
  }
}

Future<void> showInAppNotificationSheet(BuildContext context) {
  return showVosaModalSheet<void>(
    context: context,
    builder: (_) => const _InAppNotificationSheet(),
  );
}

class _InAppNotificationSheet extends ConsumerWidget {
  const _InAppNotificationSheet();

  bool _allDisabled(AlertPreferencesState prefs) =>
      !prefs.overloadAlert && !prefs.planStatusAlert && !prefs.negativeStockAlert;

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final state = ref.watch(inAppNotificationProvider);
    final prefs = ref.watch(alertPreferencesProvider);
    final strings = AppStrings.of(ref.watch(appSettingsProvider).language);
    final isDark = Theme.of(context).brightness == Brightness.dark;
    final alerts = state.alerts;

    return DraggableScrollableSheet(
      initialChildSize: 0.65,
      minChildSize: 0.4,
      maxChildSize: 0.92,
      expand: false,
      builder: (sheetContext, scrollController) {
        return Column(
          children: [
            Padding(
              padding: const EdgeInsets.fromLTRB(16, 4, 8, 8),
              child: Row(
                children: [
                  Expanded(
                    child: Row(
                      children: [
                        Text(
                          strings.notificationsTitle,
                          style: const TextStyle(
                            fontSize: 17,
                            fontWeight: FontWeight.w700,
                          ),
                        ),
                        if (state.unreadCount > 0) ...[
                          const SizedBox(width: 8),
                          Container(
                            padding: const EdgeInsets.symmetric(
                              horizontal: 8,
                              vertical: 2,
                            ),
                            decoration: BoxDecoration(
                              color: VosaColors.dangerSoft,
                              borderRadius: BorderRadius.circular(10),
                            ),
                            child: Text(
                              '${state.unreadCount}',
                              style: const TextStyle(
                                fontSize: 12,
                                fontWeight: FontWeight.w700,
                                color: VosaColors.danger,
                              ),
                            ),
                          ),
                        ],
                      ],
                    ),
                  ),
                  IconButton(
                    key: const ValueKey('notif_sheet_refresh'),
                    tooltip: strings.refreshAlertsTooltip,
                    onPressed: state.isPolling
                        ? null
                        : () => ref
                            .read(inAppNotificationProvider.notifier)
                            .pollNow(),
                    icon: const Icon(Icons.refresh_rounded, size: 21),
                  ),
                  IconButton(
                    key: const ValueKey('notif_sheet_settings'),
                    tooltip: strings.notificationSettingsAction,
                    onPressed: () {
                      Navigator.of(sheetContext).pop();
                      final router = GoRouter.maybeOf(context);
                      router?.push('/account/notifications');
                    },
                    icon: const Icon(Icons.tune_rounded, size: 21),
                  ),
                ],
              ),
            ),
            if (state.isPolling) const LinearProgressIndicator(minHeight: 2),
            if (state.lastCheckedAt != null || state.unreadCount > 0)
              Padding(
                padding: const EdgeInsets.fromLTRB(16, 0, 12, 8),
                child: Row(
                  children: [
                    if (state.lastCheckedAt != null)
                      Expanded(
                        child: Text(
                          strings.lastCheckedLabel(
                            VosaFormatters.formatDateTime(state.lastCheckedAt),
                          ),
                          style: TextStyle(
                            fontSize: 12,
                            color: isDark
                                ? VosaColors.darkTextSecondary
                                : VosaColors.textSecondary,
                          ),
                        ),
                      )
                    else
                      const Spacer(),
                    if (state.unreadCount > 0)
                      TextButton(
                        key: const ValueKey('notif_sheet_mark_all_read'),
                        onPressed: () => ref
                            .read(inAppNotificationProvider.notifier)
                            .markAllAsRead(),
                        child: Text(strings.markAllReadBtn),
                      ),
                  ],
                ),
              ),
            const Divider(height: 1),
            if (_allDisabled(prefs))
              Container(
                margin: const EdgeInsets.fromLTRB(16, 12, 16, 0),
                padding: const EdgeInsets.all(12),
                decoration: BoxDecoration(
                  color: VosaColors.warningSoft,
                  borderRadius: BorderRadius.circular(10),
                  border: Border.all(
                    color: VosaColors.warning.withValues(alpha: 0.35),
                  ),
                ),
                child: Row(
                  children: [
                    const Icon(
                      Icons.notifications_off_outlined,
                      color: VosaColors.warning,
                      size: 20,
                    ),
                    const SizedBox(width: 10),
                    Expanded(
                      child: Text(
                        strings.allAlertsDisabledNotice,
                        style: const TextStyle(
                          fontSize: 12.5,
                          color: VosaColors.textPrimary,
                        ),
                      ),
                    ),
                  ],
                ),
              ),
            Expanded(
              child: alerts.isEmpty
                  ? ListView(
                      controller: scrollController,
                      padding: const EdgeInsets.all(32),
                      children: [
                        const SizedBox(height: 36),
                        Icon(
                          Icons.notifications_none_rounded,
                          size: 48,
                          color: isDark
                              ? VosaColors.darkTextSecondary
                              : VosaColors.textMuted,
                        ),
                        const SizedBox(height: 12),
                        Text(
                          strings.noNotificationsTitle,
                          textAlign: TextAlign.center,
                          style: const TextStyle(
                            fontSize: 15.5,
                            fontWeight: FontWeight.w600,
                          ),
                        ),
                        const SizedBox(height: 6),
                        Text(
                          strings.noNotificationsSubtitle,
                          textAlign: TextAlign.center,
                          style: TextStyle(
                            fontSize: 13,
                            color: isDark
                                ? VosaColors.darkTextSecondary
                                : VosaColors.textSecondary,
                          ),
                        ),
                      ],
                    )
                  : ListView.separated(
                      controller: scrollController,
                      padding: const EdgeInsets.all(16),
                      itemCount: alerts.length,
                      separatorBuilder: (_, _) => const SizedBox(height: 10),
                      itemBuilder: (_, index) {
                        final alert = alerts[index];
                        final isRead = state.isRead(alert.id);
                        return _NotificationSheetTile(
                          alert: alert,
                          isRead: isRead,
                          strings: strings,
                          onTap: () {
                            ref
                                .read(inAppNotificationProvider.notifier)
                                .markAsRead(alert.id);
                            Navigator.of(sheetContext).pop();
                            GoRouter.maybeOf(context)?.go('/dashboard');
                          },
                        );
                      },
                    ),
            ),
          ],
        );
      },
    );
  }
}

class _NotificationSheetTile extends StatelessWidget {
  const _NotificationSheetTile({
    required this.alert,
    required this.isRead,
    required this.strings,
    required this.onTap,
  });

  final OperationalAlert alert;
  final bool isRead;
  final AppStrings strings;
  final VoidCallback onTap;

  @override
  Widget build(BuildContext context) {
    final accent = alertAccentColor(alert);
    final isDark = Theme.of(context).brightness == Brightness.dark;
    final bgColor = isRead
        ? Theme.of(context).cardColor
        : accent.withValues(alpha: isDark ? 0.14 : 0.06);

    return Material(
      color: bgColor,
      borderRadius: BorderRadius.circular(12),
      child: InkWell(
        key: ValueKey('notif_item_${alert.id}'),
        borderRadius: BorderRadius.circular(12),
        onTap: onTap,
        child: Container(
          padding: const EdgeInsets.all(12),
          decoration: BoxDecoration(
            borderRadius: BorderRadius.circular(12),
            border: Border.all(
              color: isRead
                  ? (isDark ? VosaColors.darkBorder : VosaColors.border)
                  : accent.withValues(alpha: 0.4),
            ),
          ),
          child: Row(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Container(
                padding: const EdgeInsets.all(8),
                decoration: BoxDecoration(
                  color: accent.withValues(alpha: 0.14),
                  borderRadius: BorderRadius.circular(10),
                ),
                child: Icon(alertTypeIcon(alert), color: accent, size: 20),
              ),
              const SizedBox(width: 12),
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Row(
                      children: [
                        Container(
                          padding: const EdgeInsets.symmetric(
                            horizontal: 7,
                            vertical: 2,
                          ),
                          decoration: BoxDecoration(
                            color: accent,
                            borderRadius: BorderRadius.circular(6),
                          ),
                          child: Text(
                            alertTypeLabel(alert.type, strings),
                            style: const TextStyle(
                              color: Colors.white,
                              fontSize: 10.5,
                              fontWeight: FontWeight.w700,
                            ),
                          ),
                        ),
                        const SizedBox(width: 8),
                        Expanded(
                          child: Text(
                            VosaFormatters.formatDateTime(alert.createdAt),
                            textAlign: TextAlign.end,
                            style: TextStyle(
                              fontSize: 11,
                              color: isDark
                                  ? VosaColors.darkTextSecondary
                                  : VosaColors.textSecondary,
                            ),
                          ),
                        ),
                        if (!isRead) ...[
                          const SizedBox(width: 6),
                          Container(
                            width: 8,
                            height: 8,
                            decoration: const BoxDecoration(
                              color: VosaColors.danger,
                              shape: BoxShape.circle,
                            ),
                          ),
                        ],
                      ],
                    ),
                    const SizedBox(height: 6),
                    Text(
                      strings.alertTitle(alert.id, alert.title),
                      style: TextStyle(
                        fontSize: 13.5,
                        fontWeight: isRead ? FontWeight.w600 : FontWeight.w700,
                      ),
                    ),
                    const SizedBox(height: 3),
                    Text(
                      strings.alertDescription(alert.id, alert.description),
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
            ],
          ),
        ),
      ),
    );
  }
}

/// Overlay host displaying a compact floating banner at the top of the screen
/// whenever a new operational alert arrives while the user is actively using
/// the app.
class InAppAlertBannerOverlay extends ConsumerStatefulWidget {
  const InAppAlertBannerOverlay({super.key, required this.child});

  final Widget child;

  @override
  ConsumerState<InAppAlertBannerOverlay> createState() =>
      _InAppAlertBannerOverlayState();
}

class _InAppAlertBannerOverlayState
    extends ConsumerState<InAppAlertBannerOverlay> {
  Timer? _dismissTimer;

  @override
  void dispose() {
    _dismissTimer?.cancel();
    super.dispose();
  }

  void _scheduleAutoDismiss(int sequence) {
    _dismissTimer?.cancel();
    _dismissTimer = Timer(const Duration(seconds: 6), () {
      if (!mounted) return;
      final current = ref.read(inAppNotificationProvider);
      if (current.incomingSequence == sequence) {
        ref.read(inAppNotificationProvider.notifier).dismissBanner();
      }
    });
  }

  @override
  Widget build(BuildContext context) {
    ref.listen<InAppNotificationState>(inAppNotificationProvider, (prev, next) {
      if (next.incomingAlert != null &&
          next.incomingSequence != prev?.incomingSequence) {
        _scheduleAutoDismiss(next.incomingSequence);
      }
    });

    final auth = ref.watch(authProvider);
    final notifState = ref.watch(inAppNotificationProvider);
    final strings = AppStrings.of(ref.watch(appSettingsProvider).language);
    final alert = auth.status == AuthStatus.authenticated
        ? notifState.incomingAlert
        : null;

    return Stack(
      children: [
        widget.child,
        if (alert != null)
          Positioned(
            top: MediaQuery.paddingOf(context).top + 8,
            left: 12,
            right: 12,
            child: _FloatingAlertBanner(
              key: ValueKey('in_app_banner_${alert.id}'),
              alert: alert,
              strings: strings,
              onView: () {
                _dismissTimer?.cancel();
                final notifier = ref.read(inAppNotificationProvider.notifier);
                notifier.markAsRead(alert.id);
                notifier.dismissBanner();
                ref.read(appRouterProvider).go('/dashboard');
              },
              onDismiss: () {
                _dismissTimer?.cancel();
                ref.read(inAppNotificationProvider.notifier).dismissBanner();
              },
            ),
          ),
      ],
    );
  }
}

class _FloatingAlertBanner extends StatelessWidget {
  const _FloatingAlertBanner({
    super.key,
    required this.alert,
    required this.strings,
    required this.onView,
    required this.onDismiss,
  });

  final OperationalAlert alert;
  final AppStrings strings;
  final VoidCallback onView;
  final VoidCallback onDismiss;

  @override
  Widget build(BuildContext context) {
    final accent = alertAccentColor(alert);
    final isDark = Theme.of(context).brightness == Brightness.dark;

    return Material(
      elevation: 6,
      borderRadius: BorderRadius.circular(14),
      color: isDark ? VosaColors.darkCard : Colors.white,
      child: Container(
        padding: const EdgeInsets.fromLTRB(12, 10, 8, 10),
        decoration: BoxDecoration(
          borderRadius: BorderRadius.circular(14),
          border: Border.all(color: accent.withValues(alpha: 0.45), width: 1.2),
        ),
        child: Row(
          children: [
            Container(
              padding: const EdgeInsets.all(8),
              decoration: BoxDecoration(
                color: accent.withValues(alpha: 0.14),
                borderRadius: BorderRadius.circular(10),
              ),
              child: Icon(alertTypeIcon(alert), color: accent, size: 20),
            ),
            const SizedBox(width: 10),
            Expanded(
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                mainAxisSize: MainAxisSize.min,
                children: [
                  Text(
                    alertTypeLabel(alert.type, strings),
                    style: TextStyle(
                      fontSize: 11,
                      fontWeight: FontWeight.w700,
                      color: accent,
                    ),
                  ),
                  const SizedBox(height: 2),
                  Text(
                    strings.alertTitle(alert.id, alert.title),
                    maxLines: 1,
                    overflow: TextOverflow.ellipsis,
                    style: const TextStyle(
                      fontSize: 13,
                      fontWeight: FontWeight.w700,
                    ),
                  ),
                  Text(
                    strings.alertDescription(alert.id, alert.description),
                    maxLines: 2,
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
            TextButton(
              key: const ValueKey('in_app_banner_view_btn'),
              onPressed: onView,
              child: Text(strings.viewAlertAction),
            ),
            IconButton(
              key: const ValueKey('in_app_banner_close_btn'),
              visualDensity: VisualDensity.compact,
              icon: const Icon(Icons.close, size: 18),
              onPressed: onDismiss,
            ),
          ],
        ),
      ),
    );
  }
}

