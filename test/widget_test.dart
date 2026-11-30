import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:intl/date_symbol_data_local.dart';
import 'package:vosa_admin/app.dart';
import 'package:vosa_admin/core/notifications/push_notification_service.dart';
import 'package:vosa_admin/core/security/biometric_service.dart';
import 'package:vosa_admin/core/storage/prefs_service.dart';
import 'package:vosa_admin/core/storage/secure_storage_service.dart';

void main() {
  setUpAll(() async {
    await initializeDateFormatting('vi_VN');
  });

  testWidgets('App boots cleanly to LoginScreen when unauthenticated', (
    tester,
  ) async {
    await tester.pumpWidget(
      ProviderScope(
        overrides: [
          secureStorageProvider.overrideWithValue(InMemorySecureStorageService()),
          prefsServiceProvider.overrideWithValue(InMemoryPrefsService()),
          biometricServiceProvider.overrideWithValue(
            FakeBiometricService(supported: false),
          ),
          pushNotificationServiceProvider.overrideWithValue(
            NoopPushNotificationService(),
          ),
        ],
        child: const VosaAdminApp(),
      ),
    );

    await tester.pumpAndSettle();

    expect(find.text('Đăng nhập Quản trị viên'), findsOneWidget);
    expect(find.byKey(const ValueKey('login_submit')), findsOneWidget);
  });
}
