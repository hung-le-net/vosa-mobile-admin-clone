import 'dart:typed_data';

import 'package:dio/dio.dart';
import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:shared_preferences/shared_preferences.dart';
import 'package:vosa_admin/core/config/app_env.dart';
import 'package:vosa_admin/core/network/dio_client.dart';
import 'package:vosa_admin/core/notifications/push_notification_service.dart';
import 'package:vosa_admin/core/security/biometric_service.dart';
import 'package:vosa_admin/core/settings/app_settings_provider.dart';
import 'package:vosa_admin/core/storage/prefs_service.dart';
import 'package:vosa_admin/core/storage/secure_storage_service.dart';
import 'package:vosa_admin/features/auth/presentation/screens/login_screen.dart';

class _FakeAdapter implements HttpClientAdapter {
  RequestOptions? lastOptions;

  @override
  Future<ResponseBody> fetch(
    RequestOptions options,
    Stream<Uint8List>? requestStream,
    Future<void>? cancelFuture,
  ) async {
    lastOptions = options;
    return ResponseBody.fromString(
      '{"status":true,"data":{}}',
      200,
      headers: {
        Headers.contentTypeHeader: ['application/json'],
      },
    );
  }

  @override
  void close({bool force = false}) {}
}

void main() {
  group('PrefsService custom base URL', () {
    test('SharedPrefsService reads, saves, resets, and preserves across clearNonEssential', () async {
      SharedPreferences.setMockInitialValues({});
      final service = SharedPrefsService();

      expect(await service.readCustomBaseUrl(), isNull);

      await service.saveCustomBaseUrl('http://10.0.2.2:8000/api');
      expect(await service.readCustomBaseUrl(), 'http://10.0.2.2:8000/api');

      await service.clearNonEssential();
      expect(await service.readCustomBaseUrl(), 'http://10.0.2.2:8000/api');

      await service.saveCustomBaseUrl('');
      expect(await service.readCustomBaseUrl(), isNull);
    });
  });

  group('AppSettingsNotifier and DioBundle custom base URL', () {
    test('normalizes trailing slashes, updates Dio baseUrl, clears handshake hash, and resets', () async {
      expect(
        AppSettingsState.normalizeBaseUrl('http://192.168.1.10:8000/api///'),
        'http://192.168.1.10:8000/api',
      );

      final prefs = InMemoryPrefsService();
      final storage = InMemorySecureStorageService();
      await storage.writeHandshakeHash('stale_hash');

      final container = ProviderContainer(
        overrides: [
          prefsServiceProvider.overrideWithValue(prefs),
          secureStorageProvider.overrideWithValue(storage),
        ],
      );
      addTearDown(container.dispose);

      final dio = container.read(dioBundleProvider).dio;
      expect(dio.options.baseUrl, AppEnv.baseUrl);

      await container
          .read(appSettingsProvider.notifier)
          .setCustomBaseUrl(' http://192.168.100.107:8000/api/ ');

      final updated = container.read(appSettingsProvider);
      expect(updated.hasCustomBaseUrl, isTrue);
      expect(updated.customBaseUrl, 'http://192.168.100.107:8000/api');
      expect(updated.effectiveBaseUrl, 'http://192.168.100.107:8000/api');
      expect(dio.options.baseUrl, 'http://192.168.100.107:8000/api');
      expect(await storage.readHandshakeHash(), '');
      expect(await prefs.readCustomBaseUrl(), 'http://192.168.100.107:8000/api');

      await container.read(appSettingsProvider.notifier).setCustomBaseUrl(null);
      final reset = container.read(appSettingsProvider);
      expect(reset.hasCustomBaseUrl, isFalse);
      expect(reset.customBaseUrl, isNull);
      expect(reset.effectiveBaseUrl, AppEnv.baseUrl);
      expect(dio.options.baseUrl, AppEnv.baseUrl);
      expect(await prefs.readCustomBaseUrl(), isNull);
    });

    test('loadFromStorage restores saved custom base URL', () async {
      final prefs = InMemoryPrefsService(
        initialCustomBaseUrl: 'http://100.80.189.44:8000/api',
      );
      final storage = InMemorySecureStorageService();

      final container = ProviderContainer(
        overrides: [
          prefsServiceProvider.overrideWithValue(prefs),
          secureStorageProvider.overrideWithValue(storage),
        ],
      );
      addTearDown(container.dispose);

      container.read(appSettingsProvider);
      await container.read(appSettingsProvider.notifier).loadFromStorage();

      final state = container.read(appSettingsProvider);
      expect(state.hasCustomBaseUrl, isTrue);
      expect(state.effectiveBaseUrl, 'http://100.80.189.44:8000/api');
    });
  });

  group('HandshakeAndAuthInterceptor custom base URL sync', () {
    test('updates request options and Dio baseUrl on cold start', () async {
      final dio = Dio(BaseOptions(baseUrl: AppEnv.baseUrl));
      final adapter = _FakeAdapter();
      dio.httpClientAdapter = adapter;
      dio.interceptors.add(
        HandshakeAndAuthInterceptor(
          storage: InMemorySecureStorageService(),
          dio: dio,
          apiMode: ApiMode.legacy,
          readCustomBaseUrl: () async => 'http://192.168.100.107:8000/api/',
        ),
      );

      await dio.get('/ping');

      expect(adapter.lastOptions?.baseUrl, 'http://192.168.100.107:8000/api');
      expect(dio.options.baseUrl, 'http://192.168.100.107:8000/api');
    });
  });

  group('LoginScreen Server Config dialog', () {
    Widget buildTestApp(InMemoryPrefsService prefs) {
      return ProviderScope(
        overrides: [
          prefsServiceProvider.overrideWithValue(prefs),
          secureStorageProvider.overrideWithValue(InMemorySecureStorageService()),
          biometricServiceProvider.overrideWithValue(
            FakeBiometricService(supported: false),
          ),
          pushNotificationServiceProvider.overrideWithValue(
            NoopPushNotificationService(),
          ),
        ],
        child: const MaterialApp(
          home: LoginScreen(forceShowServerConfig: true),
        ),
      );
    }

    testWidgets('validates URL, selects Android Emulator preset, saves, and resets to default', (tester) async {
      final prefs = InMemoryPrefsService();
      await tester.pumpWidget(buildTestApp(prefs));
      await tester.pumpAndSettle();

      final openBtn = find.byKey(const ValueKey('login_server_config_btn'));
      expect(openBtn, findsOneWidget);
      await tester.ensureVisible(openBtn);
      await tester.tap(openBtn);
      await tester.pumpAndSettle();

      final input = find.byKey(const ValueKey('server_url_input'));
      expect(input, findsOneWidget);
      await tester.enterText(input, 'not-a-valid-url');
      await tester.pumpAndSettle();

      final saveBtn = find.byKey(const ValueKey('server_url_save'));
      await tester.tap(saveBtn);
      await tester.pumpAndSettle();
      expect(find.text('URL phải bắt đầu bằng http:// hoặc https://'), findsOneWidget);

      final emulatorChip = find.widgetWithText(ActionChip, 'Android Emulator');
      expect(emulatorChip, findsOneWidget);
      await tester.ensureVisible(emulatorChip);
      await tester.tap(emulatorChip);
      await tester.pumpAndSettle();

      await tester.tap(saveBtn);
      await tester.pumpAndSettle();

      final saved = await prefs.readCustomBaseUrl();
      expect(saved, 'http://10.0.2.2:8000/api');
      expect(find.textContaining('Đã đổi máy chủ API:'), findsOneWidget);

      await tester.ensureVisible(openBtn);
      await tester.tap(openBtn);
      await tester.pumpAndSettle();

      final resetBtn = find.byKey(const ValueKey('server_url_reset'));
      await tester.tap(resetBtn);
      await tester.pumpAndSettle();

      expect(await prefs.readCustomBaseUrl(), isNull);
    });
  });
}

