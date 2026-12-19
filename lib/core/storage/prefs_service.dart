import 'dart:convert';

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
  Future<String?> readCustomBaseUrl();
  Future<void> saveCustomBaseUrl(String? url);
  Future<Set<String>> readReadAlertIds();
  Future<void> saveReadAlertIds(Set<String> ids);
  Future<Map<int, int>?> readPlanStatesSnapshot();
  Future<void> savePlanStatesSnapshot(Map<int, int> states);
  Future<List<Map<String, dynamic>>> readPlanStatusAlerts();
  Future<void> savePlanStatusAlerts(List<Map<String, dynamic>> alerts);
  Future<void> clearNonEssential();
}

class SharedPrefsService implements PrefsService {
  static const _kOverload = 'alert_overload';
  static const _kPlanStatus = 'alert_plan_status';
  static const _kNegativeStock = 'alert_negative_stock';
  static const _kDarkMode = 'ui_dark_mode';
  static const _kLanguageCode = 'ui_language_code';
  static const _kCustomBaseUrl = 'custom_api_base_url';
  static const _kReadAlertIds = 'in_app_read_alert_ids';
  static const _kPlanStatesSnapshot = 'in_app_plan_states_snapshot';
  static const _kPlanStatusAlerts = 'in_app_plan_status_alerts';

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
  Future<Set<String>> readReadAlertIds() async {
    final prefs = await SharedPreferences.getInstance();
    return (prefs.getStringList(_kReadAlertIds) ?? const <String>[]).toSet();
  }

  @override
  Future<void> saveReadAlertIds(Set<String> ids) async {
    final prefs = await SharedPreferences.getInstance();
    final trimmed = ids.length > 200
        ? ids.skip(ids.length - 200).toList(growable: false)
        : ids.toList(growable: false);
    await prefs.setStringList(_kReadAlertIds, trimmed);
  }

  @override
  Future<Map<int, int>?> readPlanStatesSnapshot() async {
    final prefs = await SharedPreferences.getInstance();
    final raw = prefs.getString(_kPlanStatesSnapshot);
    if (raw == null || raw.isEmpty) return null;
    try {
      final decoded = jsonDecode(raw);
      if (decoded is! Map) return null;
      final out = <int, int>{};
      for (final entry in decoded.entries) {
        final id = int.tryParse(entry.key.toString());
        final state = (entry.value as num?)?.toInt();
        if (id != null && state != null) {
          out[id] = state;
        }
      }
      return out;
    } catch (_) {
      return null;
    }
  }

  @override
  Future<void> savePlanStatesSnapshot(Map<int, int> states) async {
    final prefs = await SharedPreferences.getInstance();
    final encoded = <String, int>{
      for (final entry in states.entries) entry.key.toString(): entry.value,
    };
    await prefs.setString(_kPlanStatesSnapshot, jsonEncode(encoded));
  }

  @override
  Future<List<Map<String, dynamic>>> readPlanStatusAlerts() async {
    final prefs = await SharedPreferences.getInstance();
    final raw = prefs.getString(_kPlanStatusAlerts);
    if (raw == null || raw.isEmpty) return const [];
    try {
      final decoded = jsonDecode(raw);
      if (decoded is! List) return const [];
      return decoded
          .whereType<Map>()
          .map((m) => Map<String, dynamic>.from(m))
          .toList(growable: false);
    } catch (_) {
      return const [];
    }
  }

  @override
  Future<void> savePlanStatusAlerts(List<Map<String, dynamic>> alerts) async {
    final prefs = await SharedPreferences.getInstance();
    final capped = alerts.take(50).toList(growable: false);
    await prefs.setString(_kPlanStatusAlerts, jsonEncode(capped));
  }

  @override
  Future<void> clearNonEssential() async {
    final prefs = await SharedPreferences.getInstance();
    await prefs.remove(_kOverload);
    await prefs.remove(_kPlanStatus);
    await prefs.remove(_kNegativeStock);
    await prefs.remove(_kReadAlertIds);
    await prefs.remove(_kPlanStatesSnapshot);
    await prefs.remove(_kPlanStatusAlerts);
  }
}

class InMemoryPrefsService implements PrefsService {
  InMemoryPrefsService({
    AlertPreferencesState initialAlerts = const AlertPreferencesState(),
    bool initialDarkMode = false,
    String initialLanguageCode = 'vi',
    String? initialCustomBaseUrl,
  }) : _state = initialAlerts,
       _isDarkMode = initialDarkMode,
       _languageCode = initialLanguageCode,
       _customBaseUrl = initialCustomBaseUrl;

  AlertPreferencesState _state;
  bool _isDarkMode;
  String _languageCode;
  String? _customBaseUrl;
  Set<String> _readAlertIds = <String>{};
  Map<int, int>? _planStatesSnapshot;
  List<Map<String, dynamic>> _planStatusAlerts = const [];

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
  Future<String?> readCustomBaseUrl() async => _customBaseUrl;

  @override
  Future<void> saveCustomBaseUrl(String? url) async {
    final normalized = url?.trim();
    _customBaseUrl = (normalized == null || normalized.isEmpty) ? null : normalized;
  }

  @override
  Future<Set<String>> readReadAlertIds() async => Set<String>.from(_readAlertIds);

  @override
  Future<void> saveReadAlertIds(Set<String> ids) async {
    _readAlertIds = Set<String>.from(ids);
  }

  @override
  Future<Map<int, int>?> readPlanStatesSnapshot() async =>
      _planStatesSnapshot == null
          ? null
          : Map<int, int>.from(_planStatesSnapshot!);

  @override
  Future<void> savePlanStatesSnapshot(Map<int, int> states) async {
    _planStatesSnapshot = Map<int, int>.from(states);
  }

  @override
  Future<List<Map<String, dynamic>>> readPlanStatusAlerts() async =>
      List<Map<String, dynamic>>.from(_planStatusAlerts);

  @override
  Future<void> savePlanStatusAlerts(List<Map<String, dynamic>> alerts) async {
    _planStatusAlerts = List<Map<String, dynamic>>.from(alerts);
  }

  @override
  Future<void> clearNonEssential() async {
    _state = const AlertPreferencesState();
    _readAlertIds = <String>{};
    _planStatesSnapshot = null;
    _planStatusAlerts = const [];
  }
}

final prefsServiceProvider = Provider<PrefsService>(
  (ref) => SharedPrefsService(),
);
