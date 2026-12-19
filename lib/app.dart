import 'package:flutter/material.dart';
import 'package:flutter_localizations/flutter_localizations.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import 'core/notifications/in_app_notification_provider.dart';
import 'core/router/app_router.dart';
import 'core/security/idle_timeout_controller.dart';
import 'core/security/privacy_overlay.dart';
import 'core/settings/app_settings_provider.dart';
import 'core/theme/app_theme.dart';
import 'core/widgets/in_app_notification_bell.dart';
import 'features/auth/presentation/providers/auth_provider.dart';

class VosaAdminApp extends ConsumerStatefulWidget {
  const VosaAdminApp({super.key});

  @override
  ConsumerState<VosaAdminApp> createState() => _VosaAdminAppState();
}

class _VosaAdminAppState extends ConsumerState<VosaAdminApp>
    with WidgetsBindingObserver {
  @override
  void initState() {
    super.initState();
    WidgetsBinding.instance.addObserver(this);
    Future.microtask(() => ref.read(inAppNotificationProvider));
  }

  @override
  void dispose() {
    WidgetsBinding.instance.removeObserver(this);
    super.dispose();
  }

  @override
  void didChangeAppLifecycleState(AppLifecycleState state) {
    ref.read(inAppNotificationProvider.notifier).onAppLifecycleChanged(state);
  }

  @override
  Widget build(BuildContext context) {
    final router = ref.watch(appRouterProvider);
    final settings = ref.watch(appSettingsProvider);

    ref.listen<bool>(idleTimeoutProvider, (_, isTimedOut) {
      if (isTimedOut) {
        ref.read(authProvider.notifier).lockForIdleTimeout();
      }
    });

    return PrivacyOverlay(
      child: IdleTimeoutScope(
        child: MaterialApp.router(
          title: 'VOSA Mobile Admin',
          debugShowCheckedModeBanner: false,
          theme: AppTheme.light,
          darkTheme: AppTheme.dark,
          themeMode: settings.themeMode,
          locale: settings.locale,
          supportedLocales: const [Locale('vi', 'VN'), Locale('en', 'US')],
          localizationsDelegates: const [
            GlobalMaterialLocalizations.delegate,
            GlobalWidgetsLocalizations.delegate,
            GlobalCupertinoLocalizations.delegate,
          ],
          builder: (context, child) {
            final isLandscape =
                MediaQuery.orientationOf(context) == Orientation.landscape;
            final theme = Theme.of(context);
            final effectiveTheme = isLandscape
                ? theme.copyWith(
                    appBarTheme: theme.appBarTheme.copyWith(
                      toolbarHeight: 46,
                    ),
                    dialogTheme: theme.dialogTheme.copyWith(
                      insetPadding: const EdgeInsets.symmetric(
                        horizontal: 24,
                        vertical: 12,
                      ),
                    ),
                  )
                : theme;
            return Theme(
              data: effectiveTheme,
              child: InAppAlertBannerOverlay(
                child: child ?? const SizedBox.shrink(),
              ),
            );
          },
          routerConfig: router,
        ),
      ),
    );
  }
}
