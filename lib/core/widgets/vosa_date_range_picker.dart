import 'dart:math' as math;

import 'package:flutter/material.dart';

import '../theme/app_theme.dart';
import '../utils/formatters.dart';

/// Opens a date-range picker tuned for both portrait and landscape screens.
///
/// Always opens in [DatePickerEntryMode.calendarOnly] anchored on the selected
/// range, displays the active selected range in a compact header bar, and
/// adapts sizing in landscape so the highlighted dates remain immediately visible
/// without scrolling down.
Future<DateTimeRange?> showVosaDateRangePicker({
  required BuildContext context,
  required DateTime firstDate,
  required DateTime lastDate,
  required DateTimeRange initialDateRange,
}) {
  final safeStart = initialDateRange.start.isBefore(firstDate)
      ? firstDate
      : (initialDateRange.start.isAfter(lastDate)
          ? lastDate
          : initialDateRange.start);
  final safeEnd = initialDateRange.end.isAfter(lastDate)
      ? lastDate
      : (initialDateRange.end.isBefore(safeStart)
          ? safeStart
          : initialDateRange.end);
  final clampedRange = DateTimeRange(start: safeStart, end: safeEnd);

  return showDateRangePicker(
    context: context,
    firstDate: firstDate,
    lastDate: lastDate,
    initialDateRange: clampedRange,
    currentDate: clampedRange.end,
    initialEntryMode: DatePickerEntryMode.calendarOnly,
    useRootNavigator: true,
    builder: (dialogContext, child) {
      if (child == null) return const SizedBox.shrink();
      final media = MediaQuery.of(dialogContext);
      final isLandscape = media.orientation == Orientation.landscape ||
          media.size.height < 540;
      if (!isLandscape) {
        return child;
      }

      final theme = Theme.of(dialogContext);
      final isDark = theme.brightness == Brightness.dark;
      final maxWidth = math.min(media.size.width * 0.92, 620.0);
      final maxHeight = media.size.height * 0.94;

      return MediaQuery(
        data: media.copyWith(
          textScaler: const TextScaler.linear(0.88),
          padding: EdgeInsets.zero,
          viewPadding: EdgeInsets.zero,
        ),
        child: Theme(
          data: theme.copyWith(
            datePickerTheme: theme.datePickerTheme.copyWith(
              headerHeadlineStyle: const TextStyle(
                fontSize: 16,
                fontWeight: FontWeight.w700,
              ),
              headerHelpStyle: const TextStyle(
                fontSize: 11,
                fontWeight: FontWeight.w500,
              ),
            ),
          ),
          child: Center(
            child: ConstrainedBox(
              constraints: BoxConstraints(
                maxWidth: maxWidth,
                maxHeight: maxHeight,
              ),
              child: Material(
                color: isDark ? VosaColors.darkCard : Colors.white,
                elevation: 8,
                clipBehavior: Clip.antiAlias,
                borderRadius: BorderRadius.circular(16),
                child: Column(
                  children: [
                    Container(
                      width: double.infinity,
                      padding: const EdgeInsets.symmetric(
                        horizontal: 14,
                        vertical: 6,
                      ),
                      color: isDark
                          ? VosaColors.darkSurface
                          : VosaColors.infoSoft,
                      child: Row(
                        children: [
                          Icon(
                            Icons.date_range_rounded,
                            size: 16,
                            color: isDark
                                ? VosaColors.darkAccent
                                : VosaColors.navy,
                          ),
                          const SizedBox(width: 8),
                          Expanded(
                            child: Text(
                              '${VosaFormatters.formatDate(clampedRange.start)} – ${VosaFormatters.formatDate(clampedRange.end)}',
                              style: TextStyle(
                                fontSize: 12.5,
                                fontWeight: FontWeight.w700,
                                color: isDark
                                    ? VosaColors.darkTextPrimary
                                    : VosaColors.navy,
                              ),
                            ),
                          ),
                        ],
                      ),
                    ),
                    Expanded(child: child),
                  ],
                ),
              ),
            ),
          ),
        ),
      );
    },
  );
}

