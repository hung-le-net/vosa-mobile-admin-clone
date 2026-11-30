import 'dart:ui';

import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../l10n/app_strings.dart';
import '../settings/app_settings_provider.dart';
import '../theme/app_theme.dart';

/// Displays an App Switcher privacy shield whenever the app leaves the foreground
/// (`inactive`, `hidden`, `paused`), preventing sensitive reports from appearing
/// in iOS/Android app switcher previews.
class PrivacyOverlay extends ConsumerStatefulWidget {
  const PrivacyOverlay({super.key, required this.child});

  final Widget child;

  @override
  ConsumerState<PrivacyOverlay> createState() => _PrivacyOverlayState();
}

class _PrivacyOverlayState extends ConsumerState<PrivacyOverlay>
    with WidgetsBindingObserver {
  bool _obscure = false;

  @override
  void initState() {
    super.initState();
    WidgetsBinding.instance.addObserver(this);
  }

  @override
  void dispose() {
    WidgetsBinding.instance.removeObserver(this);
    super.dispose();
  }

  @override
  void didChangeAppLifecycleState(AppLifecycleState state) {
    final shouldObscure = state == AppLifecycleState.inactive ||
        state == AppLifecycleState.hidden ||
        state == AppLifecycleState.paused;
    if (shouldObscure != _obscure && mounted) {
      setState(() => _obscure = shouldObscure);
    }
  }

  @override
  Widget build(BuildContext context) {
    final strings = AppStrings.of(ref.watch(appSettingsProvider).language);
    return Stack(
      alignment: Alignment.topLeft,
      children: [
        widget.child,
        if (_obscure)
          Positioned.fill(
            child: Directionality(
              textDirection: TextDirection.ltr,
              child: BackdropFilter(
                filter: ImageFilter.blur(sigmaX: 16, sigmaY: 16),
                child: ColoredBox(
                  color: VosaColors.navyDark.withValues(alpha: 0.92),
                  child: Center(
                    child: Column(
                      mainAxisSize: MainAxisSize.min,
                      children: [
                        const Icon(Icons.shield_outlined, size: 56, color: Colors.white),
                        const SizedBox(height: 12),
                        const Text(
                          'VOSA Mobile Admin',
                          style: TextStyle(
                            color: Colors.white,
                            fontSize: 18,
                            fontWeight: FontWeight.w700,
                            decoration: TextDecoration.none,
                          ),
                        ),
                        const SizedBox(height: 6),
                        Text(
                          strings.privacyProtectedText,
                          style: const TextStyle(
                            color: Colors.white70,
                            fontSize: 13,
                            fontWeight: FontWeight.w400,
                            decoration: TextDecoration.none,
                          ),
                        ),
                      ],
                    ),
                  ),
                ),
              ),
            ),
          ),
      ],
    );
  }
}

