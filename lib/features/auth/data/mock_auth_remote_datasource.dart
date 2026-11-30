import '../../../core/network/api_envelope.dart';
import '../../../core/storage/prefs_service.dart';
import '../domain/auth_models.dart';
import 'auth_remote_datasource.dart';

class MockAuthRemoteDataSource implements AuthRemoteDataSource {
  MockAuthRemoteDataSource(this._prefsService);

  final PrefsService _prefsService;

  int _failedAttempts = 0;
  bool _loggedIn = false;

  static final AuthUser _mockAdmin = AuthUser(
    id: 1,
    username: 'admin',
    firstName: 'Nguyễn',
    lastName: 'Quản Trị',
    email: 'admin.qn@vosa.com.vn',
    senderEmail: 'noreply-qn@vosa.com.vn',
    phone: '0912345678',
    address: 'Chi nhánh VOSA Quảng Ninh, Hạ Long',
    roleCode: 'admin',
    roleName: 'Admin Hệ thống',
    permissions: const [
      'users.view',
      'users.create',
      'users.update',
      'users.delete',
      'roles.view',
      'dashboard.view',
      'reports.inventory.view',
      'reports.weighing_slips.view',
    ],
    isActive: true,
    lastLoginAt: DateTime.now(),
  );

  @override
  Future<(AuthTokens, AuthUser)> login({
    required String username,
    required String password,
  }) async {
    await Future<void>.delayed(const Duration(milliseconds: 350));

    if (_failedAttempts >= 5) {
      throw const ApiException(
        message: 'Đăng nhập sai quá 5 lần. Tài khoản tạm khóa 15 phút.',
        type: ApiErrorType.rateLimited,
        statusCode: 429,
      );
    }

    final u = username.trim().toLowerCase();

    if (u == 'staff' && password == r'Staff@123') {
      throw const ApiException(
        message:
            'Tài khoản thuộc vai trò Nhân viên kho không có quyền truy cập VOSA Mobile Admin.',
        type: ApiErrorType.forbidden,
        statusCode: 403,
      );
    }

    if (u == 'locked_admin') {
      throw const ApiException(
        message: 'Tài khoản đã bị khóa. Vui lòng liên hệ quản trị viên cấp cao.',
        type: ApiErrorType.forbidden,
        statusCode: 403,
      );
    }

    final currentAdminPassword = await _prefsService.readMockAdminPassword();
    if (u == 'admin' && password == currentAdminPassword) {
      _failedAttempts = 0;
      _loggedIn = true;
      final user = _mockAdmin.copyWith(lastLoginAt: DateTime.now());
      return (
        const AuthTokens(
          accessToken: 'mock_access_token_admin_v1',
          refreshToken: 'mock_refresh_token_admin_v1',
          expiresInSeconds: 900,
        ),
        user,
      );
    }

    _failedAttempts++;
    throw const ApiException(
      message: 'Tên đăng nhập hoặc mật khẩu không chính xác.',
      type: ApiErrorType.unauthorized,
      statusCode: 401,
    );
  }

  @override
  Future<AuthTokens> refreshToken({String? currentRefreshToken}) async {
    await Future<void>.delayed(const Duration(milliseconds: 120));
    return const AuthTokens(
      accessToken: 'mock_access_token_admin_refreshed',
      refreshToken: 'mock_refresh_token_admin_v2',
      expiresInSeconds: 900,
    );
  }

  @override
  Future<void> logout() async {
    await Future<void>.delayed(const Duration(milliseconds: 120));
    _loggedIn = false;
  }

  @override
  Future<AuthUser> fetchProfile() async {
    await Future<void>.delayed(const Duration(milliseconds: 180));
    if (!_loggedIn) {
      // Allow restoring mock session when token exists in storage
      _loggedIn = true;
    }
    return _mockAdmin.copyWith(lastLoginAt: DateTime.now());
  }

  @override
  Future<void> changeOwnPassword({
    required String currentPassword,
    required String newPassword,
    required String confirmPassword,
  }) async {
    await Future<void>.delayed(const Duration(milliseconds: 250));
    final currentStored = await _prefsService.readMockAdminPassword();
    if (currentPassword != currentStored) {
      throw const ApiException(
        message: 'Mật khẩu hiện tại không đúng.',
        type: ApiErrorType.validation,
        statusCode: 422,
      );
    }
    await _prefsService.saveMockAdminPassword(newPassword);
  }

  @override
  Future<AlertPreferencesState> fetchNotificationSettings() =>
      _prefsService.readAlertPreferences();

  @override
  Future<void> updateNotificationSettings(AlertPreferencesState settings) =>
      _prefsService.saveAlertPreferences(settings);
}

