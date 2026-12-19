import 'dart:math' as math;

import 'package:flutter/material.dart';

/// Shows a responsive modal bottom sheet that prevents excessive empty margins
/// and vertical overflow in landscape orientation.
Future<T?> showVosaModalSheet<T>({
  required BuildContext context,
  required WidgetBuilder builder,
  double maxLandscapeWidth = 580,
}) {
  final media = MediaQuery.of(context);
  final isLandscape = media.orientation == Orientation.landscape;
  final maxWidth = isLandscape
      ? math.min(media.size.width * 0.9, maxLandscapeWidth)
      : double.infinity;
  final maxHeight = media.size.height * (isLandscape ? 0.92 : 0.9);

  return showModalBottomSheet<T>(
    context: context,
    isScrollControlled: true,
    useSafeArea: true,
    clipBehavior: Clip.antiAlias,
    constraints: BoxConstraints(
      maxWidth: maxWidth,
      maxHeight: maxHeight,
    ),
    builder: (ctx) => SafeArea(
      top: false,
      child: builder(ctx),
    ),
  );
}

