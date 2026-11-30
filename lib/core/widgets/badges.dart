import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../l10n/app_strings.dart';
import '../settings/app_settings_provider.dart';
import '../theme/app_theme.dart';

class RoleBadge extends ConsumerWidget {
  const RoleBadge({super.key, required this.roleCode, this.label});

  final String roleCode;
  final String? label;

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final strings = AppStrings.of(ref.watch(appSettingsProvider).language);
    final (bg, fg) = _resolveColors(roleCode);
    final display = strings.roleLabel(roleCode, label);
    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 3),
      decoration: BoxDecoration(
        color: bg,
        borderRadius: BorderRadius.circular(8),
      ),
      child: Text(
        display,
        style: TextStyle(
          color: fg,
          fontSize: 11.5,
          fontWeight: FontWeight.w600,
        ),
      ),
    );
  }

  static (Color, Color) _resolveColors(String code) {
    return switch (code.toLowerCase()) {
      'admin' || 'system_admin' => (
          const Color(0xFFE0E7FF),
          const Color(0xFF3730A3),
        ),
      'warehouse_manager' => (
          const Color(0xFFE0F2FE),
          const Color(0xFF0369A1),
        ),
      'warehouse_staff' || 'weighing_staff' => (
          const Color(0xFFECFDF5),
          const Color(0xFF047857),
        ),
      'operator' => (
          const Color(0xFFFEF3C7),
          const Color(0xFFB45309),
        ),
      'ceo' => (
          const Color(0xFFF3E8FF),
          const Color(0xFF7E22CE),
        ),
      _ => (
          const Color(0xFFF1F5F9),
          VosaColors.textSecondary,
        ),
    };
  }
}

class StatusBadge extends ConsumerWidget {
  const StatusBadge({super.key, required this.isActive});

  final bool isActive;

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final strings = AppStrings.of(ref.watch(appSettingsProvider).language);
    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 3),
      decoration: BoxDecoration(
        color: isActive ? VosaColors.successSoft : VosaColors.dangerSoft,
        borderRadius: BorderRadius.circular(8),
      ),
      child: Row(
        mainAxisSize: MainAxisSize.min,
        children: [
          Container(
            width: 6,
            height: 6,
            decoration: BoxDecoration(
              color: isActive ? VosaColors.success : VosaColors.danger,
              shape: BoxShape.circle,
            ),
          ),
          const SizedBox(width: 5),
          Text(
            isActive ? strings.activeStatus : strings.lockedStatus,
            style: TextStyle(
              color: isActive ? VosaColors.success : VosaColors.danger,
              fontSize: 11.5,
              fontWeight: FontWeight.w600,
            ),
          ),
        ],
      ),
    );
  }
}
