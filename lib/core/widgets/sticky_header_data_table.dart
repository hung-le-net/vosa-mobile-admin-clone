import 'package:flutter/material.dart';

import '../theme/app_theme.dart';

/// A DataTable wrapper that keeps the header row pinned at the top while
/// providing visible vertical and horizontal scrollbars.
///
/// Callers should specify `columnWidth: FixedColumnWidth(...)` on each
/// [DataColumn] so header and body columns stay pixel-aligned.
class StickyHeaderDataTable extends StatefulWidget {
  const StickyHeaderDataTable({
    super.key,
    this.tableKey,
    required this.columns,
    required this.rows,
    this.headingRowHeight = 40,
    this.dataRowMinHeight = 42,
    this.dataRowMaxHeight = 54,
    this.columnSpacing = 16,
    this.horizontalMargin = 12,
    this.maxBodyHeight,
  });

  final Key? tableKey;
  final List<DataColumn> columns;
  final List<DataRow> rows;
  final double headingRowHeight;
  final double dataRowMinHeight;
  final double dataRowMaxHeight;
  final double columnSpacing;
  final double horizontalMargin;
  final double? maxBodyHeight;

  @override
  State<StickyHeaderDataTable> createState() => _StickyHeaderDataTableState();
}

class _StickyHeaderDataTableState extends State<StickyHeaderDataTable> {
  final ScrollController _hCtrl = ScrollController();
  final ScrollController _vCtrl = ScrollController();

  @override
  void dispose() {
    _hCtrl.dispose();
    _vCtrl.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    final isDark = Theme.of(context).brightness == Brightness.dark;
    final isLandscape =
        MediaQuery.orientationOf(context) == Orientation.landscape;
    final borderColor = isDark ? VosaColors.darkBorder : VosaColors.border;
    final headerBg = isDark ? VosaColors.darkCard : VosaColors.navy;
    final maxH = widget.maxBodyHeight ??
        (MediaQuery.sizeOf(context).height * (isLandscape ? 0.56 : 0.48))
            .clamp(220.0, 460.0);

    final border = TableBorder.all(color: borderColor, width: 0.75);
    const headingTextStyle = TextStyle(
      color: Colors.white,
      fontWeight: FontWeight.w700,
      fontSize: 11.5,
    );
    final dataTextStyle = TextStyle(
      fontSize: 12,
      color: isDark ? VosaColors.darkTextPrimary : VosaColors.textPrimary,
    );

    return Card(
      clipBehavior: Clip.antiAlias,
      child: Scrollbar(
        controller: _hCtrl,
        thumbVisibility: true,
        child: SingleChildScrollView(
          controller: _hCtrl,
          scrollDirection: Axis.horizontal,
          child: Column(
            mainAxisSize: MainAxisSize.min,
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              DataTable(
                key: widget.tableKey,
                showCheckboxColumn: false,
                headingRowHeight: widget.headingRowHeight,
                dataRowMinHeight: widget.dataRowMinHeight,
                dataRowMaxHeight: widget.dataRowMaxHeight,
                columnSpacing: widget.columnSpacing,
                horizontalMargin: widget.horizontalMargin,
                border: border,
                headingRowColor: WidgetStatePropertyAll(headerBg),
                headingTextStyle: headingTextStyle,
                dataTextStyle: dataTextStyle,
                columns: widget.columns,
                rows: const [],
              ),
              if (widget.rows.isNotEmpty)
                ConstrainedBox(
                  constraints: BoxConstraints(maxHeight: maxH),
                  child: Scrollbar(
                    controller: _vCtrl,
                    thumbVisibility: true,
                    child: SingleChildScrollView(
                      controller: _vCtrl,
                      child: DataTable(
                        showCheckboxColumn: false,
                        headingRowHeight: 0,
                        dataRowMinHeight: widget.dataRowMinHeight,
                        dataRowMaxHeight: widget.dataRowMaxHeight,
                        columnSpacing: widget.columnSpacing,
                        horizontalMargin: widget.horizontalMargin,
                        border: border,
                        headingRowColor: WidgetStatePropertyAll(headerBg),
                        headingTextStyle: headingTextStyle,
                        dataTextStyle: dataTextStyle,
                        columns: widget.columns,
                        rows: widget.rows,
                      ),
                    ),
                  ),
                ),
            ],
          ),
        ),
      ),
    );
  }
}

