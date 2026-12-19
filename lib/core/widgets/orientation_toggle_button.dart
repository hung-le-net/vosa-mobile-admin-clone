import 'dart:async';

import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../l10n/app_strings.dart';
import '../settings/app_settings_provider.dart';

class OrientationNotifier extends Notifier<bool> {
  Timer? _unlockTimer;

  @override
  bool build() {
    ref.onDispose(() {
      _unlockTimer?.cancel();
      _unlockTimer = null;
    });
    return false;
  }

  Future<void> toggle() async {
    _unlockTimer?.cancel();
    _unlockTimer = null;

    final nextLandscape = !state;
    state = nextLandscape;
    if (nextLandscape) {
      await SystemChrome.setPreferredOrientations(const [
        DeviceOrientation.landscapeLeft,
        DeviceOrientation.landscapeRight,
      ]);
    } else {
      await SystemChrome.setPreferredOrientations(const [
        DeviceOrientation.portraitUp,
        DeviceOrientation.portraitDown,
      ]);
      // Release the orientation lock shortly after returning to portrait so
      // the device's native auto-rotate sensor works again.
      _unlockTimer = Timer(const Duration(milliseconds: 400), () {
        SystemChrome.setPreferredOrientations(const []);
      });
    }
  }

  /// Re-applies the active orientation preference (used when leaving
  /// portrait-locked screens such as Login or Biometric Lock).
  Future<void> applyPreferredOrientations() async {
    _unlockTimer?.cancel();
    _unlockTimer = null;
    if (state) {
      await SystemChrome.setPreferredOrientations(const [
        DeviceOrientation.landscapeLeft,
        DeviceOrientation.landscapeRight,
      ]);
    } else {
      await SystemChrome.setPreferredOrientations(const []);
    }
  }
}

final orientationProvider = NotifierProvider<OrientationNotifier, bool>(
  OrientationNotifier.new,
);

/// AppBar leading button to toggle between Portrait and Landscape orientation.
class OrientationToggleButton extends ConsumerWidget {
  const OrientationToggleButton({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final isLandscape = ref.watch(orientationProvider);
    final strings = AppStrings.of(ref.watch(appSettingsProvider).language);
    return IconButton(
      key: const ValueKey('orientation_toggle_btn'),
      icon: Icon(
        isLandscape
            ? Icons.stay_primary_portrait_rounded
            : Icons.stay_primary_landscape_rounded,
      ),
      tooltip: isLandscape
          ? strings.switchToPortraitTooltip
          : strings.switchToLandscapeTooltip,
      onPressed: () => ref.read(orientationProvider.notifier).toggle(),
    );
  }
}

