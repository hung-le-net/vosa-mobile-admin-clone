import 'package:flutter/material.dart';
import 'package:flutter_localizations/flutter_localizations.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import 'core/notifications/push_notification_service.dart';
import 'core/router/app_router.dart';
import 'core/security/idle_timeout_controller.dart';
import 'core/security/privacy_overlay.dart';
import 'core/settings/app_settings_provider.dart';
import 'core/theme/app_theme.dart';
import 'features/auth/presentation/providers/auth_provider.dart';

class VosaAdminApp extends ConsumerStatefulWidget {
  const VosaAdminApp({super.key});

  @override
  ConsumerState<VosaAdminApp> createState() => _VosaAdminAppState();
}

class _VosaAdminAppState extends ConsumerState<VosaAdminApp> {
  @override
  void initState() {
    super.initState();
    Future.microtask(() {
      ref.read(pushNotificationServiceProvider).initialize(
            onNavigate: (route) {
              ref.read(appRouterProvider).go(route);
            },
          );
    });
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
          routerConfig: router,
        ),
      ),
    );
  }
}
