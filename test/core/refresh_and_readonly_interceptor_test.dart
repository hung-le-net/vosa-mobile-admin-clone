import 'dart:async';

import 'package:dio/dio.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:vosa_admin/core/config/app_env.dart';
import 'package:vosa_admin/core/network/dio_client.dart';
import 'package:vosa_admin/core/storage/secure_storage_service.dart';

class _FakeAdapter implements HttpClientAdapter {
  _FakeAdapter(this.handler);

  final Future<ResponseBody> Function(RequestOptions options) handler;

  @override
  Future<ResponseBody> fetch(
    RequestOptions options,
    Stream<List<int>>? requestStream,
    Future<void>? cancelFuture,
  ) => handler(options);

  @override
  void close({bool force = false}) {}
}

void main() {
  group('ReadOnlyGuardInterceptor', () {
    test('blocks POST/PUT/PATCH/DELETE on /dashboard/* and /reports/* in spec mode', () async {
      final dio = Dio(BaseOptions(baseUrl: 'https://example.com'));
      dio.interceptors.add(ReadOnlyGuardInterceptor(apiMode: ApiMode.spec));
      dio.httpClientAdapter = _FakeAdapter(
        (_) async => ResponseBody.fromString('{"success":true}', 200),
      );

      for (final path in ['/dashboard/summary', '/reports/inventory']) {
        for (final method in ['POST', 'PUT', 'PATCH', 'DELETE']) {
          await expectLater(
            () => dio.request<dynamic>(
              path,
              options: Options(method: method),
            ),
            throwsA(
              isA<DioException>().having(
                (e) => e.response?.statusCode,
                'statusCode',
                403,
              ),
            ),
          );
        }
      }

      final getRes = await dio.get<dynamic>('/dashboard/summary');
      expect(getRes.statusCode, 200);
    });
  });

  group('HandshakeAndAuthInterceptor', () {
    test('executes single-flight refresh on concurrent 401 responses', () async {
      final storage = InMemorySecureStorageService();
      await storage.writeAccessToken('expired_token');

      int refreshCalls = 0;
      final dio = Dio(BaseOptions(baseUrl: 'https://example.com'));

      final interceptor = HandshakeAndAuthInterceptor(
        storage: storage,
        dio: dio,
        apiMode: ApiMode.legacy,
        onRefreshToken: () async {
          refreshCalls++;
          await Future<void>.delayed(const Duration(milliseconds: 40));
          await storage.writeAccessToken('fresh_token');
          return 'fresh_token';
        },
      );
      dio.interceptors.add(interceptor);

      dio.httpClientAdapter = _FakeAdapter((options) async {
        expect(options.headers['X-IDENTIFIER'], isNotNull);
        if (options.headers['Authorization'] == 'Bearer fresh_token') {
          return ResponseBody.fromString(
            '{"ok":true}',
            200,
            headers: {
              'content-type': ['application/json'],
            },
          );
        }
        return ResponseBody.fromString(
          '{"error":"Unauthorized"}',
          401,
          headers: {
            'content-type': ['application/json'],
          },
        );
      });

      final results = await Future.wait([
        dio.get<dynamic>('/user/1'),
        dio.get<dynamic>('/user/2'),
      ]);

      expect(refreshCalls, 1);
      expect(results[0].statusCode, 200);
      expect(results[1].statusCode, 200);
    });
  });
}

