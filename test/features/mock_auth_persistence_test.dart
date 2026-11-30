import 'package:flutter_test/flutter_test.dart';
import 'package:vosa_admin/core/network/api_envelope.dart';
import 'package:vosa_admin/core/storage/prefs_service.dart';
import 'package:vosa_admin/features/auth/data/mock_auth_remote_datasource.dart';

void main() {
  group('MockAuthRemoteDataSource Password Persistence', () {
    late InMemoryPrefsService prefs;
    late MockAuthRemoteDataSource dataSource;

    setUp(() {
      prefs = InMemoryPrefsService();
      dataSource = MockAuthRemoteDataSource(prefs);
    });

    test('initial login works with default password Admin@123', () async {
      final (tokens, user) = await dataSource.login(
        username: 'admin',
        password: r'Admin@123',
      );
      expect(user.username, 'admin');
      expect(tokens.accessToken, isNotEmpty);
    });

    test('after changing password, old password fails with 401 and new password succeeds', () async {
      // 1. Initial login
      await dataSource.login(username: 'admin', password: r'Admin@123');

      // 2. Change password to Admin@456
      await dataSource.changeOwnPassword(
        currentPassword: r'Admin@123',
        newPassword: r'Admin@456',
        confirmPassword: r'Admin@456',
      );

      // 3. Trying to login with old password fails
      expect(
        () => dataSource.login(username: 'admin', password: r'Admin@123'),
        throwsA(
          isA<ApiException>().having((e) => e.statusCode, 'statusCode', 401),
        ),
      );

      // 4. Login with new password succeeds
      final (tokens, user) = await dataSource.login(
        username: 'admin',
        password: r'Admin@456',
      );
      expect(user.username, 'admin');
      expect(tokens.accessToken, isNotEmpty);
    });

    test('new password persists across MockAuthRemoteDataSource recreation (simulating restart)', () async {
      // Change password on instance 1
      await dataSource.changeOwnPassword(
        currentPassword: r'Admin@123',
        newPassword: r'Admin@New999!',
        confirmPassword: r'Admin@New999!',
      );

      // Simulate app restart / provider recreation with same PrefsService
      final freshDataSource = MockAuthRemoteDataSource(prefs);

      // Old password should be rejected
      expect(
        () => freshDataSource.login(username: 'admin', password: r'Admin@123'),
        throwsA(
          isA<ApiException>().having((e) => e.statusCode, 'statusCode', 401),
        ),
      );

      // New password should succeed
      final (tokens, user) = await freshDataSource.login(
        username: 'admin',
        password: r'Admin@New999!',
      );
      expect(user.username, 'admin');
      expect(tokens.accessToken, isNotEmpty);
    });
  });
}
