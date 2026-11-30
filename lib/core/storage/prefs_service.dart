import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:shared_preferences/shared_preferences.dart';

class AlertPreferencesState {
  const AlertPreferencesState({
    this.overloadAlert = true,
    this.planStatusAlert = true,
    this.negativeStockAlert = true,
  });

  final bool overloadAlert;
  final bool planStatusAlert;
  final bool negativeStockAlert;

  AlertPreferencesState copyWith({
    bool? overloadAlert,
    bool? planStatusAlert,
    bool? negativeStockAlert,
  }) {
    return AlertPreferencesState(
      overloadAlert: overloadAlert ?? this.overloadAlert,
      planStatusAlert: planStatusAlert ?? this.planStatusAlert,
      negativeStockAlert: negativeStockAlert ?? this.negativeStockAlert,
    );
  }
}

/// Non-sensitive UI & notification preferences stored in SharedPreferences.
/// Never stores auth tokens or sensitive operational reports.
abstract class PrefsService {
  Future<AlertPreferencesState> readAlertPreferences();
  Future<void> saveAlertPreferences(AlertPreferencesState prefs);
  Future<bool> readDarkMode();
  Future<void> saveDarkMode(bool isDarkMode);
  Future<String> readLanguageCode();
  Future<void> saveLanguageCode(String languageCode);
  Future<String> readMockAdminPassword();
  Future<void> saveMockAdminPassword(String password);
  Future<String?> readCustomBaseUrl();
  Future<void> saveCustomBaseUrl(String? url);
  Future<void> clearNonEssential();
}

class SharedPrefsService implements PrefsService {
  static const _kOverload = 'alert_overload';
  static const _kPlanStatus = 'alert_plan_status';
  static const _kNegativeStock = 'alert_negative_stock';
  static const _kDarkMode = 'ui_dark_mode';
  static const _kLanguageCode = 'ui_language_code';
  static const _kMockAdminPassword = 'mock_admin_password';
  static const _kCustomBaseUrl = 'custom_api_base_url';

  @override
  Future<AlertPreferencesState> readAlertPreferences() async {
    final prefs = await SharedPreferences.getInstance();
    return AlertPreferencesState(
      overloadAlert: prefs.getBool(_kOverload) ?? true,
      planStatusAlert: prefs.getBool(_kPlanStatus) ?? true,
      negativeStockAlert: prefs.getBool(_kNegativeStock) ?? true,
    );
  }

  @override
  Future<void> saveAlertPreferences(AlertPreferencesState state) async {
    final prefs = await SharedPreferences.getInstance();
    await prefs.setBool(_kOverload, state.overloadAlert);
    await prefs.setBool(_kPlanStatus, state.planStatusAlert);
    await prefs.setBool(_kNegativeStock, state.negativeStockAlert);
  }

  @override
  Future<bool> readDarkMode() async {
    final prefs = await SharedPreferences.getInstance();
    return prefs.getBool(_kDarkMode) ?? false;
  }

  @override
  Future<void> saveDarkMode(bool isDarkMode) async {
    final prefs = await SharedPreferences.getInstance();
    await prefs.setBool(_kDarkMode, isDarkMode);
  }

  @override
  Future<String> readLanguageCode() async {
    final prefs = await SharedPreferences.getInstance();
    return prefs.getString(_kLanguageCode) ?? 'vi';
  }

  @override
  Future<void> saveLanguageCode(String languageCode) async {
    final prefs = await SharedPreferences.getInstance();
    await prefs.setString(_kLanguageCode, languageCode);
  }

  @override
  Future<String> readMockAdminPassword() async {
    final prefs = await SharedPreferences.getInstance();
    return prefs.getString(_kMockAdminPassword) ?? r'Admin@123';
  }

  @override
  Future<void> saveMockAdminPassword(String password) async {
    final prefs = await SharedPreferences.getInstance();
    await prefs.setString(_kMockAdminPassword, password);
  }

  @override
  Future<String?> readCustomBaseUrl() async {
    final prefs = await SharedPreferences.getInstance();
    final val = prefs.getString(_kCustomBaseUrl)?.trim();
    return (val == null || val.isEmpty) ? null : val;
  }

  @override
  Future<void> saveCustomBaseUrl(String? url) async {
    final prefs = await SharedPreferences.getInstance();
    final normalized = url?.trim();
    if (normalized == null || normalized.isEmpty) {
      await prefs.remove(_kCustomBaseUrl);
    } else {
      await prefs.setString(_kCustomBaseUrl, normalized);
    }
  }

  @override
  Future<void> clearNonEssential() async {
    final prefs = await SharedPreferences.getInstance();
    await prefs.remove(_kOverload);
    await prefs.remove(_kPlanStatus);
    await prefs.remove(_kNegativeStock);
  }
}

class InMemoryPrefsService implements PrefsService {
  InMemoryPrefsService({
    AlertPreferencesState initialAlerts = const AlertPreferencesState(),
    bool initialDarkMode = false,
    String initialLanguageCode = 'vi',
    String initialMockAdminPassword = r'Admin@123',
    String? initialCustomBaseUrl,
  }) : _state = initialAlerts,
       _isDarkMode = initialDarkMode,
       _languageCode = initialLanguageCode,
       _mockAdminPassword = initialMockAdminPassword,
       _customBaseUrl = initialCustomBaseUrl;

  AlertPreferencesState _state;
  bool _isDarkMode;
  String _languageCode;
  String _mockAdminPassword;
  String? _customBaseUrl;

  @override
  Future<AlertPreferencesState> readAlertPreferences() async => _state;

  @override
  Future<void> saveAlertPreferences(AlertPreferencesState prefs) async {
    _state = prefs;
  }

  @override
  Future<bool> readDarkMode() async => _isDarkMode;

  @override
  Future<void> saveDarkMode(bool isDarkMode) async {
    _isDarkMode = isDarkMode;
  }

  @override
  Future<String> readLanguageCode() async => _languageCode;

  @override
  Future<void> saveLanguageCode(String languageCode) async {
    _languageCode = languageCode;
  }

  @override
  Future<String> readMockAdminPassword() async => _mockAdminPassword;

  @override
  Future<void> saveMockAdminPassword(String password) async {
    _mockAdminPassword = password;
  }

  @override
  Future<String?> readCustomBaseUrl() async => _customBaseUrl;

  @override
  Future<void> saveCustomBaseUrl(String? url) async {
    final normalized = url?.trim();
    _customBaseUrl = (normalized == null || normalized.isEmpty) ? null : normalized;
  }

  @override
  Future<void> clearNonEssential() async {
    _state = const AlertPreferencesState();
  }
}

final prefsServiceProvider = Provider<PrefsService>(
  (ref) => SharedPrefsService(),
);
