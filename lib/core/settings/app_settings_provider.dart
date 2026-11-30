import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../config/app_env.dart';
import '../storage/prefs_service.dart';
import '../storage/secure_storage_service.dart';

enum AppLanguage {
  vi('vi', 'VN', 'Tiếng Việt'),
  en('en', 'US', 'English');

  const AppLanguage(this.code, this.countryCode, this.displayName);

  final String code;
  final String countryCode;
  final String displayName;

  Locale get locale => Locale(code, countryCode);

  static AppLanguage fromCode(String? raw) {
    final normalized = raw?.trim().toLowerCase() ?? 'vi';
    return normalized == 'en' ? AppLanguage.en : AppLanguage.vi;
  }
}

class AppSettingsState {
  const AppSettingsState({
    this.isDarkMode = false,
    this.language = AppLanguage.vi,
    this.customBaseUrl,
  });

  final bool isDarkMode;
  final AppLanguage language;
  final String? customBaseUrl;

  ThemeMode get themeMode => isDarkMode ? ThemeMode.dark : ThemeMode.light;

  Locale get locale => language.locale;

  String get effectiveBaseUrl {
    final custom = customBaseUrl?.trim();
    if (custom != null && custom.isNotEmpty) {
      return normalizeBaseUrl(custom);
    }
    return AppEnv.baseUrl;
  }

  bool get hasCustomBaseUrl =>
      customBaseUrl != null && customBaseUrl!.trim().isNotEmpty;

  static String normalizeBaseUrl(String raw) {
    var trimmed = raw.trim();
    while (trimmed.endsWith('/')) {
      trimmed = trimmed.substring(0, trimmed.length - 1);
    }
    return trimmed;
  }

  AppSettingsState copyWith({
    bool? isDarkMode,
    AppLanguage? language,
    String? customBaseUrl,
    bool clearCustomBaseUrl = false,
  }) {
    return AppSettingsState(
      isDarkMode: isDarkMode ?? this.isDarkMode,
      language: language ?? this.language,
      customBaseUrl:
          clearCustomBaseUrl ? null : (customBaseUrl ?? this.customBaseUrl),
    );
  }
}

class AppSettingsNotifier extends Notifier<AppSettingsState> {
  bool _hasExplicitDarkChange = false;
  bool _hasExplicitLangChange = false;
  bool _hasExplicitBaseUrlChange = false;

  @override
  AppSettingsState build() {
    _hasExplicitDarkChange = false;
    _hasExplicitLangChange = false;
    _hasExplicitBaseUrlChange = false;
    Future.microtask(() => loadFromStorage(force: false));
    return const AppSettingsState();
  }

  Future<void> loadFromStorage({bool force = true}) async {
    final prefs = ref.read(prefsServiceProvider);
    final isDark = await prefs.readDarkMode();
    final langCode = await prefs.readLanguageCode();
    final savedBaseUrl = await prefs.readCustomBaseUrl();
    if (!ref.mounted) return;
    state = state.copyWith(
      isDarkMode: (!force && _hasExplicitDarkChange) ? state.isDarkMode : isDark,
      language: (!force && _hasExplicitLangChange)
          ? state.language
          : AppLanguage.fromCode(langCode),
      customBaseUrl: (!force && _hasExplicitBaseUrlChange)
          ? state.customBaseUrl
          : savedBaseUrl,
      clearCustomBaseUrl:
          !((!force && _hasExplicitBaseUrlChange) ? state.hasCustomBaseUrl : (savedBaseUrl != null && savedBaseUrl.isNotEmpty)),
    );
  }

  Future<void> setDarkMode(bool enabled) async {
    _hasExplicitDarkChange = true;
    state = state.copyWith(isDarkMode: enabled);
    await ref.read(prefsServiceProvider).saveDarkMode(enabled);
  }

  Future<void> toggleDarkMode() => setDarkMode(!state.isDarkMode);

  Future<void> setLanguage(AppLanguage language) async {
    _hasExplicitLangChange = true;
    state = state.copyWith(language: language);
    await ref.read(prefsServiceProvider).saveLanguageCode(language.code);
  }

  Future<void> setCustomBaseUrl(String? url) async {
    _hasExplicitBaseUrlChange = true;
    final trimmed = url?.trim();
    if (trimmed == null || trimmed.isEmpty) {
      state = state.copyWith(clearCustomBaseUrl: true);
      await ref.read(prefsServiceProvider).saveCustomBaseUrl(null);
    } else {
      final normalized = AppSettingsState.normalizeBaseUrl(trimmed);
      state = state.copyWith(customBaseUrl: normalized);
      await ref.read(prefsServiceProvider).saveCustomBaseUrl(normalized);
    }
    await ref.read(secureStorageProvider).writeHandshakeHash('');
  }
}

final appSettingsProvider =
    NotifierProvider<AppSettingsNotifier, AppSettingsState>(
  AppSettingsNotifier.new,
);
