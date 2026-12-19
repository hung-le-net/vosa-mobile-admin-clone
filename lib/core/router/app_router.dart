import 'dart:async';

import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';

import '../../features/account/presentation/screens/account_screen.dart';
import '../../features/account/presentation/screens/change_password_screen.dart';
import '../../features/account/presentation/screens/notification_settings_screen.dart';
import '../../features/auth/domain/auth_models.dart';
import '../../features/auth/presentation/providers/auth_provider.dart';
import '../../features/auth/presentation/screens/biometric_lock_screen.dart';
import '../../features/auth/presentation/screens/login_screen.dart';
import '../../features/dashboard/presentation/screens/dashboard_screen.dart';
import '../../features/reports/inventory/presentation/screens/inventory_report_screen.dart';
import '../../features/reports/weighing_slips/presentation/screens/weighing_slips_screen.dart';
import '../../features/users/domain/user_models.dart';
import '../../features/users/presentation/screens/user_detail_screen.dart';
import '../../features/users/presentation/screens/user_form_screen.dart';
import '../../features/users/presentation/screens/users_list_screen.dart';
import '../l10n/app_strings.dart';
import '../security/screen_security_service.dart';
import '../settings/app_settings_provider.dart';
import '../widgets/offline_banner.dart';

final rootNavigatorKey = GlobalKey<NavigatorState>();

class RouterRefreshListenable extends ChangeNotifier {
  RouterRefreshListenable(this.ref) {
    ref.listen<AuthSessionState>(authProvider, (_, _) => notifyListeners());
  }

  final Ref ref;
}

final appRouterProvider = Provider<GoRouter>((ref) {
  final refreshListenable = RouterRefreshListenable(ref);
  ref.onDispose(refreshListenable.dispose);

  final router = GoRouter(
    navigatorKey: rootNavigatorKey,
    initialLocation: '/dashboard',
    refreshListenable: refreshListenable,
    redirect: (context, state) {
      final auth = ref.read(authProvider);
      final loc = state.matchedLocation;

      if (auth.status == AuthStatus.initializing) {
        return loc == '/splash' ? null : '/splash';
      }
      if (auth.status == AuthStatus.unauthenticated) {
        return loc == '/login' ? null : '/login';
      }
      if (auth.status == AuthStatus.locked) {
        return loc == '/lock' ? null : '/lock';
      }
      if (loc == '/login' || loc == '/lock' || loc == '/splash') {
        return '/dashboard';
      }
      return null;
    },
    routes: [
      GoRoute(
        path: '/splash',
        builder: (_, _) => const Scaffold(
          body: Center(child: CircularProgressIndicator()),
        ),
      ),
      GoRoute(
        path: '/login',
        builder: (_, _) => const LoginScreen(),
      ),
      GoRoute(
        path: '/lock',
        builder: (_, _) => const BiometricLockScreen(),
      ),
      GoRoute(
        path: '/users/create',
        parentNavigatorKey: rootNavigatorKey,
        builder: (_, _) => const SafeArea(top: false, child: UserFormScreen()),
      ),
      GoRoute(
        path: '/users/:id',
        parentNavigatorKey: rootNavigatorKey,
        builder: (_, state) {
          final id = int.tryParse(state.pathParameters['id'] ?? '') ?? 0;
          return SafeArea(top: false, child: UserDetailScreen(userId: id));
        },
        routes: [
          GoRoute(
            path: 'edit',
            parentNavigatorKey: rootNavigatorKey,
            builder: (_, state) => SafeArea(
              top: false,
              child: UserFormScreen(
                existingUser: state.extra as ManagedUser?,
              ),
            ),
          ),
        ],
      ),
      GoRoute(
        path: '/account/change-password',
        parentNavigatorKey: rootNavigatorKey,
        builder: (_, _) => const ChangePasswordScreen(),
      ),
      GoRoute(
        path: '/account/notifications',
        parentNavigatorKey: rootNavigatorKey,
        builder: (_, _) =>
            const SafeArea(top: false, child: NotificationSettingsScreen()),
      ),
      StatefulShellRoute.indexedStack(
        builder: (context, state, navigationShell) =>
            _MainShellScaffold(navigationShell: navigationShell),
        branches: [
          StatefulShellBranch(
            routes: [
              GoRoute(
                path: '/dashboard',
                builder: (_, _) => const DashboardScreen(),
              ),
            ],
          ),
          StatefulShellBranch(
            routes: [
              GoRoute(
                path: '/reports/inventory',
                builder: (_, _) => const InventoryReportScreen(),
              ),
            ],
          ),
          StatefulShellBranch(
            routes: [
              GoRoute(
                path: '/reports/weighing-slips',
                builder: (_, _) => const WeighingSlipsScreen(),
              ),
            ],
          ),
          StatefulShellBranch(
            routes: [
              GoRoute(
                path: '/users',
                builder: (_, _) => const UsersListScreen(),
              ),
            ],
          ),
          StatefulShellBranch(
            routes: [
              GoRoute(
                path: '/account',
                builder: (_, _) => const AccountScreen(),
              ),
            ],
          ),
        ],
      ),
    ],
  );

  void syncSecurity() {
    final path = router.routerDelegate.currentConfiguration.uri.path;
    unawaited(ScreenSecurityService.syncForLocation(path));
  }

  router.routerDelegate.addListener(syncSecurity);
  syncSecurity();
  ref.onDispose(() {
    router.routerDelegate.removeListener(syncSecurity);
  });

  return router;
});

class _MainShellScaffold extends ConsumerWidget {
  const _MainShellScaffold({required this.navigationShell});

  final StatefulNavigationShell navigationShell;

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final strings = AppStrings.of(ref.watch(appSettingsProvider).language);
    final isLandscape =
        MediaQuery.orientationOf(context) == Orientation.landscape;

    void onDestinationSelected(int idx) => navigationShell.goBranch(
          idx,
          initialLocation: idx == navigationShell.currentIndex,
        );

    final mainContent = Column(
      children: [
        const OfflineBanner(),
        Expanded(child: navigationShell),
      ],
    );

    if (isLandscape) {
      final isDark = Theme.of(context).brightness == Brightness.dark;
      return Scaffold(
        body: Row(
          children: [
            SafeArea(
              right: false,
              child: NavigationRail(
                selectedIndex: navigationShell.currentIndex,
                onDestinationSelected: onDestinationSelected,
                labelType: NavigationRailLabelType.selected,
                minWidth: 64,
                backgroundColor: isDark ? const Color(0xFF152033) : Colors.white,
                destinations: [
                  NavigationRailDestination(
                    icon: const Icon(Icons.dashboard_outlined),
                    selectedIcon: const Icon(Icons.dashboard),
                    label: Text(strings.navDashboard),
                  ),
                  NavigationRailDestination(
                    icon: const Icon(Icons.warehouse_outlined),
                    selectedIcon: const Icon(Icons.warehouse),
                    label: Text(strings.navInventory),
                  ),
                  NavigationRailDestination(
                    icon: const Icon(Icons.receipt_long_outlined),
                    selectedIcon: const Icon(Icons.receipt_long),
                    label: Text(strings.navWeighing),
                  ),
                  NavigationRailDestination(
                    icon: const Icon(Icons.group_outlined),
                    selectedIcon: const Icon(Icons.group),
                    label: Text(strings.navUsers),
                  ),
                  NavigationRailDestination(
                    icon: const Icon(Icons.person_outline),
                    selectedIcon: const Icon(Icons.person),
                    label: Text(strings.navAccount),
                  ),
                ],
              ),
            ),
            const VerticalDivider(width: 1, thickness: 1),
            Expanded(
              child: SafeArea(
                top: false,
                left: false,
                child: mainContent,
              ),
            ),
          ],
        ),
      );
    }

    return Scaffold(
      body: SafeArea(top: false, child: mainContent),
      bottomNavigationBar: NavigationBar(
        selectedIndex: navigationShell.currentIndex,
        onDestinationSelected: onDestinationSelected,
        destinations: [
          NavigationDestination(
            icon: const Icon(Icons.dashboard_outlined),
            selectedIcon: const Icon(Icons.dashboard),
            label: strings.navDashboard,
          ),
          NavigationDestination(
            icon: const Icon(Icons.warehouse_outlined),
            selectedIcon: const Icon(Icons.warehouse),
            label: strings.navInventory,
          ),
          NavigationDestination(
            icon: const Icon(Icons.receipt_long_outlined),
            selectedIcon: const Icon(Icons.receipt_long),
            label: strings.navWeighing,
          ),
          NavigationDestination(
            icon: const Icon(Icons.group_outlined),
            selectedIcon: const Icon(Icons.group),
            label: strings.navUsers,
          ),
          NavigationDestination(
            icon: const Icon(Icons.person_outline),
            selectedIcon: const Icon(Icons.person),
            label: strings.navAccount,
          ),
        ],
      ),
    );
  }
}

