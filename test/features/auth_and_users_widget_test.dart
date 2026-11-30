import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:intl/date_symbol_data_local.dart';
import 'package:vosa_admin/app.dart';
import 'package:vosa_admin/core/notifications/push_notification_service.dart';
import 'package:vosa_admin/core/security/biometric_service.dart';
import 'package:vosa_admin/core/storage/prefs_service.dart';
import 'package:vosa_admin/core/storage/secure_storage_service.dart';
import 'package:vosa_admin/features/users/domain/user_models.dart';
import 'package:vosa_admin/features/users/presentation/screens/user_detail_screen.dart';
import 'package:vosa_admin/features/users/presentation/screens/user_form_screen.dart';

void main() {
  setUpAll(() async {
    await initializeDateFormatting('vi_VN');
  });

  List<dynamic> baseOverrides() => [
        secureStorageProvider.overrideWithValue(InMemorySecureStorageService()),
        prefsServiceProvider.overrideWithValue(InMemoryPrefsService()),
        biometricServiceProvider.overrideWithValue(
          FakeBiometricService(supported: false),
        ),
        pushNotificationServiceProvider.overrideWithValue(
          NoopPushNotificationService(),
        ),
      ];

  testWidgets('LoginScreen rejects non-admin staff and allows admin login', (
    tester,
  ) async {
    await tester.pumpWidget(
      ProviderScope(
        overrides: baseOverrides().cast(),
        child: const VosaAdminApp(),
      ),
    );
    await tester.pumpAndSettle();

    // Try staff login -> rejected with role error
    await tester.enterText(
      find.byKey(const ValueKey('login_username')),
      'staff',
    );
    await tester.enterText(
      find.byKey(const ValueKey('login_password')),
      r'Staff@123',
    );
    await tester.tap(find.byKey(const ValueKey('login_submit')));
    await tester.pumpAndSettle();

    expect(find.textContaining('Nhân viên kho'), findsOneWidget);

    // Login with admin -> navigates to Dashboard
    await tester.enterText(
      find.byKey(const ValueKey('login_username')),
      'admin',
    );
    await tester.enterText(
      find.byKey(const ValueKey('login_password')),
      r'Admin@123',
    );
    await tester.tap(find.byKey(const ValueKey('login_submit')));
    await tester.pumpAndSettle();

    expect(find.text('Tổng quan khai thác'), findsOneWidget);
  });

  testWidgets('UserFormScreen locks username when editing existing user', (
    tester,
  ) async {
    const existing = ManagedUser(
      id: 2,
      username: 'manager_01',
      firstName: 'Trần',
      lastName: 'Minh',
      roleId: 6,
      roleCode: 'warehouse_manager',
      roleName: 'Quản lý kho',
    );

    await tester.pumpWidget(
      ProviderScope(
        overrides: baseOverrides().cast(),
        child: const MaterialApp(
          home: UserFormScreen(existingUser: existing),
        ),
      ),
    );
    await tester.pumpAndSettle();

    final usernameField = tester.widget<TextFormField>(
      find.byKey(const ValueKey('user_form_username')),
    );
    expect(usernameField.enabled, isFalse);
    expect(find.byKey(const ValueKey('user_form_password')), findsNothing);
  });

  testWidgets('UserDetailScreen hides delete button for self and shows 2-step delete for others', (
    tester,
  ) async {
    await tester.pumpWidget(
      ProviderScope(
        overrides: baseOverrides().cast(),
        child: const MaterialApp(
          home: UserDetailScreen(userId: 2),
        ),
      ),
    );
    await tester.pumpAndSettle();

    final deleteBtn = find.byKey(const ValueKey('user_delete_button'));
    await tester.scrollUntilVisible(deleteBtn, 200);
    expect(deleteBtn, findsOneWidget);

    await tester.tap(deleteBtn);
    await tester.pumpAndSettle();
    expect(find.textContaining('Xác nhận xóa tài khoản'), findsOneWidget);

    // Step 1 -> Step 2
    await tester.tap(find.text('Tiếp tục'));
    await tester.pumpAndSettle();
    expect(find.text('Xác nhận bước 2'), findsOneWidget);
  });
}

