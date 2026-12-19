import 'dart:async';

import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

// import '../../../../core/config/app_env.dart';
import '../../../../core/l10n/app_strings.dart';
import '../../../../core/settings/app_settings_provider.dart';
import '../../../../core/theme/app_theme.dart';
import '../../../../core/utils/validators.dart';
import '../../../../core/widgets/orientation_toggle_button.dart';
import '../../domain/auth_models.dart';
import '../providers/auth_provider.dart';

class LoginScreen extends ConsumerStatefulWidget {
  const LoginScreen({super.key, this.forceShowServerConfig});

  final bool? forceShowServerConfig;

  @override
  ConsumerState<LoginScreen> createState() => _LoginScreenState();
}

class _LoginScreenState extends ConsumerState<LoginScreen> {
  final _formKey = GlobalKey<FormState>();
  final _usernameCtrl = TextEditingController();
  final _passwordCtrl = TextEditingController();
  bool _obscure = true;
  bool _prefilledLastUser = false;
  bool _rememberMe = false;
  bool _enableBiometric = false;
  bool _syncedAuthPrefs = false;
  OrientationNotifier? _orientationNotifier;

  @override
  void initState() {
    super.initState();
    _orientationNotifier = ref.read(orientationProvider.notifier);
    unawaited(
      SystemChrome.setPreferredOrientations(const [
        DeviceOrientation.portraitUp,
        DeviceOrientation.portraitDown,
      ]),
    );
  }

  @override
  void dispose() {
    unawaited(_orientationNotifier?.applyPreferredOrientations());
    _usernameCtrl.dispose();
    _passwordCtrl.dispose();
    super.dispose();
  }

  Future<void> _submit() async {
    if (!(_formKey.currentState?.validate() ?? false)) return;
    FocusScope.of(context).unfocus();
    await ref.read(authProvider.notifier).login(
          username: _usernameCtrl.text.trim(),
          password: _passwordCtrl.text,
          rememberMe: _rememberMe,
          enableBiometric: _enableBiometric,
        );
  }

  Future<void> _handleBiometricLogin(
    AuthSessionState auth,
    AppStrings strings,
  ) async {
    FocusScope.of(context).unfocus();
    if (auth.hasBiometricCredentials) {
      await ref
          .read(authProvider.notifier)
          .loginWithBiometric(rememberMe: _rememberMe);
      return;
    }

    if (_usernameCtrl.text.trim().isNotEmpty && _passwordCtrl.text.isNotEmpty) {
      if (!(_formKey.currentState?.validate() ?? false)) return;
      await ref.read(authProvider.notifier).login(
            username: _usernameCtrl.text.trim(),
            password: _passwordCtrl.text,
            rememberMe: _rememberMe,
            enableBiometric: true,
          );
      return;
    }

    if (mounted) {
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(content: Text(strings.biometricSetupPromptMsg)),
      );
    }
  }

  // Future<void> _openServerConfigDialog(AppStrings strings) async {
  //   final settings = ref.read(appSettingsProvider);
  //   final savedUrl = await showDialog<String?>(
  //     context: context,
  //     builder: (_) => _ServerConfigDialog(
  //       initialUrl: settings.effectiveBaseUrl,
  //       strings: strings,
  //       onReset: () async {
  //         await ref.read(appSettingsProvider.notifier).setCustomBaseUrl(null);
  //         return AppEnv.baseUrl;
  //       },
  //       onSave: (url) async {
  //         await ref.read(appSettingsProvider.notifier).setCustomBaseUrl(url);
  //         return ref.read(appSettingsProvider).effectiveBaseUrl;
  //       },
  //     ),
  //   );

  //   if (savedUrl != null && mounted) {
  //     ref.read(authProvider.notifier).clearError();
  //     ScaffoldMessenger.of(context).showSnackBar(
  //       SnackBar(content: Text(strings.serverConfigSavedMsg(savedUrl))),
  //     );
  //   }
  // }

  @override
  Widget build(BuildContext context) {
    final auth = ref.watch(authProvider);
    final settings = ref.watch(appSettingsProvider);
    final strings = AppStrings.of(settings.language);

    if (!_syncedAuthPrefs && auth.status != AuthStatus.initializing) {
      _rememberMe = auth.rememberMe;
      _enableBiometric = auth.biometricEnabled;
      _syncedAuthPrefs = true;
    }

    if (!_prefilledLastUser &&
        auth.lastUsername != null &&
        _usernameCtrl.text.isEmpty) {
      _usernameCtrl.text = auth.lastUsername!;
      _prefilledLastUser = true;
    }

    final isDark = Theme.of(context).brightness == Brightness.dark;

    final logoWidget = Padding(
      padding: const EdgeInsets.only(bottom: 12),
      child: ConstrainedBox(
        constraints: const BoxConstraints(
          maxHeight: 120,
          maxWidth: 320,
        ),
        child: Image.asset(
          'app-logo.png',
          fit: BoxFit.contain,
        ),
      ),
    );

    final loginCard = Card(
      child: Padding(
        padding: const EdgeInsets.all(18),
        child: Form(
          key: _formKey,
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.stretch,
            children: [
              Text(
                strings.loginCardTitle,
                style: TextStyle(
                  fontSize: 17,
                  fontWeight: FontWeight.w700,
                  color: isDark
                      ? VosaColors.darkTextPrimary
                      : VosaColors.textPrimary,
                ),
              ),
              const SizedBox(height: 4),
              Text(
                strings.loginCardSubtitle,
                style: TextStyle(
                  fontSize: 12.5,
                  color: isDark
                      ? VosaColors.darkTextSecondary
                      : VosaColors.textSecondary,
                ),
              ),
              const SizedBox(height: 16),
              if (auth.errorMessage != null) ...[
                Container(
                  padding: const EdgeInsets.all(12),
                  decoration: BoxDecoration(
                    color: VosaColors.dangerSoft,
                    borderRadius: BorderRadius.circular(10),
                    border: Border.all(
                      color: VosaColors.danger.withValues(alpha: 0.4),
                    ),
                  ),
                  child: Row(
                    children: [
                      const Icon(
                        Icons.error_outline,
                        color: VosaColors.danger,
                        size: 20,
                      ),
                      const SizedBox(width: 8),
                      Expanded(
                        child: Text(
                          auth.errorMessage!,
                          style: const TextStyle(
                            color: VosaColors.danger,
                            fontSize: 13,
                          ),
                        ),
                      ),
                    ],
                  ),
                ),
                const SizedBox(height: 14),
              ],
              TextFormField(
                key: const ValueKey('login_username'),
                controller: _usernameCtrl,
                textInputAction: TextInputAction.next,
                autocorrect: false,
                onChanged: (_) => ref.read(authProvider.notifier).clearError(),
                decoration: InputDecoration(
                  labelText: strings.usernameLabel,
                  prefixIcon: const Icon(Icons.person_outline),
                ),
                validator: (v) =>
                    VosaValidators.requiredField(v, strings.usernameLabel, strings),
              ),
              const SizedBox(height: 14),
              TextFormField(
                key: const ValueKey('login_password'),
                controller: _passwordCtrl,
                obscureText: _obscure,
                textInputAction: TextInputAction.done,
                onFieldSubmitted: (_) => _submit(),
                onChanged: (_) => ref.read(authProvider.notifier).clearError(),
                decoration: InputDecoration(
                  labelText: strings.passwordLabel,
                  prefixIcon: const Icon(Icons.lock_outline),
                  suffixIcon: IconButton(
                    icon: Icon(
                      _obscure
                          ? Icons.visibility_outlined
                          : Icons.visibility_off_outlined,
                    ),
                    onPressed: () => setState(() => _obscure = !_obscure),
                  ),
                ),
                validator: (v) => VosaValidators.loginPassword(v, strings),
              ),
              const SizedBox(height: 8),
              InkWell(
                borderRadius: BorderRadius.circular(8),
                onTap: auth.isLoading
                    ? null
                    : () => setState(
                          () => _rememberMe = !_rememberMe,
                        ),
                child: Padding(
                  padding: const EdgeInsets.symmetric(vertical: 2),
                  child: Row(
                    children: [
                      SizedBox(
                        height: 36,
                                      width: 36,
                                      child: Checkbox(
                                        key: const ValueKey('login_remember_me'),
                                        value: _rememberMe,
                                        onChanged: auth.isLoading
                                            ? null
                                            : (v) => setState(
                                                  () => _rememberMe = v ?? false,
                                                ),
                                      ),
                                    ),
                                    Expanded(
                                      child: Text(
                                        strings.rememberMeLabel,
                                        style: const TextStyle(fontSize: 13.5),
                                      ),
                                    ),
                                  ],
                                ),
                              ),
                            ),
                            if (auth.biometricAvailable &&
                                !auth.hasBiometricCredentials)
                              InkWell(
                                borderRadius: BorderRadius.circular(8),
                                onTap: auth.isLoading
                                    ? null
                                    : () => setState(
                                          () => _enableBiometric =
                                              !_enableBiometric,
                                        ),
                                child: Padding(
                                  padding:
                                      const EdgeInsets.symmetric(vertical: 2),
                                  child: Row(
                                    children: [
                                      SizedBox(
                                        height: 36,
                                        width: 36,
                                        child: Checkbox(
                                          key: const ValueKey(
                                            'login_enable_biometric',
                                          ),
                                          value: _enableBiometric,
                                          onChanged: auth.isLoading
                                              ? null
                                              : (v) => setState(
                                                    () => _enableBiometric =
                                                        v ?? false,
                                                  ),
                                        ),
                                      ),
                                      Expanded(
                                        child: Text(
                                          strings.enableBiometricLoginLabel,
                                          style:
                                              const TextStyle(fontSize: 13.5),
                                        ),
                                      ),
                                    ],
                                  ),
                                ),
                              ),
                            const SizedBox(height: 14),
                            FilledButton(
                              key: const ValueKey('login_submit'),
                              onPressed: auth.isLoading ? null : _submit,
                              child: auth.isLoading
                                  ? const SizedBox(
                                      width: 20,
                                      height: 20,
                                      child: CircularProgressIndicator(
                                        strokeWidth: 2,
                                        color: Colors.white,
                                      ),
                                    )
                                  : Text(strings.loginButton),
                            ),
                            if (auth.biometricAvailable) ...[
                              const SizedBox(height: 10),
                              OutlinedButton.icon(
                                key: const ValueKey('login_biometric_btn'),
                                onPressed: auth.isLoading
                                    ? null
                                    : () => _handleBiometricLogin(
                                          auth,
                                          strings,
                                        ),
                                icon: const Icon(Icons.fingerprint),
                                label: Text(strings.loginWithBiometricBtn),
                              ),
                            ],
                            // if (widget.forceShowServerConfig ?? true) ...[
                            //   const SizedBox(height: 14),
                            //   const Divider(height: 1),
                            //   const SizedBox(height: 8),
                            //   Row(
                            //     children: [
                            //       const Icon(
                            //         Icons.dns_outlined,
                            //         size: 16,
                            //         color: VosaColors.textMuted,
                            //       ),
                            //       const SizedBox(width: 6),
                            //       Expanded(
                            //         child: Text(
                            //           settings.effectiveBaseUrl,
                            //           maxLines: 1,
                            //           overflow: TextOverflow.ellipsis,
                            //           style: const TextStyle(
                            //             fontSize: 11.5,
                            //             color: VosaColors.textSecondary,
                            //           ),
                            //         ),
                            //       ),
                            //       TextButton.icon(
                            //         key: const ValueKey('login_server_config_btn'),
                            //         onPressed: () =>
                            //             _openServerConfigDialog(strings),
                            //         icon: const Icon(Icons.edit_outlined, size: 15),
                            //         label: Text(
                            //           strings.serverConfigBtn,
                            //           style: const TextStyle(fontSize: 12),
                            //         ),
                            //         style: TextButton.styleFrom(
                            //           visualDensity: VisualDensity.compact,
                            //           padding: const EdgeInsets.symmetric(
                            //             horizontal: 8,
                            //           ),
                            //         ),
                            //       ),
                            //     ],
                            //   ),
                            // ],
          ],
        ),
      ),
    ),
    );

    return Scaffold(
      backgroundColor: Theme.of(context).scaffoldBackgroundColor,
      body: SafeArea(
        child: Stack(
          children: [
            Center(
              child: SingleChildScrollView(
                padding: const EdgeInsets.fromLTRB(20, 56, 20, 24),
                child: ConstrainedBox(
                  constraints: const BoxConstraints(maxWidth: 420),
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.stretch,
                    children: [
                      Center(child: logoWidget),
                      const SizedBox(height: 16),
                      loginCard,
                    ],
                  ),
                ),
              ),
            ),
            Positioned(
              top: 10,
              right: 16,
              child: Row(
                mainAxisSize: MainAxisSize.min,
                children: [
                  InkWell(
                    key: const ValueKey('login_dark_mode_toggle'),
                    onTap: () => ref
                        .read(appSettingsProvider.notifier)
                        .setDarkMode(!settings.isDarkMode),
                    borderRadius: BorderRadius.circular(8),
                    child: Container(
                      padding: const EdgeInsets.all(6),
                      decoration: BoxDecoration(
                        color: (settings.isDarkMode
                                ? VosaColors.darkAccent
                                : VosaColors.navy)
                            .withValues(alpha: 0.12),
                        borderRadius: BorderRadius.circular(8),
                      ),
                      child: Icon(
                        settings.isDarkMode
                            ? Icons.light_mode_rounded
                            : Icons.dark_mode_rounded,
                        color: settings.isDarkMode
                            ? VosaColors.darkAccent
                            : VosaColors.navy,
                        size: 20,
                      ),
                    ),
                  ),
                  const SizedBox(width: 8),
                  InkWell(
                    key: const ValueKey('login_lang_toggle'),
                    onTap: () {
                      final next = settings.language == AppLanguage.vi
                          ? AppLanguage.en
                          : AppLanguage.vi;
                      ref.read(appSettingsProvider.notifier).setLanguage(next);
                    },
                    borderRadius: BorderRadius.circular(8),
                    child: Container(
                      padding: const EdgeInsets.symmetric(
                        horizontal: 10,
                        vertical: 5,
                      ),
                      decoration: BoxDecoration(
                        color: (settings.isDarkMode
                                ? VosaColors.darkAccent
                                : VosaColors.navy)
                            .withValues(alpha: 0.12),
                        borderRadius: BorderRadius.circular(8),
                      ),
                      child: Row(
                        mainAxisSize: MainAxisSize.min,
                        children: [
                          Icon(
                            Icons.language,
                            color: settings.isDarkMode
                                ? VosaColors.darkAccent
                                : VosaColors.navy,
                            size: 18,
                          ),
                          const SizedBox(width: 4),
                          Text(
                            settings.language == AppLanguage.vi ? 'VI' : 'EN',
                            style: TextStyle(
                              color: settings.isDarkMode
                                  ? VosaColors.darkAccent
                                  : VosaColors.navy,
                              fontSize: 13.5,
                              fontWeight: FontWeight.w700,
                            ),
                          ),
                        ],
                      ),
                    ),
                  ),
                ],
              ),
            ),
          ],
        ),
      ),
    );
  }
}

class _ServerConfigDialog extends StatefulWidget {
  const _ServerConfigDialog({
    required this.initialUrl,
    required this.strings,
    required this.onReset,
    required this.onSave,
  });

  final String initialUrl;
  final AppStrings strings;
  final Future<String> Function() onReset;
  final Future<String> Function(String url) onSave;

  @override
  State<_ServerConfigDialog> createState() => _ServerConfigDialogState();
}

class _ServerConfigDialogState extends State<_ServerConfigDialog> {
  static const _presets = <(String, String)>[
    ('Production', 'https://backend.vosa.theappnow.net/api'),
    ('Localhost', 'http://localhost:8000/api'),
    ('Android Emulator', 'http://10.0.2.2:8000/api'),
    ('LAN Wi-Fi', 'http://192.168.1.100:8000/api'),
  ];

  late final TextEditingController _controller = TextEditingController(
    text: widget.initialUrl,
  );
  String? _errorText;
  bool _submitting = false;

  @override
  void dispose() {
    _controller.dispose();
    super.dispose();
  }

  Future<void> _handleReset() async {
    if (_submitting) return;
    setState(() => _submitting = true);
    final url = await widget.onReset();
    if (mounted) Navigator.of(context).pop(url);
  }

  Future<void> _handleSave() async {
    if (_submitting) return;
    final raw = _controller.text.trim();
    final lower = raw.toLowerCase();
    if (!lower.startsWith('http://') && !lower.startsWith('https://')) {
      setState(() => _errorText = widget.strings.serverUrlInvalidMsg);
      return;
    }
    setState(() => _submitting = true);
    final savedUrl = await widget.onSave(raw);
    if (mounted) Navigator.of(context).pop(savedUrl);
  }

  @override
  Widget build(BuildContext context) {
    final strings = widget.strings;
    return AlertDialog(
      title: Text(
        strings.serverConfigTitle,
        style: const TextStyle(fontSize: 16, fontWeight: FontWeight.w700),
      ),
      content: SingleChildScrollView(
        child: Column(
          mainAxisSize: MainAxisSize.min,
          crossAxisAlignment: CrossAxisAlignment.stretch,
          children: [
            TextField(
              key: const ValueKey('server_url_input'),
              controller: _controller,
              keyboardType: TextInputType.url,
              autocorrect: false,
              decoration: InputDecoration(
                labelText: strings.serverUrlLabel,
                hintText: strings.serverUrlHint,
                errorText: _errorText,
                prefixIcon: const Icon(Icons.dns_outlined),
              ),
            ),
            const SizedBox(height: 12),
            Wrap(
              spacing: 6,
              runSpacing: 6,
              children: _presets.map((preset) {
                return ActionChip(
                  label: Text(
                    preset.$1,
                    style: const TextStyle(fontSize: 12),
                  ),
                  onPressed: _submitting
                      ? null
                      : () {
                          setState(() {
                            _controller.text = preset.$2;
                            _errorText = null;
                          });
                        },
                );
              }).toList(),
            ),
          ],
        ),
      ),
      actions: [
        TextButton(
          key: const ValueKey('server_url_reset'),
          onPressed: _submitting ? null : _handleReset,
          child: Text(strings.resetDefaultUrlBtn),
        ),
        TextButton(
          onPressed: _submitting ? null : () => Navigator.of(context).pop(),
          child: Text(strings.cancelButton),
        ),
        FilledButton(
          key: const ValueKey('server_url_save'),
          onPressed: _submitting ? null : _handleSave,
          child: Text(strings.saveServerConfigBtn),
        ),
      ],
    );
  }
}

