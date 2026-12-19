import 'dart:async';

import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../../../core/l10n/app_strings.dart';
import '../../../../core/settings/app_settings_provider.dart';
import '../../../../core/theme/app_theme.dart';
import '../../../../core/utils/validators.dart';
import '../../../../core/widgets/orientation_toggle_button.dart';
import '../../../auth/presentation/providers/auth_provider.dart';

class BiometricLockScreen extends ConsumerStatefulWidget {
  const BiometricLockScreen({super.key});

  @override
  ConsumerState<BiometricLockScreen> createState() =>
      _BiometricLockScreenState();
}

class _BiometricLockScreenState extends ConsumerState<BiometricLockScreen> {
  final _formKey = GlobalKey<FormState>();
  final _passwordCtrl = TextEditingController();
  bool _showPasswordFallback = false;
  bool _obscure = true;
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
    Future.microtask(() {
      final auth = ref.read(authProvider);
      if (auth.biometricEnabled && auth.biometricAvailable) {
        ref.read(authProvider.notifier).unlockWithBiometric();
      } else {
        if (mounted) setState(() => _showPasswordFallback = true);
      }
    });
  }

  @override
  void dispose() {
    unawaited(_orientationNotifier?.applyPreferredOrientations());
    _passwordCtrl.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    final auth = ref.watch(authProvider);
    final strings = AppStrings.of(ref.watch(appSettingsProvider).language);

    return Scaffold(
      backgroundColor: VosaColors.navyDark,
      body: SafeArea(
        child: Center(
          child: SingleChildScrollView(
            padding: const EdgeInsets.all(24),
            child: ConstrainedBox(
              constraints: const BoxConstraints(maxWidth: 400),
              child: Card(
                child: Padding(
                  padding: const EdgeInsets.all(22),
                  child: Column(
                    mainAxisSize: MainAxisSize.min,
                    crossAxisAlignment: CrossAxisAlignment.stretch,
                    children: [
                      const Icon(
                        Icons.lock_clock_outlined,
                        size: 52,
                        color: VosaColors.navy,
                      ),
                      const SizedBox(height: 12),
                      Text(
                        strings.sessionLockedTitle,
                        textAlign: TextAlign.center,
                        style: const TextStyle(
                          fontSize: 18,
                          fontWeight: FontWeight.w700,
                        ),
                      ),
                      const SizedBox(height: 6),
                      Text(
                        strings.sessionLockedUserPrompt(
                          auth.user?.username ?? auth.lastUsername ?? 'Admin',
                        ),
                        textAlign: TextAlign.center,
                        style: const TextStyle(
                          color: VosaColors.textSecondary,
                          fontSize: 13,
                        ),
                      ),
                      if (auth.errorMessage != null) ...[
                        const SizedBox(height: 12),
                        Text(
                          auth.errorMessage!,
                          textAlign: TextAlign.center,
                          style: const TextStyle(
                            color: VosaColors.danger,
                            fontSize: 13,
                          ),
                        ),
                      ],
                      const SizedBox(height: 20),
                      if (auth.biometricAvailable) ...[
                        FilledButton.icon(
                          onPressed: auth.isLoading
                              ? null
                              : () => ref
                                  .read(authProvider.notifier)
                                  .unlockWithBiometric(),
                          icon: const Icon(Icons.fingerprint),
                          label: Text(strings.unlockWithBiometricBtn),
                        ),
                        const SizedBox(height: 10),
                      ],
                      if (!_showPasswordFallback)
                        TextButton(
                          onPressed: () =>
                              setState(() => _showPasswordFallback = true),
                          child: Text(strings.enterPasswordToUnlock),
                        )
                      else ...[
                        Form(
                          key: _formKey,
                          child: Column(
                            crossAxisAlignment: CrossAxisAlignment.stretch,
                            children: [
                              TextFormField(
                                controller: _passwordCtrl,
                                obscureText: _obscure,
                                decoration: InputDecoration(
                                  labelText: strings.passwordLabel,
                                  prefixIcon: const Icon(Icons.lock_outline),
                                  suffixIcon: IconButton(
                                    icon: Icon(
                                      _obscure
                                          ? Icons.visibility_outlined
                                          : Icons.visibility_off_outlined,
                                    ),
                                    onPressed: () =>
                                        setState(() => _obscure = !_obscure),
                                  ),
                                ),
                                validator: (v) =>
                                    VosaValidators.loginPassword(v, strings),
                                onFieldSubmitted: (_) => _unlockWithPassword(),
                              ),
                              const SizedBox(height: 12),
                              FilledButton(
                                onPressed:
                                    auth.isLoading ? null : _unlockWithPassword,
                                child: auth.isLoading
                                    ? const SizedBox(
                                        width: 20,
                                        height: 20,
                                        child: CircularProgressIndicator(
                                          strokeWidth: 2,
                                          color: Colors.white,
                                        ),
                                      )
                                    : Text(strings.confirmPasswordBtn),
                              ),
                            ],
                          ),
                        ),
                      ],
                      const SizedBox(height: 8),
                      TextButton(
                        onPressed: () =>
                            ref.read(authProvider.notifier).logout(),
                        style: TextButton.styleFrom(
                          foregroundColor: VosaColors.danger,
                        ),
                        child: Text(strings.logoutAccountBtn),
                      ),
                    ],
                  ),
                ),
              ),
            ),
          ),
        ),
      ),
    );
  }

  Future<void> _unlockWithPassword() async {
    if (!(_formKey.currentState?.validate() ?? false)) return;
    await ref
        .read(authProvider.notifier)
        .unlockWithPassword(_passwordCtrl.text);
  }
}

