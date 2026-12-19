import 'package:flutter/material.dart';

import '../l10n/app_strings.dart';
import '../theme/app_theme.dart';

/// Compact pagination bar supporting page navigation and 20 / 50 / 100 page size.
class PaginationBar extends StatelessWidget {
  const PaginationBar({
    super.key,
    required this.currentPage,
    required this.totalPages,
    required this.totalItems,
    required this.pageSize,
    required this.strings,
    required this.onPageChanged,
    required this.onPageSizeChanged,
    this.isLoading = false,
  });

  final int currentPage;
  final int totalPages;
  final int totalItems;
  final int pageSize;
  final AppStrings strings;
  final ValueChanged<int> onPageChanged;
  final ValueChanged<int> onPageSizeChanged;
  final bool isLoading;

  static const List<int> pageSizes = [20, 50, 100];

  @override
  Widget build(BuildContext context) {
    final safeTotalPages = totalPages < 1 ? 1 : totalPages;
    final safePage = currentPage.clamp(1, safeTotalPages);
    final canPrev = !isLoading && safePage > 1;
    final canNext = !isLoading && safePage < safeTotalPages;
    final isDark = Theme.of(context).brightness == Brightness.dark;
    final borderColor = isDark ? VosaColors.darkBorder : VosaColors.border;

    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 6),
      decoration: BoxDecoration(
        color: Theme.of(context).cardColor,
        border: Border(top: BorderSide(color: borderColor)),
      ),
      child: Row(
        children: [
          Text(
            '${strings.paginationTotalLabel(totalItems)} • ${strings.rowsPerPageLabel(pageSize)}',
            style: TextStyle(
              fontSize: 12,
              fontWeight: FontWeight.w600,
              color: isDark
                  ? VosaColors.darkTextSecondary
                  : VosaColors.textSecondary,
            ),
          ),
          const Spacer(),
          IconButton(
            key: const ValueKey('pagination_first'),
            visualDensity: VisualDensity.compact,
            padding: EdgeInsets.zero,
            constraints: const BoxConstraints(minWidth: 32, minHeight: 32),
            icon: const Icon(Icons.first_page_rounded, size: 20),
            onPressed: canPrev ? () => onPageChanged(1) : null,
          ),
          IconButton(
            key: const ValueKey('pagination_prev'),
            visualDensity: VisualDensity.compact,
            padding: EdgeInsets.zero,
            constraints: const BoxConstraints(minWidth: 32, minHeight: 32),
            icon: const Icon(Icons.chevron_left_rounded, size: 22),
            onPressed: canPrev ? () => onPageChanged(safePage - 1) : null,
          ),
          Padding(
            padding: const EdgeInsets.symmetric(horizontal: 6),
            child: isLoading
                ? const SizedBox(
                    width: 14,
                    height: 14,
                    child: CircularProgressIndicator(strokeWidth: 2),
                  )
                : Text(
                    strings.pageOfTotalLabel(safePage, safeTotalPages),
                    style: AppTheme.tabularNumber.copyWith(
                      fontSize: 12,
                      fontWeight: FontWeight.w700,
                    ),
                  ),
          ),
          IconButton(
            key: const ValueKey('pagination_next'),
            visualDensity: VisualDensity.compact,
            padding: EdgeInsets.zero,
            constraints: const BoxConstraints(minWidth: 32, minHeight: 32),
            icon: const Icon(Icons.chevron_right_rounded, size: 22),
            onPressed: canNext ? () => onPageChanged(safePage + 1) : null,
          ),
          IconButton(
            key: const ValueKey('pagination_last'),
            visualDensity: VisualDensity.compact,
            padding: EdgeInsets.zero,
            constraints: const BoxConstraints(minWidth: 32, minHeight: 32),
            icon: const Icon(Icons.last_page_rounded, size: 20),
            onPressed: canNext ? () => onPageChanged(safeTotalPages) : null,
          ),
        ],
      ),
    );
  }
}

