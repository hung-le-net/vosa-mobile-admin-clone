import 'package:flutter_test/flutter_test.dart';
import 'package:vosa_admin/core/network/api_envelope.dart';

void main() {
  group('ApiEnvelopeParser', () {
    test('parses SPEC envelope with meta pagination', () {
      final raw = {
        'success': true,
        'code': 'OK',
        'message': 'Thành công',
        'data': [
          {'id': 1, 'username': 'admin'},
        ],
        'meta': {
          'page': 2,
          'limit': 20,
          'totalItems': 152,
          'totalPages': 8,
        },
      };

      final res = ApiEnvelopeParser.parse<List<dynamic>>(
        raw,
        (payload) => payload as List<dynamic>,
      );

      expect(res.data.length, 1);
      expect(res.meta?.page, 2);
      expect(res.meta?.limit, 20);
      expect(res.meta?.totalItems, 152);
      expect(res.meta?.totalPages, 8);
      expect(res.meta?.hasMore, isTrue);
    });

    test('parses Legacy Laravel envelope with data.message and pagination', () {
      final raw = {
        'version': '1.0',
        'result': true,
        'data': {
          'message': [
            {'id': 10, 'username': 'warehouse_mgr'},
          ],
          'pagination': {
            'total_pages': 4,
            'total': 75,
          },
        },
      };

      final res = ApiEnvelopeParser.parse<List<dynamic>>(
        raw,
        (payload) => payload as List<dynamic>,
        currentPage: 1,
        limit: 20,
      );

      expect(res.data.length, 1);
      expect(res.meta?.page, 1);
      expect(res.meta?.totalPages, 4);
      expect(res.meta?.totalItems, 75);
      expect(res.meta?.hasMore, isTrue);
    });

    test('throws ApiException when SPEC success is false', () {
      final raw = {
        'success': false,
        'code': 'CONFLICT',
        'message': 'Tên tài khoản đã tồn tại trên hệ thống',
      };

      expect(
        () => ApiEnvelopeParser.parse(raw, (p) => p),
        throwsA(
          isA<ApiException>()
              .having((e) => e.type, 'type', ApiErrorType.conflict)
              .having(
                (e) => e.message,
                'message',
                'Tên tài khoản đã tồn tại trên hệ thống',
              ),
        ),
      );
    });

    test('throws ApiException when Legacy result is false', () {
      final raw = {
        'version': '1.0',
        'result': false,
        'data': {'message': 'Lỗi xác thực'},
      };

      expect(
        () => ApiEnvelopeParser.parse(raw, (p) => p),
        throwsA(
          isA<ApiException>().having((e) => e.message, 'message', 'Lỗi xác thực'),
        ),
      );
    });
  });
}

